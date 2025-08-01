<?php

namespace App\Http\Controllers\auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use GuzzleHttp\Client;
use Illuminate\Support\Str;

class MicrosoftAuthController extends Controller
{
    /**
     * Redireccionar al usuario a la página de autenticación de Microsoft.
     *
     * @return \Illuminate\Http\Response
     */
    public function redirectToProvider()
    {
        $microsoftDriver = Socialite::driver('microsoft')->stateless();

        // Configurar cliente HTTP con opciones personalizadas para desarrollo
        $guzzleClient = new Client([
            'verify' => env('MICROSOFT_AUTH_SSL_VERIFY', true),
            'curl' => [
                CURLOPT_SSL_VERIFYHOST => env('MICROSOFT_AUTH_SSL_VERIFY', true) ? 2 : 0,
                CURLOPT_SSL_VERIFYPEER => env('MICROSOFT_AUTH_SSL_VERIFY', true),
            ],
        ]);

        $microsoftDriver->setHttpClient($guzzleClient);

        return $microsoftDriver->with([
            'prompt' => 'select_account',
        ])->redirect();
    }

    /**
     * Obtener la información del usuario desde Microsoft.
     *
     * @return \Illuminate\Http\Response
     */
    public function handleProviderCallback(Request $request)
    {
        try {
            $microsoftDriver = Socialite::driver('microsoft')->stateless();

            // Configurar cliente HTTP con opciones personalizadas para desarrollo
            $guzzleClient = new Client([
                'verify' => env('MICROSOFT_AUTH_SSL_VERIFY', true),
                'curl' => [
                    CURLOPT_SSL_VERIFYHOST => env('MICROSOFT_AUTH_SSL_VERIFY', true) ? 2 : 0,
                    CURLOPT_SSL_VERIFYPEER => env('MICROSOFT_AUTH_SSL_VERIFY', true),
                ],
            ]);

            $microsoftDriver->setHttpClient($guzzleClient);

            $microsoftUser = $microsoftDriver->user();

            $user = User::where('email', $microsoftUser->getEmail())->first();

            if (!$user) {
                // Crear un nuevo usuario
                $fullName = $microsoftUser->getName();
                $nameParts = explode(' ', $fullName);
                $firstName = $nameParts[0] ?? '';

                $user = User::create([
                    'name' => $firstName,
                    'email' => $microsoftUser->getEmail(),
                    'email_verified_at' => now(),
                    'password' => bcrypt(Str::random(16)),
                    'microsoft_id' => $microsoftUser->getId(),
                    'access' => false, // Por defecto sin acceso
                ]);

                // Devolver error si no tiene acceso
                $userData = json_encode([
                    'error' => 'Access Denied',
                    'email' => $user->email,
                    'message' => 'You do not have beta access. Please request access.',
                    'type' => 'microsoft-auth',
                    'status' => 403,
                ]);

                $html = <<<HTML
                <html>
                <body>
                <script>
                    window.opener.postMessage($userData, '*');
                    window.close();
                </script>
                </body>
                </html>
                HTML;

                return response($html)->header('Content-Type', 'text/html');
            }

            // Verificar si el usuario tiene acceso
            if (!$user->access) {
                $userData = json_encode([
                    'error' => 'Access Denied',
                    'message' => 'You do not have beta access. Please wait for admin approval.',
                    'email' => $user->email,
                    'type' => 'microsoft-auth',
                    'status' => 403,
                ]);

                $html = <<<HTML
                <html>
                <body>
                <script>
                    window.opener.postMessage($userData, '*');
                    window.close();
                </script>
                </body>
                </html>
                HTML;

                return response($html)->header('Content-Type', 'text/html');
            }

            if ($user->microsoft_id !== $microsoftUser->getId()) {
                $userData = json_encode([
                    'token' => null,
                    'message' => 'User already exists with different method',
                    'type' => 'microsoft-auth',
                    'status' => 409,
                ]);

                $html = <<<HTML
                <html>
                <body>
                <script>
                    window.opener.postMessage($userData, '*');
                    window.close();
                </script>
                </body>
                </html>
                HTML;

                return response($html)->header('Content-Type', 'text/html');
            }

            // Crear un token de acceso para la API
            $token = $user->createToken('Microsoft Auth Token')->plainTextToken;

            $userData = json_encode([
                'token' => $token,
                'user' => $user,
                'email' => $user->email,
                'type' => 'microsoft-auth',
                'message' => 'Authentication successful',
                'status' => 200,
            ]);

            $html = <<<HTML
            <html>
            <body>
            <script>
                window.opener.postMessage($userData, '*');
                window.close();
            </script>
            </body>
            </html>
            HTML;

            return response($html)->header('Content-Type', 'text/html');
        } catch (\Exception $e) {
            $userData = json_encode([
                'error' => 'Authentication Error',
                'message' => $e->getMessage(),
                'status' => 500,
            ]);

            $html = <<<HTML
            <html>
            <body>
            <script>
                window.opener.postMessage($userData, '*');
                window.close();
            </script>
            </body>
            </html>
            HTML;

            return response($html)->header('Content-Type', 'text/html');
        }
    }
}
