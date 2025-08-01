<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Widgets;
use App\Models\Workspace;

use Illuminate\Support\Facades\Auth;

class WidgetsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($id)
    {
        try {
            $widgets = Widgets::where('workspace_id', $id)->get();

            if ($widgets->isEmpty()) {
                return response()->json(['message' => 'No widgets found for this workspace.'], 404);
            }

            return response()->json($widgets, 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error retrieving widgets: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $id)
    {
        try {
            $workspace = Workspace::where('id', $id)->first();

            if ($workspace == null) {
                return response()->json([
                    'status' => '404',
                    'message' => 'Workspace not found'
                ], 404);
            }

            $widget = new Widgets();
            $widget->workspace_id = $id;
            $widget->type = $request->input('type'); // Usa input() en lugar de acceso directo
            $widget->position_row = $request->input('position_row');
            $widget->position_col = $request->input('position_col');
            $widget->query = $request->input('query');
            $widget->size_cols = $request->input('size_cols'); // Valor por defecto de 1
            $widget->size_rows = $request->input('size_rows'); //
            $widget->save();

            return response()->json($widget, 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error creating widget: ' . $e->getMessage()
            ], 500);
        }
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
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            // Buscar el widget existente
            $widget = Widgets::findOrFail($id);

            // Actualizar los campos que se proporcionan
            if ($request->has('type')) {
                $widget->type = $request->input('type');
            }

            if ($request->has('position_row')) {
                $widget->position_row = $request->input('position_row');
            }

            if ($request->has('position_col')) {
                $widget->position_col = $request->input('position_col');
            }

            if ($request->has('query')) {
                $widget->query = $request->input('query');
            }

<<<<<<< HEAD
=======
            if ($request->has('size_cols')) {
                $widget->size_cols = $request->input('size_cols');
            }

            if ($request->has('size_rows')) {
                $widget->size_rows = $request->input('size_rows');
            }
>>>>>>> 145ab22a7a1665b5eb273ef9ec23f08d9f254950


            // Guardar los cambios
            $widget->save();

            // Devolver el widget actualizado
            return response()->json($widget, 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => '404',
                'message' => 'Widget not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error updating widget: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            // Buscar el widget existente
            $widget = Widgets::findOrFail($id);

            // Eliminar el widget
            $widget->delete();

            // Devolver respuesta de éxito
            return response()->json([
                'status' => '200',
                'message' => 'Widget deleted successfully'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => '404',
                'message' => 'Widget not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => '500',
                'message' => 'Error deleting widget: ' . $e->getMessage()
            ], 500);
        }
    }
}
