<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Support\Postcodes;
use Illuminate\View\View;

class DetailerController
{
    public function show(DetailerBusiness $business): View
    {
        abort_unless($business->isBookable(), 404);

        $business->load([
            'services' => fn ($q) => $q->where('is_active', true)->has('prices')->with(['category', 'prices', 'addOns' => fn ($q) => $q->where('add_ons.is_active', true)])->orderBy('name'),
        ]);

        $location = session('search.location');

        return view('detailers.show', [
            'business' => $business,
            'distance' => $location ? Postcodes::milesBetween($business->latitude, $business->longitude, $location['latitude'], $location['longitude']) : null,
        ]);
    }
}
