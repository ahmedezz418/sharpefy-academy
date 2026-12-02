<?php

namespace App\Assistant;

use App\Models\User;

class Redactor
{
    public function text(string $text, User $actor): string
    {
        // Never load another family, account directory, teacher material or any business record into a prompt.
        $identifiers = [$actor->name, $actor->email, $actor->username, $actor->phone];
        if ($actor->hasRole('guardian')) {
            foreach ($actor->children()->get(['name', 'username', 'email', 'phone']) as $child) {
                $identifiers = array_merge($identifiers, [$child->name, $child->username, $child->email, $child->phone]);
            }
        }
        foreach (array_filter($identifiers, fn ($s) => is_string($s) && mb_strlen($s) >= 2) as $identifier) {
            $text = str_ireplace($identifier, '[redacted]', $text);
        }
        $text = preg_replace('/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}.\-]+\.[\p{L}]{2,}/u', '[redacted]', $text);
        $text = preg_replace('~https?://\S+|(?:\+?\d[\d\s().-]{5,}\d)|\b(?:sk-|Bearer\s+)[\w-]+~iu', '[redacted]', $text);

        return trim(strip_tags($text));
    }
}
