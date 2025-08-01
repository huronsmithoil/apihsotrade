<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Plan;
use Illuminate\Support\Facades\Validator;
use App\Models\Workspace;

class CheckWorkSpaces
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Obtiene el usuario autenticado
        $user = $request->user();

<<<<<<< HEAD
        $planSlug = optional($user->plan)->name ?? 'free';

        // 2) Lee el JSON y lo cachea 10 min para evitar I/O en cada request
        $limits = cache()->remember('plans_json', now()->addMinutes(10), function () {
            $path = base_path('plans.json');
            return json_decode(file_get_contents($path), true) ?? [];
        });

        $limit = data_get($limits, "{$planSlug}.workspaces");

        // null o no definido = sin límite
        if ($limit !== null && $user->Workspaces()->count() >= $limit) {
=======
        // 2) Verifica si el usuario está autenticado
        if (!$user) {
>>>>>>> 145ab22a7a1665b5eb273ef9ec23f08d9f254950
            return response()->json([
                'status' => '401',
                'message' => 'User not authenticated'
            ], 401);
        }

        // 3) Valida el contenido de la solicitud
        $validator = Validator::make($request->all(), [
            'description' => 'required|string|max:255',
            'title' => 'required|string|max:100',
            'is_default' => 'boolean',
            'user_id' => 'required|integer|exists:users,id',
            'is_favorite' => 'boolean',
        ]);

        // 4) Verifica si la validación falla
        if ($validator->fails()) {
            return response()->json([
                'status' => '422',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // 5) Busca el plan del usuario en la base de datos
        $userPlan = Plan::where('user_id', $request->input('user_id'))->first();

        // 6) Verifica si el plan existe
        if (!$userPlan) {
            return response()->json([
                'status' => '404',
                'message' => 'No plan found for this user'
            ], 404);
        }

        // 7) Lee el archivo plans.json
        $plansPath = base_path('plans.json');

        if (!file_exists($plansPath)) {
            return response()->json([
                'status' => '500',
                'message' => 'Plans configuration file not found'
            ], 500);
        }

        // 8) Decodifica el contenido del JSON
        $plans = json_decode(file_get_contents($plansPath), true);

        // 9) Cuenta los workspaces del usuario
        $workspaceCount = Workspace::where('user_id', $request->input('user_id'))->count();

        // 10) Obtiene la información del plan del usuario
        $currentPlanInfo = $plans[$userPlan->name] ?? null;

        // 11) Verifica si el plan existe en la configuración
        if (!$currentPlanInfo) {
            return response()->json([
                'status' => '400',
                'message' => 'Invalid plan configuration'
            ], 400);
        }

        // 12) Verifica el límite de workspaces
        if ($currentPlanInfo['workspaces'] !== null && $workspaceCount >= $currentPlanInfo['workspaces']) {
            return response()->json([
                'status' => '403',
                'message' => 'Workspace limit reached',
                'current_workspaces' => $workspaceCount,
                'plan_limit' => $currentPlanInfo['workspaces']
            ], 403);
        }

        // 13) Añade información adicional a la solicitud
        $request->attributes->set('plan', $userPlan);
        $request->attributes->set('workspace_count', $workspaceCount);
        $request->attributes->set('plan_info', $currentPlanInfo);

        // 14) Continúa con la ejecución del siguiente middleware o controlador
        return $next($request);
    }
}
