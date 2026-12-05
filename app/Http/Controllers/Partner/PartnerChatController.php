<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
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

        return view('partner.chat.show', [
            'conversation' => $conversation,
            'messages'     => $messages,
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
}
