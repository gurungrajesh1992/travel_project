<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Review;
use App\Models\Tour;
use App\Models\Vehicle;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $trekParent = Category::active()->where('slug', 'trekking')->first();

        $trekCategories = $trekParent
            ? Category::active()
                ->where('parent_id', $trekParent->id)
                ->withTourStats()
                ->orderByDesc('tours_count')
                ->get()
            : collect();

        $featuredToursQuery = Tour::published()->whereHas('categories', fn ($q) => $q->where('slug', 'tour'));
        $featuredToursCount = (clone $featuredToursQuery)->count();

        $latestVehiclesQuery = Vehicle::active();
        $latestVehiclesCount = (clone $latestVehiclesQuery)->count();

        $latestPostsQuery = BlogPost::published();
        $latestPostsCount = (clone $latestPostsQuery)->count();

        return view('website.home', [
            'banners' => Banner::active()->orderBy('sort_order')->get(),
            'featuredTours' => (clone $featuredToursQuery)
                ->withOrderedDestinations()
                ->withOrderedCategories()
                ->latest()
                ->take(6)
                ->get(),
            'featuredToursHasMore' => $featuredToursCount > 6,
            'trekCategories' => $trekCategories->take(6),
            'trekCategoriesHasMore' => $trekCategories->count() > 6,
            'latestReviews' => Review::with(['tour:id,title', 'user:id,avatar'])
                ->where('is_approved', true)
                ->latest('created_at')
                ->take(12)
                ->get(),
            'latestPosts' => (clone $latestPostsQuery)->latest('id')->take(3)->get(),
            'latestPostsHasMore' => $latestPostsCount > 3,
            'latestVehicles' => (clone $latestVehiclesQuery)->with(['vehicleType', 'destination'])->latest()->take(6)->get(),
            'latestVehiclesHasMore' => $latestVehiclesCount > 6,
        ]);
    }
}
