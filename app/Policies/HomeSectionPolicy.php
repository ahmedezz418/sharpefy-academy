<?php
namespace App\Policies;
use App\Models\User;
class HomeSectionPolicy {
    public function update(User $u): bool { return $u->staffCan('home.manage'); }
    public function publish(User $u): bool { return $this->update($u); }
}
