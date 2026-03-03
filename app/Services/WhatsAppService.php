<?php

namespace App\Services;

use Twilio\Rest\Client;
use Twilio\Http\CurlClient;

class WhatsAppService
{
    protected $client;

    public function __construct()
    {
        // $this->client = new Client(env('TWILIO_SID'), env('TWILIO_AUTH_TOKEN'));

        // $this->client->setHttpClientOptions([
        //     'verify' => false,
        // ]);

        $twilioSid = env('TWILIO_SID');
        $twilioAuthToken = env('TWILIO_AUTH_TOKEN');

        // Configure Guzzle with SSL certificate
        $httpClient = new CurlClient([
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CAINFO => storage_path('cacert.pem'),
        ]);

        $this->client = new Client($twilioSid, $twilioAuthToken, null, null, $httpClient);
    }

    public function sendMessage($to, $message)
    {
        $from = env('TWILIO_WHATSAPP_FROM');

        try {
            $result = $this->client->messages->create(
                "whatsapp:$to",
                [
                    'from' => $from,
                    'body' => $message,
                ]
            );
            return $result;
        } catch (\Twilio\Exceptions\RestException $e) {
            return "Failed to send message to " . $to . ": " . $e->getMessage() . "\n";
        }
    }
}
