<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\SaleReceiptSmsLog;
use Illuminate\Support\Facades\DB;

class WhatsAppController extends Controller
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    public function sendWhatsAppMessage(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'to' => 'required|regex:/^(\+)?[0-9]{10,20}$/',
            'message' => 'required',
        ], [
            'to.regex' => 'The phone number format is invalid. Please provide a valid phone number.',
        ]);

        if ($validated->fails()) {
            return response(
                [
                    "message" => $validated->errors(),
                    "status" => "error",
                ],
                403
            );
        }

        $to = $request->input('to'); // Recipient's WhatsApp number in format +123456789
        if (strpos($to, "+88") === 0) {
            $to = '+88' . substr($to, 3);
        } else {
            $to = '+88' . $to;
        }

        $message = $request->input('message');


        DB::beginTransaction();

        try {
            $this->whatsAppService->sendMessage($to, $message);


            $sms_log = new SaleReceiptSmsLog;
            $sms_log->sale_id = $request->sale_id ?? null;
            $sms_log->message = $message;
            $sms_log->customer_number = $to;
            $sms_log->type = 'whatsapp';
            $sms_log->created_by = auth()->user()->id;
            $sms_log->save();
            DB::commit();
            return response(
                [
                    "message" => 'SMS sent to this ' . $to . ' Number ',
                    "status" => "success",
                ],
                200
            );
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['status' => 'Failed to send message', 'error' => $e->getMessage()]);
        }
    }

    // public function sendWhatsAppMessage()
    // {
    //     $accessToken = env('WHATSAPP_API_TOKEN');
    //     $phoneNumberId = env('WHATSAPP_PHONE_NUMBER_ID');
    //     $templateName = env('WHATSAPP_TEMPLATE_NAME');
    //     $languageCode = 'en';

    //     $recipients = [
    //         '+8801831712585',
    //         '+8801329668964',
    //         '+8801755534991',
    //     ];

    //     $customerName = 'Fuad';

    //     $invoiceNumber = '1200127';

    //     foreach ($recipients as $recipient) {
    //         // Send the message
    //         $response = Http::withoutVerifying()->withHeaders([
    //             'Authorization' => 'Bearer ' . $accessToken,
    //             'Content-Type' => 'application/json'
    //         ])
    //             ->post("https://graph.facebook.com/v21.0/$phoneNumberId/messages", [
    //                 'messaging_product' => 'whatsapp',
    //                 'to' => $recipient,
    //                 'type' => 'template',
    //                 'template' => [
    //                     'name' => $templateName,
    //                     'language' => [
    //                         'code' => $languageCode,
    //                     ],
    //                     'components' => [
    //                         [
    //                             'type' => 'body',
    //                             'parameters' => [
    //                                 [
    //                                     'type' => 'text',
    //                                     'text' => $customerName,  // Replace {1} with customer name
    //                                 ],
    //                                 [
    //                                     'type' => 'text',
    //                                     'text' => $invoiceNumber,  // Replace {2} with dynamic invoice number
    //                                 ],
    //                             ]
    //                         ]
    //                     ]
    //                 ]
    //             ]);

    //         if ($response->successful()) {
    //             Log::info("Message sent to $recipient");
    //         } else {
    //             Log::error("Failed to send message to $recipient", [
    //                 'response' => $response->body(),
    //                 'status' => $response->status(),
    //             ]);
    //         }
    //     }

    //     return response()->json(['message' => 'Messages sent!']);
    // }
}
