<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;


class LoginAuthController extends Controller
{
    public function login(Request $request)
    {
        Auth::attempt($request->only(['email', 'password']));
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        $credentials = User::where('email', strtolower($request->email))->first();

        if (!$credentials) {
            return response()->json([
                'status' => '404',
                'mensaje' => 'User not fund'
            ], 404);
        }

        if (!Hash::check($request->password, $credentials->password)) {
            return response()->json([
                'status' => '403',
                'mensaje' => 'password incorrect'
            ], 403);
        }

        // if ($credentials->email_verified_at == null and $credentials->microsoft_id == null) {
        //     return response()->json([
        //         'status' => '401',
        //         'mensaje' => 'User email not verified'
        //     ], 401);
        // }

        // if ($credentials->access == false) {
        //     return response()->json([
        //         'status' => '402',
        //         'mensaje' => 'User not access beta'
        //     ], 402);
        // }

        $token = $credentials->createToken("TOKEN LOGIN")->plainTextToken;
        return response()->json([
            'status' => 'true',
            'mensaje' => 'login sucesful',
            'usuario' => $credentials,
            'token' => $token
        ], 200);
    }
}
