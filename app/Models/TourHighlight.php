<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class TourHighlight extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['highlight_text'];

    protected $fillable = ['tour_id', 'highlight_text', 'sort_order'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
