<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ProgramLocationGeocoder
{
    /**
     * @return array{found: bool, latitude?: string, longitude?: string, display_name?: string}
     */
    public function search(string $query): array
    {
        $query = preg_replace('/\s+/u', ' ', trim($query)) ?: '';
        $cacheKey = 'nominatim:'.hash('sha256', mb_strtolower($query));

        return $this->resolve($cacheKey, function () use ($query): array {
            try {
                $response = $this->request()->get(config('services.nominatim.url'), [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'countrycodes' => 'id',
                    'accept-language' => 'id',
                ]);
            } catch (ConnectionException) {
                return ['found' => false];
            }

            $firstResult = $response->successful() ? $response->json('0') : null;
            $latitude = is_array($firstResult) ? filter_var($firstResult['lat'] ?? null, FILTER_VALIDATE_FLOAT) : false;
            $longitude = is_array($firstResult) ? filter_var($firstResult['lon'] ?? null, FILTER_VALIDATE_FLOAT) : false;

            if ($latitude === false || $longitude === false
                || $latitude < -90 || $latitude > 90
                || $longitude < -180 || $longitude > 180) {
                return ['found' => false];
            }

            return [
                'found' => true,
                'latitude' => number_format($latitude, 7, '.', ''),
                'longitude' => number_format($longitude, 7, '.', ''),
                'display_name' => mb_substr((string) ($firstResult['display_name'] ?? $query), 0, 200),
            ];
        });
    }

    /**
     * @return array{found: bool, address?: string}
     */
    public function reverse(float $latitude, float $longitude): array
    {
        $coordinateKey = number_format($latitude, 7, '.', '').','.number_format($longitude, 7, '.', '');
        $cacheKey = 'nominatim:reverse:'.hash('sha256', $coordinateKey);

        return $this->resolve($cacheKey, function () use ($latitude, $longitude): array {
            try {
                $response = $this->request()->get(config('services.nominatim.reverse_url'), [
                    'lat' => number_format($latitude, 7, '.', ''),
                    'lon' => number_format($longitude, 7, '.', ''),
                    'format' => 'jsonv2',
                    'accept-language' => 'id',
                ]);
            } catch (ConnectionException) {
                return ['found' => false];
            }

            $address = $response->successful()
                ? trim((string) $response->json('display_name', ''))
                : '';

            return $address === ''
                ? ['found' => false]
                : ['found' => true, 'address' => mb_substr($address, 0, 200)];
        });
    }

    /**
     * @param  callable(): array<string, bool|string>  $geocode
     * @return array<string, bool|string>
     */
    private function resolve(string $cacheKey, callable $geocode): array
    {
        $cachedResult = Cache::get($cacheKey);
        if (is_array($cachedResult)) {
            return $cachedResult;
        }

        try {
            return Cache::lock('nominatim:request-lock', 10)->block(8, function () use ($cacheKey, $geocode): array {
                $cachedResult = Cache::get($cacheKey);
                if (is_array($cachedResult)) {
                    return $cachedResult;
                }

                $lastRequestAt = (float) Cache::get('nominatim:last-request-at', 0);
                $waitMicroseconds = (int) max(0, (1 - (microtime(true) - $lastRequestAt)) * 1_000_000);
                if ($waitMicroseconds > 0) {
                    usleep($waitMicroseconds);
                }

                Cache::put('nominatim:last-request-at', microtime(true), now()->addMinutes(10));
                $result = $geocode();

                Cache::put(
                    $cacheKey,
                    $result,
                    ($result['found'] ?? false) ? now()->addDays(30) : now()->addMinutes(5),
                );

                return $result;
            });
        } catch (LockTimeoutException|ConnectionException) {
            return ['found' => false];
        }
    }

    private function request(): PendingRequest
    {
        $userAgent = config('services.nominatim.user_agent')
            ?: config('app.name').' ('.config('app.url').')';

        return Http::acceptJson()
            ->withUserAgent($userAgent)
            ->connectTimeout(3)
            ->timeout(5);
    }
}
