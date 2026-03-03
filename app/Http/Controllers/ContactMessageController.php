<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ContactMessageController extends Controller
{
      public function sendContactMessage(Request $request)
    {
        try {
            
            $request->validate([
                'first_name' => 'required|string|max:100',
                'last_name'  => 'required|string|max:100',
                'email'      => 'required|email',
                'phone'      => 'nullable|string|max:20',
                'subject'    => 'required|string|max:150',
                'message'    => 'required|string',
            ]);

           
            $contact = ContactMessage::create($request->all());
            
            $adminEmail = 'info@hausly.com';

            $emailBody = "You have received a new contact message:\n\n".
                "Name: {$contact->first_name} {$contact->last_name}\n".
                "Email: {$contact->email}\n".
                "Phone: {$contact->phone}\n".
                "Subject: {$contact->subject}\n".
                "Message: {$contact->message}\n";

            Log::info('Attempting to send contact email to: ' . $adminEmail);

            try {
                Mail::raw($emailBody, function ($mail) use ($contact, $adminEmail) {
                    $mail->to($adminEmail)
                       ->cc('trmdiucse@gmail.com')
                        ->subject('New Contact Message: ' . $contact->subject)
                        ->replyTo($contact->email, $contact->first_name . ' ' . $contact->last_name);
                });
                Log::info('Contact email sent successfully to: ' . $adminEmail);
            } catch (\Exception $mailException) {
                Log::error('Mail failed: ' . $mailException->getMessage());
               
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Thank you for contacting us. We will get back to you shortly.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function sendContactMessageOld(Request $request)
    {
        try {
            // ✅ Validate input
            $request->validate([
                'first_name' => 'required|string|max:100',
                'last_name'  => 'required|string|max:100',
                'email'      => 'required|email',
                'phone'      => 'nullable|string|max:20',
                'subject'    => 'required|string|max:150',
                'message'    => 'required|string',
            ]);

            // ✅ Store in database
            $contact = ContactMessage::create($request->all());

            // ✅ Send email
           // $adminEmail = config('mail.admin_email', 'admin@example.com'); // set your admin email in config/mail.php

            // Mail::send([], [], function ($mail) use ($contact, $adminEmail) {
            //     $mail->to($adminEmail)
            //         ->subject('New Contact Message: ' . $contact->subject)
            //         ->from($contact->email, $contact->first_name . ' ' . $contact->last_name)
            //         ->setBody(
            //             "You have received a new contact message:\n\n".
            //             "Name: {$contact->first_name} {$contact->last_name}\n".
            //             "Email: {$contact->email}\n".
            //             "Phone: {$contact->phone}\n".
            //             "Subject: {$contact->subject}\n".
            //             "Message: {$contact->message}\n",
            //             'text/plain'
            //         );
            // });

            return response()->json([
                'status' => 'success',
                'message' => 'Thank you for contacting us. We will get back to you shortly.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function contactList()
    {
        try {
            $contacts = ContactMessage::orderBy('created_at', 'desc')->get();

            return response()->json([
                'status' => 'success',
                'data' => $contacts
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
