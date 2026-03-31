<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomAi;
use Illuminate\Http\Request;

class CustomAiController extends Controller
{
    /**
     * Endpoint untuk n8n webhook mengisi field brain.
     * POST /api/custom-ai/{modul}/brain
     * Body: { "brain": "..." }
     */
    public function updateBrain(Request $request, $modul)
    {
        $request->validate([
            'brain' => 'required|string',
        ]);

        $customAi = CustomAi::where('modul', $modul)->firstOrFail();
        $customAi->update(['brain' => $request->brain]);

        return response()->json([
            'success'    => true,
            'message'    => 'Brain berhasil diperbarui untuk modul: ' . $modul,
            'modul'      => $modul,
            'brain_size' => mb_strlen($request->brain) . ' karakter',
            'updated_at' => $customAi->updated_at->toISOString(),
        ]);
    }

    /**
     * Endpoint untuk n8n mengambil prompt + brain berdasarkan modul.
     * GET /api/custom-ai/{modul}
     */
    public function show($modul)
    {
        $customAi = CustomAi::where('modul', $modul)
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json([
            'success'     => true,
            'modul'       => $customAi->modul,
            'prompt'      => $customAi->prompt,
            'webhook_url' => $customAi->brain,
        ]);
    }
}
