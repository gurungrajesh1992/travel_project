<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $trekParent = Category::active()->where('slug', 'trekking')->firstOrFail();

        $categories = Category::active()
            ->where('parent_id', $trekParent->id)
            ->withTourStats()
            ->orderByDesc('tours_count')
            ->paginate(12);

        return view('website.categories.index', compact('categories'));
    }
}
