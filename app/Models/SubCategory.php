<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    use HasUuids;

    protected $guarded = [];

    public function Categories()
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_sub_category')->withTimestamps();
    }
}
