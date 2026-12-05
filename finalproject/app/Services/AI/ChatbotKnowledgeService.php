<?php

namespace App\Services\AI;

use App\Models\Species;
use Illuminate\Support\Str;

class ChatbotKnowledgeService
{
    public function retrieve(string $message, array $history = []): array
    {
        return [
            'website' => $this->websiteKnowledge(),
            'species' => $this->findSpecies($message, $history)
        ];
    }

    private function findSpecies(string $message, array $history): array
    {
        $previousMessages = collect($history)
            ->where('role', 'user')
            ->pluck('content')
            ->implode(' ');

        $currentQuestion = $this->normalize($message);
        $previousContext = $this->normalize($previousMessages);

        $species = Species::query()
            ->select('id', 'name', 'scientific_name', 'slug')
            ->where('is_published', true)
            ->whereHas('category', fn ($query) =>
                $query->where('is_active', true)
            )
            ->get();

        $matchedIds = $species->map(function ($item) use (
            $currentQuestion,
            $previousContext
        ) {
            $names = [
                $this->normalize($item->name),
                $this->normalize($item->scientific_name)
            ];

            $score = 0;

            foreach ($names as $name) {
                if (mb_strlen($name) < 3) {
                    continue;
                }

                if ($this->containsName($currentQuestion, $name)) {
                    $score += 10;
                } elseif ($this->containsName($previousContext, $name)) {
                    $score += 2;
                }
            }

            return [
                'id' => $item->id,
                'score' => $score
            ];
        })
        ->filter(fn ($item) => $item['score'] > 0)
        ->sortByDesc('score')
        ->take(config('chatbot.limits.knowledge_results', 3))
        ->pluck('id')
        ->all();

        if (empty($matchedIds)) {
            return [];
        }

        $matches = Species::query()
            ->select(
                'id',
                'category_id',
                'name',
                'scientific_name',
                'slug',
                'danger_level'
            )
            ->whereIn('id', $matchedIds)
            ->where('is_published', true)
            ->whereHas('category', fn ($query) =>
                $query->where('is_active', true)
            )
            ->with([
                'category:id,name',
                'article:id,species_id,title,description',
                'article.sections:id,article_id,title,content,sort_order'
            ])
            ->get()
            ->keyBy('id');

        return collect($matchedIds)
            ->map(fn ($id) => $matches->get($id))
            ->filter()
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'scientific_name' => $item->scientific_name,
                'category' => $item->category?->name,
                'danger_level' => $item->danger_level,
                'url' => route('user.encyclopedia.show', [
                    'slug' => $item->slug
                ]),
                'article' => $item->article ? [
                    'title' => $item->article->title,
                    'description' => Str::limit(
                        strip_tags($item->article->description ?? ''),
                        1500
                    ),
                    'sections' => $item->article->sections
                        ->sortBy('sort_order')
                        ->take(6)
                        ->map(fn ($section) => [
                            'title' => $section->title,
                            'content' => Str::limit(
                                strip_tags($section->content ?? ''),
                                1000
                            )
                        ])
                        ->values()
                        ->all()
                ] : null
            ])
            ->values()
            ->all();
    }

    private function containsName(string $text, string $name): bool
    {
        return preg_match(
            '/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/u',
            $text
        ) === 1;
    }

    private function normalize(?string $text): string
    {
        $text = Str::lower($text ?? '');

        $text = str_replace(
            ['أ', 'إ', 'آ', 'ى', 'ـ'],
            ['ا', 'ا', 'ا', 'ي', ''],
            $text
        );

        $text = preg_replace('/\p{M}+/u', '', $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return Str::squish($text);
    }

    private function websiteKnowledge(): array
    {
        return [
            'name' => 'WildGuard',

            'description' => 'منصة للتوعية بالحياة البرية والوقاية والسلامة في الأردن.',

            'services' => [
                [
                    'name' => 'الصفحة الرئيسية',
                    'url' => route('user.home')
                ],
                [
                    'name' => 'الموسوعة العلمية',
                    'description' => 'تصفح الكائنات والمقالات العلمية والبحث والفلترة.',
                    'url' => route('user.encyclopedia.index')
                ],
                [
                    'name' => 'التعرف الذكي',
                    'description' => 'تحليل صور الكائنات باستخدام الذكاء الاصطناعي. يتطلب تسجيل الدخول.',
                    'url' => route('user.identification.index')
                ],
                [
                    'name' => 'تسجيل الدخول',
                    'description' => 'تسجيل الدخول بالبريد الإلكتروني أو Google.',
                    'url' => route('user.login')
                ],
                [
                    'name' => 'إنشاء حساب',
                    'url' => route('user.register')
                ],
                [
                    'name' => 'دليل السلامة',
                    'url' => route('user.home').'#safety'
                ],
                [
                    'name' => 'تواصل معنا',
                    'description' => 'إرسال الاستفسارات والاقتراحات بعد تسجيل الدخول.',
                    'url' => route('user.home').'#contact'
                ]
            ],

            'limitations' => [
                'المنصة ليست خدمة طوارئ.',
                'نتائج التعرف الذكي تقديرية.',
                'عدم العثور على مقال مرتبط بالسؤال لا يعني أن الكائن غير موجود بالموسوعة.'
            ]
        ];
    }
}
