<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Models\KnowledgeBase;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    protected $chatService;

    public function __construct(ChatService $chatService)
    {
        $this->chatService = $chatService;
    }

    public function chat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:1000',
            'session_id' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $message = trim($request->input('message'));
        $sessionId = $request->input('session_id') ?? Str::uuid()->toString();

        // Get response from chat service
        $response = $this->chatService->getResponse($message, $sessionId);

        // Log the chat session
        ChatSession::create([
            'session_id' => $sessionId,
            'message' => $message,
            'response' => $response['answer'],
            'category' => $response['category'] ?? null,
            'timestamp' => now(),
        ]);

        return response()->json([
            'success' => true,
            'session_id' => $sessionId,
            'response' => $response['answer'],
            'category' => $response['category'] ?? null,
            'suggestions' => $response['suggestions'] ?? [],
        ]);
    }
}
