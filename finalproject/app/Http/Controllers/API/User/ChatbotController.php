<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatbotRequest;
use App\Services\AI\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatbotController extends Controller
{
    public function __construct(
        private ChatbotService $chatbotService
    ) {
    }

    public function store(ChatbotRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $result = $this->chatbotService->chat(
                $data['message'],
                $data['history'] ?? []
            );

            if ($result['status'] === 'unavailable') {
                return response()->json([
                    'success' => false,
                    'message' => config('chatbot.messages.unavailable')
                ], 503);
            }

            return response()->json([
                'success' => true,
                'message' => 'تمت معالجة الرسالة بنجاح.',
                'data' => $result
            ], 200);

        } catch (Throwable $exception) {
            Log::error('Chatbot request failed', [
                'exception_type' => get_class($exception),
                'message' => $exception->getMessage(),
                'user_id' => $request->user()?->id,
                'file' => $exception->getFile(),
                'line' => $exception->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => config('chatbot.messages.error')
            ], 500);
        }
    }
}
