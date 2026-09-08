<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'content', 'meta_title', 'meta_description'];

    protected $fillable = [
        'title', 'slug', 'content', 'featured_image', 'meta_title', 'meta_description', 'status',
    ];

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
