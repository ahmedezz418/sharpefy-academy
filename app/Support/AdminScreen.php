<?php

namespace App\Support;

use Illuminate\Http\Request;
use Inertia\Inertia;

/** Serialize once so HTML/Inertia and existing API clients receive the same data. */
final class AdminScreen
{
    public static function respond(Request $request, string $component, mixed $data, array $abilities)
    {
        $json = response()->json($data);
        if (! $request->isMethod('GET') || (! $request->header('X-Inertia') && ($request->expectsJson() || $request->ajax()))) {
            return $json;
        }

        return Inertia::render('Admin/'.$component, ['data' => $json->getData(true), 'abilities' => $abilities]);
    }
}
