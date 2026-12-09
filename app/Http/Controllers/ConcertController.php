<?php

namespace App\Http\Controllers;

use App\Models\Concert;
use App\Support\ConcertDefaults;
use App\Support\ConcertPage;
use App\Support\Ticketing;
use Illuminate\Http\Request;

class ConcertController extends Controller
{
    public function show()
    {
        $live = Concert::live();

        if (!$live) {
            return response()->view('soon', ['theme' => Concert::adminTheme()], 200)
                ->header('Cache-Control', 'no-cache, must-revalidate');
        }

        $ticket = Ticketing::isSelling($live)
            ? ['label' => Ticketing::buttonLabel($live->ticketConfig()), 'url' => route('tickets.show')]
            : null;

        return ConcertPage::response($live->publishedContent(), false, null, $ticket);
    }

    public function icon(Request $request)
    {
        $p = ConcertDefaults::iconParams(Concert::adminTheme());
        $g = (string) $request->query('g', $p['g']);
        $b = '#' . substr(preg_replace('/[^0-9a-fA-F]/', '', (string) $request->query('b', $p['b'])), 0, 6);
        $c = '#' . substr(preg_replace('/[^0-9a-fA-F]/', '', (string) $request->query('c', $p['c'])), 0, 6);

        return response(ConcertDefaults::iconSvg($g, $b, $c), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => $request->has('g') ? 'public, max-age=604800' : 'public, max-age=3600',
        ]);
    }

    public function favicon()
    {
        return redirect()->route('icon', ConcertDefaults::iconParams(Concert::adminTheme()));
    }

    public function language(Request $request, string $lang)
    {
        $back = url()->previous();
        if (!$back || !str_starts_with($back, url('/')) || str_contains($back, '/bahasa/')) {
            $back = url('/');
        }

        return redirect($back)->withCookie(cookie('lang', $lang, 60 * 24 * 365, null, null, null, false));
    }
}
