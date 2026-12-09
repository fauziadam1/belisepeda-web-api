<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasUuids;

    protected $guarded = [];

    public function products()
    {
        return $this->belongsToMany(Product::class)->withTimestamps();
    }

    public function SubCategories()
    {
        return $this->belongsToMany(SubCategory::class)->withTimestamps();
    }
}
