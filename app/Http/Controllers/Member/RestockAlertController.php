<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestockAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestockAlertController extends Controller
{
    public function index(): View
    {
        $alerts = RestockAlert::with('product')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('member.restock-alerts', ['alerts' => $alerts]);
    }

    public function toggle(Product $product): RedirectResponse|JsonResponse
    {
        $user = auth()->user();

        $existing = RestockAlert::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            RestockAlert::create([
                'user_id'   => $user->id,
                'product_id' => $product->id,
            ]);
            $saved = true;
        }

        if (request()->wantsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back();
    }
}
