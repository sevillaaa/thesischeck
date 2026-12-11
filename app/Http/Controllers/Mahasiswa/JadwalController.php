<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DosenTidakTersedia;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Tahapan;
use App\Services\LampiranService;
use App\Services\Notifier;
use App\Services\PengingatJadwal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    private function mhs(Request $request): Mahasiswa
    {
        return Mahasiswa::with(['tahap', 'pembimbing.dosen'])->findOrFail($request->user()->id);
    }

    public function index(Request $request)
    {
        $id = $request->user()->id;
        $base = Jadwal::with(['dosen', 'tahap', 'lampiran'])->where('mahasiswa_id', $id);

        return view('mahasiswa.jadwal.index', [
            'mendatang' => (clone $base)->berikutnya()->get(),
            'terlewat' => (clone $base)->terlewat()->orderByDesc('tanggal')->orderByDesc('jam')->get(),
            'riwayat' => (clone $base)->where('status', '!=', 'berikutnya')
                ->orderByDesc('tanggal')->orderByDesc('jam')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $mhs = $this->mhs($request);
        if ($mhs->pembimbing->isEmpty()) {
            return redirect()->route('mahasiswa.jadwal.index')->with('err', 'Pembimbing Anda belum diimpor oleh koordinator.');
        }
        // Jadwalkan ulang dari jadwal yang terlewat: isian awal disalin dari jadwal lama
        $lama = $request->filled('ulang') ? $this->jadwalTerlewat($request, (int) $request->query('ulang')) : null;

        return view('mahasiswa.jadwal.form', [
            'mhs' => $mhs,
            'j' => new Jadwal($lama
                ? $lama->only(['tahap_id', 'metode', 'lokasi_atau_link', 'catatan']) + ['reminder_email' => true]
                : ['metode' => 'tatap_muka', 'reminder_email' => true, 'tahap_id' => $mhs->tahap_id]),
            'peran' => $lama ? ($mhs->pembimbing->firstWhere('dosen_id', $lama->dosen_id)?->peran ?? 'P1') : 'P1',
            'tahapan' => Tahapan::urut(),
            'lama' => $lama,
            'tidakTersedia' => $this->tidakTersedia($mhs),
        ]);
    }

    /** Jadwal milik mahasiswa ini yang waktunya sudah lewat dan belum dikonfirmasi. */
    private function jadwalTerlewat(Request $request, int $id): Jadwal
    {
        $j = Jadwal::with('dosen')->findOrFail($id);
        $this->milik($request, $j);
        abort_unless($j->status === 'berikutnya' && $j->sudahLewat(), 403, 'Jadwal ini belum terlewat atau sudah dikonfirmasi.');
        return $j;
    }

    private function validasi(Request $request, Mahasiswa $mhs): array
    {
        return $request->validate([
            'peran' => ['required', Rule::in($mhs->pembimbing->pluck('peran')->all())],
            'tahap_id' => ['nullable', 'exists:tahapan,id'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam' => ['required', 'date_format:H:i'],
            'metode' => ['required', 'in:tatap_muka,daring'],
            'lokasi_atau_link' => ['nullable', 'string', 'max:255', 'required_if:metode,daring'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ] + LampiranService::rules(), [
            'lokasi_atau_link.required_if' => 'Link Google Meet wajib diisi untuk bimbingan daring.',
        ], ['peran' => 'Pembimbing', 'lokasi_atau_link' => 'Lokasi / link', 'lampiran.*' => 'Lampiran']);
    }

    public function store(Request $request)
    {
        $mhs = $this->mhs($request);
        $data = $this->validasi($request, $mhs);
        $dosen = $mhs->dosen($data['peran']);
        $lama = $request->filled('ganti_dari') ? $this->jadwalTerlewat($request, (int) $request->input('ganti_dari')) : null;
        if ($tolak = $this->cekBentrok($request, $dosen->id, $data['tanggal'], $data['jam'], [$lama?->id])) {
            return $tolak;
        }

        $j = Jadwal::create([
            'mahasiswa_id' => $mhs->user_id,
            'dosen_id' => $dosen->id,
            'tahap_id' => $data['tahap_id'] ?? null,
            'tanggal' => $data['tanggal'],
            'jam' => $data['jam'],
            'metode' => $data['metode'],
            'lokasi_atau_link' => $data['lokasi_atau_link'] ?? null,
            'catatan' => $data['catatan'] ?? null,
            'reminder_email' => $request->boolean('reminder_email'),
            'bersedia_menunggu' => $request->boolean('konfirmasi_bentrok'),
        ]);
        LampiranService::simpan($request->file('lampiran'), jadwalId: $j->id);

        if ($lama) {
            // Jadwal lama tidak terlaksana dan diganti jadwal baru
            $lama->update(['status' => 'batal']);
            $j->load('mahasiswa', 'dosen');
            Notifier::kirim($j->dosen->email, 'Jadwal pengganti bimbingan — ' . $j->mahasiswa->nama, [
                $j->mahasiswa->nama . ' mencatat jadwal pengganti untuk bimbingan ' . $lama->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $lama->jamPendek() . ' WIB yang tidak terlaksana.',
                'Jadwal baru: ' . $j->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $j->jamPendek() . ' WIB (' . $j->metodeLabel() . ($j->lokasi_atau_link ? ' — ' . $j->lokasi_atau_link : '') . ').',
                $j->catatan ? 'Yang akan dibahas: ' . $j->catatan : '',
            ], 'jadwal_pengganti', aksi: ['label' => 'Lihat jadwal', 'url' => route('dosen.jadwal.index')]);
        } else {
            $this->beriTahuDosen($j->load('mahasiswa', 'dosen'), 'Jadwal bimbingan baru');
        }
        PengingatJadwal::kirimSegeraBilaPerlu($j);

        return redirect()->route('mahasiswa.jadwal.index')->with('ok', $lama ? 'Jadwal pengganti dicatat. Jadwal lama ditandai tidak terlaksana.' : 'Jadwal bimbingan dicatat.');
    }

    /**
     * Cegah jadwal yang terlalu dekat (< 1 sesi) dengan jadwal lain dosen yang sama,
     * kecuali mahasiswa menyatakan waktunya sudah disepakati dengan dosen.
     * Hanya jam yang ditampilkan, tanpa nama mahasiswa lain.
     */
    private function cekBentrok(Request $request, int $dosenId, string $tanggal, string $jam, array $kecuali)
    {
        // Dosen tidak tersedia: ditolak, tanpa pilihan "bersedia menunggu"
        if ($pesan = self::pesanTidakTersedia($dosenId, $tanggal, $jam)) {
            return back()->withInput()->withErrors(['jam' => $pesan]);
        }
        if ($request->boolean('konfirmasi_bentrok')) {
            return null;
        }
        $bentrok = Jadwal::cariBentrok($dosenId, $tanggal, $jam, $kecuali);
        if ($bentrok->isEmpty()) {
            return null;
        }
        return back()->withInput()->with('bentrok', $bentrok->map(fn ($j) => $j->jamPendek())->unique()->sort()->values()->all());
    }

    /** Pesan bila sesi menimpa waktu tidak tersedia dosen (tanpa menampilkan keterangan agenda). */
    public static function pesanTidakTersedia(int $dosenId, string $tanggal, string $jam): ?string
    {
        $blok = DosenTidakTersedia::menimpa($dosenId, $tanggal, $jam);
        if ($blok->isEmpty()) {
            return null;
        }
        return 'Dosen tidak tersedia pukul ' . $blok->map(fn ($b) => $b->label())->implode(', ')
            . ' WIB pada tanggal tersebut (satu sesi bimbingan dihitung 1 jam). Hubungi dosen untuk menyepakati waktu lain.';
    }

    /** Waktu tidak tersedia mendatang dari kedua pembimbing, untuk ditampilkan di form. */
    private function tidakTersedia(Mahasiswa $mhs)
    {
        return DosenTidakTersedia::with('dosen')
            ->whereIn('dosen_id', $mhs->pembimbing->pluck('dosen_id'))
            ->mendatang()->get();
    }

    private function milik(Request $request, Jadwal $jadwal): void
    {
        abort_unless((int) $jadwal->mahasiswa_id === (int) $request->user()->id, 403);
    }

    public function edit(Request $request, Jadwal $jadwal)
    {
        $this->milik($request, $jadwal);
        abort_unless($jadwal->status === 'berikutnya', 403, 'Jadwal yang sudah selesai/batal tidak dapat diubah.');
        $mhs = $this->mhs($request);

        return view('mahasiswa.jadwal.form', [
            'mhs' => $mhs,
            'j' => $jadwal->load('lampiran'),
            'peran' => $mhs->pembimbing->firstWhere('dosen_id', $jadwal->dosen_id)?->peran ?? 'P1',
            'tahapan' => Tahapan::urut(),
            'tidakTersedia' => $this->tidakTersedia($mhs),
        ]);
    }

    public function update(Request $request, Jadwal $jadwal)
    {
        $this->milik($request, $jadwal);
        abort_unless($jadwal->status === 'berikutnya', 403);
        $mhs = $this->mhs($request);
        $data = $this->validasi($request, $mhs);
        $dosen = $mhs->dosen($data['peran']);

        $waktuBerubah = $jadwal->tanggal->format('Y-m-d') !== $data['tanggal'] || $jadwal->jamPendek() !== $data['jam'];
        $dicekUlang = $waktuBerubah || (int) $jadwal->dosen_id !== (int) $dosen->id;
        if ($dicekUlang && ($tolak = $this->cekBentrok($request, $dosen->id, $data['tanggal'], $data['jam'], [$jadwal->id]))) {
            return $tolak;
        }

        $jadwal->update([
            'dosen_id' => $dosen->id,
            'tahap_id' => $data['tahap_id'] ?? null,
            'tanggal' => $data['tanggal'],
            'jam' => $data['jam'],
            'metode' => $data['metode'],
            'lokasi_atau_link' => $data['lokasi_atau_link'] ?? null,
            'catatan' => $data['catatan'] ?? null,
            'reminder_email' => $request->boolean('reminder_email'),
            // Waktu/dosen berubah: kesediaan menunggu dinilai ulang dari isian terbaru
            'bersedia_menunggu' => $dicekUlang ? $request->boolean('konfirmasi_bentrok') : $jadwal->bersedia_menunggu,
        ] + ($waktuBerubah ? [
            'reminder_h1_at' => null, 'reminder_h0_at' => null,
            'minta_ubah_at' => null, 'minta_ubah_alasan' => null, // permintaan ubah dari dosen sudah dipenuhi
        ] : []));
        LampiranService::simpan($request->file('lampiran'), jadwalId: $jadwal->id);

        if ($waktuBerubah) {
            $this->beriTahuDosen($jadwal->fresh(['mahasiswa', 'dosen']), 'Perubahan jadwal bimbingan');
        }
        PengingatJadwal::kirimSegeraBilaPerlu($jadwal->fresh());

        return redirect()->route('mahasiswa.jadwal.index')->with('ok', 'Jadwal diperbarui.');
    }

    /** Batalkan jadwal mendatang, atau catat jadwal terlewat sebagai tidak terlaksana. */
    public function batal(Request $request, Jadwal $jadwal)
    {
        $this->milik($request, $jadwal);
        abort_unless($jadwal->status === 'berikutnya', 403);
        $terlewat = $jadwal->sudahLewat();

        $jadwal->update(['status' => 'batal']);
        $jadwal->load('mahasiswa', 'dosen');
        $waktu = $jadwal->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $jadwal->jamPendek() . ' WIB';
        Notifier::kirim(
            $jadwal->dosen->email,
            $terlewat ? 'Jadwal bimbingan tidak terlaksana' : 'Jadwal bimbingan dibatalkan',
            [$jadwal->mahasiswa->nama . ($terlewat ? ' mencatat bahwa jadwal bimbingan ' . $waktu . ' tidak terlaksana.' : ' membatalkan jadwal bimbingan ' . $waktu . '.')],
            $terlewat ? 'jadwal_tidak_terlaksana' : 'jadwal_batal',
        );

        return back()->with('ok', $terlewat ? 'Jadwal dicatat tidak terlaksana.' : 'Jadwal dibatalkan.');
    }

    private function beriTahuDosen(Jadwal $j, string $subjek): void
    {
        Notifier::kirim($j->dosen->email, $subjek . ' — ' . $j->mahasiswa->nama, [
            $j->mahasiswa->nama . ' mencatat jadwal bimbingan yang telah disepakati:',
            $j->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $j->jamPendek() . ' WIB (' . $j->metodeLabel() . ($j->lokasi_atau_link ? ' — ' . $j->lokasi_atau_link : '') . ').',
            $j->catatan ? 'Yang akan dibahas: ' . $j->catatan : '',
        ], 'jadwal_baru', aksi: ['label' => 'Lihat jadwal', 'url' => route('dosen.jadwal.index')]);
    }
}
