<?php

namespace App\Http\Controllers;

use App\Domain\Catalogue\Models\ServiceCategory;
use Illuminate\View\View;

class HomeController
{
    public function __invoke(): View
    {
        return view('home', [
            'categories' => ServiceCategory::active()->orderBy('sort')->get(),
        ]);
    }
}
