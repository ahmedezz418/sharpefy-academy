<?php

namespace App\Services;

use App\Enums\{Role, UserStatus, ProgramState};
use App\Models\User;
use Illuminate\Validation\Rule;

final class WorkspaceFilters
{
    public static function authorize(User $user, string $scope): void
    {
        abort_unless(in_array($scope, ['users', 'courses'], true), 422);
        abort_unless($user->isApproved() && $user->staffCan($scope === 'users' ? 'users.manage' : 'courses.manage'), 403);
    }
    public static function normalize(array $filters, string $scope): array
    {
        if ($scope === 'courses') {
            foreach (['category', 'department'] as $key) if (isset($filters[$key])) $filters[$key] = (int) $filters[$key];
            if (isset($filters['membership'])) $filters['membership'] = (string) $filters['membership'];
        }
        return $filters;
    }
    public static function rules(string $scope): array
    {
        $common = ['q' => ['nullable', 'string', 'max:100']];
        return $scope === 'users' ? $common + [
            'role' => ['nullable', Rule::in(Role::values())],
            'status' => ['nullable', Rule::in(array_column(UserStatus::cases(), 'value'))],
        ] : $common + [
            'department' => ['nullable', 'integer', 'exists:departments,id'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'state' => ['nullable', Rule::in(ProgramState::values())],
            'membership' => ['nullable', Rule::in(['1', '2', '3', 'none'])],
            'readiness' => ['nullable', Rule::in(['ready', 'needs_work'])],
        ];
    }
}
