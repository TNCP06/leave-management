<?php

declare(strict_types=1);

namespace App\Exceptions\Leave;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Induk semua error domain cuti. Memberi DUA keuntungan:
 *  1. Service melempar exns yang punya makna bisnis (bukan generic Exception).
 *  2. render() memetakan exns ke response yang pas TANPA try/catch di controller:
 *     - request JSON (Next.js) → JSON + status code
 *     - request web (Blade)    → redirect back + flash error
 */
abstract class LeaveDomainException extends Exception
{
    /** HTTP status saat error ini dikembalikan sebagai response API. */
    public function status(): int
    {
        return 422;
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->getMessage(),
                'error_code' => class_basename($this),
            ], $this->status());
        }

        return back()->withInput()->withErrors(['leave' => $this->getMessage()]);
    }
}
