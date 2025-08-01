<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\BetaApprovalRequest;
use App\Mail\BetaApprovalNotification;

class BetaRegistrationController extends Controller
{
    public function register(Request $request)
    {

        try {
            // Validar email
            $request->validate(['email' => 'required|email']);

            // Buscar usuario
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'status' => 404,
                    'message' => 'User not found. Please register first.'
                ], 404);
            }

            if ($user->access) {
                return response()->json([
                    'message' => 'User already has beta access.',
                    'status' => 200
                ], 200);
            }

            // Verificar que el correo admin esté configurado
            $adminEmail = env('MAIL_ADMIN_ADDRESS');
            if (!$adminEmail) {
                throw new \Exception("Server configuration error");
            }

            // Enviar correo
            Mail::to($adminEmail)->send(new BetaApprovalRequest($user));

            return response()->json([
                'message' => 'Beta access request sent successfully. Waiting for admin approval.'
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Invalid email format.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Server Error. Contact support if the issue persists.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function approveUser(Request $request, $userId)
    {
        // Validar que el que hace la petición es admin
        // Puedes usar middleware de autenticación y roles aquí

        $user = User::findOrFail($userId);

        // Si ya tenía acceso, no hacer nada
        if ($user->access) {
            return response()->json([
                'message' => 'User already had beta access.'
            ]);
        }

        $user->access = true;
        $user->save();

        // Notificar al usuario
        Mail::to($user->email)->send(new BetaApprovalNotification($user));

        return response()->json([
            'message' => 'User approved for beta access.'
        ]);
    }
}
