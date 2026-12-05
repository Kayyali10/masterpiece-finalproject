<?php

namespace App\Services\AI;

use Illuminate\Support\Str;

class ChatbotService
{
    public function __construct(
        private GeminiChatService $geminiChatService,
        private ChatbotKnowledgeService $knowledgeService
    ) {}

    public function chat(string $message, array $history = []): array
    {
        $message = Str::squish($message);

        if ($this->isEmergency($message)) {
            return $this->emergencyResponse();
        }

        if (!config('chatbot.enabled')) {
            return $this->response(
                status: 'unavailable',
                answer: config('chatbot.messages.unavailable')
            );
        }

        $history = $this->prepareHistory($history);

        $knowledge = $this->knowledgeService->retrieve(
            $message,
            $history
        );

        $result = $this->geminiChatService->chat(
            $message,
            $history,
            $knowledge
        );

        if ($result['status'] === 'emergency') {
            return $this->emergencyResponse();
        }

        if (
            $result['status'] === 'out_of_scope' ||
            $result['topic'] === 'other'
        ) {
            return $this->response(
                status: 'out_of_scope',
                answer: config('chatbot.messages.out_of_scope')
            );
        }

        return $this->response(
            status: $result['status'],
            answer: $result['answer'],
            topic: $result['topic'],
            suggestions: $result['suggestions'],
            links: $this->buildLinks(
                $result['topic'],
                $knowledge
            )
        );
    }

    private function prepareHistory(array $history): array
    {
        return collect($history)
            ->filter(fn ($item) =>
                is_array($item) &&
                in_array($item['role'] ?? null, ['user', 'assistant'], true) &&
                is_string($item['content'] ?? null)
            )
            ->map(fn ($item) => [
                'role' => $item['role'],
                'content' => Str::limit(
                    trim($item['content']),
                    $item['role'] === 'user'
                        ? config('chatbot.limits.message_length', 1000)
                        : 2000,
                    ''
                )
            ])
            ->filter(fn ($item) => $item['content'] !== '')
            ->take(-config('chatbot.limits.history', 6))
            ->values()
            ->all();
    }

    private function isEmergency(string $message): bool
    {
        $message = Str::lower($message);

        $message = str_replace(
            ['أ', 'إ', 'آ', 'ى', 'ـ'],
            ['ا', 'ا', 'ا', 'ي', ''],
            $message
        );

        $message = preg_replace('/\p{M}+/u', '', $message);
        $message = Str::squish($message);

        $phrases = [
            'لدغتني افعى',
            'لدغني ثعبان',
            'عضتني افعى',
            'تعرضت للدغة افعى',
            'تعرضت للدغ افعى',
            'لدغتني حية',
            'قرصتني افعى',
            'افعى لدغتني',
            'ثعبان لدغني',
            'bitten by a snake',
            'snake bit me',
            'a snake bit me'
        ];

        return Str::contains($message, $phrases);
    }

    private function emergencyResponse(): array
    {
        return $this->response(
            status: 'emergency',
            answer: config('chatbot.messages.emergency'),
            topic: 'first_aid'
        );
    }

    private function buildLinks(
        string $topic,
        array $knowledge
    ): array {
        $links = [];

        if (in_array($topic, [
            'wildlife',
            'encyclopedia',
            'safety'
        ], true)) {
            foreach ($knowledge['species'] ?? [] as $species) {
                $links[] = [
                    'title' => $species['name'],
                    'url' => $species['url'],
                    'type' => 'species'
                ];
            }
        }

        $route = match ($topic) {
            'wildlife', 'encyclopedia' =>
                'user.encyclopedia.index',

            'identification' =>
                'user.identification.index',

            'safety' =>
                'user.home',

            'general_support' =>
                'user.home',

            default => null
        };

        if ($route) {
            $title = match ($topic) {
                'wildlife', 'encyclopedia' => 'الموسوعة العلمية',
                'identification' => 'التعرف الذكي على الكائنات',
                'safety' => 'دليل السلامة',
                'general_support' => 'تواصل معنا'
            };

            $url = route($route);

            $url .= match ($topic) {
                'safety' => '#safety',
                'general_support' => '#contact',
                default => ''
            };

            $links[] = [
                'title' => $title,
                'url' => $url,
                'type' => 'page'
            ];
        }

        return collect($links)
            ->unique('url')
            ->take(4)
            ->values()
            ->all();
    }

    private function response(
        string $status,
        string $answer,
        string $topic = 'other',
        array $suggestions = [],
        array $links = []
    ): array {
        return [
            'assistant' => config('chatbot.name'),
            'status' => $status,
            'answer' => $answer,
            'topic' => $topic,
            'suggestions' => $suggestions,
            'links' => $links
        ];
    }
}
