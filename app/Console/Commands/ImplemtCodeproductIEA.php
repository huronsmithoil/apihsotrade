<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Illuminate\Support\Str;

class ImplemtCodeproductIEA extends Command
{

    protected $signature = 'app:implemtcodeproductiea';
    protected $description = 'Command description';

    public function handle()
    {
        /* -----------------------------------------------------------------
         *  Recorremos los productos en bloques de 500 para no consumir RAM
         * ----------------------------------------------------------------- */
        Product::chunkById(500, function ($products) {

            foreach ($products as $product) {

                // 1. Obtener las dos iniciales a partir del nombre
                $initials  = $this->twoInitials($product->name);
                $baseCode  = 'eU' . $initials;        // ej. eUFB

                /* 2. Saltar si YA tiene un código único y coincide con la
                 *    forma base (evita trabajo innecesario) */
                if (
                    $product->product_code === $baseCode &&
                    ! Product::where('product_code', $baseCode)
                        ->where('id', '!=', $product->id)
                        ->exists()
                ) {
                    continue;
                }

                // 3. Buscar el primer código libre (eUXX, eUXX1, eUXX2, …)
                $finalCode = $this->findUniqueCode($baseCode, $product->id);

                // 4. Guardar
                $product->product_code = $finalCode;
                $product->save();
            }
        });

        $this->info('product_code actualizado para todos los productos.');
        return self::SUCCESS;
    }

    /* ==============================================================
     *  Funciones auxiliares
     * ============================================================== */

    /**
     * Devuelve dos iniciales:
     *  - Si el nombre tiene ≥2 palabras → 1ª letra de las dos primeras.
     *  - Si tiene 1 sola palabra       → las dos primeras letras.
     *  Caracteres no alfabéticos se eliminan.
     */
    private function twoInitials(string $label): string
    {
        // Dividir por espacios, comas, paréntesis, etc.
        $words = preg_split('/[\s,()]+/', $label, -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) >= 2) {
            return strtoupper(
                Str::substr(preg_replace('/[^A-Za-z]/', '', $words[0]), 0, 1) .
                    Str::substr(preg_replace('/[^A-Za-z]/', '', $words[1]), 0, 1)
            );
        }

        return strtoupper(Str::substr(preg_replace('/[^A-Za-z]/', '', $words[0]), 0, 2));
    }

    /**
     * Encuentra un código libre añadiendo un sufijo numérico si es necesario.
     * Evita colisión con otros productos y consigo mismo.
     */
    private function findUniqueCode(string $baseCode, int $currentId): string
    {
        $candidate = $baseCode;
        $suffix    = 0;

        while (
            Product::where('product_code', $candidate)
            ->where('id', '!=', $currentId)
            ->exists()
        ) {
            $suffix++;
            $candidate = $baseCode . $suffix;  // eUFB1, eUFB2, …
        }

        return $candidate;
    }
}
