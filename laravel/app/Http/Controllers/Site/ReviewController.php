<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Review;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    /** One review per person and product; sending another replaces it and needs approval again. */
    public function store(StoreReviewRequest $request, string $type, int $id): RedirectResponse
    {
        $product = Relation::getMorphedModel($type)::published()->findOrFail($id);

        $review = $product->reviews()->firstOrNew(['user_id' => $request->user()->id]);
        $review->fill($request->validated())->forceFill(['approved_at' => null])->save();

        return redirect()->to($product->url().'#reviews')->with('review_sent', true);
    }
}
