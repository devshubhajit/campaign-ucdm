<?php

namespace App\Support;

use App\Models\PublicGrievance;
use App\Models\User;

class TicketNumber
{
    public static function generate(): string
    {
        do {
            $number = 'TKT-'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (PublicGrievance::query()->where('ticket_number', $number)->exists());

        return $number;
    }

    /**
     * Pick an active Additional Account user for the department (fewest open tickets).
     */
    public static function resolveAssignee(int $departmentId): ?int
    {
        $candidates = User::query()
            ->where('department_id', $departmentId)
            ->where('role', User::ROLE_ADDITIONAL_ACCOUNT)
            ->where('status', 'active')
            ->orderBy('id')
            ->get(['id']);

        if ($candidates->isEmpty()) {
            return null;
        }

        $openStatuses = [
            PublicGrievance::STATUS_OPEN,
            PublicGrievance::STATUS_IN_PROGRESS,
        ];

        return $candidates
            ->map(fn (User $user) => [
                'id' => $user->id,
                'load' => PublicGrievance::query()
                    ->where('assigned_to', $user->id)
                    ->whereIn('status', $openStatuses)
                    ->count(),
            ])
            ->sortBy('load')
            ->first()['id'] ?? $candidates->first()->id;
    }
}
