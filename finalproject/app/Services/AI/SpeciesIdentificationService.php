<?php

namespace App\Services\AI;

use App\Models\Species;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class SpeciesIdentificationService
{
    public function __construct(
        private GeminiService $geminiService,
        private GbifService $gbifService,
        private GoogleGroundingService $groundingService
    ) {
    }
    public function identify(UploadedFile $image): array
    {
        $identification = $this->geminiService->identify($image);

        $canVerify = in_array(
            $identification['status'],
            ['identified', 'uncertain'],
            true
        );

        $verification = $this->gbifService->verify(
            $canVerify ? $identification['scientific_name'] : null,
            $identification['taxonomic_rank']
        );

        $localSpecies = null;

        if (
            $identification['status'] === 'identified'
            && $identification['taxonomic_rank'] === 'species'
            && $verification['verified']
        ) {
            $localSpecies = $this->findLocalSpecies([
                $verification['accepted_name'],
                $verification['scientific_name'],
                $identification['scientific_name']
            ]);
        }
        $research = null;

        if (
            $identification['status'] === 'identified'
            && $identification['taxonomic_rank'] === 'species'
            && $verification['verified']
            && !empty($verification['accepted_name'])
            && !$localSpecies
        ) {
            $research = $this->groundingService->research(
                $verification['accepted_name']
            );
        }

        return [
            'status' => $identification['status'],
            'source' => $this->resolveSource(
                $identification,
                $localSpecies
            ),
            'identification' => $identification,
            'verification' => $verification,
            'local_species' => $localSpecies,
            'external_research' => $research,
            'sources' => $this->buildSources(
                $verification,
                $localSpecies
            ),
            'disclaimer' => 'نتائج التعرف بالذكاء الاصطناعي تقديرية وقد تكون غير دقيقة. لا تلمس الكائن أو تقترب منه اعتمادًا على هذه النتيجة. التحقق من الاسم العلمي لا يؤكد هوية الكائن الموجود في الصورة.'
        ];
    }

    private function findLocalSpecies(array $scientificNames): ?array
    {
        $names = collect($scientificNames)
            ->filter()
            ->map(fn($name) => Str::squish($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($names)) {
            return null;
        }

        $matches = Species::query()
            ->select(
                'id',
                'category_id',
                'name',
                'scientific_name',
                'slug',
                'image',
                'danger_level'
            )
            ->where('is_published', true)
            ->whereHas(
                'category',
                fn($query) =>
                    $query->where('is_active', true)
            )
            ->whereIn('scientific_name', $names)
            ->with('category:id,name,slug')
            ->withExists('article')
            ->limit(2)
            ->get();

        if ($matches->count() !== 1) {
            return null;
        }

        $species = $matches->first();

        return [
            'id' => $species->id,
            'name' => $species->name,
            'scientific_name' => $species->scientific_name,
            'category' => $species->category,
            'slug' => $species->slug,
            'image' => $species->image,
            'danger_level' => $species->danger_level,
            'has_article' => (bool) $species->article_exists,
            'details_url' => route(
                'user.encyclopedia.show',
                ['slug' => $species->slug]
            )
        ];
    }

    private function resolveSource(
        array $identification,
        ?array $localSpecies
    ): ?string {
        if ($localSpecies !== null) {
            return 'local';
        }

        if (
            in_array(
                $identification['status'],
                ['identified', 'uncertain'],
                true
            )
        ) {
            return 'ai';
        }

        return null;
    }

    private function buildSources(
        array $verification,
        ?array $localSpecies
    ): array {
        $sources = [];

        if ($localSpecies !== null) {
            $sources[] = [
                'name' => 'WildGuard',
                'type' => 'local_encyclopedia',
                'url' => $localSpecies['details_url']
            ];
        }

        if (
            $verification['verified']
            && $verification['source_url']
        ) {
            $sources[] = [
                'name' => 'GBIF',
                'type' => 'taxonomy',
                'url' => $verification['source_url']
            ];
        }

        return $sources;
    }
}
