@php use App\Support\Status; @endphp
<div class="tbl-wrap">
  <table class="tbl" style="min-width:780px">
    <thead><tr><th>Mahasiswa</th><th>Peran Anda</th><th>Tahap</th><th style="width:200px">Progress</th><th>Check-In terakhir</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($bimbingan as $p)
      <tr>
        <td><a href="{{ route('dosen.mahasiswa.show', $p->mahasiswa_id) }}" class="semibold" style="color:inherit">{{ $p->mhs->user->nama }}</a><div class="xs muted">{{ $p->mhs->user->nim }}</div></td>
        <td><span class="badge {{ $p->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $p->peran }}</span></td>
        <td>{{ $p->mhs->tahap->nama }}</td>
        <td><div class="bar {{ in_array($p->status, ['macet', 'perlu_perhatian']) ? 'amber' : '' }}"><div style="width:{{ $p->mhs->progressPersen() }}%"></div></div></td>
        <td>{{ $p->mhs->latestCheckIn ? Status::hariLabel($p->hari) : 'Belum ada' }}</td>
        <td><span class="badge {{ Status::badge($p->status) }}">{{ Status::label($p->status) }}</span></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">Belum ada mahasiswa bimbingan.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
