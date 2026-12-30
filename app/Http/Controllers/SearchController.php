<?php

namespace App\Http\Controllers;

use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Search\FindDetailers;
use App\Support\Postcodes;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SearchController
{
    public function __invoke(Request $request, FindDetailers $find): View
    {
        $categories = ServiceCategory::active()->orderBy('sort')->get();
        $category = $categories->firstWhere('slug', $request->query('service'));
        $postcode = trim((string) $request->query('postcode'));
        $view = ['categories' => $categories, 'category' => $category, 'postcode' => $postcode, 'results' => null, 'problem' => null, 'outsideLaunch' => false];

        if ($postcode === '') {
            return view('search.index', $view);
        }

        if (! Postcodes::isValid($postcode)) {
            return view('search.index', [...$view, 'problem' => 'Enter a UK postcode, like SW1A 1AA.']);
        }

        $postcode = Postcodes::normalise($postcode);

        if (! Postcodes::inLaunchArea($postcode)) {
            return view('search.index', [...$view, 'postcode' => $postcode, 'outsideLaunch' => true]);
        }

        try {
            $location = Postcodes::locate($postcode);
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Postcode lookup failed', ['error' => $e->getMessage()]);

            return view('search.index', [...$view, 'postcode' => $postcode, 'problem' => "Search isn't working just now. Try again in a minute."]);
        }

        if ($location === null) {
            return view('search.index', [...$view, 'postcode' => $postcode, 'problem' => "We couldn't find {$postcode}. Check it and try again."]);
        }

        session(['search.postcode' => $postcode, 'search.location' => $location]);

        return view('search.index', [
            ...$view,
            'postcode' => $postcode,
            'results' => $find($location['latitude'], $location['longitude'], $category?->id),
        ]);
    }
}
