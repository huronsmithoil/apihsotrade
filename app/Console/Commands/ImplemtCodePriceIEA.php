<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Data;

class ImplemtCodePriceIEA extends Command
{
    protected $signature = 'app:priceiea';
    protected $description = 'Command description';

    private const API_SEGMENT = 'e1A';
    public function handle()
    {
        // Cargamos producto y área para evitar N+1
        Data::with(['product:id,product_code', 'area:id,area_code'])
            ->chunkById(1000, function ($rows) {

                foreach ($rows as $row) {

                    /* 1. Segmentos ------------------------------------------------ */
                    $productCode = $row->product->product_code ?? '';
                    $areaCode    = $row->area->area_code       ?? '';
                    $dateSegment = $row->period
                        ? str_replace('-', '', $row->period)
                        : '';

                    /* 2. Construir el código final (sin segmento M) --------------- */
                    $code = 'H' . $productCode .
                        'S' . self::API_SEGMENT .
                        'O' . $areaCode .
                        'T' . $dateSegment;

                    /* 3. Guardar solo si cambió ----------------------------------- */
                    if ($row->code !== $code) {
                        $row->code = $code;
                        $row->save();
                    }
                }
            });

        $this->info('Campo "code" actualizado correctamente.');
        return self::SUCCESS;
    }
}
