<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LotusEvent extends Model
{
    protected $fillable = ['name', 'description', 'image_path', 'active'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
