<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Setting;
use App\Support\ConcertDefaults;
use App\Support\ConcertPage;
use App\Support\Popup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PopupController extends Controller
{
    public function show()
    {
        return view('admin.popup.show', ['popup' => Popup::get()]);
    }

    public function update(Request $request)
    {
        [$popup, $file] = $this->read($request);

        if ($file) {
            $popup['image'] = $this->store($file);
            if ($popup['image'] === '') {
                return back()->withErrors(['image' => __('Folder public/uploads tidak bisa ditulis. Cek izin folder di server.')])->withInput();
            }
        }
        if ($request->boolean('removeImage') && !$file) $popup['image'] = '';

        if ($popup['enabled'] && $popup['kind'] === 'image' && $popup['image'] === '') {
            return back()->withErrors(['image' => __('Upload gambar dulu atau pilih Template.')])->withInput();
        }

        Setting::put('popup', $popup);

        return redirect()->route('admin.popup')->with('status', __('Iklan pop-up disimpan.'));
    }

    public function preview(Request $request)
    {
        [$popup, $file] = $this->read($request);
        if ($file) {
            $popup['image'] = 'data:' . $file->getMimeType() . ';base64,' . base64_encode((string) file_get_contents($file->getRealPath()));
        }
        $popup['enabled'] = true;

        $live = Concert::query()->where('is_live', true)->first() ?? Concert::query()->latest('updated_at')->first();
        abort_unless($live, 404);

        return ConcertPage::response($live->publishedContent(), true, route('admin.popup'), null, __('Contoh iklan pop-up'), $popup);
    }

    public function thumb(string $template)
    {
        abort_unless(array_key_exists($template, Popup::TEMPLATES), 404);
        $popup = Popup::get();
        $popup['kind'] = 'template';
        $popup['template'] = $template;
        $popup['link'] = '';
        $live = Concert::live() ?? Concert::query()->latest('updated_at')->first();
        $theme = $live ? $live->publishedContent()['theme'] : ConcertDefaults::blank()['theme'];

        return response()->view('admin.popup.thumb', ['popup' => $popup, 'theme' => $theme])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function read(Request $request): array
    {
        $request->validate([
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'link' => ['nullable', 'string', 'max:500'],
        ], [
            'image.mimes' => __('Gambar harus JPG, PNG, WebP, atau GIF.'),
            'image.max' => __('Gambar maksimal 5 MB.'),
            'image.uploaded' => __('Upload gagal. Ukuran file mungkin melebihi batas server (upload_max_filesize di pengaturan PHP).'),
        ]);

        if (trim((string) $request->input('link')) !== '' && Popup::link($request->input('link')) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['link' => __('Link tujuan tidak valid.')]);
        }

        $current = Popup::get();
        $popup = Popup::normalize([
            'enabled' => $request->boolean('enabled'),
            'kind' => $request->input('kind'),
            'image' => $current['image'],
            'link' => $request->input('link'),
            'button' => $request->input('button'),
            'template' => $request->input('template'),
            'fields' => array_replace($current['fields'], (array) $request->input('fields', [])),
        ]);

        return [$popup, $request->file('image')];
    }

    private function store($file): string
    {
        $dir = 'uploads/' . now()->format('Y/m');
        $abs = public_path($dir);
        if (!is_dir($abs) && !@mkdir($abs, 0755, true) && !is_dir($abs)) return '';
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) return '';
        $name = 'iklan-' . Str::lower(Str::random(10)) . '.' . $ext;
        $file->move($abs, $name);

        return '/' . $dir . '/' . $name;
    }
}
