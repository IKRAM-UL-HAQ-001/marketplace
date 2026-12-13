<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'listing_id'];
}
