<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class DifficultyLevel extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['name', 'description'];

    protected $fillable = ['name', 'description', 'sort_order'];

    public function tours(): HasMany
    {
        return $this->hasMany(Tour::class, 'difficulty_id');
    }
}
