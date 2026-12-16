<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Invitation;
use App\Support\ConcertDefaults;
use App\Support\Invitations;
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

        return view('admin.invitations.index', [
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

    public function appearance(Request $request, Concert $concert)
    {
        $theme = (string) $request->input('theme', '');
        if ($theme !== '' && !isset(ConcertDefaults::THEME_PRESETS[$theme])) {
            throw ValidationException::withMessages(['theme' => __('Tema tidak ditemukan.')]);
        }
        $settings = Invitations::settings($concert);
        $settings['theme'] = $theme ?: null;
        $concert->forceFill(['invitation' => $settings])->save();

        return redirect()->to(route('admin.invitations', $concert) . '#tampilan')->with('status', __('Tampilan undangan tersimpan.'));
    }

    public function rsvp(Request $request, Concert $concert)
    {
        $data = $request->validate([
            'rsvpMax' => ['required', 'integer', 'min:1', 'max:' . Invitations::RSVP_MAX],
        ], [
            'rsvpMax.max' => __('Maksimal :n orang.', ['n' => Invitations::RSVP_MAX]),
        ]);

        $settings = Invitations::settings($concert);
        $settings['rsvp'] = $request->boolean('rsvp');
        $settings['rsvpMax'] = (int) $data['rsvpMax'];
        $concert->forceFill(['invitation' => $settings])->save();

        return redirect()->to(route('admin.invitations', $concert) . '#rsvp')->with('status', __('Konfirmasi kehadiran tersimpan.'));
    }

    public function details(Request $request, Concert $concert)
    {
        $request->validate([
            'details' => ['nullable', 'array'],
            'rundown' => ['nullable', 'array', 'max:30'],
            'details.mapsUrl' => ['nullable', 'string', 'max:500', 'regex:#^https?://#i'],
        ], [
            'details.mapsUrl.regex' => __('Link harus diawali http:// atau https://'),
            'rundown.max' => __('Maksimal :n baris rundown.', ['n' => 30]),
        ]);

        $settings = Invitations::settings($concert);
        $settings['details'] = Invitations::cleanDetails((array) $request->input('details', []));
        $settings['rundown'] = Invitations::cleanRundown(array_values((array) $request->input('rundown', [])));
        $concert->forceFill(['invitation' => $settings])->save();

        return redirect()->to(route('admin.invitations', $concert) . '#detail')->with('status', __('Detail acara tersimpan.'));
    }

    public function store(Request $request, Concert $concert)
    {
        $names = Invitations::splitNames($request->input('names', []));
        if (!$names) {
            throw ValidationException::withMessages(['names' => __('Isi minimal satu nama.')]);
        }
        if (count($names) > Invitations::MAX_NAMES) {
            throw ValidationException::withMessages(['names' => __('Maksimal :n nama sekali simpan.', ['n' => Invitations::MAX_NAMES])]);
        }

        $ids = DB::transaction(function () use ($concert, $names) {
            $ids = [];
            foreach ($names as $name) {
                $ids[] = $concert->invitations()->create(['name' => $name, 'slug' => Invitations::slugFor($name)])->id;
            }
            return $ids;
        });

        return redirect()->to(route('admin.invitations', $concert) . '#link-baru')->with('created', $ids);
    }

    public function template(Request $request, Concert $concert)
    {
        $data = $request->validate(['template_id' => ['required', 'integer', 'exists:invitation_templates,id']]);
        $concert->forceFill(['invitation_template_id' => (int) $data['template_id']])->save();

        return back()->with('status', __('Template dipakai.'));
    }

    public function update(Request $request, Invitation $invitation)
    {
        $name = Invitations::cleanName($request->input('name'));
        if ($name === '') {
            throw ValidationException::withMessages(['name' => __('Isi nama.')]);
        }
        $invitation->forceFill(['name' => $name])->save();

        return back()->with('status', __('Nama tamu tersimpan.'));
    }

    public function destroy(Invitation $invitation)
    {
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
            fputcsv($out, [__('Nama'), __('Link'), __('Dibuka'), __('Terakhir dibuka'), __('Konfirmasi'), __('Jumlah orang'), __('Waktu konfirmasi')]);
            foreach ($concert->invitations()->orderBy('id')->cursor() as $g) {
                fputcsv($out, array_map($safe, [
                    $g->name, $g->url(), $g->opens,
                    $g->opened_at ? $g->opened_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                    $g->rsvp === 'yes' ? __('Hadir') : ($g->rsvp === 'no' ? __('Tidak hadir') : __('Belum jawab')),
                    $g->rsvp === 'yes' ? $g->rsvp_count : '',
                    $g->rsvp_at ? $g->rsvp_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                ]));
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
