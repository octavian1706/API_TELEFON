<?php

namespace App\Listeners;

use App\Models\PersonalAccessToken;
use Laravel\Sanctum\Events\TokenAuthenticated;

class RecordApiTokenUsage
{
    public function handle(TokenAuthenticated $event): void
    {
        if (! $event->token instanceof PersonalAccessToken) {
            return;
        }

        $event->token->increment('use_count');
    }
}
