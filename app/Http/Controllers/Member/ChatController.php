<?php
namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Partner;
use App\Models\Product;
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

        return view('member.chat.show', [
            'conversation' => $conversation,
            'messages'     => $messages,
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
}
