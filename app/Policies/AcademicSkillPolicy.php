<?php
namespace App\Policies;
use App\Models\{AcademicSkill,User};
class AcademicSkillPolicy
{
    public function update(User $user, AcademicSkill $skill): bool { return app(\App\Services\LearningAccess::class)->manages($user,$skill->program); }
}
