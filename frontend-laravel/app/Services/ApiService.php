<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Client HTTP untuk berkomunikasi dengan backend REST API Express.js.
 */
class ApiService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.express_api.url'), '/');
    }

    /**
     * Mengirim permintaan GET ke Express API.
     */
    public function get(string $path, array $query = []): array
    {
        return $this->request('get', $path, $query);
    }

    /**
     * Mengirim permintaan POST ke Express API.
     */
    public function post(string $path, array $payload = []): array
    {
        return $this->request('post', $path, $payload);
    }

    /**
     * Mengirim permintaan PATCH ke Express API.
     */
    public function patch(string $path, array $payload = []): array
    {
        return $this->request('patch', $path, $payload);
    }

    /**
     * Menjalankan HTTP request dengan Bearer token sesi dan menormalisasi respons API.
     */
    private function request(string $method, string $path, array $data = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $client = Http::timeout(10)->acceptJson();

        if ($token = session('api_token')) {
            $client = $client->withToken($token);
        }

        try {
            $response = $client->{$method}($url, $data);
            $json = $response->json() ?? [];

            if ($response->status() === 401 && session()->has('api_token')) {
                session()->forget(['api_token', 'api_user']);
            }

            return [
                'ok' => $response->successful() && ($json['success'] ?? true),
                'status' => $response->status(),
                'data' => $json['data'] ?? null,
                'message' => $json['message'] ?? ($response->successful() ? 'Berhasil' : 'Permintaan gagal.'),
                'code' => $json['code'] ?? null,
                'details' => $json['details'] ?? null,
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 503,
                'data' => null,
                'message' => 'Tidak dapat terhubung ke backend Express API. Pastikan server Express berjalan.',
                'code' => 'API_UNREACHABLE',
                'details' => null,
            ];
        }
    }
}
