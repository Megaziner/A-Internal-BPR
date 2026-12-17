<?php

namespace App\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

final class OfficerPhotoAddress
{
    public function __invoke(Request $request): array
    {
        $coordinates = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        $key = trim((string) config('petugas_watermark.geoapify_key', ''));
        $geoapify = $key !== '';
        $url = $geoapify
            ? 'https://api.geoapify.com/v1/geocode/reverse'
            : config('petugas_watermark.reverse_url');
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return ['lines' => []];
        }

        $params = $coordinates + ($geoapify ? [
            'apiKey' => $key,
            'format' => 'geojson',
            'lang' => 'id',
            'limit' => 1,
        ] : [
            'format' => 'geocodejson',
            'addressdetails' => 1,
            'accept-language' => 'id',
            'zoom' => 16,
        ]);

        try {
            $response = Http::acceptJson()
                ->withUserAgent('BankKotabaru-MonitoringPetugas/1.0')
                ->withoutRedirecting()
                ->connectTimeout(1)
                ->timeout(2)
                ->get($url, $params);
        } catch (ConnectionException) {
            return ['lines' => []];
        }

        $field = $geoapify ? 'features.0.properties' : 'features.0.properties.geocoding';
        $place = $response->successful() ? $response->json($field) : null;
        if (!is_array($place)) {
            return ['lines' => []];
        }

        if ($geoapify) {
            $lines = $this->lines([
                $this->firstLabel($place, ['suburb', 'village', 'hamlet', 'locality']),
                $this->firstLabel($place, ['district', 'municipality']),
                $this->firstLabel($place, ['county', 'city']),
                $place['state'] ?? null,
            ]);
            $result = ['lines' => $lines];
            if ($lines !== []) {
                $result['provider'] = 'geoapify';
                $result['attribution'] = $this->cleanLabel(data_get($place, 'datasource.attribution'));
            }

            return $result;
        }

        $admin = is_array($place['admin'] ?? null) ? $place['admin'] : [];
        return ['lines' => $this->lines([
            $this->administrativeName($admin, '/^(desa|kelurahan)\s/iu') ?? $place['locality'] ?? null,
            $this->administrativeName($admin, '/^kecamatan\s/iu') ?? $place['district'] ?? null,
            $this->administrativeName($admin, '/^(kabupaten|kota)(?:\s|$)/iu') ?? $place['county'] ?? $place['city'] ?? null,
            $place['state'] ?? null,
        ])];
    }

    private function cleanLabel(mixed $value): string
    {
        return is_string($value)
            ? mb_substr(trim(preg_replace('/[\p{C}\s]+/u', ' ', $value) ?? ''), 0, 100)
            : '';
    }

    private function firstLabel(array $place, array $keys): string
    {
        foreach ($keys as $key) {
            $value = $this->cleanLabel($place[$key] ?? null);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function lines(array $values): array
    {
        $lines = [];
        foreach ($values as $value) {
            $label = $this->cleanLabel($value);
            if ($label !== '') {
                $lines[mb_strtolower($label)] ??= $label;
            }
        }

        return array_values($lines);
    }

    private function administrativeName(array $admin, string $prefix): ?string
    {
        foreach ($admin as $value) {
            if (is_string($value) && preg_match($prefix, trim($value))) {
                return trim($value);
            }
        }

        return null;
    }
}
