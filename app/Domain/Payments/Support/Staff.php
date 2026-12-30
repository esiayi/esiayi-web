<?php

namespace App\Domain\Payments\Support;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

final class Staff
{
    /** @param list<string> $lines */
    public static function alert(string $subject, array $lines): void
    {
        Log::warning($subject, ['details' => $lines]);
        $staff = User::where('role', UserRole::Staff)->get();

        if ($staff->isNotEmpty()) {
            Notification::send($staff, new StaffAlert($subject, $lines));
        }
    }
}
