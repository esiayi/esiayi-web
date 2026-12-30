<?php

namespace App\Domain\Accounts\Support;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Models\DetailerBusiness;

/** The checks a business has to pass before customers can book it. */
final class Readiness
{
    /** @param list<array{key: string, label: string, hint: string, done: bool}> $checks */
    private function __construct(public readonly array $checks) {}

    public static function for(DetailerBusiness $business): self
    {
        $business->loadMissing(['documents', 'services.prices', 'stations.openingHours']);

        $profileDone = $business->latitude !== null
            && (! $business->service_mode->coversMobile() || $business->coverage_miles !== null)
            && (! $business->service_mode->coversUnit() || filled($business->unit_address));

        $insured = $business->documents
            ->contains(fn ($d) => $d->type === DocumentType::PublicLiabilityInsurance && $d->isCurrent());

        $priced = $business->services
            ->contains(fn ($s) => $s->is_active && $s->prices->isNotEmpty());

        $scheduled = $business->stations
            ->contains(fn ($s) => $s->is_active && $s->openingHours->isNotEmpty());

        return new self([
            ['key' => 'profile', 'label' => 'Business profile', 'hint' => 'A postcode we can find, how far you travel for mobile jobs and your unit address if you have one.', 'done' => $profileDone],
            ['key' => 'insurance', 'label' => 'Public liability insurance', 'hint' => 'Upload a current certificate.', 'done' => $insured],
            ['key' => 'services', 'label' => 'At least one service with prices', 'hint' => 'Set a price and time for each car size you take.', 'done' => $priced],
            ['key' => 'hours', 'label' => 'A van or bay with working hours', 'hint' => 'Customers can only book times you work.', 'done' => $scheduled],
            ['key' => 'approved', 'label' => 'Approved by ESIAYI', 'hint' => 'We check your documents, usually within two working days.', 'done' => $business->status === BusinessStatus::Approved],
            ['key' => 'payouts', 'label' => 'Payouts connected', 'hint' => 'Connect your bank through Stripe on the Payouts page.', 'done' => $business->payouts_enabled],
        ]);
    }

    public function isComplete(): bool
    {
        return collect($this->checks)->every(fn ($c) => $c['done']);
    }

    public function done(string $key): bool
    {
        return collect($this->checks)->firstWhere('key', $key)['done'] ?? false;
    }
}
