<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** One review per person and product; sending another replaces it and needs approval again. */
    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $product = Relation::getMorphedModel($type)::published()->findOrFail($id);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $review = $product->reviews()->firstOrNew(['user_id' => $request->user()->id]);
        $review->fill($data)->forceFill(['approved_at' => null])->save();

        return redirect()->to($product->url().'#reviews')->with('review_sent', true);
    }
}
