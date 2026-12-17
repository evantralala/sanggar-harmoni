<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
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
            'rsvpMax' => ['required', 'integer', 'min:1', 'max:' . $max],
            'names' => ['nullable', 'array'],
        ], [
            'tpl.name.required' => __('Isi nama template.'),
            'theme.in' => __('Tema tidak ditemukan.'),
            'details.mapsUrl.regex' => __('Link harus diawali http:// atau https://'),
            'rundown.max' => __('Maksimal :n baris rundown.', ['n' => 30]),
            'rsvpMax.max' => __('Maksimal :n orang.', ['n' => $max]),
        ]);

        $templateId = (string) $request->input('template_id');
        $template = $templateId === 'new' ? null : InvitationTemplate::query()->find((int) $templateId);
        if ($templateId !== 'new' && !$template) {
            throw ValidationException::withMessages(['template_id' => __('Template tidak ditemukan.')]);
        }

        $names = Invitations::splitNames($request->input('names', []));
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
            $settings['rsvpMax'] = (int) $request->input('rsvpMax');
            $concert->forceFill(['invitation' => $settings, 'invitation_template_id' => $template->id])->save();

            $ids = [];
            foreach ($names as $name) {
                $ids[] = $concert->invitations()->create(['name' => $name, 'slug' => Invitations::slugFor($name)])->id;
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
