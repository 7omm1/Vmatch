<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SecurityLogger
{
    /** @param array<string, mixed> $details */
    public static function record(string $event, Request $request, array $details = []): void
    {
        Log::channel('security')->info($event, array_merge([
            'event' => $event,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'actor_user_id' => $request->user()?->getAuthIdentifier(),
        ], $details));
    }
}
