<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class TourFaq extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['question', 'answer'];

    protected $fillable = ['tour_id', 'question', 'answer', 'sort_order'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
