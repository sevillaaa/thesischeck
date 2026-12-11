<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TindakLanjutController extends Controller
{
    private function mhs(User $mahasiswa): Mahasiswa
    {
        abort_unless($mahasiswa->isMahasiswa(), 404);
        return Mahasiswa::with(Mahasiswa::eagerUmum())->findOrFail($mahasiswa->id);
    }

    /** Penerima di-resolve dari data user (email kampus). */
    public static function penerima(string $jenis, Mahasiswa $mhs, User $koordinator): array
    {
        $p1 = $mhs->dosen('P1')?->email;
        return ['ke' => [$mhs->user->email], 'cc' => array_values(array_filter([$p1]))];
    }

    public function create(Request $request, User $mahasiswa)
    {
        $mhs = $this->mhs($mahasiswa);
        $koor = $request->user();
        $ulang = $request->filled('ulang') ? $this->panggilanTidakHadir($mhs, (int) $request->query('ulang')) : null;
        $semuaPanggilan = $mhs->tindakLanjut()->where('jenis', 'panggil_mahasiswa')->orderBy('created_at')->pluck('id')->all();

        return view('koordinator.tindak-lanjut', [
            'ulang' => $ulang,
            'nomorPanggilan' => array_flip($semuaPanggilan), // id -> urutan (0-based)
            'mhs' => $mhs,
            'status' => $mhs->hitungStatus(),
            'hari' => $mhs->hariSejakCheckIn(),
            'riwayat' => $mhs->tindakLanjut()->with('koordinator')->latest()->get(),
            'penerima' => collect(array_keys(TindakLanjut::JENIS))->mapWithKeys(fn ($j) => [$j => self::penerima($j, $mhs, $koor)]),
        ]);
    }

    public function store(Request $request, User $mahasiswa)
    {
        $mhs = $this->mhs($mahasiswa);
        $data = $request->validate([
            'jenis' => ['required', 'in:kirim_peringatan,panggil_mahasiswa'],
            'catatan' => ['required', 'string', 'max:3000'],
            'tanggal_panggilan' => ['nullable', 'required_if:jenis,panggil_mahasiswa', 'date'],
            'tempat' => ['nullable', 'required_if:jenis,panggil_mahasiswa', 'string', 'max:255'],
            'tenggat' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['catatan' => 'Pesan / catatan', 'tanggal_panggilan' => 'Tanggal panggilan', 'tempat' => 'Tempat']);

        $koor = $request->user();
        $pen = self::penerima($data['jenis'], $mhs, $koor);
        $kirim = $request->boolean('kirim_email');
        $ulang = ($data['jenis'] === 'panggil_mahasiswa' && $request->filled('ulang_dari'))
            ? $this->panggilanTidakHadir($mhs, (int) $request->input('ulang_dari')) : null;

        $tl = TindakLanjut::create([
            'mahasiswa_id' => $mahasiswa->id,
            'koordinator_id' => $koor->id,
            'jenis' => $data['jenis'],
            'catatan' => $data['catatan'],
            'tanggal_panggilan' => $data['jenis'] === 'panggil_mahasiswa' ? $data['tanggal_panggilan'] : null,
            'tempat' => $data['jenis'] === 'panggil_mahasiswa' ? $data['tempat'] : null,
            'tenggat' => $data['tenggat'] ?? null,
            'penerima_email' => $kirim ? implode(', ', array_merge($pen['ke'], $pen['cc'])) : null,
            'status' => 'aktif',
            'lanjutan_dari_id' => $ulang?->id,
        ]);

        // Panggilan sebelumnya (tidak hadir) ditutup karena dilanjutkan panggilan ulang
        $ulang?->update([
            'status' => 'selesai',
            'selesai_at' => now(),
            'selesai_keterangan' => 'Dilanjutkan dengan panggilan ulang pada ' . $tl->tanggal_panggilan->translatedFormat('d M Y H:i') . '.',
        ]);

        if ($kirim) {
            $this->kirimEmail($tl, $mhs);
        }

        $mhs->load('tindakLanjutAktif');
        $mhs->update(['status_cache' => $mhs->hitungStatus()]);

        return redirect()->route('koordinator.tindaklanjut.create', $mahasiswa)
            ->with('ok', 'Tindak lanjut dicatat' . ($kirim ? ' dan email dikirim' : '') . '. Status mahasiswa kini "Dalam intervensi".');
    }

    private function kirimEmail(TindakLanjut $tl, Mahasiswa $mhs): void
    {
        $nama = $mhs->user->nama;
        $pen = self::penerima($tl->jenis, $mhs, $tl->koordinator);
        $tenggat = $tl->tenggat ? 'Tenggat tindak lanjut: ' . $tl->tenggat->translatedFormat('d M Y') . '.' : '';

        [$subjek, $baris] = match ($tl->jenis) {
            'kirim_peringatan' => ['Peringatan bimbingan skripsi', ['Halo ' . $nama . ',', $tl->catatan, $tenggat]],
            default => ['Panggilan menghadap Koordinator Skripsi', [
                'Halo ' . $nama . ',',
                'Anda diminta menghadap Koordinator Skripsi pada ' . Carbon::parse($tl->tanggal_panggilan)->translatedFormat('l, d M Y H:i') . ' WIB di ' . $tl->tempat . '.',
                $tl->catatan, $tenggat,
            ]],
        };

        Notifier::kirim($pen['ke'], $subjek, $baris, 'tindak_lanjut_' . $tl->jenis, $pen['cc']);
    }

    /** Panggilan aktif milik mahasiswa ini yang tercatat tidak hadir (untuk panggilan ulang). */
    private function panggilanTidakHadir(Mahasiswa $mhs, int $id): TindakLanjut
    {
        $t = TindakLanjut::where('mahasiswa_id', $mhs->user_id)->findOrFail($id);
        abort_unless($t->isPanggilan() && $t->status === 'aktif' && $t->kehadiran === 'tidak_hadir', 403, 'Panggilan ini tidak bisa dijadikan dasar panggilan ulang.');
        return $t;
    }

    private function bolehKonfirmasi(TindakLanjut $t): void
    {
        abort_unless($t->perluKonfirmasiKehadiran(), 403, 'Kehadiran hanya bisa dikonfirmasi untuk panggilan aktif yang waktunya sudah lewat.');
    }

    /** Mahasiswa hadir: catat hasil pertemuan, tindak lanjut selesai. */
    public function hadir(Request $request, TindakLanjut $tindakLanjut)
    {
        $this->bolehKonfirmasi($tindakLanjut);
        $data = $request->validate(['catatan_hasil' => ['required', 'string', 'max:3000']], [], ['catatan_hasil' => 'Catatan hasil']);

        $tindakLanjut->update([
            'kehadiran' => 'hadir',
            'catatan_hasil' => $data['catatan_hasil'],
            'status' => 'selesai',
            'selesai_at' => now(),
            'selesai_keterangan' => 'Mahasiswa hadir pada panggilan. Dicatat oleh ' . $request->user()->nama . '.',
        ]);

        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->find($tindakLanjut->mahasiswa_id);
        $mhs->update(['status_cache' => $mhs->hitungStatus()]);

        if ($request->boolean('kirim_email')) {
            $pen = self::penerima('panggil_mahasiswa', $mhs, $request->user());
            Notifier::kirim($pen['ke'], 'Hasil pertemuan dengan Koordinator Skripsi', [
                'Halo ' . $mhs->user->nama . ',',
                'Terima kasih telah hadir pada panggilan Koordinator Skripsi ' . $tindakLanjut->tanggal_panggilan->translatedFormat('l, d M Y H:i') . ' WIB.',
                'Catatan hasil pertemuan:' . "\n" . $data['catatan_hasil'],
                'Email ini juga ditembuskan kepada Pembimbing 1 sebagai informasi.',
            ], 'tindak_lanjut_hadir', $pen['cc']);
        }

        return back()->with('ok', 'Kehadiran dicatat. Tindak lanjut selesai.');
    }

    /** Mahasiswa tidak hadir: catat, beri tahu mahasiswa & Pembimbing 1, lalu siapkan panggilan ulang. */
    public function tidakHadir(Request $request, TindakLanjut $tindakLanjut)
    {
        $this->bolehKonfirmasi($tindakLanjut);
        $data = $request->validate(['catatan_hasil' => ['nullable', 'string', 'max:1000']], [], ['catatan_hasil' => 'Catatan']);

        // Tetap aktif: mahasiswa masih "Dalam intervensi" sampai ada panggilan ulang / selesai
        $tindakLanjut->update(['kehadiran' => 'tidak_hadir', 'catatan_hasil' => $data['catatan_hasil'] ?? null]);

        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->find($tindakLanjut->mahasiswa_id);
        $pen = self::penerima('panggil_mahasiswa', $mhs, $request->user());
        $waktu = $tindakLanjut->tanggal_panggilan->translatedFormat('l, d M Y H:i') . ' WIB di ' . $tindakLanjut->tempat;

        Notifier::kirim($pen['ke'], 'Ketidakhadiran pada panggilan Koordinator Skripsi', [
            'Halo ' . $mhs->user->nama . ',',
            'Anda tercatat TIDAK HADIR pada panggilan Koordinator Skripsi ' . $waktu . '.',
            ! empty($data['catatan_hasil']) ? 'Catatan koordinator: ' . $data['catatan_hasil'] : '',
            'Status bimbingan Anda tetap dalam pemantauan koordinator. Jadwal panggilan ulang akan dikirim melalui email. Segera hubungi Koordinator Skripsi dan pembimbing Anda.',
            'Email ini juga ditembuskan kepada Pembimbing 1 (' . ($mhs->dosen('P1')?->nama ?? '-') . ') sebagai informasi.',
        ], 'tindak_lanjut_tidak_hadir', $pen['cc']);

        return redirect()->route('koordinator.tindaklanjut.create', ['mahasiswa' => $mhs->user_id, 'ulang' => $tindakLanjut->id])
            ->with('ok', 'Ketidakhadiran dicatat dan diberitahukan ke mahasiswa serta Pembimbing 1. Silakan atur panggilan ulang di bawah.');
    }

    public function selesai(TindakLanjut $tindakLanjut)
    {
        $tindakLanjut->update([
            'status' => 'selesai',
            'selesai_at' => now(),
            'selesai_keterangan' => 'Ditandai selesai oleh ' . request()->user()->nama . '.',
        ]);
        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->find($tindakLanjut->mahasiswa_id);
        $mhs?->update(['status_cache' => $mhs->hitungStatus()]);

        return back()->with('ok', 'Tindak lanjut ditandai selesai.');
    }
}
