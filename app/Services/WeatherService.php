<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Mengambil informasi kondisi cuaca terkini untuk koordinat geografis tertentu.
     * Hasil disimpan dalam cache untuk mencegah pemanggilan berulang ke API Open-Meteo.
     *
     * @param float|null $latitude
     * @param float|null $longitude
     * @param string|null $locationName
     * @return array<string, mixed>
     */
    public function getWeatherForCoordinates(?float $latitude, ?float $longitude, ?string $locationName = null): array
    {
        // 1. Validasi rentang koordinat geografis (-90..90, -180..180)
        if (! $this->isValidCoordinate($latitude, $longitude)) {
            return [
                'status' => 'unavailable',
                'is_available' => false,
                'location_name' => $locationName,
                'message' => 'Koordinat lokasi tidak valid atau belum tersedia untuk pemantauan cuaca.',
                'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
            ];
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        // 2. Kunci cache dengan presisi 3 desimal (radius ~110 meter)
        $latRounded = round($lat, 3);
        $lngRounded = round($lng, 3);
        $cacheMinutes = (int) config('cargotrace.weather.cache_minutes', 30);
        $cacheKey = "weather_{$latRounded}_{$lngRounded}";

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                if ($locationName !== null) {
                    $cached['location_name'] = $locationName;
                }
                return $cached;
            }
        }

        // 3. Ambil data dari API Open-Meteo dengan penanganan error yang aman
        $result = $this->fetchFromApi($lat, $lng, $locationName);

        // 4. Simpan ke dalam cache hanya jika data cuaca berhasil diambil
        if ($result['is_available'] ?? false) {
            Cache::put($cacheKey, $result, now()->addMinutes($cacheMinutes));
        }

        return $result;
    }

    /**
     * Mengambil data cuaca saat ini dari REST API Open-Meteo.
     *
     * @param float $latitude
     * @param float $longitude
     * @param string|null $locationName
     * @return array<string, mixed>
     */
    protected function fetchFromApi(float $latitude, float $longitude, ?string $locationName = null): array
    {
        $baseUrl = rtrim((string) config('cargotrace.weather.base_url', 'https://api.open-meteo.com/v1'), '/');
        $timeout = (int) config('cargotrace.weather.timeout', 5);

        try {
            $response = Http::timeout($timeout)->get("{$baseUrl}/forecast", [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);

            if ($response->failed()) {
                Log::warning("Open-Meteo Weather API responded with HTTP {$response->status()}", [
                    'lat' => $latitude,
                    'lng' => $longitude,
                    'body' => $response->body(),
                ]);

                return [
                    'status' => 'error',
                    'is_available' => false,
                    'location_name' => $locationName,
                    'message' => 'Layanan cuaca eksternal saat ini tidak dapat merespon permintaan data.',
                    'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
                ];
            }

            $json = $response->json();
            $current = $json['current'] ?? null;

            if (! is_array($current) || ! isset($current['temperature_2m'], $current['wind_speed_10m'], $current['weather_code'])) {
                return [
                    'status' => 'error',
                    'is_available' => false,
                    'location_name' => $locationName,
                    'message' => 'Format data cuaca dari Open-Meteo tidak sesuai struktur yang diharapkan.',
                    'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
                ];
            }

            $temperature = (float) $current['temperature_2m'];
            $windSpeed = (float) $current['wind_speed_10m'];
            $weatherCode = (int) $current['weather_code'];

            $codeMeta = $this->describeWeatherCode($weatherCode);
            $isAdverse = $codeMeta['is_adverse'] || $windSpeed >= 40.0;

            return [
                'status' => 'success',
                'is_available' => true,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'temperature' => $temperature,
                'temperature_unit' => '°C',
                'wind_speed' => $windSpeed,
                'wind_speed_unit' => 'km/h',
                'weather_code' => $weatherCode,
                'condition' => $codeMeta['condition'],
                'icon' => $codeMeta['icon'],
                'is_adverse' => $isAdverse,
                'adverse_warning' => $isAdverse
                    ? ($windSpeed >= 40.0
                        ? "Peringatan: Angin kencang ({$windSpeed} km/h) terdeteksi di lokasi transit."
                        : "Peringatan: Cuaca buruk ({$codeMeta['condition']}) terdeteksi di lokasi transit.")
                    : null,
                'fetched_at' => now()->format('Y-m-d H:i'),
                'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
            ];
        } catch (\Throwable $e) {
            Log::error('Open-Meteo Weather API query failed: ' . $e->getMessage(), [
                'lat' => $latitude,
                'lng' => $longitude,
            ]);

            return [
                'status' => 'error',
                'is_available' => false,
                'location_name' => $locationName,
                'message' => 'Layanan pemantauan cuaca Open-Meteo sedang offline atau mengalami timeout.',
                'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
            ];
        }
    }

    /**
     * Memetakan Kode Cuaca WMO ke deskripsi kondisi yang mudah dipahami dan penanda cuaca buruk.
     *
     * @param int $code
     * @return array{condition: string, icon: string, is_adverse: bool}
     */
    public function describeWeatherCode(int $code): array
    {
        return match ($code) {
            0 => ['condition' => 'Cerah (Clear Sky)', 'icon' => '☀️', 'is_adverse' => false],
            1 => ['condition' => 'Sebagian Besar Cerah', 'icon' => '🌤️', 'is_adverse' => false],
            2 => ['condition' => 'Sebagian Berawan', 'icon' => '⛅', 'is_adverse' => false],
            3 => ['condition' => 'Berawan Tebal (Overcast)', 'icon' => '☁️', 'is_adverse' => false],
            45, 48 => ['condition' => 'Berkabut (Fog)', 'icon' => '🌫️', 'is_adverse' => false],
            51, 53, 55 => ['condition' => 'Gerimis (Drizzle)', 'icon' => '🌦️', 'is_adverse' => false],
            56, 57 => ['condition' => 'Gerimis Beku (Freezing Drizzle)', 'icon' => '🌧️', 'is_adverse' => true],
            61, 63 => ['condition' => 'Hujan Sedang (Moderate Rain)', 'icon' => '🌧️', 'is_adverse' => false],
            65 => ['condition' => 'Hujan Lebat (Heavy Rain)', 'icon' => '🌧️', 'is_adverse' => true],
            66, 67 => ['condition' => 'Hujan Beku (Freezing Rain)', 'icon' => '🌨️', 'is_adverse' => true],
            71, 73 => ['condition' => 'Hujan Salju Ringan', 'icon' => '🌨️', 'is_adverse' => false],
            75 => ['condition' => 'Hujan Salju Lebat', 'icon' => '❄️', 'is_adverse' => true],
            77 => ['condition' => 'Butiran Salju (Snow Grains)', 'icon' => '❄️', 'is_adverse' => false],
            80, 81 => ['condition' => 'Hujan Lokal Ringan-Sedang', 'icon' => '🌦️', 'is_adverse' => false],
            82 => ['condition' => 'Hujan Lebat Ekstrem (Violent Rain Showers)', 'icon' => '⛈️', 'is_adverse' => true],
            85, 86 => ['condition' => 'Badai Salju (Snow Showers)', 'icon' => '🌨️', 'is_adverse' => true],
            95 => ['condition' => 'Badai Petir (Thunderstorm)', 'icon' => '⛈️', 'is_adverse' => true],
            96, 99 => ['condition' => 'Badai Petir Disertai Hujan Es (Severe Thunderstorm)', 'icon' => '⛈️', 'is_adverse' => true],
            default => ['condition' => 'Kondisi Cuaca Normal', 'icon' => '🌡️', 'is_adverse' => false],
        };
    }

    /**
     * Memvalidasi apakah nilai koordinat berada dalam batas bola bumi standar GPS.
     */
    public function isValidCoordinate(mixed $latitude, mixed $longitude): bool
    {
        if ($latitude === null || $longitude === null) {
            return false;
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return false;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        return $lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0;
    }
}
