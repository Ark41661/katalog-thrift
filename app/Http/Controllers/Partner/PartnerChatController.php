<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ProductOffer;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerChatController extends Controller
{
    private function partner()
    {
        return auth('partner')->user()->partner;
    }

    public function index(): View
    {
        $partner = $this->partner();

        $conversations = Conversation::with(['user', 'lastMessage'])
            ->where('partner_id', $partner->id)
            ->latest('last_message_at')
            ->get();

        return view('partner.chat.index', [
            'conversations' => $conversations,
            'partner'       => $partner,
        ]);
    }

    public function show(Conversation $conversation): View
    {
        abort_if($conversation->partner_id !== $this->partner()->id, 403);

        $messages = $conversation->messages()->oldest()->get();

        $conversation->messages()
            ->where('sender_type', 'member')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $offers = ProductOffer::with('product')
            ->where('conversation_id', $conversation->id)
            ->latest()
            ->get();

        return view('partner.chat.show', [
            'conversation' => $conversation,
            'messages'     => $messages,
            'offers'       => $offers,
        ]);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_if($conversation->partner_id !== $this->partner()->id, 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $partnerUser = $this->partner()->user;

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $partnerUser->id,
            'sender_type'     => 'partner',
            'message'         => $data['message'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()->route('partner.chat.show', $conversation);
    }

    public function acceptOffer(ProductOffer $offer): RedirectResponse
    {
        abort_if($offer->partner_id !== $this->partner()->id, 403);

        if ($offer->status !== 'pending') {
            return back()->with('error', 'Penawaran ini sudah diproses.');
        }

        // Reject any previous accepted offer for same buyer & product so only the latest deal stands
        ProductOffer::where('buyer_id', $offer->buyer_id)
            ->where('product_id', $offer->product_id)
            ->where('status', 'accepted')
            ->update(['status' => 'rejected']);

        $offer->update([
            'status'       => 'accepted',
            'responded_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $offer->conversation_id,
            'sender_id'       => $this->partner()->user->id,
            'sender_type'     => 'partner',
            'message'         => "✅ Nego DITERIMA! Harga deal Rp " . number_format($offer->offered_price, 0, ',', '.') .
                " untuk {$offer->product->name}. Silakan klik 'Checkout Harga Deal' ya!",
        ]);
        $offer->conversation?->update(['last_message_at' => now()]);

        $offer->buyer?->notify(new GenericNotification(
            "Penawaran negomu untuk {$offer->product->name} (Rp " . number_format($offer->offered_price, 0, ',', '.') . ") DITERIMA!",
            '✅',
            route('member.chat.show', $offer->conversation_id)
        ));

        return back()->with('success', 'Penawaran nego diterima! Pembeli bisa langsung checkout dengan harga deal.');
    }

    public function rejectOffer(ProductOffer $offer): RedirectResponse
    {
        abort_if($offer->partner_id !== $this->partner()->id, 403);

        if ($offer->status !== 'pending') {
            return back()->with('error', 'Penawaran ini sudah diproses.');
        }

        $offer->update([
            'status'       => 'rejected',
            'responded_at' => now(),
        ]);

        Message::create([
            'conversation_id' => $offer->conversation_id,
            'sender_id'       => $this->partner()->user->id,
            'sender_type'     => 'partner',
            'message'         => "❌ Maaf, penawaran Rp " . number_format($offer->offered_price, 0, ',', '.') .
                " untuk {$offer->product->name} belum bisa kami terima.",
        ]);
        $offer->conversation?->update(['last_message_at' => now()]);

        return back()->with('success', 'Penawaran nego ditolak.');
    }
}
