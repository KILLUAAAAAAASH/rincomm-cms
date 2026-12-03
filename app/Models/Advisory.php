<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Advisory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'published_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function areas()
    {
        return $this->belongsToMany(ServiceArea::class, 'advisory_service_area');
    }

    public function scopeVisible($q)
    {
        return $q->whereNotNull('published_at')->whereNull('resolved_at')->where(fn ($q) => $q->where('type', 'maintenance')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function scopeForArea($q, ?int $id)
    {
        return $q->where(fn ($q) => $q->doesntHave('areas')->orWhereHas('areas', fn ($a) => $a->where('service_areas.id', $id ?? 0)));
    }
}
