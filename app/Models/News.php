<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    //
    public static function GetNews()
    {
        return self::select('*')
        ->orderBy('id','desc')
        ->limit(5)
        ->get();
    }
}
