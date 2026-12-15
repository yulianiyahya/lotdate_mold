<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'user_id', 'ip', 'user_agent', 'viewed_at'];

    protected $casts = ['viewed_at' => 'datetime'];
}