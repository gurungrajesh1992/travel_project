<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourItinerary;
use App\Models\TourItineraryMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TourItineraryController extends Controller
{
    public function store(Request $request, Tour $tour): RedirectResponse
    {
        $data = $request->validate([
            'day_number' => ['required', 'array', 'min:1'],
            'day_number.*' => ['nullable', 'integer', 'min:1'],
            'area' => ['nullable', 'array'],
            'area.*.en' => ['nullable', 'string', 'max:255'],
            'area.*.ko' => ['nullable', 'string', 'max:255'],
            'detail_itinerary' => ['nullable', 'array'],
            'detail_itinerary.*.en' => ['nullable', 'string'],
            'detail_itinerary.*.ko' => ['nullable', 'string'],
            'transportation' => ['nullable', 'array'],
            'transportation.*' => ['nullable', 'string', 'max:100'],
            'time' => ['nullable', 'array'],
            'time.*' => ['nullable', 'string', 'max:20'],
        ]);

        $added = 0;

        foreach ($data['day_number'] as $i => $dayNumber) {
            $area = $this->localizedRow($data['area'][$i] ?? []);

            if (empty($dayNumber) || ! $area) {
                continue;
            }

            $tour->itineraries()->create([
                'day_number' => $dayNumber,
                'area' => $area,
                'detail_itinerary' => $this->localizedRow($data['detail_itinerary'][$i] ?? []),
                'transportation' => $data['transportation'][$i] ?? null,
                'time' => $data['time'][$i] ?? null,
            ]);
            $added++;
        }

        return back()->with('status', $added > 0 ? "{$added} itinerary day(s) added." : 'Nothing to add.');
    }

    /**
     * Builds a {locale => text} map from a submitted ['en' => ..., 'ko' => ...]
     * row, dropping blank locales so an empty Korean field falls back to
     * English at read time instead of storing an empty translation. Returns
     * null when English (the required locale) is blank.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, string>|null
     */
    private function localizedRow(array $row): ?array
    {
        $en = trim((string) ($row['en'] ?? ''));

        if ($en === '') {
            return null;
        }

        $ko = trim((string) ($row['ko'] ?? ''));

        return $ko !== '' ? ['en' => $en, 'ko' => $ko] : ['en' => $en];
    }

    public function destroy(Tour $tour, TourItinerary $itinerary): RedirectResponse
    {
        abort_unless($itinerary->tour_id === $tour->id, 404);
        $itinerary->delete();

        return back()->with('status', 'Itinerary day removed.');
    }

    public function storeMedia(Request $request, Tour $tour, TourItinerary $itinerary): RedirectResponse
    {
        abort_unless($itinerary->tour_id === $tour->id, 404);

        $data = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['image', 'max:4096'],
        ]);

        $nextOrder = $itinerary->media()->count();

        foreach ($data['files'] as $i => $file) {
            $itinerary->media()->create([
                'file_path' => $file->store('tours/itineraries', 'public'),
                'sort_order' => $nextOrder + $i,
            ]);
        }

        return back()->with('status', count($data['files']).' photo(s) added.');
    }

    public function destroyMedia(Tour $tour, TourItinerary $itinerary, TourItineraryMedia $media): RedirectResponse
    {
        abort_unless($itinerary->tour_id === $tour->id && $media->tour_itinerary_id === $itinerary->id, 404);

        Storage::disk('public')->delete($media->file_path);
        $media->delete();

        return back()->with('status', 'Photo removed.');
    }
}
