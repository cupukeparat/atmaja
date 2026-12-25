<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Webhook Fonnte (status pesan & status perangkat). URL berisi rahasia acak. */
class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret, WhatsAppService $wa)
    {
        abort_unless(hash_equals(WhatsAppService::webhookSecret(), $secret), 404);
        $result = $wa->handleWebhook($request->all());
        Log::info('Webhook Fonnte: '.$result);

        return response()->json(['status' => true, 'message' => $result]);
    }
}
