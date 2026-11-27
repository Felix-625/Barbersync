<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class CaseInsensitive
{
    /**
     * PostgreSQL uses ILIKE; SQLite's LIKE is already case-insensitive for ASCII.
     */
    public static function operator(): string
    {
        return DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }

    public static function contains(string $value): string
    {
        return '%'.$value.'%';
    }
}
