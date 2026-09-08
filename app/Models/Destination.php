<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Spatie\Translatable\HasTranslations;

class Destination extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'thumbnail', 'banner_image',
        'latitude', 'longitude', 'sort_order', 'status',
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
        return $this->belongsToMany(Tour::class, 'tour_destinations')->withPivot('is_primary');
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }
}
