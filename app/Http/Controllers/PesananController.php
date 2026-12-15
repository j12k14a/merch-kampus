<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class PesananController extends Controller
{
    private string $baseUrl = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    /**
     * Menampilkan form pesanan dengan daftar provinsi dari API Wilayah Indonesia.
     */
    public function create(): View
    {
        $provinsi = $this->fetchJson("{$this->baseUrl}/provinces.json");

        return view('pesan', compact('provinsi'));
    }

    /**
     * Mengambil daftar kota/kabupaten berdasarkan ID provinsi untuk pilihan bertingkat.
     */
    public function kota(string $idProvinsi): JsonResponse
    {
        if (! ctype_digit($idProvinsi)) {
            return response()->json([]);
        }

        $kota = $this->fetchJson("{$this->baseUrl}/regencies/{$idProvinsi}.json");

        return response()->json($kota);
    }

    /**
     * Mengambil data JSON dari API eksternal dengan nilai cadangan [] jika gagal/offline.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchJson(string $url): array
    {
        try {
            $res = Http::timeout(5)->get($url);

            return $res->successful() && is_array($res->json()) ? $res->json() : [];
        } catch (Throwable) {
            return [];
        }
    }
}
