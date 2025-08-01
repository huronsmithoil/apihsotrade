<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountConfirmationEmail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;

class EmailAuthController extends Controller
{
    public function store(Request $request)
    {
        try {
            $validate = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8',
            ]);

            $verificationToken = Str::random(60);

            $usuario = User::create([
                'name' => $request->name,
                'email' => strtolower($request->email),
                'password' => Hash::make($request->password),
                'email_verification_token' => $verificationToken,
                'email_verified_at' => null
            ]);

            try {
                // Cambia esta URL por la de tu frontend
                $frontendUrl = env('FRONTEND_URL');
                // $verificationUrl = "https://hsotrade.com/verify-email?token={$verificationToken}";

                $baseUrl = env('VERIFICATION_URL', 'https://hsotrade.com/verify-email?token=');
                $verificationUrl = "{$baseUrl}{$verificationToken}";

                Mail::to($usuario->email)
                    ->send(new AccountConfirmationEmail($usuario, $verificationUrl));

                return response()->json([
                    'status' => 200,
                    'message' => 'User created. Please verify your email.',
                ], 200);
            } catch (\Exception $mailException) {
                $usuario->delete();
                return response()->json([
                    'status' => 400,
                    'message' => 'The email could not be delivered. Please use a valid email address.',
                    'error' => $mailException->getMessage()
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error creating user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function verifyEmail($token)
    {
        try {
            $user = User::where('email_verification_token', $token)->first();

            if (!$user) {
                $frontendUrl = env('FRONTEND_URL', 'https://hsotrade.com');
                return redirect("https://hsotrade.com/verify-email?success=false&message=Invalid or expired verification token");
            }

            $user->email_verified_at = now();
            $user->email_verification_token = null;
            $user->save();

            $frontendUrl = env('FRONTEND_URL', 'https://hsotrade.com');
            return redirect("https://hsotrade.com/verify-email?success=true&message=Email verified successfully");
        } catch (\Exception $e) {
            $frontendUrl = env('FRONTEND_URL', 'https://hsotrade.com');
            return redirect("https://hsotrade.com/verify-email?success=false&message=Error verifying email");
        }
    }
}
