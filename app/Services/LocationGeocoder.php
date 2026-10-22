<?php

namespace App\Services;

use App\Exceptions\LocationLookupException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationGeocoder
{
    public function geocode(string $location): ?array
    {
        $location = trim($location);
        $cacheKey = 'location-geocode:'.hash('sha256', mb_strtolower($location));

        $coordinates = Cache::remember($cacheKey, now()->addDays(30), function () use ($location): array {
            try {
                $response = Cache::lock('nominatim-request-throttle', 20)->block(30, function () use ($location) {
                    $lastRequestAt = (float) Cache::get('nominatim:last-request-at', 0);
                    $waitMicroseconds = (int) ceil((1 - (microtime(true) - $lastRequestAt)) * 1_000_000);
                    if ($waitMicroseconds > 0) {
                        usleep($waitMicroseconds);
                    }

                    Cache::put('nominatim:last-request-at', microtime(true), now()->addMinute());

                    return Http::acceptJson()
                        ->withUserAgent($this->userAgent())
                        ->timeout(8)
                        ->get(config('services.nominatim.url'), [
                            'q' => $location,
                            'format' => 'jsonv2',
                            'limit' => 1,
                            'countrycodes' => 'bd',
                        ])
                        ->throw();
                });
            } catch (ConnectionException|RequestException|LockTimeoutException $exception) {
                throw new LocationLookupException(
                    'The map location service is temporarily unavailable. Please try again.',
                    previous: $exception
                );
            }

            $results = $response->json();
            if (! is_array($results)) {
                throw new LocationLookupException('The map service returned an invalid location response.');
            }

            $result = $results[0] ?? null;
            if ($result === null) {
                return ['not_found' => true];
            }
            if (! is_array($result)) {
                throw new LocationLookupException('The map service returned an invalid location response.');
            }

            $latitude = filter_var($result['lat'] ?? null, FILTER_VALIDATE_FLOAT);
            $longitude = filter_var($result['lon'] ?? null, FILTER_VALIDATE_FLOAT);
            if (
                $latitude === false
                || $longitude === false
                || $latitude < -90
                || $latitude > 90
                || $longitude < -180
                || $longitude > 180
            ) {
                throw new LocationLookupException('The map service returned invalid coordinates.');
            }

            return [
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
            ];
        });

        return isset($coordinates['not_found']) ? null : $coordinates;
    }

    private function userAgent(): string
    {
        return config('services.nominatim.user_agent')
            ?: config('app.name').' ('.config('app.url').')';
    }
}
