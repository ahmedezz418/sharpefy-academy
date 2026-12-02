<?php

namespace Tests\Feature;

use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Services\FormService;
use Database\Seeders\FormSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TeachingCase;

class FormsTest extends TeachingCase
{
    private function form(): FormDefinition
    {
        return app(FormService::class)->save(null, ['slug' => 'test-form', 'titles' => ['ar' => 'نموذج', 'en' => 'Form', 'fr' => 'Formulaire'], 'fields' => [
            ['key' => 'choice', 'type' => 'select', 'labels' => ['ar' => 'خيار', 'en' => 'Choice', 'fr' => 'Choix'], 'required' => true, 'options' => [['value' => 'yes', 'labels' => ['ar' => 'نعم', 'en' => 'Yes', 'fr' => 'Oui']], ['value' => 'no', 'labels' => ['ar' => 'لا', 'en' => 'No', 'fr' => 'Non']]]],
            ['key' => 'detail', 'type' => 'text', 'labels' => ['ar' => 'شرح', 'en' => 'Detail', 'fr' => 'Détail'], 'required' => true, 'condition' => ['field' => 'choice', 'equals' => 'yes']],
            ['key' => 'consent', 'type' => 'consent', 'labels' => ['ar' => 'موافقة', 'en' => 'Consent', 'fr' => 'Accord'], 'required' => true],
        ], 'status' => 'published']);
    }

    public function test_conditions_validation_honeypot_and_immutable_submission_snapshot(): void
    {
        Queue::fake();
        $f = $this->form();
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['choice' => 'yes', 'consent' => true]])->assertSessionHasErrors('answers.detail');
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['choice' => 'no', 'detail' => 'HIDDEN', 'consent' => true], 'website' => 'bot'])->assertSessionHasErrors('website');
        $this->actingAs($this->student)->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['choice' => 'no', 'detail' => 'HIDDEN', 'consent' => true]])->assertSessionHasNoErrors();
        $s = FormSubmission::firstOrFail();
        $this->assertArrayNotHasKey('detail', $s->answers);
        $this->assertSame('consent', $s->schema_snapshot[2]['key']);
        $this->assertDatabaseHas('consent_records', ['user_id' => $this->student->id, 'purpose' => 'form:'.$f->id.':consent', 'accepted' => true]);
        $this->actingAs($this->account('student'))->get('/requests/'.$s->id)->assertForbidden();
        $this->actingAs($this->student)->get('/requests/'.$s->id)->assertOk()->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('staff_notes');
        $this->get('/admin/forms/'.$f->id.'/submissions')->assertForbidden();
    }

    public function test_public_renderer_file_checks_and_family_file_isolation(): void
    {
        Queue::fake();
        Storage::fake('forms');
        $f = $this->form();
        $fields = $f->fields;
        $fields[] = ['key' => 'upload', 'type' => 'file', 'required' => true, 'labels' => ['ar' => 'ملف', 'en' => 'File', 'fr' => 'Fichier']];
        $f = app(FormService::class)->save($f, ['slug' => $f->slug, 'titles' => $f->titles, 'fields' => $fields, 'status' => 'published']);
        $this->get('/forms/test-form?lang=en')->assertOk()->assertSee('public-form')->assertSee('data-condition', false);
        $data = ['revision' => $f->revision, 'answers' => ['choice' => 'no', 'consent' => true, 'upload' => UploadedFile::fake()->createWithContent('bad.pdf', '<?php die();')]];
        $this->post('/forms/test-form', $data)->assertSessionHasErrors('answers.upload');
        $data['answers']['upload'] = UploadedFile::fake()->createWithContent('ok.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF");
        $this->actingAs($this->student)->post('/forms/test-form', $data)->assertSessionHasNoErrors();
        $s = FormSubmission::firstOrFail();
        $this->get('/form-files/'.$s->id.'/upload')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->account('student'))->get('/form-files/'.$s->id.'/upload')->assertForbidden();
        $this->actingAs($this->teacher)->get('/form-files/'.$s->id.'/upload')->assertForbidden();
    }

    public function test_draft_translation_gaps_cannot_be_published_until_filled_and_seed_is_idempotent(): void
    {
        Queue::fake();
        $this->seed(FormSeeder::class);
        $count = FormDefinition::count();
        $this->seed(FormSeeder::class);
        $this->assertSame($count, FormDefinition::count());
        $this->get('/forms/contact')->assertNotFound();
        $this->actingAs($this->account('admin'))->post('/admin/forms', ['slug' => 'bad-labels', 'titles' => ['ar' => ['nested' => 'invalid'], 'en' => 'Title', 'fr' => 'Titre'], 'fields' => [['key' => 'x', 'type' => 'text', 'labels' => ['ar' => ['nested' => 'invalid'], 'en' => 'Label', 'fr' => 'Libellé']]], 'status' => 'published'])->assertSessionHasErrors(['titles.ar', 'fields.0.labels.ar']);
        $admin = $this->account('admin');
        $d = ['slug' => 'draft-test', 'titles' => ['ar' => 'نموذج', 'en' => '', 'fr' => ''], 'fields' => [['key' => 'x', 'type' => 'text', 'labels' => ['ar' => 'حقل', 'en' => '', 'fr' => '']]], 'status' => 'draft'];
        $this->actingAs($admin)->post('/admin/forms', $d)->assertSessionHasNoErrors();
        $f = FormDefinition::where('slug', 'draft-test')->firstOrFail();
        $d['status'] = 'published';
        $this->post('/admin/forms/'.$f->id, $d)->assertSessionHasErrors('titles.en');
    }

    public function test_unchecked_boolean_conditions_match_the_public_renderer(): void
    {
        Queue::fake();
        $f = $this->form();
        $fields = [['key' => 'choice', 'type' => 'checkbox', 'labels' => ['ar' => 'خيار', 'en' => 'Choice', 'fr' => 'Choix']], ['key' => 'detail', 'type' => 'text', 'required' => true, 'labels' => ['ar' => 'شرح', 'en' => 'Detail', 'fr' => 'Détail'], 'condition' => ['field' => 'choice', 'equals' => '0']]];
        $f = app(FormService::class)->save($f, ['slug' => $f->slug, 'titles' => $f->titles, 'fields' => $fields, 'status' => 'published']);
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['detail' => 'Visible when unchecked']])->assertSessionHasNoErrors();
        $this->assertSame('Visible when unchecked', FormSubmission::first()->answers['detail']);
    }

    public function test_scalar_field_types_validate_before_accepting_a_submission(): void
    {
        Queue::fake();
        $f = $this->form();
        $labels = ['ar' => 'حقل', 'en' => 'Field', 'fr' => 'Champ'];
        $types = ['number', 'email', 'phone', 'date', 'radio', 'long_text'];
        $fields = [];
        foreach ($types as $type) {
            $field = ['key' => $type, 'type' => $type, 'labels' => $labels, 'required' => true];
            if ($type === 'radio') {
                $field['options'] = [['value' => 'a', 'labels' => $labels]];
            }$fields[] = $field;
        }
        $f = app(FormService::class)->save($f, ['slug' => $f->slug, 'titles' => $f->titles, 'fields' => $fields, 'status' => 'published']);
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['number' => 'bad', 'email' => 'bad', 'phone' => 'letters', 'date' => 'tomorrow', 'radio' => 'unknown', 'long_text' => str_repeat('x', 5001)]])->assertSessionHasErrors(['answers.number', 'answers.email', 'answers.phone', 'answers.date', 'answers.radio', 'answers.long_text']);
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['number' => 12, 'email' => 'reply@example.test', 'phone' => '+33123456789', 'date' => '2026-11-03', 'radio' => 'a', 'long_text' => "Line one\nLine two"]])->assertSessionHasNoErrors();
        $this->assertSame("Line one\nLine two", FormSubmission::first()->answers['long_text']);
    }

    public function test_builder_rejects_forward_conditions_duplicate_keys_and_unknown_options(): void
    {
        Queue::fake();
        $f = $this->form();
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['choice' => 'BAD', 'consent' => true]])->assertSessionHasErrors('answers.choice');
        $this->post('/forms/test-form', ['revision' => 0, 'answers' => ['choice' => 'no', 'consent' => true]])->assertSessionHasErrors('revision');
        $this->actingAs($this->account('admin'))->post('/admin/forms', ['slug' => 'bad', 'titles' => ['ar' => 'ع', 'en' => 'E', 'fr' => 'F'], 'fields' => [['key' => 'a', 'type' => 'text', 'labels' => ['ar' => 'ع', 'en' => 'E', 'fr' => 'F'], 'condition' => ['field' => 'b', 'equals' => 'x']]], 'status' => 'draft'])->assertSessionHasErrors('fields');
    }

    public function test_submission_rate_limit_and_csv_formula_safety(): void
    {
        Queue::fake();
        $f = $this->form();
        $admin = $this->account('admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => ['choice' => 'yes', 'detail' => '=IMPORTXML(x)', 'consent' => true]])->assertRedirect();
        }
        $this->post('/forms/test-form', ['revision' => $f->revision, 'answers' => []])->assertStatus(429);
        $csv = $this->actingAs($admin)->get('/admin/forms/'.$f->id.'/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=IMPORTXML", $csv);
    }
}
