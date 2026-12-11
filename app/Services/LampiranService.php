<?php

namespace App\Services;

use App\Models\Lampiran;
use Illuminate\Http\UploadedFile;

class LampiranService
{
    /** Aturan validasi untuk input file `lampiran[]`. */
    public static function rules(): array
    {
        return [
            'lampiran' => ['nullable', 'array', 'max:5'],
            'lampiran.*' => ['file', 'mimes:' . config('thesischeck.lampiran_mimes'), 'max:' . config('thesischeck.lampiran_max_kb')],
        ];
    }

    /**
     * Simpan file ke disk privat (storage/app/private/lampiran) dan buat baris lampiran.
     *
     * @param  UploadedFile[]|null  $files
     */
    public static function simpan(?array $files, ?int $checkInId = null, ?int $jadwalId = null): void
    {
        foreach ($files ?? [] as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }
            $path = $file->store('lampiran/' . now()->format('Y/m'), 'local');
            Lampiran::create([
                'check_in_id' => $checkInId,
                'jadwal_id' => $jadwalId,
                'nama_file' => $file->getClientOriginalName(),
                'path' => $path,
                'ukuran' => $file->getSize(),
                'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
                'uploaded_at' => now(),
            ]);
        }
    }
}
