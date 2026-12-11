<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\Tahapan;
use App\Models\TindakLanjut;
use App\Services\Monitoring;
use App\Support\Status;

/**
 * Laporan rekap. "Excel" = CSV (terbuka langsung di Excel),
 * "PDF" = halaman siap cetak (gunakan Print → Save as PDF di browser).
 */
class LaporanController extends Controller
{
    public const JENIS = [
        'status' => ['Rekap Status Bimbingan', 'Status seluruh mahasiswa: aktif, perlu perhatian, macet, dalam intervensi, per tahap.'],
        'deteksi-dini' => ['Rekap Deteksi Dini', 'Daftar mahasiswa macet/terancam beserta riwayat tindak lanjut.'],
        'beban-dosen' => ['Rekap Beban Dosen', 'Jumlah mahasiswa bimbingan tiap dosen sebagai Pembimbing 1 dan 2.'],
        'tahapan' => ['Rekap Sebaran Tahap', 'Jumlah mahasiswa per tahap dan status — bahan indikator akreditasi.'],
    ];

    public function index()
    {
        return view('koordinator.laporan', ['jenis' => self::JENIS, 'kpi' => Monitoring::kpi(Monitoring::mahasiswa())]);
    }

    private function data(string $jenis): array
    {
        $tgl = fn ($d) => $d ? $d->format('d/m/Y') : '-';

        switch ($jenis) {
            case 'status':
                $rows = Monitoring::mahasiswa()->map(fn ($m) => [
                    $m->user->nim, $m->user->nama, $m->tahap->nama, $m->dosen('P1')?->nama ?? '-', $m->dosen('P2')?->nama ?? '-',
                    Status::exumLabel($m->status_exum), $tgl($m->latestCheckIn?->tanggal), $m->latestCheckIn ? $m->hari : '-', Status::label($m->status_hitung),
                ]);
                return [['NIM', 'Nama', 'Tahap', 'Pembimbing 1', 'Pembimbing 2', 'Exum', 'Check-In terakhir', 'Hari', 'Status'], $rows->all()];

            case 'deteksi-dini':
                $list = Monitoring::mahasiswa()->where('status_hitung', '!=', Status::AKTIF)->sortByDesc('hari');
                $tl = TindakLanjut::whereIn('mahasiswa_id', $list->pluck('user_id'))->orderBy('created_at')->get()->groupBy('mahasiswa_id');
                $rows = $list->map(fn ($m) => [
                    $m->user->nim, $m->user->nama, $m->dosen('P1')?->nama ?? '-', $m->tahap->nama, $m->hari, Status::label($m->status_hitung),
                    ($tl[$m->user_id] ?? collect())->map(fn ($t) => $t->created_at->format('d/m/Y') . ' ' . $t->jenisLabel() . ($t->kehadiran ? ' - ' . $t->kehadiranLabel() : '') . ' (' . $t->status . ')')->implode('; ') ?: '-',
                ]);
                return [['NIM', 'Nama', 'Pembimbing 1', 'Tahap', 'Hari tanpa Check-In', 'Status', 'Riwayat tindak lanjut'], $rows->values()->all()];

            case 'beban-dosen':
                $rows = Monitoring::bebanDosen()->map(fn ($b) => [$b->dosen->nip ?? '-', $b->dosen->nama, $b->p1, $b->p2, $b->total]);
                return [['NIP', 'Dosen', 'Pembimbing 1', 'Pembimbing 2', 'Total'], $rows->all()];

            default: // tahapan
                $semua = Monitoring::mahasiswa();
                $rows = Tahapan::urut()->map(function ($t) use ($semua) {
                    $g = $semua->where('tahap_id', $t->id);
                    return [$t->urutan, $t->nama, $g->count(),
                        $g->where('status_hitung', Status::AKTIF)->count(), $g->where('status_hitung', Status::PERLU_PERHATIAN)->count(),
                        $g->where('status_hitung', Status::MACET)->count(), $g->where('status_hitung', Status::DALAM_INTERVENSI)->count(),
                        $semua->count() ? round($g->count() / $semua->count() * 100, 1) . '%' : '0%'];
                });
                $rows->push(['', 'TOTAL', $semua->count(), '', '', '', '', '100%']);
                return [['No', 'Tahap', 'Jumlah', 'Aktif', 'Perlu perhatian', 'Macet', 'Dalam intervensi', 'Persentase'], $rows->all()];
        }
    }

    public function ekspor(string $jenis, string $format)
    {
        [$judul, $ket] = self::JENIS[$jenis];
        [$header, $rows] = $this->data($jenis);

        if ($format === 'pdf') {
            return view('koordinator.laporan-cetak', compact('judul', 'ket', 'header', 'rows'));
        }

        $out = fopen('php://temp', 'r+');
        fwrite($out, "sep=;\n");
        fputcsv($out, $header, ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map(fn ($v) => str_replace(['–', '—'], '-', (string) $v), $r), ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $nama = 'thesischeck_' . str_replace('-', '_', $jenis) . '_' . now()->format('Ymd') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nama . '"',
        ]);
    }
}
