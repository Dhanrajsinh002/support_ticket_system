<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{

    public const UPDATED_AT = null;
    
    protected $primaryKey = 'id';

    protected $fillable = [
        'name'
    ];

}
