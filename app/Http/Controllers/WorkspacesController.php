<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;



class WorkspacesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($id)
    {
        try {
            $user = Auth::user();
            $workspaces = Workspace::where('user_id', $id)->where('user_id', $user->id)->get();

            if ($workspaces->isEmpty()) {
                return response()->json(['message' => 'No workspaces found for this user.'], 404);
            }

            return response()->json($workspaces, 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error retrieving workspaces: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        try {

            $user = User::where('id', strtolower($request->user_id))->first();
            if ($user == null) {
                return response()->json([
                    'status' => '404',
                    'message' => 'User not found'
                ], 404);
            }

            $workspace = new Workspace();
            $workspace->title = $request->title;
            $workspace->description = $request->description;
            $workspace->is_default = $request->is_default;
            $workspace->user_id = $request->user_id;
            $workspace->is_favorite = false;
            $workspace->save();

            return response()->json($workspace, 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error creating workspace: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id, Request $request)
    {
        try {
            // Validar los datos de entrada
            $request->validate([
                'title' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'is_default' => 'sometimes|boolean',
                'user_id' => 'sometimes|exists:users,id'
            ]);

            // Buscar el workspace existente
            $workspace = Workspace::findOrFail($id);

            // Actualizar los campos proporcionados
            if ($request->has('title')) {
                $workspace->title = $request->title;
            }

            if ($request->has('description')) {
                $workspace->description = $request->description;
            }

            if ($request->has('is_default')) {
                $workspace->is_default = $request->is_default;
            }

            if ($request->has('is_favorite')) {
                $workspace->is_favorite = $request->boolean("is_favorite");
            }

            // Opcional: cambiar el usuario si se proporciona y el usuario actual tiene permisos
            if ($request->has('user_id')) {
                $newUser = User::findOrFail($request->user_id);
                $workspace->user_id = $newUser->id;
            }

            // Guardar los cambios
            $workspace->save();

            return response()->json($workspace, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => '404',
                'message' => 'Workspace not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error updating workspace: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Inicia el bloque try para manejar excepciones
        try {
            // Busca el workspace por ID y lanza una excepción si no se encuentra
            $workspace = Workspace::findOrFail($id);

            // Elimina los widgets asociados con el workspace
            $widgetsDeleted = $workspace->widgets()->delete();

            // Elimina el workspace
            $workspace->delete();

            // Retorna una respuesta exitosa indicando que los widgets han sido eliminados
            return response()->json([
                'status' => '204',
                'message' => 'Workspace and associated widgets deleted successfully',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Maneja el caso cuando el workspace no se encuentra
            return response()->json([
                'status' => '404',
                'message' => 'Workspace not found'
            ], 404);
        } catch (\Exception $e) {
            // Maneja cualquier otro tipo de excepciones
            return response()->json([
                'status' => '500',
                'message' => 'Error deleting workspace: ' . $e->getMessage()
            ], 500);
        }
    }
}
