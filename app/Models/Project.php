<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['translations' => 'array', 'featured' => 'boolean', 'sort_order' => 'integer', 'category_id' => 'integer'];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }
}
