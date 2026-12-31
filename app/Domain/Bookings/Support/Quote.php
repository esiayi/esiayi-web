<?php

namespace App\Domain\Bookings\Support;

use App\Domain\Bookings\Enums\BookingItemKind;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\Service;

/** The price and length of a job, worked out on the server from the detailer's current prices. */
final class Quote
{
    /** @param list<array{kind: BookingItemKind, name: string, price_pence: int, duration_min: int, add_on_id: ?int}> $items */
    private function __construct(public readonly array $items) {}

    /** @param list<int|string> $addOnIds */
    public static function make(Service $service, SizeClass $size, array $addOnIds = []): self
    {
        $price = $service->prices()->where('size_class', $size)->first();

        if ($price === null) {
            throw new BookingNotAllowed("{$service->name} isn't offered for {$size->label()} cars.");
        }

        $items = [[
            'kind' => BookingItemKind::Service,
            'name' => $service->name,
            'price_pence' => $price->price_pence,
            'duration_min' => $price->duration_min,
            'add_on_id' => null,
        ]];

        $addOnIds = array_values(array_unique(array_map('intval', $addOnIds)));

        if ($addOnIds !== []) {
            // Levels share the add-ons of their base service.
            $addOns = ($service->parent_service_id ? $service->parent : $service)->addOns()->where('add_ons.is_active', true)->whereIn('add_ons.id', $addOnIds)->orderBy('add_ons.id')->get();

            if ($addOns->count() !== count($addOnIds)) {
                throw new BookingNotAllowed('One of those extras is no longer available.');
            }

            foreach ($addOns as $addOn) {
                $items[] = [
                    'kind' => BookingItemKind::AddOn,
                    'name' => $addOn->name,
                    'price_pence' => $addOn->price_pence,
                    'duration_min' => $addOn->duration_min,
                    'add_on_id' => $addOn->id,
                ];
            }
        }

        return new self($items);
    }

    public function totalPence(): int
    {
        return array_sum(array_column($this->items, 'price_pence'));
    }

    public function durationMin(): int
    {
        return array_sum(array_column($this->items, 'duration_min'));
    }
}
