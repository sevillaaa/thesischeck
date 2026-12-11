<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\DaftarPembimbing;
use App\Models\ImporPembimbing;
use App\Models\User;
use App\Services\PenugasanPembimbing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Impor daftar pembimbing hasil plotting (dilakukan di luar ThesisCheck).
 * Format CSV: NIM, Nama, Email Pembimbing 1, Email Pembimbing 2
 *
 * Impor TIDAK membuat akun. Daftar disimpan sebagai acuan (tabel daftar_pembimbing);
 * pasangan P1/P2 dipasang otomatis untuk mahasiswa & dosen yang sudah registrasi,
 * dan sisanya menyusul begitu mereka registrasi dan memverifikasi email.
 */
class ImporController extends Controller
{
    public function form(Request $request)
    {
        $pratinjau = $request->session()->get('impor_pratinjau');

        return view('koordinator.impor', [
            'aktif' => ImporPembimbing::with('koordinator')->latest()->first(),
            'jumlahDaftar' => DaftarPembimbing::count(),
            'pratinjau' => $pratinjau,
            'menunggu' => $pratinjau ? collect() : PenugasanPembimbing::belumLengkap(),
        ]);
    }

    public function template()
    {
        $dd = config('thesischeck.domain_dosen');
        $csv = "NIM,Nama,Email Pembimbing 1,Email Pembimbing 2\n"
            . "231402099,Andi Pratama,niskarto@{$dd},maya.sari@{$dd}\n"
            . "231402150,Contoh Mahasiswa,ahmad.r@{$dd},niskarto@{$dd}\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_daftar_pembimbing.csv"',
        ]);
    }

    private static function norm(?string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
    }

    public function pratinjau(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [], ['file' => 'File daftar pembimbing']);
        $file = $request->file('file');

        $isi = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($file->getRealPath())); // buang BOM
        $baris = preg_split('/\r\n|\r|\n/', trim($isi));
        if (count($baris) && str_starts_with(strtolower($baris[0]), 'sep=')) {
            array_shift($baris);
        }
        if (count($baris) < 2) {
            return back()->with('err', 'File kosong atau hanya berisi header.');
        }
        $delim = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';

        // Peta header (nama kolom fleksibel)
        $header = array_map(fn ($h) => str_replace([' ', '_', '.', '-'], '', self::norm($h)), str_getcsv(array_shift($baris), $delim));
        $alias = [
            'nim' => ['nim'],
            'nama' => ['nama', 'namamahasiswa'],
            'p1' => ['emailpembimbing1', 'pembimbing1', 'emailp1', 'p1', 'emaildospem1', 'dospem1'],
            'p2' => ['emailpembimbing2', 'pembimbing2', 'emailp2', 'p2', 'emaildospem2', 'dospem2'],
        ];
        $idx = [];
        foreach ($alias as $key => $nama) {
            foreach ($nama as $a) {
                if (($pos = array_search($a, $header, true)) !== false) {
                    $idx[$key] = $pos;
                    break;
                }
            }
            if (! isset($idx[$key])) {
                return back()->with('err', 'Kolom wajib tidak ditemukan. Header harus memuat: NIM, Nama, Email Pembimbing 1, Email Pembimbing 2.');
            }
        }

        $domainDosen = '@' . mb_strtolower(config('thesischeck.domain_dosen'));
        $nonMhs = User::where('role', '!=', 'mahasiswa')->whereNotNull('nim')->pluck('nim')->all();
        $acuan = DaftarPembimbing::all()->keyBy('nim');
        $namaDosen = User::where('role', 'dosen')->get()->mapWithKeys(fn ($d) => [mb_strtolower($d->email) => $d->nama]);

        $rows = [];
        $dilihat = [];
        foreach ($baris as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $c = str_getcsv($line, $delim);
            $get = fn ($k) => trim($c[$idx[$k]] ?? '');
            $r = [
                'no' => $i + 2,
                'nim' => $get('nim'), 'nama' => $get('nama'),
                'p1' => mb_strtolower($get('p1')), 'p2' => mb_strtolower($get('p2')),
                'errors' => [], 'perubahan' => [], 'baru' => false,
            ];

            if (! preg_match('/^\d{6,20}$/', $r['nim'])) {
                $r['errors'][] = 'NIM tidak valid';
            } elseif (isset($dilihat[$r['nim']])) {
                $r['errors'][] = 'NIM duplikat di file';
            } elseif (in_array($r['nim'], $nonMhs, true)) {
                $r['errors'][] = 'NIM milik akun non-mahasiswa';
            }
            $dilihat[$r['nim']] = true;
            if ($r['nama'] === '') {
                $r['errors'][] = 'Nama kosong';
            }
            foreach (['p1' => 'P1', 'p2' => 'P2'] as $k => $lbl) {
                if (! filter_var($r[$k], FILTER_VALIDATE_EMAIL)) {
                    $r['errors'][] = "Email {$lbl} tidak valid";
                } elseif (! str_ends_with($r[$k], $domainDosen)) {
                    $r['errors'][] = "Email {$lbl} harus email dosen ({$domainDosen})";
                }
            }
            if ($r['p1'] !== '' && $r['p1'] === $r['p2']) {
                $r['errors'][] = 'P1 dan P2 tidak boleh dosen yang sama';
            }

            if (! $r['errors']) {
                $lama = $acuan->get($r['nim']);
                if (! $lama) {
                    $r['baru'] = true;
                } else {
                    if (mb_strtolower($lama->email_p1) !== $r['p1']) {
                        $r['perubahan'][] = 'P1: ' . ($namaDosen[mb_strtolower($lama->email_p1)] ?? $lama->email_p1) . ' → ' . ($namaDosen[$r['p1']] ?? $r['p1']);
                    }
                    if (mb_strtolower($lama->email_p2) !== $r['p2']) {
                        $r['perubahan'][] = 'P2: ' . ($namaDosen[mb_strtolower($lama->email_p2)] ?? $lama->email_p2) . ' → ' . ($namaDosen[$r['p2']] ?? $r['p2']);
                    }
                }
                $r['terdaftar'] = PenugasanPembimbing::cekTerdaftar($r['nim'], $r['p1'], $r['p2']);
            }
            $r['p1_nama'] = $namaDosen[$r['p1']] ?? null;
            $r['p2_nama'] = $namaDosen[$r['p2']] ?? null;
            $rows[] = $r;
        }

        $valid = collect($rows)->filter(fn ($r) => ! $r['errors']);
        $request->session()->put('impor_pratinjau', [
            'nama_file' => $file->getClientOriginalName(),
            'rows' => $rows,
            'error' => count($rows) - $valid->count(),
            'jumlah_baru' => $valid->where('baru', true)->count(),
            'jumlah_berubah' => $valid->filter(fn ($r) => $r['perubahan'])->count(),
            'jumlah_menunggu' => $valid->filter(fn ($r) => in_array(false, $r['terdaftar'], true))->count(),
        ]);

        return redirect()->route('koordinator.impor.form');
    }

    public function terapkan(Request $request)
    {
        $p = $request->session()->get('impor_pratinjau');
        if (! $p) {
            return redirect()->route('koordinator.impor.form')->with('err', 'Unggah file terlebih dahulu.');
        }
        if ($request->boolean('batal')) {
            $request->session()->forget('impor_pratinjau');
            return redirect()->route('koordinator.impor.form');
        }
        if ($p['error'] > 0) {
            return back()->with('err', 'Perbaiki baris yang error lalu unggah ulang.');
        }

        $hasil = ['lengkap' => 0, 'sebagian' => 0, 'menunggu' => 0];
        DB::transaction(function () use ($p, $request, &$hasil) {
            $impor = ImporPembimbing::create([
                'koordinator_id' => $request->user()->id,
                'nama_file' => $p['nama_file'],
                'jumlah_baris' => count($p['rows']),
            ]);
            foreach ($p['rows'] as $r) {
                $d = DaftarPembimbing::updateOrCreate(['nim' => $r['nim']], [
                    'nama' => $r['nama'], 'email_p1' => $r['p1'], 'email_p2' => $r['p2'], 'impor_id' => $impor->id,
                ]);
                $hasil[PenugasanPembimbing::terapkan($d)]++;
            }
        });

        $request->session()->forget('impor_pratinjau');

        $pesan = 'Daftar pembimbing disimpan (' . count($p['rows']) . ' mahasiswa). '
            . $hasil['lengkap'] . ' pasangan langsung terpasang';
        if ($hasil['sebagian'] + $hasil['menunggu'] > 0) {
            $pesan .= ', ' . ($hasil['sebagian'] + $hasil['menunggu']) . ' menunggu mahasiswa/dosen registrasi — akan terpasang otomatis setelah mereka memverifikasi email';
        }

        return redirect()->route('koordinator.impor.form')->with('ok', $pesan . '.');
    }
}
