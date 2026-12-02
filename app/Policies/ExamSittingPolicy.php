<?php
namespace App\Policies;
use App\Models\{ExamSitting,User};
class ExamSittingPolicy
{
    public function view(User $user,ExamSitting $sitting): bool { return $user->isApproved() && $user->hasRole('student') && $user->id===$sitting->student_id; }
    public function update(User $user,ExamSitting $sitting): bool { return $this->view($user,$sitting) && !$sitting->exam_attempt_id; }
}
