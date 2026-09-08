<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class TourMedia extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['caption'];

    protected $fillable = ['tour_id', 'media_type', 'file_path', 'video_url', 'caption', 'sort_order'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
