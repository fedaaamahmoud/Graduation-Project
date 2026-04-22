<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    protected $fillable = [
        'name',
        'category',
        'description',
        'duration',
        'repetitions',
        'sets',
        'instructions',
        'image_url',
        'video_url',
    ];
    
     public static function getByCategory($category)
    {
        return self::where('category', $category)->get();
    }
}
