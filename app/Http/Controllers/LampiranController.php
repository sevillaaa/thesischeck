<?php

namespace App\Http\Controllers;

use App\Models\Lampiran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LampiranController extends Controller
{
    public static function bolehAkses(User $u, Lampiran $l): bool
    {
        $mhsId = $l->mahasiswaId();
        return $u->isKoordinator()
            || ($mhsId && (int) $u->id === (int) $mhsId)
            || ($u->isDosen() && $mhsId && $u->peranTerhadap($mhsId) !== null);
    }

    public function unduh(Request $request, Lampiran $lampiran)
    {
        abort_unless(self::bolehAkses($request->user(), $lampiran), 403);
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->download($lampiran->path, $lampiran->nama_file);
    }

    /** Mahasiswa menghapus lampiran miliknya sendiri (dari form ubah). */
    public function hapus(Request $request, Lampiran $lampiran)
    {
        abort_unless((int) $lampiran->mahasiswaId() === (int) $request->user()->id, 403);
        if ($lampiran->checkIn && $lampiran->checkIn->status === 'disetujui') {
            return back()->with('err', 'Lampiran Check-In yang sudah disetujui tidak dapat dihapus.');
        }
        Storage::disk('local')->delete($lampiran->path);
        $lampiran->delete();

        return back()->with('ok', 'Lampiran dihapus.');
    }
}
