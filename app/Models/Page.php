<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Page extends Model
{
    public const KEEP = 40;

    protected $fillable = ['name', 'number', 'date', 'headline', 'caption', 'file_name', 'size'];

    public function imagePath(): string
    {
        return "$this->id.png";
    }

    public function thumbPath(): string
    {
        return "$this->id-thumb.jpg";
    }

    protected static function booted(): void
    {
        static::deleted(fn (Page $page) => Storage::disk('pages')->delete([$page->imagePath(), $page->thumbPath()]));
    }
}
