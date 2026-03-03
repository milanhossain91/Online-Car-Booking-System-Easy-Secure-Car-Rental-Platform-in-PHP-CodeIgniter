<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriberController extends Controller
{
     private function authorizeUser()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authenticated!'
            ], 403);
        }

        if ($user->user_type !== 3) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized!'
            ], 403);
        }

        return null;
    }
    public function index(Request $request)
    {
         if ($auth = $this->authorizeUser()) {
            return $auth;
        }

        $status = $request->input('status');
        if($status === 'active'){
            $subscribers = Subscriber::where('is_active', true)->get();
        } elseif($status === 'inactive'){
            $subscribers = Subscriber::where('is_active', false)->get();
        } else {
            $subscribers = Subscriber::all();
        }
        return response()->json($subscribers);
    }
    public function indexPublic()
    {
        $subscribers = Subscriber::select('email')->where('is_active', true)->get();
        return response()->json($subscribers);
    }

    public function store(Request $request)
    {

        try {
            $request->validate(
                [
                    'email' => 'required|email|max:255'
                ],
                [
                    'email.required' => 'Email address is required.',
                    'email.email'    => 'Please enter a valid email address.',
                    'email.max'      => 'Email must not exceed 255 characters.'
                ]
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors()
            ], 422);
        }

        $subscriber = Subscriber::where('email', $request->email)->first();

        if ($subscriber && $subscriber->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This email is already subscribed.'
            ], 409);
        }

        Subscriber::updateOrCreate(
            ['email' => $request->email],
            [
                'is_active' => true,
                'token'     => Str::random(40),
                'source'    => $request->input('source', 'footer')
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'You have successfully subscribed.'
         ]);
    }

    public function unsubscribe($token)
    {
        if (!$token || strlen($token) < 20) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid unsubscribe link.'
            ], 400);
        }

        $subscriber = Subscriber::where('token', $token)->first();

        if (!$subscriber) {
            return response()->json([
                'success' => false,
                'message' => 'Unsubscribe link is invalid or expired.'
            ], 404);
        }

        if (!$subscriber->is_active) {
            return response()->json([
                'success' => true,
                'message' => 'You are already unsubscribed.'
            ]);
        }

        $subscriber->update([
            'is_active' => false,
            'unsubscribe_at' => now(),
            'unsubscribe_reason' => 'User initiated unsubscribe'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'You have been successfully unsubscribed.'
        ]);
    }


}
