<?php

namespace App\Console\Commands;

use App\Models\AveragePrice;
use App\Models\Data;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CalculateAveragePrice extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'calculate:average-price
                            {--all : Procesar todas las fechas}
                            {--date= : Procesar una fecha específica (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->option('all')) {
            $this->processAllDates();
        } elseif ($date = $this->option('date')) {
            $this->processSingleDate($date);
        } else {
            $this->info("Debes especificar --all para procesar todas las fechas o --date=YYYY-MM-DD para una fecha específica");
        }
    }

    protected function processSingleDate($date)
    {
        $average = Data::whereDate('period', $date)
            ->selectRaw('AVG(value) as average_price')
            ->first();

        $this->info("Precio promedio para {$date}: {$average->average_price}");
    }

    protected function processAllDates()
    {
        $averages = Data::select(
            DB::raw('DATE(period) as date'),
            DB::raw('AVG(value) as average_price'),
            DB::raw('COUNT(*) as records_count')
        )
            ->groupBy(DB::raw('DATE(period)'))
            ->orderBy('date', 'desc')
            ->get();

        $bar = $this->output->createProgressBar(count($averages));
        $bar->start();

        $savedCount = 0;
        $updatedCount = 0;

        foreach ($averages as $avg) {
            $result = AveragePrice::updateOrCreate(
                ['date' => $avg->date],
                [
                    'average_price' => $avg->average_price
                ]
            );

            $result->wasRecentlyCreated ? $savedCount++ : $updatedCount++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $this->info("Proceso completado:");
        $this->info("- Nuevos registros: {$savedCount}");
        $this->info("- Registros actualizados: {$updatedCount}");
        $this->info("- Total procesado: " . count($averages));
    }
}
