<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class WhatsAppController extends Controller
{
    protected WhatsAppService $whatsapp;

    public function __construct(WhatsAppService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Send a WhatsApp text message.
     */
    public function send(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'to' => 'required|string',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->whatsapp->sendMessage($request->to, $request->message);

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Send a WhatsApp template message.
     */
    public function sendTemplate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'to' => 'required|string',
            'template_name' => 'required|string',
            'language_code' => 'nullable|string',
            'components' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->whatsapp->sendTemplate(
            $request->to,
            $request->template_name,
            $request->language_code ?? 'en',
            $request->components ?? []
        );

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Get WhatsApp phone number info.
     */
    public function phoneNumberInfo(Request $request)
    {
        $result = $this->whatsapp->getPhoneNumberInfo($request->phone_number_id);
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * Get message status.
     */
    public function messageStatus(Request $request, string $messageId)
    {
        $result = $this->whatsapp->getMessageStatus($messageId);
        return response()->json($result, $result['success'] ? 200 : 500);
    }

    /**
     * WhatsApp webhook verification (GET) and message handling (POST).
     */
    public function webhook(Request $request)
    {
        $verifyToken = config('services.whatsapp.verify_token');

        // GET: Webhook verification challenge
        if ($request->method() === 'GET') {
            $mode = $request->query('hub_mode');
            $token = $request->query('hub_verify_token');
            $challenge = $request->query('hub_challenge');

            if ($mode === 'subscribe' && $token === $verifyToken) {
                return response($challenge, 200);
            }

            return response('Forbidden', 403);
        }

        // POST: Incoming messages and status updates
        $payload = $request->all();

        Log::info('WhatsApp webhook received', ['payload' => $payload]);

        // TODO: Process incoming messages (e.g., save to CustomerCommunication, trigger replies)

        return response()->json(['status' => 'ok'], 200);
    }
}
