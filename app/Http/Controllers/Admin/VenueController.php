<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Venue;
use App\Support\Seating;
use Illuminate\Http\Request;

class VenueController extends Controller
{
    public function index()
    {
        return view('admin.venues.index', [
            'theme' => Concert::adminTheme(),
            'venues' => Venue::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']], ['name.required' => __('Isi nama denah.')]);
        $venue = Venue::query()->create(['name' => trim($data['name']), 'layout' => Seating::blank()]);

        return redirect()->route('admin.venues.edit', $venue);
    }

    public function edit(Venue $venue)
    {
        return view('admin.venues.edit', [
            'theme' => Concert::adminTheme(),
            'venue' => $venue,
            'layout' => $venue->grid(),
            'maxRows' => Seating::MAX_ROWS,
            'maxCols' => Seating::MAX_COLS,
            'maxCats' => Seating::MAX_CATEGORIES,
            'palette' => Seating::PALETTE,
        ]);
    }

    public function update(Request $request, Venue $venue)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'layout' => ['required', 'array'],
        ], ['name.required' => __('Isi nama denah.')]);

        $layout = Seating::normalize($data['layout']);
        $venue->forceFill(['name' => trim($data['name']), 'layout' => $layout])->save();

        return response()->json([
            'message' => __('Tersimpan'),
            'layout' => $layout,
            'seats' => count(Seating::seats($layout)),
        ]);
    }

    public function duplicate(Venue $venue)
    {
        $copy = Venue::query()->create([
            'name' => mb_substr('Salinan ' . $venue->name, 0, 120),
            'layout' => $venue->grid(),
        ]);

        return redirect()->route('admin.venues.edit', $copy)->with('status', __('Denah diduplikat.'));
    }

    public function destroy(Venue $venue)
    {
        $name = $venue->name;
        $venue->delete();

        return redirect()->route('admin.venues')->with('status', __('Denah ":name" dihapus.', ['name' => $name]));
    }
}
