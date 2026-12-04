<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Notification,URL};
use Tests\TestCase;
class SharpefyParentConsentTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {parent::setUp();$this->seed(\Database\Seeders\RoleSeeder::class);Notification::fake();\Illuminate\Support\Facades\Mail::fake();config(['academy.juniors_ready'=>true,'academy.mail_ready'=>true,'mail.default'=>'smtp']);}
    private function parentAccount(): User {$u=User::factory()->create();$u->forceFill(['status'=>'approved'])->save();$u->assignRole('guardian');return $u;}
    private function data(): array {return ['name'=>'Junior','username'=>'junior.test','age_group'=>'15-17','password'=>'a-secure-test-pass','policy_version'=>config('privacy.policy_version'),'accept_consent'=>1];}
    public function test_junior_remains_pending_until_the_parent_confirms_the_signed_email(): void {
        $parent=$this->parentAccount();$this->actingAs($parent)->post('/guardian/children',$this->data())->assertRedirect()->assertSessionHasNoErrors();$child=User::where('username','junior.test')->firstOrFail();$this->assertSame('pending',$child->status);
        Notification::assertSentTo($parent,\App\Notifications\ParentConsentInvitation::class);
        $url=URL::temporarySignedRoute('academy.parent-consent',now()->addHour(),['child'=>$child->id,'version'=>config('privacy.policy_version')]);
        $this->actingAs($this->parentAccount())->get($url)->assertForbidden();$this->actingAs($parent)->get($url)->assertRedirect('/guardian/children');$this->assertSame('approved',$child->fresh()->status);
        $this->assertDatabaseHas('consent_records',['user_id'=>$parent->id,'subject_id'=>$child->id,'accepted'=>true]);
    }
    public function test_readiness_and_age_guards_block_unsupported_junior_enrollment(): void {
        $this->actingAs($this->parentAccount());$this->post('/guardian/children',array_merge($this->data(),['age_group'=>'8-10']))->assertSessionHasErrors('age_group');
        config(['academy.juniors_ready'=>false]);$this->post('/guardian/children',$this->data())->assertSessionHasErrors('name');$this->assertSame(0,User::whereNotNull('guardian_id')->count());
    }
}
