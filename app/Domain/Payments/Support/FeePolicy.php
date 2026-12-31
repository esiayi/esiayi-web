<?php

namespace App\Domain\Payments\Support;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Models\BusinessClient;
use App\Models\User;

/** Which commission applies: a new customer ESIAYI found, a repeat customer, or the detailer's own client. */
final class FeePolicy
{
    public const NEW_CLIENT = 'new';

    public const REPEAT = 'repeat';

    public const OWN_CLIENT = 'own';

    public static function kind(User $customer, DetailerBusiness $business, bool $viaOwnLink = false): string
    {
        $client = BusinessClient::where('detailer_business_id', $business->id)->where('user_id', $customer->id)->first();

        if ($client?->source === BusinessClient::OWN) {
            return self::OWN_CLIENT;
        }

        $bookedBefore = Booking::where('customer_id', $customer->id)
            ->where('detailer_business_id', $business->id)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut])
            ->where('confirmed_at', '>=', now()->subDays(config('payments.repeat_window_days')))
            ->exists();

        if ($bookedBefore) {
            return self::REPEAT;
        }

        // Someone who has never booked this detailer and arrived through the detailer's own link is their client.
        if ($viaOwnLink && $client === null && ! Booking::where('customer_id', $customer->id)->where('detailer_business_id', $business->id)->whereNotNull('confirmed_at')->exists()) {
            BusinessClient::firstOrCreate(['detailer_business_id' => $business->id, 'user_id' => $customer->id], ['source' => BusinessClient::OWN]);

            return self::OWN_CLIENT;
        }

        return self::NEW_CLIENT;
    }

    public static function percent(string $kind): float
    {
        return (float) match ($kind) {
            self::REPEAT => config('payments.repeat_fee_percent'),
            self::OWN_CLIENT => config('payments.own_client_fee_percent'),
            default => config('payments.fee_percent'),
        };
    }

    public static function label(?string $kind): string
    {
        return match ($kind) {
            self::REPEAT => 'repeat customer',
            self::OWN_CLIENT => 'your own client',
            self::NEW_CLIENT => 'new customer',
            default => '',
        };
    }
}
