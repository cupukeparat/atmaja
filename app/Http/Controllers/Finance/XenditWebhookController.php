<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\XenditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function __invoke(Request $request, XenditService $xendit)
    {
        $token = (string) config('services.xendit.callback_token');
        if ($token === '' || ! hash_equals($token, (string) $request->header('x-callback-token'))) {
            Log::warning('Webhook Xendit ditolak: token salah', ['ip' => $request->ip()]);

            return response()->json(['message' => 'invalid token'], 403);
        }
        $result = $xendit->handleWebhook($request->all());
        Log::info('Webhook Xendit: '.$result);

        return response()->json(['message' => $result]);
    }
}
