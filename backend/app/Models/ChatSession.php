<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    use HasFactory;

    protected $table = 'chat_sessions';

    protected $fillable = [
        'session_id',
        'message',
        'response',
        'category',
        'was_helpful',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
        'was_helpful' => 'boolean',
    ];
}
