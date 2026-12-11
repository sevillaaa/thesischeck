<?php

namespace App\Services;

use App\Mail\NotifikasiMail;
use App\Models\EmailLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pengirim email ThesisCheck. Alamat selalu email kampus dari data user.
 * Setiap pengiriman dicatat di tabel email_log.
 */
class Notifier
{
    /**
     * @param  string|array  $ke    alamat tujuan
     * @param  array  $cc           tembusan
     * @param  array  $baris        paragraf isi email
     * @param  array|null  $aksi    ['label' => ..., 'url' => ...]
     */
    public static function kirim(string|array $ke, string $subjek, array $baris, string $konteks, array $cc = [], ?array $aksi = null): bool
    {
        $ke = array_values(array_filter((array) $ke));
        $cc = array_values(array_filter(array_diff($cc, $ke)));
        if (empty($ke)) {
            return false;
        }

        $semua = implode(', ', array_merge($ke, $cc));
        try {
            $mail = Mail::to($ke);
            if ($cc) {
                $mail->cc($cc);
            }
            $mail->send(new NotifikasiMail($subjek, $baris, $aksi));
            EmailLog::create(['ke_email' => $semua, 'subjek' => $subjek, 'konteks' => $konteks, 'status' => 'terkirim']);
            return true;
        } catch (Throwable $e) {
            Log::warning('Gagal kirim email: ' . $e->getMessage());
            EmailLog::create(['ke_email' => $semua, 'subjek' => $subjek, 'konteks' => $konteks, 'status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            return false;
        }
    }
}
