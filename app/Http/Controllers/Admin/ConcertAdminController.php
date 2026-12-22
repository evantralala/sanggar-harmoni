<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\ConcertRevision;
use App\Models\Setting;
use App\Support\Booklet;
use App\Support\ConcertDefaults;
use App\Support\ConcertPage;
use App\Support\Ticketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConcertAdminController extends Controller
{
    private const KEEP_REVISIONS = 30;

    public function edit(Concert $concert)
    {
        $data = $concert->content();

        return view('admin.edit', [
            'concert' => $concert,
            'data' => $data,
            'theme' => $data['theme'],
            'favicon' => $data['meta']['favicon'],
            'presets' => array_map(fn ($p) => ['label' => __($p['label'])] + $p, ConcertDefaults::THEME_PRESETS),
            'customThemes' => ConcertDefaults::normalizeCustomThemes(Setting::get('themes', [])),
            'ornaments' => ConcertDefaults::ORNAMENTS,
            'fonts' => array_keys(ConcertDefaults::FONTS),
            'revisions' => $concert->revisions()->with('user:id,name,username')->take(self::KEEP_REVISIONS)->get(['id', 'note', 'user_id', 'created_at']),
            'unpublished' => $concert->hasUnpublished(),
        ]);
    }

    public function update(Request $request, Concert $concert)
    {
        $payload = $request->json()->all();
        if (!is_array($payload['data'] ?? null)) {
            return response()->json(['message' => __('Data tidak valid.')], 422);
        }

        $clean = ConcertDefaults::normalize($payload['data']);
        $name = is_string($payload['name'] ?? null) ? mb_substr(trim($payload['name']), 0, 120) : '';
        if ($name !== '') {
            $concert->name = $name;
        }

        $this->saveWithRevision($concert, $clean, 'Simpan');
        $concert->refresh();

        return response()->json([
            'message' => __('Tersimpan'),
            'savedAt' => $concert->updated_at->timezone(config('app.timezone'))->format('H.i'),
            'live' => $concert->is_live,
            'unpublished' => $concert->hasUnpublished(),
            'name' => $concert->label(),
        ]);
    }

    public function bookletSettings(Concert $concert)
    {
        return view('admin.booklet', ['concert' => $concert, 'booklet' => Booklet::normalize($concert->booklet)]);
    }

    public function bookletSave(Request $request, Concert $concert)
    {
        $concert->booklet = $this->bookletInput($request);
        $concert->save();

        return redirect()->route('admin.booklet', $concert)->with('status', __('Booklet disimpan.'));
    }

    public function booklet(Concert $concert)
    {
        return $this->bookletView($concert, Booklet::normalize($concert->booklet));
    }

    public function bookletPreview(Request $request, Concert $concert)
    {
        return $this->bookletView($concert, $this->bookletInput($request));
    }

    private function bookletInput(Request $request): array
    {
        $raw = json_decode((string) $request->input('booklet'), true);

        return Booklet::normalize(is_array($raw) ? $raw : []);
    }

    private function bookletView(Concert $concert, array $settings)
    {
        return response()->view('booklet', [
            'content' => $concert->is_live ? $concert->publishedContent() : $concert->content(),
            'bk' => $settings,
            'backUrl' => route('admin.booklet', $concert),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function preview(Concert $concert)
    {
        $config = $concert->ticketConfig();
        $ticket = $config['enabled'] && ($config['type'] === 'festival' ? $config['categories'] : $config['showMap'] && $config['layout'])
            ? ['label' => Ticketing::buttonLabel($config), 'url' => $concert->is_live ? route('tickets.show') : '#']
            : null;

        $label = !$concert->is_live ? __('Pratinjau, belum tayang')
            : ($concert->hasUnpublished() ? __('Pratinjau, ada perubahan belum tayang') : __('Pratinjau'));

        return ConcertPage::response($concert->content(), true, route('admin.edit', $concert), $ticket, $label);
    }

    public function saveTheme(Request $request)
    {
        $label = trim((string) $request->input('label'));
        $theme = $request->input('theme');
        if ($label === '' || !is_array($theme)) {
            return response()->json(['message' => __('Nama tema wajib diisi.')], 422);
        }

        $list = ConcertDefaults::normalizeCustomThemes(Setting::get('themes', []));
        if (count($list) >= 40) {
            return response()->json(['message' => __('Maksimal 40 tema. Hapus yang tidak dipakai dulu.')], 422);
        }

        $id = 'my-' . Str::lower(Str::random(8));
        $list[] = ['id' => $id, 'label' => $label] + $theme;
        $list = ConcertDefaults::normalizeCustomThemes($list);
        Setting::put('themes', $list);

        return response()->json(['themes' => $list, 'id' => $id]);
    }

    public function deleteTheme(string $id)
    {
        $list = array_values(array_filter(
            ConcertDefaults::normalizeCustomThemes(Setting::get('themes', [])),
            fn ($t) => $t['id'] !== $id
        ));
        Setting::put('themes', $list);

        return response()->json(['themes' => $list]);
    }

    public function upload(Request $request)
    {
        $kind = $request->input('kind') === 'video' ? 'video' : 'image';

        if (!extension_loaded('fileinfo')) {
            return response()->json(['message' => __('Extension PHP "fileinfo" belum aktif. Aktifkan di php.ini lalu restart server.')], 500);
        }

        $request->validate([
            'file' => $kind === 'video'
                ? ['required', 'file', 'mimetypes:video/mp4,application/mp4', 'max:51200']
                : ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'file.required' => __('Pilih file dulu.'),
            'file.uploaded' => __('Upload gagal. Ukuran file mungkin melebihi batas server (upload_max_filesize di pengaturan PHP).'),
            'file.mimetypes' => __('Video harus berformat MP4.'),
            'file.mimes' => __('Foto harus JPG, PNG, atau WebP.'),
            'file.max' => $kind === 'video' ? __('Video maksimal 50 MB.') : __('Foto maksimal 10 MB.'),
        ]);

        $file = $request->file('file');
        $dir = 'uploads/' . now()->format('Y/m');
        $absDir = public_path($dir);

        if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            return response()->json(['message' => __('Folder public/uploads tidak bisa ditulis. Cek izin folder di server.')], 500);
        }

        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $base = Str::limit($base, 40, '') . '-' . Str::lower(Str::random(6));

        try {
            if ($kind === 'video') {
                $name = $base . '.mp4';
                $file->move($absDir, $name);
            } else {
                $name = $this->storeImage($file->getRealPath(), $absDir, $base, (int) $request->input('max', 1600));
                if ($name === null) {
                    $name = $base . '.' . ($file->guessExtension() ?: 'jpg');
                    $file->move($absDir, $name);
                }
            }
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => __('File gagal disimpan di server. Coba lagi atau cek izin folder public/uploads.')], 500);
        }

        $size = filesize($absDir . '/' . $name);

        return response()->json([
            'url' => '/' . $dir . '/' . $name,
            'size' => $size,
            'warning' => $kind === 'video' && $size > 8 * 1024 * 1024
                ? __('Video lebih dari 8 MB, bisa lambat dibuka di HP. Sebaiknya dikompres dulu.')
                : null,
        ]);
    }

    public function restore(Concert $concert, ConcertRevision $revision)
    {
        abort_unless($revision->concert_id === $concert->id, 404);

        $this->saveWithRevision($concert, ConcertDefaults::normalize($revision->data ?? []), 'Sebelum memulihkan versi lama');

        return redirect()->route('admin.edit', $concert)
            ->with('status', __('Versi :time dipulihkan ke draft.', ['time' => $revision->created_at->timezone(config('app.timezone'))->format('d/m H.i')]));
    }

    private function saveWithRevision(Concert $concert, array $data, string $note): void
    {
        DB::transaction(function () use ($concert, $data, $note) {
            ConcertRevision::create([
                'concert_id' => $concert->id,
                'data' => $concert->data ?? [],
                'note' => $note,
                'user_id' => auth()->id(),
            ]);

            $concert->data = $data;
            $concert->save();

            $old = $concert->revisions()->skip(self::KEEP_REVISIONS)->take(1000)->pluck('id');
            if ($old->isNotEmpty()) {
                ConcertRevision::whereIn('id', $old)->delete();
            }
        });
    }

    private function storeImage(string $path, string $absDir, string $base, int $max): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($path);
        if (!$info || ($info[0] * $info[1]) > 40_000_000) {
            return null;
        }
        @ini_set('memory_limit', '512M');

        $src = @imagecreatefromstring((string) file_get_contents($path));
        if (!$src) {
            return null;
        }

        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($path);
            $rotate = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($rotate) {
                $src = imagerotate($src, $rotate, 0) ?: $src;
            }
        }

        $max = max(400, min(2400, $max));
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $name = $base . '.webp';
        $ok = imagewebp($dst, $absDir . '/' . $name, 82);

        imagedestroy($src);
        imagedestroy($dst);

        return $ok ? $name : null;
    }
}
