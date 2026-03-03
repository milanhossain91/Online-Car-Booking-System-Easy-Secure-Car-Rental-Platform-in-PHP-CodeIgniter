<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class FacebookLoginController extends Controller
{
    public function redirectToFacebook()
    {
        return Socialite::driver('facebook')
            ->stateless()
            ->redirect();
    }

    public function handleFacebookCallback()
    {
        try {
            $facebookUser = Socialite::driver('facebook')
                ->stateless()
                ->user();

            $user = User::where('email', $facebookUser->getEmail())->first();

            if (!$user) {
                $user = User::create([
                    'full_name'        => $facebookUser->getName(),
                    'email'       => $facebookUser->getEmail(),
                    'facebook_id' => $facebookUser->getId(),
                    'password'    => bcrypt(Str::random(16)),
                    'user_type' => 3,
                ]);
            }

            $token = $user->createToken('API Token')->plainTextToken;

               DB::commit();

            // Instead of returning JSON, redirect to frontend callback with auth data
            $frontendCallbackUrl = config('app.frontend_url', 'https://hausly.com') . '/auth/google-callback';

            return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
                'token' => $token,
                'user' => urlencode(json_encode($user)),
                'status' => 'success',
                'message' => urlencode('Registration Success')
            ]));

        } catch (\Exception $e) {
            DB::rollback();

            $frontendCallbackUrl = config('app.frontend_url', 'https://hausly.com') . '/auth/google-callback';

            return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
                'status' => 'error',
                'message' => urlencode('Google login failed: ' . $e->getMessage())
            ]));
        }
    }

    //  public function handleGoogleCallback()
    // {
    //     DB::beginTransaction();
    //     try {
    //         $googleUser = Socialite::driver('google')->stateless()->user();

    //         $user = User::where('email', $googleUser->getEmail())->first();

    //         if (!$user) {
    //             $user = User::create([
    //                 'name'      => $googleUser->getName(),
    //                 'email'     => $googleUser->getEmail(),
    //                 'google_id' => $googleUser->getId(),
    //                 'password'  => Hash::make(str()->random(16)),
    //                 'user_type' => 3,
    //             ]);
    //         }

    //         $token = $user->createToken($user->email)->plainTextToken;

    //         DB::commit();

    //         // Instead of returning JSON, redirect to frontend callback with auth data
    //         $frontendCallbackUrl = config('app.frontend_url', 'http://localhost:3000') . '/auth/google-callback';

    //         return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
    //             'token' => $token,
    //             'user' => urlencode(json_encode($user)),
    //             'status' => 'success',
    //             'message' => urlencode('Registration Success')
    //         ]));

    //     } catch (\Exception $e) {
    //         DB::rollback();

    //         $frontendCallbackUrl = config('app.frontend_url', 'http://localhost:3000') . '/auth/google-callback';

    //         return redirect()->to($frontendCallbackUrl . '?' . http_build_query([
    //             'status' => 'error',
    //             'message' => urlencode('Google login failed: ' . $e->getMessage())
    //         ]));
    //     }
    // }

}
