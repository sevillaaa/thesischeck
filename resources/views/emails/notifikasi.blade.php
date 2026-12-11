<!doctype html>
<html lang="id">
<body style="margin:0;background:#F4F6F4;font-family:Arial,Helvetica,sans-serif;color:#1F2937">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#F4F6F4;padding:24px 0">
  <tr><td align="center">
    <table width="560" cellpadding="0" cellspacing="0" role="presentation" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #E6EAE6">
      <tr><td style="background:#014A2B;padding:16px 24px;color:#ffffff;font-size:18px;font-weight:bold">
        <span style="display:inline-block;background:#F6B400;color:#014A2B;border-radius:6px;padding:4px 8px;margin-right:8px">TC</span>ThesisCheck
      </td></tr>
      <tr><td style="padding:24px">
        <h2 style="margin:0 0 14px;font-size:18px;color:#014A2B">{{ $subjek }}</h2>
        @foreach (array_filter($baris, fn ($b) => trim((string) $b) !== '') as $b)
          <p style="margin:0 0 12px;font-size:14px;line-height:1.6;white-space:pre-line">{{ $b }}</p>
        @endforeach
        @if ($aksi)
          <p style="margin:20px 0 0"><a href="{{ $aksi['url'] }}" style="display:inline-block;background:#00703C;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px">{{ $aksi['label'] }}</a></p>
        @endif
      </td></tr>
      <tr><td style="padding:14px 24px;background:#F8FAF8;font-size:12px;color:#6B7280">
        Email otomatis dari ThesisCheck — Program Studi Teknologi Informasi USU. Mohon tidak membalas email ini.
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
