<?php

namespace App\Http\Controllers;

use App\Services\BackendApiClient;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function ask(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $data = BackendApiClient::post('chatbot', [
            'message' => $validated['message'],
        ]);

        return response()->json($data);
    }
}
