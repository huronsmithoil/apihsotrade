<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

class WebhookController extends Controller
{
    public function sendData(Request $request)
    {
        set_time_limit(120);



        // Definir los datos que deseas enviar
        $data = [
            "phone" => "a",
            "x_studio_html_field_4d_1iv8qjich" => $request->name . " " . $request->web,
        ];

        try {
            // Realizar la solicitud POST con verificación SSL desactivada
            $response = Http::withOptions(['verify' => false, 'timeout' => 120])->post(
                'https://huronsmithoil.app.n8n.cloud/webhook/2ad34916-9f93-4f4f-acb5-2d1b630370af',
                $data
            );

            // Verificar si la solicitud fue exitosa
            if ($response->successful()) {
                return response()->json([
                    'message' => 'Datos enviados correctamente.',
                    'response' => $response->json(),
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Error al enviar datos.',
                    'response' => $response->body(),
                    'status' => $response->status(),
                ], $response->status());
            }
        } catch (RequestException $e) {
            // Maneja cualquier excepción que ocurra
            return response()->json([
                'message' => 'Error durante la solicitud.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
