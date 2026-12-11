<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Tahapan;
use App\Services\LampiranService;
use App\Services\Notifier;
use App\Services\PengingatJadwal;
use App\Services\TindakLanjutOtomatis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CheckInController extends Controller
{
    private function mhs(Request $request): Mahasiswa
    {
        return Mahasiswa::with(['tahap', 'pembimbing.dosen'])->findOrFail($request->user()->id);
    }

    public function create(Request $request)
    {
        $mhs = $this->mhs($request);
        if ($mhs->pembimbing->isEmpty()) {
            return redirect()->route('mahasiswa.dashboard')->with('err', 'Pembimbing Anda belum diimpor oleh koordinator. Check-In belum bisa dilakukan.');
        }

        // Dari tombol "Sudah terlaksana" pada jadwal terlewat: isi awal mengikuti jadwal itu.
        // Saat Check-In disimpan, jadwal tersebut otomatis tercatat selesai (lihat store()).
        $isian = ['tanggal' => today(), 'tahap_id' => $mhs->tahap_id, 'peran' => 'P1'];
        $dariJadwal = null;
        if ($request->filled('jadwal')) {
            $dariJadwal = Jadwal::where('mahasiswa_id', $mhs->user_id)->where('status', 'berikutnya')
                ->find((int) $request->query('jadwal'));
            if ($dariJadwal && $dariJadwal->sudahLewat()) {
                $isian = [
                    'tanggal' => $dariJadwal->tanggal,
                    'tahap_id' => $dariJadwal->tahap_id ?: $mhs->tahap_id,
                    'peran' => $mhs->pembimbing->firstWhere('dosen_id', $dariJadwal->dosen_id)?->peran ?? 'P1',
                    'yang_dibahas' => $dariJadwal->catatan,
                ];
            } else {
                $dariJadwal = null;
            }
        }

        return view('mahasiswa.checkin-form', [
            'mhs' => $mhs,
            'c' => new CheckIn($isian),
            'tahapan' => Tahapan::where('urutan', '<=', $mhs->tahap->urutan)->orderByDesc('urutan')->get(),
            'dariJadwal' => $dariJadwal,
        ]);
    }

    private function rules(Mahasiswa $mhs, bool $denganJadwal): array
    {
        $rules = [
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'peran' => ['required', Rule::in($mhs->pembimbing->pluck('peran')->all())],
            'tahap_id' => ['required', Rule::exists('tahapan', 'id')->where(fn ($q) => $q->where('urutan', '<=', $mhs->tahap->urutan))],
            'yang_dibahas' => ['required', 'string', 'max:5000'],
            'catatan_revisi' => ['nullable', 'string', 'max:5000'],
        ] + LampiranService::rules();

        if ($denganJadwal) {
            $rules += [
                'jadwal_tanggal' => ['nullable', 'date', 'after_or_equal:today', 'required_with:jadwal_jam'],
                'jadwal_jam' => ['nullable', 'date_format:H:i', 'required_with:jadwal_tanggal'],
                'jadwal_metode' => ['nullable', 'in:tatap_muka,daring'],
                'jadwal_lokasi' => ['nullable', 'string', 'max:255'],
            ];
        }
        return $rules;
    }

    private const NAMA = [
        'tanggal' => 'Tanggal bimbingan', 'peran' => 'Bimbingan dengan', 'tahap_id' => 'Tahap',
        'yang_dibahas' => 'Ringkasan yang dibahas', 'lampiran.*' => 'Lampiran',
        'jadwal_tanggal' => 'Tanggal jadwal berikutnya', 'jadwal_jam' => 'Jam jadwal berikutnya',
    ];

    public function store(Request $request)
    {
        $mhs = $this->mhs($request);
        $data = $request->validate($this->rules($mhs, true), [], self::NAMA);
        $dosen = $mhs->dosen($data['peran']);

        // Jadwal berikutnya (opsional): dosen tidak tersedia -> ditolak
        if (! empty($data['jadwal_tanggal'])
            && ($pesan = JadwalController::pesanTidakTersedia($dosen->id, $data['jadwal_tanggal'], $data['jadwal_jam']))) {
            return back()->withInput()->withErrors(['jadwal_jam' => $pesan]);
        }

        // Jadwal berikutnya (opsional): cek bentrok dengan jadwal lain dosen yang sama
        if (! empty($data['jadwal_tanggal']) && ! $request->boolean('konfirmasi_bentrok')) {
            $bentrok = Jadwal::cariBentrok($dosen->id, $data['jadwal_tanggal'], $data['jadwal_jam']);
            if ($bentrok->isNotEmpty()) {
                return back()->withInput()->with('bentrok', $bentrok->map(fn ($j) => $j->jamPendek())->unique()->sort()->values()->all());
            }
        }

        $jadwalBaru = null;
        DB::transaction(function () use ($request, $mhs, $data, $dosen, &$jadwalBaru) {
            $c = CheckIn::create([
                'mahasiswa_id' => $mhs->user_id,
                'dosen_id' => $dosen->id,
                'peran' => $data['peran'],
                'tahap_id' => $data['tahap_id'],
                'tanggal' => $data['tanggal'],
                'yang_dibahas' => $data['yang_dibahas'],
                'catatan_revisi' => $data['catatan_revisi'] ?? null,
                'status' => 'menunggu',
            ]);
            LampiranService::simpan($request->file('lampiran'), checkInId: $c->id);

            // Jadwal sebelumnya dengan dosen ini yang sudah lewat dianggap selesai
            Jadwal::where('mahasiswa_id', $mhs->user_id)->where('dosen_id', $dosen->id)
                ->where('status', 'berikutnya')->whereDate('tanggal', '<=', $data['tanggal'])
                ->update(['status' => 'selesai']);

            // Opsional: catat jadwal bimbingan berikutnya
            if (! empty($data['jadwal_tanggal'])) {
                $jadwalBaru = Jadwal::create([
                    'mahasiswa_id' => $mhs->user_id,
                    'dosen_id' => $dosen->id,
                    'tahap_id' => $data['tahap_id'],
                    'tanggal' => $data['jadwal_tanggal'],
                    'jam' => $data['jadwal_jam'],
                    'metode' => $data['jadwal_metode'] ?? 'tatap_muka',
                    'lokasi_atau_link' => $data['jadwal_lokasi'] ?? null,
                    'reminder_email' => $request->boolean('jadwal_reminder'),
                    'bersedia_menunggu' => $request->boolean('konfirmasi_bentrok'),
                ]);
            }

            // Tindak lanjut koordinator dengan tenggat -> selesai otomatis bila Check-In sebelum tenggat
            TindakLanjutOtomatis::setelahCheckIn($c);

            $mhs->load(Mahasiswa::eagerUmum());
            $mhs->update(['status_cache' => $mhs->hitungStatus()]);
        });

        if ($jadwalBaru) {
            PengingatJadwal::kirimSegeraBilaPerlu($jadwalBaru);
        }

        Notifier::kirim($dosen->email, 'Check-In baru dari ' . $request->user()->nama, [
            'Mahasiswa ' . $request->user()->nama . ' (NIM ' . $request->user()->nim . ') mencatat Check-In bimbingan dengan Anda sebagai ' . ($data['peran'] === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2') . '.',
            'Ringkasan: ' . $data['yang_dibahas'],
            'Silakan validasi melalui dashboard ThesisCheck.',
        ], 'checkin_baru', aksi: ['label' => 'Buka dashboard', 'url' => route('dosen.dashboard')]);

        return redirect()->route('mahasiswa.dashboard')->with('ok', 'Check-In terkirim. Menunggu validasi ' . $dosen->nama . '.');
    }

    private function milik(Request $request, CheckIn $checkIn): void
    {
        abort_unless((int) $checkIn->mahasiswa_id === (int) $request->user()->id, 403);
    }

    public function edit(Request $request, CheckIn $checkIn)
    {
        $this->milik($request, $checkIn);
        if ($checkIn->status === 'disetujui') {
            return redirect()->route('checkin.show', $checkIn)->with('err', 'Check-In yang sudah disetujui tidak dapat diubah.');
        }
        $mhs = $this->mhs($request);
        $checkIn->load('lampiran');

        return view('mahasiswa.checkin-form', [
            'mhs' => $mhs,
            'c' => $checkIn,
            'tahapan' => Tahapan::where('urutan', '<=', $mhs->tahap->urutan)->orderByDesc('urutan')->get(),
        ]);
    }

    /** Ubah catatan (mis. setelah dosen meminta perbaikan) -> kembali menunggu validasi. */
    public function update(Request $request, CheckIn $checkIn)
    {
        $this->milik($request, $checkIn);
        abort_if($checkIn->status === 'disetujui', 403);
        $mhs = $this->mhs($request);
        $data = $request->validate($this->rules($mhs, false), [], self::NAMA);
        $dosen = $mhs->dosen($data['peran']);
        $dariPerbaikan = $checkIn->status === 'perlu_perbaikan';

        $checkIn->update([
            'dosen_id' => $dosen->id,
            'peran' => $data['peran'],
            'tahap_id' => $data['tahap_id'],
            'tanggal' => $data['tanggal'],
            'yang_dibahas' => $data['yang_dibahas'],
            'catatan_revisi' => $data['catatan_revisi'] ?? null,
            'status' => 'menunggu',
        ]);
        LampiranService::simpan($request->file('lampiran'), checkInId: $checkIn->id);

        if ($dariPerbaikan) {
            Notifier::kirim($dosen->email, 'Catatan Check-In telah diperbaiki', [
                $request->user()->nama . ' telah memperbaiki catatan Check-In tanggal ' . $checkIn->tanggal->translatedFormat('d M Y') . '.',
                'Silakan validasi kembali melalui ThesisCheck.',
            ], 'checkin_diperbaiki', aksi: ['label' => 'Lihat Check-In', 'url' => route('checkin.show', $checkIn)]);
        }

        return redirect()->route('checkin.show', $checkIn)->with('ok', 'Check-In diperbarui dan menunggu validasi kembali.');
    }
}
