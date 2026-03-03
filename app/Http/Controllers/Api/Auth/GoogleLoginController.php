<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleLoginController extends Controller
{
    // Redirect to Google
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

   public function handleGoogleCallback()
	{
		DB::beginTransaction();

		try {
			$googleUser = Socialite::driver('google')->stateless()->user();

			// Check if user exists by email
			$user = User::where('email', $googleUser->getEmail())->first();

			// ❌ Block Host (2) & Super Admin (3)
			if ($user && in_array($user->user_type, [2, 3])) {

				DB::rollBack();

				$frontendCallbackUrl = config('app.frontend_url', 'https://hausly.com') . '/auth/google-callback';

				return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
					'status'  => 'error',
					'message' => 'This account type is not allowed to login via Google'
				]));
			}

			// ✅ Create new user if not exists
			if (!$user) {
				$user = User::create([
					'full_name'      => $googleUser->getName(),
					'email'     => $googleUser->getEmail(),
					'google_id' => $googleUser->getId(),
					'password'  => Hash::make(Str::random(16)),
					'user_type' => 1, // Normal user
				]);
			}

			// Create token
			$token = $user->createToken($user->email)->plainTextToken;

			DB::commit();

			$frontendCallbackUrl = config('app.frontend_url', 'https://hausly.com') . '/auth/google-callback';

			return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
				'token'   => $token,
				'user'    => json_encode($user),
				'status'  => 'success',
				'message' => 'Login successful'
			]));

		} catch (\Exception $e) {

			DB::rollBack();

			$frontendCallbackUrl = config('app.frontend_url', 'https://hausly.com') . '/auth/google-callback';

			return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
				'status'  => 'error',
				'message' => 'Google login failed'
			]));
		}
	}



}