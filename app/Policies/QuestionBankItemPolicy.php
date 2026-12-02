<?php
namespace App\Policies;
use App\Models\{QuestionBankItem,User};
class QuestionBankItemPolicy
{
    public function view(User $user,QuestionBankItem $item): bool { return app(\App\Services\LearningAccess::class)->cohort($user,$item->cohort); }
    public function update(User $user,QuestionBankItem $item): bool { return $this->view($user,$item); }
    public function delete(User $user,QuestionBankItem $item): bool { return $this->view($user,$item); }
}
