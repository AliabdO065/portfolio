<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'name_en', 'slug', 'sort_order'];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}
