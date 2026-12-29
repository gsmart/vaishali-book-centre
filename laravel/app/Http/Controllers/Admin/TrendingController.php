<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveTrendingRequest;
use App\Http\Requests\Admin\StoreTrendingRequest;
use App\Models\TrendingProduct;
use App\Services\TrendingProducts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trending Products on the home page. Guarded by the permission middleware (see routes/web.php). */
class TrendingController extends Controller
{
    public function __construct(private readonly TrendingProducts $trending) {}

    public function index(Request $request): View
    {
        $type = $request->enum('type', ProductType::class) ?? ProductType::Catalogue;

        return view('admin.trending.index', [
            'items' => TrendingProduct::ordered()->with('product')->get(),
            'visibleIds' => TrendingProduct::visible()->pluck('id'),
            'automatic' => $this->trending->automatic(),
            'isFull' => $this->trending->isFull(),
            'type' => $type,
            'products' => $type->published()
                ->whereDoesntHave('trending')
                ->search($request->query('q'))
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function store(StoreTrendingRequest $request): RedirectResponse
    {
        $product = $request->product();
        $this->trending->add($product);

        return back()->with('status', "\"{$product->displayName()}\" is now in Trending Products.");
    }

    public function update(MoveTrendingRequest $request, TrendingProduct $trending): RedirectResponse
    {
        $this->trending->move($trending, $request->step());

        return back()->with('status', 'Order saved.');
    }

    public function destroy(TrendingProduct $trending): RedirectResponse
    {
        $trending->delete();

        return back()->with('status', 'Removed from Trending Products.');
    }
}
