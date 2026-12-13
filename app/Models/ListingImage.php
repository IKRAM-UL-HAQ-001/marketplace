<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingImage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['listing_id', 'path', 'thumb_path', 'width', 'height', 'sort_order'];

    public function url(): ?string
    {
        return upload_url($this->path);
    }

    public function thumbUrl(): ?string
    {
        return upload_url($this->thumb_path);
    }
}
