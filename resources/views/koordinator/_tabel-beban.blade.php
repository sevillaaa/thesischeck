<div class="tbl-wrap">
  <table class="tbl" style="min-width:640px">
    <thead><tr><th>Dosen</th><th>Pembimbing 1</th><th>Pembimbing 2</th><th>Total</th><th style="width:240px">Sebaran beban</th></tr></thead>
    <tbody>
    @forelse ($beban as $b)
      <tr>
        <td><span class="semibold">{{ $b->dosen->nama }}</span></td>
        <td>{{ $b->p1 }}</td>
        <td>{{ $b->p2 }}</td>
        <td class="bold">{{ $b->total }}</td>
        <td><div class="bar" style="height:8px"><div style="width:{{ $b->persen }}%"></div></div></td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted">Belum ada data dosen. Impor daftar pembimbing terlebih dahulu.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
