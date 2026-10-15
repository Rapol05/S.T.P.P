<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function requireRole(Request $request, string ...$roles): void
    {
        if (! in_array($request->user()->role, $roles, true)) {
            abort(response()->json(['message' => 'Forbidden: insufficient role.'], 403));
        }
    }

    protected function forbid(string $message = 'Forbidden.'): void
    {
        abort(response()->json(['message' => $message], 403));
    }
}
