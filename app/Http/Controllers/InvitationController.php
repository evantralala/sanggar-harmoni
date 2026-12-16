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
            'rsvpOpen' => Invitations::rsvpOpen($concert, $data),
            'rsvpMax' => $settings['rsvpMax'],
            'editing' => $request->boolean('ubah') || $guest->rsvp === null,
        ])->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function rsvp(Request $request, string $slug)
    {
        $guest = Invitation::query()->where('slug', $slug)->with('concert')->firstOrFail();
        $concert = $guest->concert;
        $back = route('invitations.show', $slug) . '#rsvp';

        if (!Invitations::rsvpOpen($concert, $concert->publishedContent())) {
            return redirect()->to($back)->withErrors(['rsvp' => __('Konfirmasi kehadiran sudah ditutup.')]);
        }

        $max = Invitations::settings($concert)['rsvpMax'];
        $data = $request->validate([
            'rsvp' => ['required', 'in:yes,no'],
            'count' => ['nullable', 'integer', 'min:1', 'max:' . $max],
        ], [
            'rsvp.required' => __('Pilih hadir atau tidak hadir.'),
            'count.max' => __('Maksimal :n orang.', ['n' => $max]),
        ]);

        $yes = $data['rsvp'] === 'yes';
        $guest->forceFill([
            'rsvp' => $data['rsvp'],
            'rsvp_count' => $yes ? (int) ($data['count'] ?? 1) : 0,
            'rsvp_at' => now(),
        ])->save();

        return redirect()->to($back);
    }
}
