<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class TourCostDetail extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['detail_text'];

    protected $fillable = ['tour_id', 'type', 'detail_text', 'sort_order'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
