<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Respons seragam: JSON untuk request AJAX, redirect back + flash untuk form biasa. */
    protected function respond(Request $request, bool $success, string $message, int $status = 200, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => $success, 'message' => $message, ...$extra], $success ? $status : ($status === 200 ? 422 : $status));
        }

        return back()->with($success ? 'success' : 'error', $message);
    }
}
