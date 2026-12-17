<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Support\ConcertDefaults;
use App\Support\Ticketing;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function index()
    {
        $events = Concert::query()->orderByDesc('is_live')->orderByDesc('updated_at')->get();

        return view('admin.events', [
            'theme' => Concert::adminTheme(),
            'events' => $events,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:120']], [
            'name.required' => __('Nama event wajib diisi.'),
            'name.max' => __('Nama event maksimal 120 karakter.'),
        ]);

        $from = $request->input('from', 'blank');

        $tickets = null;
        if ($from === 'blank') {
            $data = Concert::withIdentity(ConcertDefaults::blank());
        } elseif (is_string($from) && str_starts_with($from, 'tpl:')) {
            $data = ConcertDefaults::template(substr($from, 4));
            if (!$data) {
                return back()->withErrors(['from' => __('Template tidak ditemukan.')])->withInput();
            }
            $data = Concert::withIdentity($data);
            $tickets = ConcertDefaults::templateTickets(substr($from, 4));
        } else {
            $source = Concert::query()->find((int) $from);
            if (!$source) {
                return back()->withErrors(['from' => __('Event sumber tidak ditemukan.')]);
            }
            $data = $source->content();
        }

        $event = Concert::create([
            'name' => trim($request->input('name')),
            'data' => ConcertDefaults::normalize($data),
            'is_live' => false,
        ]);
        $type = $request->input('type') === 'festival' ? 'festival' : 'seated';
        if ($type === 'festival' && ($tickets['type'] ?? '') !== 'festival') $tickets = Ticketing::festivalDefault();
        if ($type === 'seated' && ($tickets['type'] ?? '') === 'festival') $tickets = null;
        if ($tickets) $event->forceFill(['tickets' => $tickets])->save();

        return redirect()->route('admin.edit', $event)->with('status', __('Event dibuat. Belum tayang sampai kamu tekan Tayangkan.'));
    }

    public function publish(Request $request, Concert $concert)
    {
        DB::transaction(function () use ($concert) {
            Concert::query()->whereKeyNot($concert->id)->where('is_live', true)->update(['is_live' => false]);
            $concert->forceFill([
                'published_data' => $concert->content(),
                'is_live' => true,
                'published_at' => now(),
            ])->save();
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Sudah tayang'), 'live' => true, 'unpublished' => false]);
        }
        return back()->with('status', __('":name" sekarang tayang.', ['name' => $concert->label()]));
    }

    public function unpublish(Concert $concert)
    {
        $concert->forceFill(['is_live' => false])->save();

        return back()->with('status', __('":name" tidak lagi tayang. Website menampilkan Segera hadir.', ['name' => $concert->label()]));
    }

    public function qr(Request $request, string $format)
    {
        $url = rtrim(url('/'), '/');
        $headers = ['Cache-Control' => 'no-store'];
        $name = 'qr-' . (parse_url($url, PHP_URL_HOST) ?: 'website');

        if ($format === 'png' && function_exists('imagecreate')) {
            $matrix = QrCode::matrix($url);
            $scale = 20;
            $quiet = 4;
            $size = (count($matrix) + $quiet * 2) * $scale;
            $img = imagecreate($size, $size);
            imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            foreach ($matrix as $y => $row) {
                foreach ($row as $x => $on) {
                    if ($on) {
                        $px = ($x + $quiet) * $scale;
                        $py = ($y + $quiet) * $scale;
                        imagefilledrectangle($img, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
                    }
                }
            }
            ob_start();
            imagepng($img);
            $png = ob_get_clean();

            return response($png, 200, $headers + [
                'Content-Type' => 'image/png',
                'Content-Disposition' => 'attachment; filename="' . $name . '.png"',
            ]);
        }

        $headers['Content-Type'] = 'image/svg+xml';
        if ($request->boolean('unduh')) {
            $headers['Content-Disposition'] = 'attachment; filename="' . $name . '.svg"';
        }

        return response(QrCode::svg($url), 200, $headers);
    }

    public function destroy(Concert $concert)
    {
        if ($concert->is_live) {
            return back()->withErrors(['event' => __('Event yang sedang tayang tidak bisa dihapus. Hentikan tayang dulu.')]);
        }
        if ($concert->orders()->whereIn('status', ['paid', 'confirmed'])->exists()) {
            return back()->withErrors(['event' => __('Event ini punya pesanan tiket. Batalkan semua pesanan dulu.')]);
        }
        $name = $concert->label();
        $concert->delete();

        return redirect()->route('admin.events')->with('status', __('":name" dihapus.', ['name' => $name]));
    }
}
