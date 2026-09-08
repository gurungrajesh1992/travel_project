<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Models\TourCostDetail;
use App\Models\TourFaq;
use App\Models\TourHighlight;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Handles the small "repeatable text row" child collections of a Tour:
 * highlights, cost details (include/exclude), and FAQs. Add/remove only —
 * to correct a row, remove it and add it again.
 *
 * The store* actions accept parallel arrays so the admin can add several
 * rows in one submit instead of reloading the page per row; blank rows
 * (left over from an "+ Add row" click the admin didn't fill in) are
 * silently skipped rather than rejected.
 */
class TourContentController extends Controller
{
    public function storeHighlight(Request $request, Tour $tour): RedirectResponse
    {
        $data = $request->validate([
            'highlight_text' => ['required', 'array', 'min:1'],
            'highlight_text.*.en' => ['nullable', 'string', 'max:255'],
            'highlight_text.*.ko' => ['nullable', 'string', 'max:255'],
        ]);

        $nextOrder = $tour->highlights()->count();
        $added = 0;

        foreach ($data['highlight_text'] as $row) {
            $translations = $this->localizedRow($row);

            if (! $translations) {
                continue;
            }

            $tour->highlights()->create(['highlight_text' => $translations, 'sort_order' => $nextOrder + $added]);
            $added++;
        }

        return back()->with('status', $added > 0 ? "{$added} highlight(s) added." : 'Nothing to add.');
    }

    public function destroyHighlight(Tour $tour, TourHighlight $highlight): RedirectResponse
    {
        abort_unless($highlight->tour_id === $tour->id, 404);
        $highlight->delete();

        return back()->with('status', 'Highlight removed.');
    }

    public function storeCostDetail(Request $request, Tour $tour): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:include,exclude'],
            'detail_text' => ['required', 'array', 'min:1'],
            'detail_text.*.en' => ['nullable', 'string', 'max:255'],
            'detail_text.*.ko' => ['nullable', 'string', 'max:255'],
        ]);

        $nextOrder = $tour->costDetails()->where('type', $data['type'])->count();
        $added = 0;

        foreach ($data['detail_text'] as $row) {
            $translations = $this->localizedRow($row);

            if (! $translations) {
                continue;
            }

            $tour->costDetails()->create(['type' => $data['type'], 'detail_text' => $translations, 'sort_order' => $nextOrder + $added]);
            $added++;
        }

        return back()->with('status', $added > 0 ? "{$added} item(s) added." : 'Nothing to add.');
    }

    public function destroyCostDetail(Tour $tour, TourCostDetail $costDetail): RedirectResponse
    {
        abort_unless($costDetail->tour_id === $tour->id, 404);
        $costDetail->delete();

        return back()->with('status', 'Item removed.');
    }

    public function storeFaq(Request $request, Tour $tour): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'array', 'min:1'],
            'question.*.en' => ['nullable', 'string', 'max:255'],
            'question.*.ko' => ['nullable', 'string', 'max:255'],
            'answer' => ['nullable', 'array'],
            'answer.*.en' => ['nullable', 'string'],
            'answer.*.ko' => ['nullable', 'string'],
        ]);

        $nextOrder = $tour->faqs()->count();
        $added = 0;

        foreach ($data['question'] as $i => $questionRow) {
            $question = $this->localizedRow($questionRow);
            $answer = $this->localizedRow($data['answer'][$i] ?? []);

            if (! $question || ! $answer) {
                continue;
            }

            $tour->faqs()->create(['question' => $question, 'answer' => $answer, 'sort_order' => $nextOrder + $added]);
            $added++;
        }

        return back()->with('status', $added > 0 ? "{$added} FAQ(s) added." : 'Nothing to add.');
    }

    public function destroyFaq(Tour $tour, TourFaq $faq): RedirectResponse
    {
        abort_unless($faq->tour_id === $tour->id, 404);
        $faq->delete();

        return back()->with('status', 'FAQ removed.');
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
}
