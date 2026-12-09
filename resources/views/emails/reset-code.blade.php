@php $t = $theme; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f3f1ec;font-family:Arial,Helvetica,sans-serif;color:#1d1a14">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:460px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:{{ $t['bg'] }};padding:22px 28px;color:{{ $t['accent'] }};font-size:15px;font-weight:bold">{{ config('app.name') }}</td></tr>
    <tr><td style="padding:28px">
      <p style="margin:0 0 14px;font-size:16px">{{ __('Kode untuk reset password admin:') }}</p>
      <p style="margin:0 0 18px;font-size:34px;font-weight:bold;letter-spacing:8px;color:#1d1a14">{{ $code }}</p>
      <p style="margin:0 0 10px;font-size:14px;color:#55504a">{{ __('Kode berlaku :n menit dan hanya bisa dipakai sekali.', ['n' => $minutes]) }}</p>
      <p style="margin:0;font-size:14px;color:#55504a">{{ __('Kalau kamu tidak meminta reset password, abaikan email ini. Password tidak berubah.') }}</p>
    </td></tr>
  </table>
</body>
</html>
