<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketActivity extends Model
{
    public const UPDATED_AT = null;
    protected $primaryKey = 'id';

    protected $fillable = [
        'ticket_id', 'user_id', 'action', 'description'
    ];
}
