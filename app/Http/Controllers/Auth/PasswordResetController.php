<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\PasswordResetEmail;
use App\Models\User;

class PasswordResetController extends Controller
{
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['error' => 'No user found with this email address'], 400);
        }

        // Generar token
        $token = Password::createToken($user);

        // Crear URL de restablecimiento
        $baseUrl = env('FRONTEND_URL', 'https://hsotrade.com');
        $resetUrl = "{$baseUrl}/reset-password?token={$token}&email={$user->email}";

        try {
            // Enviar correo personalizado
            Mail::to($user->email)
                ->send(new PasswordResetEmail($user, $resetUrl));

            return response()->json(['message' => 'Password reset link sent to your email']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to send password reset email'], 500);
        }
    }

    public function showResetForm(string $token)
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => __($status)])
            : response()->json(['error' => __($status)], 400);
    }
}
