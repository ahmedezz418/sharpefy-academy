<?php
namespace App\Policies;
use App\Models\User;
class NotificationTemplatePolicy {
    public function update(User $u): bool { return $u->staffCan('templates.manage'); }
    public function publish(User $u): bool { return $this->update($u); }
}
