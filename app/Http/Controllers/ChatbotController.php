<?php

namespace App\Http\Controllers;

use App\Services\HarpaAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function ask(Request $request, HarpaAssistantService $assistant): JsonResponse
    {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:250'],
        ], [
            'pesan.required' => 'Silakan ketik pertanyaan Anda terlebih dahulu.',
        ]);

        $hasil = $assistant->jawab(
            $data['pesan'],
            auth()->user(),
            (string) session('jenis', 'konsumen')
        );

        return response()->json($hasil);
    }
}
