<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientNote extends Model
{
    use HasFactory;

    protected $table = 'client_notes';

    protected $fillable = [
        'client_id',      // references clients.id
        'body',           // the note text
        'status',         // pending | good | delinquent
        'created_by',     // optional: users.id
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function scopeRecent($query)
    {
        return $query->orderByDesc('created_at');
    }
}
