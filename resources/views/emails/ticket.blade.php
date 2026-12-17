@php $title = trim($meta['title'] . ' ' . $meta['titleAccent']); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f3f1ec;font-family:Arial,Helvetica,sans-serif;color:#1d1a14">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden">
    <tr><td style="background:{{ $theme['bg'] }};padding:22px 28px;color:{{ $theme['accent'] }};font-size:15px;font-weight:bold">{{ $meta['brandName'] ?: config('app.name') }}</td></tr>
    <tr><td style="padding:28px">
      <p style="margin:0 0 6px;font-size:14px;color:#55504a">{{ __('Halo :name, pesananmu sudah terkonfirmasi.', ['name' => $order->name]) }}</p>
      <p style="margin:0 0 4px;font-size:20px;font-weight:bold">{{ $title }}</p>
      <p style="margin:0 0 18px;font-size:14px;color:#55504a">{{ trim($meta['date'] . ', ' . $meta['time'], ', ') }}@if ($meta['venue'])<br>{{ $meta['venue'] }}@endif</p>

      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin-bottom:18px">
        <tr><td style="padding:8px 0;border-bottom:1px solid #e6e2d8;color:#55504a">{{ __('Kode pesanan') }}</td><td style="padding:8px 0;border-bottom:1px solid #e6e2d8;text-align:right;font-weight:bold">{{ $order->code }}</td></tr>
        @foreach ($tickets as $t)
          <tr><td style="padding:8px 0;border-bottom:1px solid #e6e2d8">@if ($order->isFestival())<b>{{ collect($order->seats)->firstWhere('seat', $t->seat)['label'] ?? $t->category }}</b>@else{{ __('Kursi') }} <b>{{ $t->seat }}</b>@endif</td><td style="padding:8px 0;border-bottom:1px solid #e6e2d8;text-align:right;font-family:monospace">{{ $t->ticket_code }}</td></tr>
        @endforeach
        @if ($order->total > 0)
          <tr><td style="padding:8px 0;color:#55504a">{{ __('Total') }}</td><td style="padding:8px 0;text-align:right;font-weight:bold">{{ \App\Support\Ticketing::rupiah($order->total) }}</td></tr>
        @endif
      </table>

      <p style="margin:0 0 18px"><a href="{{ $order->url() }}" style="display:inline-block;background:#1d1a14;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:999px;font-size:14px;font-weight:bold">{{ __('Buka e-tiket') }}</a></p>
      <p style="margin:0;font-size:13px;color:#55504a">{{ $order->isFestival() ? __('Tunjukkan QR code di halaman e-tiket saat masuk. Satu QR untuk satu orang.') : __('Tunjukkan QR code di halaman e-tiket saat masuk. Satu QR untuk satu kursi.') }}</p>
    </td></tr>
  </table>
</body>
</html>
