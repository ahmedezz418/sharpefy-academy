<?php

namespace Tests\Feature;

use App\Geocoding\Geocoder;
use App\Models\Category;
use App\Models\InstructorProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TeachingCase;

class InstructorProfileTest extends TeachingCase
{
    protected function profileData(): array
    {
        return ['slug' => 'teacher-test', 'display_name' => 'Public teacher', 'headline' => ['ar' => 'معلم', 'en' => 'Teacher', 'fr' => 'Enseignant'],
            'bio' => ['ar' => 'نبذة', 'en' => 'Bio', 'fr' => 'Présentation'], 'languages' => ['ar', 'en'], 'specialties' => [Category::first()->id],
            'city' => 'cairo', 'country' => 'EG', 'public_consent' => true];
    }

    public function test_profile_requires_consent_and_moderation_and_edits_reset_approval(): void
    {
        Http::preventStrayRequests();
        $this->actingAs($this->teacher)->getJson('/account/teacher-profile')->assertOk()->assertJsonPath('incomplete', true);
        $id = $this->putJson('/account/teacher-profile', $this->profileData())->assertOk()->assertJsonPath('incomplete', false)->json('profile.id');
        $p = InstructorProfile::findOrFail($id);
        $this->assertFalse(InstructorProfile::publiclyVisible()->exists());
        $this->assertSame(30.04, $p->lat);
        $admin = $this->account('admin');
        $this->actingAs($admin)->postJson('/admin/instructor-profiles/'.$id.'/moderate', ['action' => 'approve'])->assertOk();
        $this->assertTrue(InstructorProfile::publiclyVisible()->exists());
        $this->actingAs($this->teacher)->putJson('/account/teacher-profile', ['bio' => ['ar' => 'تعديل']])->assertOk();
        $this->assertFalse(InstructorProfile::publiclyVisible()->exists());
        $this->putJson('/account/teacher-profile', ['public_consent' => false])->assertOk();
        $this->actingAs($admin)->postJson('/admin/instructor-profiles/'.$id.'/moderate', ['action' => 'approve'])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_other_teachers_students_children_and_impersonators_cannot_moderate_or_set_exact_coordinates(): void
    {
        $this->actingAs($this->teacher)->putJson('/account/teacher-profile', $this->profileData())->assertOk();
        $p = InstructorProfile::first();
        $this->actingAs($this->account('teacher'))->postJson('/admin/instructor-profiles/'.$p->id.'/moderate', ['action' => 'approve'])->assertForbidden();
        $this->putJson('/account/teacher-profile', ['user_id' => $p->user_id, 'lat' => 30.123456, 'approved_at' => now()])->assertUnprocessable();
        $this->actingAs($this->student)->putJson('/account/teacher-profile', $this->profileData())->assertForbidden();
        $this->actingAs($this->teacher)->withSession(['impersonator_id' => 123])->putJson('/account/teacher-profile', $this->profileData())->assertForbidden();
    }

    public function test_city_picker_is_bounded_multilingual_and_rejects_unknown_city_or_country_mismatch(): void
    {
        $this->actingAs($this->teacher)->getJson('/account/teacher-profile/cities?q=Cairo')->assertOk()->assertJsonPath('cities.0.id', 'cairo');
        $this->getJson('/account/teacher-profile/cities?q=القاهرة')->assertJsonPath('cities.0.names.fr', 'Le Caire');
        $this->putJson('/account/teacher-profile', $this->profileData() + ['address' => 'exact address'])->assertUnprocessable();
        $data = $this->profileData(); $data['country'] = 'US';
        $this->putJson('/account/teacher-profile', $data)->assertUnprocessable();
        $this->assertNotEmpty(app(Geocoder::class)->search('Paris'));
    }

    public function test_photo_original_is_private_and_public_derivative_requires_current_approval(): void
    {
        $this->actingAs($this->teacher)->putJson('/account/teacher-profile', $this->profileData())->assertOk();
        $file = UploadedFile::fake()->image('photo.png', 20, 20);
        $this->post('/account/teacher-profile/photo', ['photo' => $file])->assertOk()->assertJsonMissingPath('profile.photo_path');
        $p = InstructorProfile::first();
        $this->get('/en/instructor-photos/'.$p->id)->assertNotFound();
        $this->actingAs($this->account('admin'))->postJson('/admin/instructor-profiles/'.$p->id.'/moderate', ['action' => 'approve'])->assertOk();
        $this->get('/en/instructor-photos/'.$p->id)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->postJson('/admin/instructor-profiles/'.$p->id.'/moderate', ['action' => 'hide'])->assertOk();
        $this->get('/en/instructor-photos/'.$p->id)->assertNotFound();
    }
}
