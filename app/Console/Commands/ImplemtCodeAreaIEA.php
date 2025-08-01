<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Area;
use Illuminate\Support\Str;

class ImplemtCodeAreaIEA extends Command
{
    protected $signature = 'app:implemtcodeareaiea';
    protected $description = 'Command description';

    // Mapa de excepciones PADD ➜ nombre
    private array $paddMap = [
        'padd_1a'                  => 'New England',
        'padd_1b'                  => 'Central Atlantic',
        'padd_1c'                  => 'Lower Atlantic',
        'padd_1'                   => 'East Coast',
        'padd_2'                   => 'Midwest',
        'padd_3'                   => 'Gulf Coast',
        'padd_4'                   => 'Rocky Mountain',
        'padd_5_except_california' => 'West Coast, AK, HI (Except California)',
    ];

    public function handle(): int
    {
        // Recorremos en chunks para evitar consumir mucha memoria
        Area::chunkById(500, function ($areas) {
            foreach ($areas as $area) {

                $label      = $this->paddMap[$area->name] ?? $area->name;
                $initials   = $this->twoInitials($label);
                $baseCode   = 'eU' . $initials;

                // --- 1) Si ya lo tiene y es único → nada que hacer
                if (
                    $area->area_code === $baseCode &&
                    !Area::where('area_code', $baseCode)->where('id', '!=', $area->id)->exists()
                ) {
                    continue;
                }

                // --- 2) Buscar un código libre --------------------------------
                $finalCode = $this->findUniqueCode($baseCode, $area->id);

                // --- 3) Guardar  ---------------------------------------------
                $area->area_code = $finalCode;
                $area->save();
            }
        });

        $this->info('Se actualizaron los códigos sin duplicados.');
        return self::SUCCESS;
    }

    /* ================================================================ */
    /*  Funciones auxiliares                                             */
    /* ================================================================ */

    // Devuelve las dos iniciales (o dos primeras letras si hay una sola palabra)
    private function twoInitials(string $label): string
    {
        $words = preg_split('/[\s,()]+/', $label, -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) >= 2) {
            return strtoupper(
                Str::substr($words[0], 0, 1) .
                    Str::substr($words[1], 0, 1)
            );
        }

        return strtoupper(Str::substr($words[0], 0, 2));
    }

    // Encuentra el primer código libre (base, base1, base2, …)
    private function findUniqueCode(string $baseCode, int $currentId): string
    {
        $candidate = $baseCode;
        $suffix    = 0;

        while (
            Area::where('area_code', $candidate)
            ->where('id', '!=', $currentId)
            ->exists()
        ) {
            $suffix++;
            $candidate = $baseCode . $suffix;   // eUNE1, eUNE2, …
        }

        return $candidate;
    }
}
