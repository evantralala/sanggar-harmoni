<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Invitation;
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
        $event = trim($content['meta']['title'] . ' ' . $content['meta']['titleAccent']) ?: $concert->label();
        $view = Invitations::render($template, '');

        $created = collect();
        if ($ids = session('created')) {
            $created = Invitation::query()->whereIn('id', (array) $ids)->orderBy('id')->get();
        }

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
            'view' => $view,
        ]);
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

        return redirect()->route('admin.invitations', $concert)->with('created', $ids);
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
            fputcsv($out, [__('Nama'), __('Link'), __('Dibuka'), __('Terakhir dibuka')]);
            foreach ($concert->invitations()->orderBy('id')->cursor() as $g) {
                fputcsv($out, array_map($safe, [
                    $g->name, $g->url(), $g->opens,
                    $g->opened_at ? $g->opened_at->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                ]));
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
