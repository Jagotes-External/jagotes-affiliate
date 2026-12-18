<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinktreeEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'affiliator_id',
        'visitor_token',
        'is_new',
        'event_type',
        'link_url',
        'event_date',
    ];

    protected $casts = [
        'is_new' => 'boolean',
        'event_date' => 'date',
    ];
}
