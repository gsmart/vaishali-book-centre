<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\TrendingProducts;
use Illuminate\View\View;

/** Home page. */
class PageController extends Controller
{
    public function home(TrendingProducts $trending): View
    {
        return view('site.home', ['trending' => $trending->forHome()]);
    }
}
