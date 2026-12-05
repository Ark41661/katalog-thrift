<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewHelpfulness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewHelpfulnessController extends Controller
{
    public function toggle(Review $review, Request $request): JsonResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'vote' => ['required', 'boolean'],
        ]);

        $existing = ReviewHelpfulness::where('user_id', $user->id)
            ->where('review_id', $review->id)
            ->first();

        if ($existing) {
            if ($existing->vote === $data['vote']) {
                $existing->delete();
                $vote = null;
            } else {
                $existing->update(['vote' => $data['vote']]);
                $vote = $data['vote'];
            }
        } else {
            ReviewHelpfulness::create([
                'user_id'  => $user->id,
                'review_id' => $review->id,
                'vote'     => $data['vote'],
            ]);
            $vote = $data['vote'];
        }

        return response()->json([
            'vote'         => $vote,
            'helpful'      => $review->fresh()->helpfulCount(),
            'unhelpful'    => $review->fresh()->unhelpfulCount(),
        ]);
    }
}
