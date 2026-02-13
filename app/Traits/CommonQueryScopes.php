<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    public function scopeFilterByDate(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('date', '<=', $to);
        }

        return $query;
    }

    public function scopeSearchByTitle(Builder $query, ?string $term): Builder
    {
        if ($term) {
            $query->where('title', 'like', '%' . $term . '%');
        }

        return $query;
    }
}
