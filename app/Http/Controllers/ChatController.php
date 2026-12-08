<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function show(Request $request)
    {
        $customerId = $this->customerId($request);

        $conversation = DB::table('conversations')
            ->where('customer_id', $customerId)
            ->first();

        return view('chat.show', [
            'title' => 'Chat với TAMIE',
            'messages' => $conversation ? $this->messages($conversation->id) : collect(),
            'sendUrl' => route('chat.store'),
            'backUrl' => route('orders.index'),
            'backLabel' => 'Đơn hàng của tôi',
        ]);
    }

    public function store(Request $request)
    {
        $customerId = $this->customerId($request);
        $body = $this->validatedBody($request);

        DB::transaction(function () use ($customerId, $body) {
            $now = now();

            DB::table('conversations')->upsert(
                [[
                    'customer_id' => $customerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['customer_id'],
                ['updated_at']
            );

            $conversationId = DB::table('conversations')
                ->where('customer_id', $customerId)
                ->value('id');

            $this->saveMessage($conversationId, $customerId, $body);
        }, 3);

        return redirect()->route('chat.show');
    }

    public function adminIndex()
    {
        $conversations = DB::table('conversations')
            ->join('users', 'users.id', '=', 'conversations.customer_id')
            ->select(
                'conversations.id',
                'conversations.updated_at',
                'users.name as customer_name'
            )
            ->orderByDesc('conversations.updated_at')
            ->paginate(15);

        return view('admin.chat.index', ['conversations' => $conversations]);
    }

    public function adminShow(int $conversation)
    {
        $thread = DB::table('conversations')
            ->join('users', 'users.id', '=', 'conversations.customer_id')
            ->where('conversations.id', $conversation)
            ->select('conversations.id', 'users.name as customer_name')
            ->first();

        abort_if($thread === null, 404);

        return view('chat.show', [
            'title' => 'Tin nhắn với ' . $thread->customer_name,
            'messages' => $this->messages($thread->id),
            'sendUrl' => route('admin.chat.store', ['conversation' => $thread->id]),
            'backUrl' => route('admin.chat.index'),
            'backLabel' => 'Danh sách cuộc trò chuyện',
        ]);
    }

    public function adminStore(Request $request, int $conversation)
    {
        $body = $this->validatedBody($request);

        $thread = DB::table('conversations')->where('id', $conversation);

        abort_unless($thread->exists(), 404);

        DB::transaction(function () use ($thread, $conversation, $request, $body) {
            $thread->update(['updated_at' => now()]);
            $this->saveMessage($conversation, $request->user()->id, $body);
        }, 3);

        return redirect()->route('admin.chat.show', ['conversation' => $conversation]);
    }

    private function customerId(Request $request): int
    {
        $user = $request->user();

        abort_unless($user->role === 'customer', 403);

        return $user->id;
    }

    private function validatedBody(Request $request): string
    {
        $data = $request->validate([
            'body' => ['required', 'string'],
        ], [
            'body.required' => 'Hãy nhập nội dung tin nhắn.',
        ]);

        return $data['body'];
    }

    private function messages(int $conversationId)
    {
        return DB::table('messages')
            ->join('users', 'users.id', '=', 'messages.sender_id')
            ->where('messages.conversation_id', $conversationId)
            ->select(
                'messages.sender_id',
                'messages.body',
                'messages.created_at',
                'users.name as sender_name',
                'users.role as sender_role'
            )
            ->orderBy('messages.id')
            ->get();
    }

    private function saveMessage(int $conversationId, int $senderId, string $body): void
    {
        DB::table('messages')->insert([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}