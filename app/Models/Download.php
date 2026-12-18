<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['member_id', 'name', 'kind', 'number', 'headline'];
}
