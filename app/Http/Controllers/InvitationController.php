<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Support\ConcertDefaults;
use App\Support\Invitations;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $guest = Invitation::query()->where('slug', $slug)->with('concert')->firstOrFail();
        $concert = $guest->concert;
        $data = $concert->publishedContent();

        if (!$request->user() && !Invitations::isBot($request->userAgent())) {
            Invitation::query()->whereKey($guest->id)->increment('opens', 1, ['opened_at' => now()]);
        }

        $settings = Invitations::settings($concert);
        $theme = Invitations::theme($concert, $data);
        $m = $data['meta'];
        $d = $settings['details'];
        $ev = $d ? [
            'title' => $d['title'], 'accent' => '', 'subtitle' => $d['subtitle'], 'date' => $d['date'], 'time' => $d['time'],
            'doors' => '', 'venue' => $d['venue'], 'address' => $d['address'], 'maps' => $d['mapsUrl'],
        ] : [
            'title' => $m['title'], 'accent' => $m['titleAccent'], 'subtitle' => $m['subtitle'], 'date' => $m['date'], 'time' => $m['time'],
            'doors' => $m['doorsOpen'], 'venue' => $m['venue'], 'address' => $m['venueAddress'], 'maps' => $m['mapsUrl'],
        ];

        return response()->view('invitation', [
            'guest' => $guest,
            'data' => $data,
            'theme' => $theme,
            'ev' => $ev,
            'rundown' => $settings['rundown'],
            'fontsUrl' => ConcertDefaults::fontsUrl($theme),
            'inv' => Invitations::render(Invitations::templateFor($concert), $guest->name),
            'eventUrl' => $concert->is_live ? route('home') : null,
        ])->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
