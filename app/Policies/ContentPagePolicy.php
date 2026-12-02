<?php
namespace App\Policies;
use App\Models\User;
class ContentPagePolicy {
    public function update(User $u): bool { return $u->staffCan('pages.manage'); }
    public function publish(User $u): bool { return $this->update($u); }
}
