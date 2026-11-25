<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pemindahan satu butir dalam daftar berurutan (syarat, tautan, tim editorial, penulis, artikel edisi).
 * Butir bisa dipindah satu langkah (direction up/down, tombol lama dan form tanpa JavaScript) atau langsung
 * ke posisi tertentu (position, 1 = teratas; dikirim daftar seret-urutkan <x-reorder-handle>).
 */
class ListOrder
{
    /**
     * Aturan validasi permintaan pindah: salah satu dari direction atau position wajib ada.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'direction' => ['required_without:position', 'in:up,down'],
            'position'  => ['required_without:direction', 'integer', 'min:1'],
        ];
    }

    /**
     * Tujuan perpindahan dari data tervalidasi: posisi (int, 1 = teratas) atau arah ('up'/'down').
     *
     * @param  array{direction?: string, position?: int|string}  $data
     */
    public static function target(array $data): int|string
    {
        return isset($data['position']) ? (int) $data['position'] : $data['direction'];
    }

    /**
     * Urutan ID baru setelah $id dipindah ke $target, atau null bila tidak ada yang berubah
     * (ID tidak ada di daftar, sudah di ujung, atau sudah di posisi tujuan). Posisi di luar batas dijepit ke ujung.
     *
     * @param  list<int>  $ids
     * @return list<int>|null
     */
    public static function move(array $ids, int $id, int|string $target): ?array
    {
        $from = array_search($id, $ids, true);

        if ($from === false) {
            return null;
        }

        $to = match ($target) {
            'up'    => $from - 1,
            'down'  => $from + 1,
            default => (int) $target - 1,
        };

        if (is_string($target) && ($to < 0 || $to >= count($ids))) {
            return null;
        }

        $to = max(0, min(count($ids) - 1, $to));

        if ($to === $from) {
            return null;
        }

        array_splice($ids, $from, 1);
        array_splice($ids, $to, 0, [$id]);

        return array_values($ids);
    }

    /**
     * Jawaban setelah pindah: 204 untuk permintaan fetch (daftar seret-urutkan menyimpan tanpa memuat ulang),
     * atau pengalihan biasa untuk form.
     */
    public static function respond(Request $request, RedirectResponse $redirect): Response|RedirectResponse
    {
        return $request->expectsJson() ? response()->noContent() : $redirect;
    }
}
