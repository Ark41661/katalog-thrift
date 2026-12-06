<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Partner;
use App\Models\Product;
use App\Models\ProductOffer;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(): View
    {
        $conversations = Conversation::with(['partner', 'lastMessage'])
            ->where('user_id', auth()->id())
            ->latest('last_message_at')
            ->get();

        return view('member.chat.index', ['conversations' => $conversations]);
    }

    public function show(Conversation $conversation): View
    {
        abort_if($conversation->user_id !== auth()->id(), 403);

        $messages = $conversation->messages()->oldest()->get();

        $conversation->messages()
            ->where('sender_type', 'partner')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $offers = ProductOffer::with('product')
            ->where('conversation_id', $conversation->id)
            ->latest()
            ->get();

        $partnerProducts = Product::where('partner_id', $conversation->partner_id)
            ->where('is_active', true)
            ->where('is_sold', false)
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'size']);

        return view('member.chat.show', [
            'conversation'    => $conversation,
            'messages'        => $messages,
            'offers'          => $offers,
            'partnerProducts' => $partnerProducts,
        ]);
    }

    public function start(Partner $partner, Request $request): RedirectResponse
    {
        $user = auth()->user();

        $conversation = Conversation::firstOrCreate(
            ['user_id' => $user->id, 'partner_id' => $partner->id],
            ['last_message_at' => now()]
        );

        if ($slug = $request->query('product')) {
            $product = Product::where('slug', $slug)->first();
            if ($product) {
                $msg = "Halo kak, saya tertarik dengan produk: {$product->name}" . ($product->size ? " (size {$product->size})" : '') . ". Apakah masih tersedia?";
                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id'       => $user->id,
                    'sender_type'     => 'member',
                    'message'         => $msg,
                ]);
                $conversation->update(['last_message_at' => now()]);
            }
        }

        return redirect()->route('member.chat.show', $conversation);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_if($conversation->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => auth()->id(),
            'sender_type'     => 'member',
            'message'         => $data['message'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()->route('member.chat.show', $conversation);
    }

    /**
     * Buyer submits a Make-an-Offer (Nego Harga) inside a partner chat.
     */
    public function makeOffer(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_if($conversation->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'product_id'    => ['required', 'integer', 'exists:products,id'],
            'offered_price' => ['required', 'integer', 'min:1000'],
        ]);

        $product = Product::where('id', $data['product_id'])
            ->where('partner_id', $conversation->partner_id)
            ->where('is_active', true)
            ->where('is_sold', false)
            ->first();

        if (!$product) {
            return back()->with('error', 'Produk tidak tersedia untuk dinego.');
        }

        if ((int) $data['offered_price'] >= (int) $product->price) {
            return back()->with('error', 'Harga tawaran harus lebih rendah dari harga asli produk.');
        }

        ProductOffer::create([
            'conversation_id' => $conversation->id,
            'product_id'      => $product->id,
            'buyer_id'        => auth()->id(),
            'partner_id'      => $conversation->partner_id,
            'original_price'  => (int) $product->price,
            'offered_price'   => (int) $data['offered_price'],
            'status'          => 'pending',
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => auth()->id(),
            'sender_type'     => 'member',
            'message'         => "💰 Penawaran Nego: Rp " . number_format((int) $data['offered_price'], 0, ',', '.') .
                " untuk {$product->name} (harga awal Rp " . number_format((int) $product->price, 0, ',', '.') . ").",
        ]);
        $conversation->update(['last_message_at' => now()]);

        $conversation->partner?->user?->notify(new GenericNotification(
            "Penawaran nego Rp " . number_format((int) $data['offered_price'], 0, ',', '.') . " untuk {$product->name}.",
            '💰',
            route('partner.chat.show', $conversation)
        ));

        return back()->with('success', 'Penawaran harga berhasil dikirim ke penjual!');
    }

    /**
     * Buyer adds an accepted Make-an-Offer deal directly into cart and jumps to checkout.
     */
    public function checkoutOffer(ProductOffer $offer): RedirectResponse
    {
        abort_if($offer->buyer_id !== auth()->id(), 403);

        if ($offer->status !== 'accepted') {
            return back()->with('error', 'Penawaran ini belum disetujui atau sudah digunakan.');
        }

        $product = $offer->product;
        if (!$product || !$product->is_active || $product->is_sold || $product->stock < 1) {
            return back()->with('error', 'Produk sudah terjual atau tidak tersedia.');
        }

        Cart::firstOrCreate(
            [
                'user_id'    => auth()->id(),
                'product_id' => $product->id,
                'variant_id' => null,
            ],
            ['quantity' => 1]
        );

        return redirect()->route('checkout.index')
            ->with('success', 'Harga nego Rp ' . number_format($offer->offered_price, 0, ',', '.') . ' otomatis diterapkan di checkout!');
    }
}
