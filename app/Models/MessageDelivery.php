<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageDelivery extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'accepted_at' => 'datetime', 'read_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
