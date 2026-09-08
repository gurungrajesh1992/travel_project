<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image', 'icon', 'sort_order', 'status',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetNavCache());
        static::deleted(fn () => static::forgetNavCache());
    }

    protected static function forgetNavCache(): void
    {
        foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $locale) {
            Cache::forget('nav.destinations.' . $locale);
        }
    }

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function tours(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'tour_categories')->withPivot('is_primary');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Adds `tours_count` (published tours in this category) and `avg_rating`
     * (average rating across approved reviews on those tours) — used for the
     * "Explore Trek" boxes on the homepage and the full trek category list.
     */
    public function scopeWithTourStats($query)
    {
        return $query
            ->withCount(['tours' => fn ($q) => $q->published()])
            ->addSelect(['avg_rating' => Review::selectRaw('avg(rating)')
                ->join('tour_categories', 'tour_categories.tour_id', '=', 'reviews.tour_id')
                ->join('tours', 'tours.id', '=', 'reviews.tour_id')
                ->whereColumn('tour_categories.category_id', 'categories.id')
                ->where('reviews.is_approved', true)
                ->where('tours.status', 'published'),
            ]);
    }
}
