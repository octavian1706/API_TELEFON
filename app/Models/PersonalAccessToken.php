<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * @property int $use_count
 * @property Carbon|null $last_used_at
 * @property Carbon|null $created_at
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'use_count' => 'integer',
        ];
    }
}
