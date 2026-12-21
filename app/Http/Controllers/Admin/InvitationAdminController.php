<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Support\ConcertDefaults;
use App\Support\Invitations;
use App\Support\InviteTickets;
use App\Support\Seating;
use App\Support\Ticketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvitationAdminController extends Controller
{
    public function index(Request $request, Concert $concert)
    {
        $search = trim((string) $request->query('q', ''));
        $guests = $concert->invitations()
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%');
            })
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $total = $concert->invitations()->count();
        $opened = $concert->invitations()->where('opens', '>', 0)->count();
        $template = Invitations::templateFor($concert);
        $content = $concert->publishedContent();
        $settings = Invitations::settings($concert);
        $event = $settings['details']['title'] ?? '';
        $event = $event !== '' ? $event : (trim($content['meta']['title'] . ' ' . $content['meta']['titleAccent']) ?: $concert->label());
        $fresh = $request->boolean('baru');

        $created = collect();
        if ($ids = session('created')) {
            $created = Invitation::query()->whereIn('id', (array) $ids)->orderBy('id')->get();
        }

        $form = !$fresh && $template ? $template->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button']) : [
            'occasion' => $template->occasion ?? 'umum', 'name' => '', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
            'body' => '<p style="text-align: center;"><strong>' . Invitations::MARKER . '</strong></p>', 'closing' => '', 'button' => 'Lihat acara',
        ];

        $config = $concert->ticketConfig();
        $seatInfo = [];
        foreach (\App\Models\OrderSeat::query()->join('orders', 'orders.id', '=', 'order_seats.order_id')
            ->where('orders.mode', 'invite')->whereIn('orders.invitation_id', $guests->pluck('id'))
            ->orderBy('order_seats.id')->get(['orders.invitation_id', 'order_seats.seat', 'order_seats.ticket_code']) as $t) {
            $seatInfo[$t->invitation_id] ??= ['count' => 0, 'seats' => []];
            $seatInfo[$t->invitation_id]['count']++;
            if ($t->seat !== $t->ticket_code) $seatInfo[$t->invitation_id]['seats'][] = $t->seat;
        }

        return view('admin.invitations.index', [
            'seatInfo' => $seatInfo,
            'seated' => $config['type'] === 'seated' && (bool) $config['layout'],
            'theme' => Concert::adminTheme(),
            'concert' => $concert,
            'guests' => $guests,
            'search' => $search,
            'total' => $total,
            'opened' => $opened,
            'template' => $template,
            'groups' => Invitations::grouped(),
            'created' => $created,
            'event' => $event,
            'view' => Invitations::render($template, ''),
            'fresh' => $fresh,
            'form' => $form,
            'settings' => $settings,
            'eventTheme' => $content['theme'],
            'inviteTheme' => Invitations::theme($concert, $content),
            'details' => $settings['details'] ?? Invitations::eventDetails($content),
            'fromEvent' => Invitations::eventDetails($content),
            'rundown' => $settings['rundown'],
            'rsvp' => Invitations::rsvpSummary($concert),
        ]);
    }

    public function save(Request $request, Concert $concert)
    {
        $max = Invitations::RSVP_MAX;
        $request->validate([
            'template_id' => ['required', 'string'],
            'tpl' => ['required', 'array'],
            'tpl.occasion' => ['required', 'in:' . implode(',', array_keys(Invitations::OCCASIONS))],
            'tpl.name' => ['required', 'string', 'max:80'],
            'tpl.greeting' => ['nullable', 'string', 'max:120'],
            'tpl.title' => ['nullable', 'string', 'max:120'],
            'tpl.body' => ['nullable', 'string', 'max:60000'],
            'tpl.closing' => ['nullable', 'string', 'max:300'],
            'tpl.button' => ['nullable', 'string', 'max:40'],
            'theme' => ['nullable', 'string', 'in:' . implode(',', array_keys(ConcertDefaults::THEME_PRESETS))],
            'details' => ['nullable', 'array'],
            'details.mapsUrl' => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
            'rundown' => ['nullable', 'array', 'max:30'],
            'names' => ['nullable', 'array'],
            'slots' => ['nullable', 'array'],
            'slots.*' => ['nullable', 'integer', 'min:1', 'max:' . $max],
        ], [
            'tpl.name.required' => __('Isi nama template.'),
            'theme.in' => __('Tema tidak ditemukan.'),
            'details.mapsUrl.regex' => __('Link harus diawali http:// atau https://'),
            'rundown.max' => __('Maksimal :n baris rundown.', ['n' => 30]),
            'slots.*.max' => __('Maksimal :n orang per tamu.', ['n' => $max]),
            'slots.*.min' => __('Minimal 1 orang per tamu.'),
        ]);

        $templateId = (string) $request->input('template_id');
        $template = $templateId === 'new' ? null : InvitationTemplate::query()->find((int) $templateId);
        if ($templateId !== 'new' && !$template) {
            throw ValidationException::withMessages(['template_id' => __('Template tidak ditemukan.')]);
        }

        $slots = array_values((array) $request->input('slots', []));
        $names = [];
        foreach (array_values((array) $request->input('names', [])) as $i => $chunk) {
            $n = max(1, min($max, (int) ($slots[$i] ?? 2) ?: 2));
            foreach (Invitations::splitNames([$chunk]) as $name) $names[] = [$name, $n];
        }
        if (count($names) > Invitations::MAX_NAMES) {
            throw ValidationException::withMessages(['names' => __('Maksimal :n nama sekali simpan.', ['n' => Invitations::MAX_NAMES])]);
        }

        $ids = DB::transaction(function () use ($request, $concert, $template, $names) {
            $fields = Invitations::cleanTemplate((array) $request->input('tpl', []));
            if ($template) {
                $template->forceFill($fields)->save();
            } else {
                $template = InvitationTemplate::query()->create($fields);
            }

            $settings = Invitations::settings($concert);
            $settings['theme'] = $request->input('theme') ?: null;
            $settings['details'] = Invitations::cleanDetails((array) $request->input('details', []));
            $settings['rundown'] = Invitations::cleanRundown(array_values((array) $request->input('rundown', [])));
            $settings['rsvp'] = $request->boolean('rsvp');
            $concert->forceFill(['invitation' => $settings, 'invitation_template_id' => $template->id])->save();

            $ids = [];
            foreach ($names as [$name, $n]) {
                $ids[] = $concert->invitations()->create(['name' => $name, 'slug' => Invitations::slugFor($name), 'slots' => $n])->id;
            }
            return $ids;
        });

        $url = route('admin.invitations', $concert) . ($ids ? '#link-baru' : '');
        $redirect = redirect()->to($url)->with('status', __('Tersimpan.'));
        return $ids ? $redirect->with('created', $ids) : $redirect;
    }

    public function update(Request $request, Invitation $invitation)
    {
        $name = Invitations::cleanName($request->input('name'));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('Isi nama.')]);
        }
        $slots = (int) $request->input('slots', $invitation->slots);
        if ($slots < 1 || $slots > Invitations::RSVP_MAX) {
            throw ValidationException::withMessages(['slots' => __('Jumlah orang 1 sampai :n.', ['n' => Invitations::RSVP_MAX])]);
        }
        $invitation->forceFill([
            'name' => $name,
            'slots' => $slots,
            'rsvp_count' => $invitation->rsvp === 'yes' ? min($invitation->rsvp_count, $slots) : $invitation->rsvp_count,
        ])->save();
        InviteTickets::sync($invitation);

        return back()->with('status', __('Tamu tersimpan.'));
    }

    public function seats(Invitation $invitation)
    {
        $concert = $invitation->concert;
        $config = $concert->ticketConfig();
        abort_unless($invitation->rsvp === 'yes' && $config['type'] === 'seated' && $config['layout'], 404);
        $tickets = InviteTickets::tickets($invitation);
        abort_if($tickets->isEmpty(), 404);
        $mine = InviteTickets::seatList($tickets);

        return view('admin.invitations.seats', [
            'theme' => Concert::adminTheme(),
            'concert' => $concert,
            'guest' => $invitation,
            'count' => $tickets->count(),
            'mine' => $mine,
            'taken' => array_values(array_diff(Ticketing::takenSeats($concert), $mine)),
            'layout' => $config['layout'],
            'grid' => Seating::grid($config['layout']),
        ]);
    }

    public function saveSeats(Request $request, Invitation $invitation)
    {
        $config = $invitation->concert->ticketConfig();
        abort_unless($invitation->rsvp === 'yes' && $config['type'] === 'seated' && $config['layout'], 404);
        InviteTickets::assign($invitation, array_filter((array) $request->input('seats', [])));

        return redirect()->route('admin.invitations', $invitation->concert_id)->with('status', __('Kursi :name tersimpan.', ['name' => $invitation->name]));
    }

    public function destroy(Invitation $invitation)
    {
        InviteTickets::release($invitation);
        $invitation->delete();

        return back()->with('status', __('Tamu dihapus.'));
    }

    public function export(Concert $concert)
    {
        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        $file = 'undangan-' . $concert->id . '-' . now()->format('Ymd-Hi') . '.csv';

        return response()->streamDownload(function () use ($concert, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Nama'), __('Link'), __('Dibuka'), __('Terakhir dibuka'), __('Konfirmasi'), __('Jumlah orang'), __('Waktu konfirmasi'), __('Slot'), __('Kursi')]);
            foreach ($concert->invitations()->orderBy('id')->cursor() as $g) {
                fputcsv($out, array_map($safe, [
                    $g->name, $g->url(), $g->opens,
                    $g->opened_at ? $g->opened_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                    $g->rsvp === 'yes' ? __('Hadir') : ($g->rsvp === 'no' ? __('Tidak hadir') : __('Belum jawab')),
                    $g->rsvp === 'yes' ? $g->rsvp_count : '',
                    $g->rsvp_at ? $g->rsvp_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                    $g->slots,
                    implode(', ', InviteTickets::seatList(InviteTickets::tickets($g))),
                ]));
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
