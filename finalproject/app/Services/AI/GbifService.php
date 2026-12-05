<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GbifService
{
    public function verify(?string $scientificName, ?string $rank = null): array
    {
        $scientificName = Str::squish($scientificName ?? '');

        if ($scientificName === '') {
            return $this->result('skipped');
        }

        $cacheKey = 'gbif:match:'.hash(
            'sha256',
            Str::lower($scientificName).'|'.Str::lower($rank ?? '')
        );

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(config('services.gbif.timeout', 5))
                ->get(config('services.gbif.base_url').'/species/match', [
                    'scientificName' => $scientificName,
                    'kingdom' => 'Animalia'
                ]);

            if ($response->failed()) {
                return $this->result('unavailable');
            }

            $data = $response->json();

            if (!is_array($data)) {
                return $this->result('unavailable');
            }

            $result = $this->parseMatch($data, $rank);

            if ($result['verified']) {
                Cache::put(
                    $cacheKey,
                    $result,
                    (int) config('services.gbif.cache_ttl', 604800)
                );
            }

            return $result;

        } catch (ConnectionException $exception) {
            return $this->result('unavailable');
        }
    }

    private function parseMatch(array $data, ?string $rank): array
    {
        $matchType = data_get($data, 'diagnostics.matchType');

        if (!$matchType) {
            return $this->result('unavailable');
        }

        $usage = data_get($data, 'usage');

        if ($matchType === 'NONE' || empty($usage)) {
            return $this->result('not_found');
        }

        $accepted = data_get($data, 'acceptedUsage') ?: $usage;

        $matchedRank = Str::lower($accepted['rank'] ?? '');

        $classification = collect($data['classification'] ?? [])
            ->filter(fn ($item) => isset($item['rank'], $item['name']))
            ->mapWithKeys(fn ($item) => [
                Str::lower($item['rank']) => $item['name']
            ])->all();

        $acceptedName = $accepted['canonicalName'] ?? null;

        $verified = $matchType === 'EXACT'
            && $acceptedName !== null
            && $matchedRank !== ''
            && (!$rank || $matchedRank === Str::lower($rank))
            && ($classification['kingdom'] ?? null) === 'Animalia'
            && ($accepted['status'] ?? null) === 'ACCEPTED';

        $taxonKey = $accepted['key'] ?? null;

        return $this->result(
            $verified ? 'verified' : 'approximate',
            [
                'verified' => $verified,
                'match_type' => $matchType,
                'scientific_name' => $usage['canonicalName'] ?? null,
                'accepted_name' => $acceptedName,
                'rank' => $matchedRank ?: null,
                'taxon_key' => $taxonKey,
                'classification' => $classification,
                'source_url' => $taxonKey
                    ? 'https://api.gbif.org/v2/species/match?'.http_build_query([
                        'scientificName' => $acceptedName ?? $usage['name'] ?? '',
                        'kingdom' => 'Animalia'
                    ])
                    : null
            ]
        );
    }

    private function result(string $status, array $data = []): array
    {
        return array_replace([
            'status' => $status,
            'verified' => false,
            'match_type' => null,
            'scientific_name' => null,
            'accepted_name' => null,
            'rank' => null,
            'taxon_key' => null,
            'classification' => [],
            'source' => 'GBIF',
            'source_url' => null
        ], $data);
    }
}
