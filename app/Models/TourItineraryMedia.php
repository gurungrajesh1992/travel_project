<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class TourItineraryMedia extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['caption'];

    protected $fillable = ['tour_itinerary_id', 'file_path', 'caption', 'sort_order'];

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(TourItinerary::class, 'tour_itinerary_id');
    }
}
