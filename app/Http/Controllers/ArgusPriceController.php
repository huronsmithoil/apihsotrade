<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Argus;
use App\Models\ArgusProduct;
use Carbon\Carbon;




class ArgusPriceController extends Controller
{

    public function filter()
    {
        $request = request();

        /*--------------------------------------------------------------
     * 1. Validar entrada
     *-------------------------------------------------------------*/
        $validated = $request->validate([
            'period'  => 'required|date_format:Y-m-d',
            'area'    => 'required|string',   // "all" o nombre de área
            'product' => 'required|string',   // "all" o nombre de producto
        ]);

        /*--------------------------------------------------------------
     * 2. Ajustar la fecha al lunes de la semana
     *-------------------------------------------------------------*/

        /*--------------------------------------------------------------
     * 3. Consulta base sobre ARGUS
     *-------------------------------------------------------------*/
        $query = Argus::with(['area', 'product'])
            ->whereDate('period', $validated['period']);

        /*--------------------------------------------------------------
     * 4. Filtro por ÁREA
     *-------------------------------------------------------------*/
        // if ($validated['area'] !== 'all') {
        //     $area = Area::where('name', $validated['area'])->firstOrFail();
        //     $query->where('area_id', $area->id);
        // } else {
        //     $usArea = Area::where('name', 'us')->first();
        //     if ($usArea) {
        //         $query->where('area_id', '!=', $usArea->id);
        //     }
        // }

        /*--------------------------------------------------------------
     * 5. Filtro por PRODUCTO
     *-------------------------------------------------------------*/
        if ($validated['product'] !== 'all') {
            $product = ArgusProduct::where('name', $validated['product'])->firstOrFail();
            $query->where('product_id', $product->id);
        } else {
            $totalGasoline = ArgusProduct::where('name', 'total_gasoline')->first();
            if ($totalGasoline) {
                $query->where('product_id', '!=', $totalGasoline->id);
            }
        }

        /*--------------------------------------------------------------
     * 6. Obtener resultados
     *-------------------------------------------------------------*/
        $results = $query->get();

        /*--------------------------------------------------------------
     * 7. Formatear respuesta
     *-------------------------------------------------------------*/
        $response = [
            'requested_period' => $validated['period'],
            'product' => $validated['product'] !== 'all' ? $validated['product'] : 'all',
            'data'    => $results->map(function ($item) {
                return [
                    'product'    => $item->product->name,
                    'value'      => $item->value,
                    'code'       => $item->code,
                    'created_at' => $item->created_at,
                ];
            }),
        ];

        return response()->json($response);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function edit(string $id)
    {
        //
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
    public function destroy(string $id)
    {
        //
    }
}
