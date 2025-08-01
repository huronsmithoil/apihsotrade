<?php

namespace App\Console\Commands;

use App\Models\Argus;
use App\Models\ArgusProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;



class FetchArgusPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'argus:prices
                        {--from= : Fecha inicial  (YYYY-mm-dd)}
                        {--to=   : Fecha final    (YYYY-mm-dd)}
                        {--date= : Día específico (YYYY-mm-dd; obsoleto)}
                        {--limit=0 : Registros máximos}';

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
        //--------------------------------------------------------------
        // Parámetros
        //--------------------------------------------------------------
        $date  = $this->option('date')
            ? Carbon::createFromFormat('Y-m-d', $this->option('date'))
            : now();

        $limit = (int) $this->option('limit') ?: 100;

        // Credenciales (mejor ponlas en .env)
        $endpoint  = 'https://hsoinc.odoo.com/jsonrpc';
        $database  = config('services.odoo.db',  'huronsmithoil-v3-main-19710570');
        $uid       = (int) config('services.odoo.uid', 75);
        $password  = config('services.odoo.pass', '123456');

        // ── 1) Rango desde … hasta …
        $fromOption = $this->option('from');
        $toOption   = $this->option('to');

        // ── 2) O, en su defecto, un único día (--date o por defecto hoy)
        $dateOption = $this->option('date');

        if ($fromOption || $toOption) {
            // Si el usuario especificó al menos --from, tomamos rango
            $fromDate = Carbon::createFromFormat('Y-m-d', $fromOption ?: $toOption);
            $toDate   = Carbon::createFromFormat('Y-m-d', $toOption   ?: $fromOption);
        } else {
            // Modo antiguo: un solo día
            $fromDate = $dateOption
                ? Carbon::createFromFormat('Y-m-d', $dateOption)
                : now();
            $toDate = $fromDate;
        }

        // Rango horario completo
        $from = $fromDate->copy()->startOfDay()->format('Y-m-d H:i:s');
        $to   = $toDate->copy()->endOfDay()->format('Y-m-d H:i:s');

        //--------------------------------------------------------------
        // Construir body JSON-RPC
        //--------------------------------------------------------------
        $body = [
            'jsonrpc' => '2.0',
            'method'  => 'call',
            'params'  => [
                'service' => 'object',
                'method'  => 'execute_kw',
                'args'    => [
                    $database,
                    $uid,
                    $password,
                    'argus.price',
                    'search_read',
                    [
                        [
                            ['publication_date', '>=', $from],
                            ['publication_date', '<=', $to],
                        ]
                    ],
                    [
                        'fields' => [
                            'repository_id',
                            'quote_id',
                            'value',
                            'publication_date',
                            'product_description',
                            'code_id',          // lo necesitamos para enlazar producto
                        ],
                        'limit'  => $limit,
                    ],
                ],
            ],
        ];

        //--------------------------------------------------------------
        // Llamada HTTP
        //--------------------------------------------------------------
        $response = Http::timeout(30)
            ->acceptJson()
            ->withOptions(['verify' => storage_path('certs/cacert.pem')])
            ->post($endpoint, $body);

        if ($response->failed()) {
            $this->error('❌  Error al llamar a Odoo: ' . $response->status());
            $this->line($response->body());
            return self::FAILURE;
        }

        $payload = $response->json();

        if (isset($payload['error'])) {
            $this->error('❌  Error JSON-RPC: ' . json_encode($payload['error'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return self::FAILURE;
        }

        $records = $payload['result'] ?? [];

        //--------------------------------------------------------------
        // Mostrar los registros en tabla
        //--------------------------------------------------------------
        if (empty($records)) {
            $this->info('No se encontraron registros para ' . $date->toDateString());
            return self::SUCCESS;
        }

        $this->table(
            ['repository_id', 'quote_id', 'value', 'publication_date', 'product_description', 'code_id'],
            collect($records)->map(fn($r) => [
                $r['repository_id'][1] ?? $r['repository_id'][0] ?? '-',
                $r['quote_id'][1]      ?? $r['quote_id'][0]      ?? '-',
                $r['value'],
                $r['publication_date'],
                $r['product_description'] ?? '-',
                is_array($r['code_id']) ? $r['code_id'][0] : $r['code_id'],
            ])
        );
        $this->info(count($records) . ' registros listados.');

        //--------------------------------------------------------------
        // Mapa code_id_argus -> {id, product_code}
        //--------------------------------------------------------------
        $codeIds = collect($records)
            ->map(fn($r) => is_array($r['code_id']) ? $r['code_id'][0] : $r['code_id'])
            ->filter()
            ->unique();

        $productsMap = ArgusProduct::whereIn('code_id_argus', $codeIds)
            ->get(['id', 'product_code', 'code_id_argus'])
            ->keyBy('code_id_argus');         // [code_id_argus => ArgusProduct]

        // -----------------------------------------------------------------
        // Construir filas a insertar
        // -----------------------------------------------------------------
        $rows = collect($records)->map(function ($r) use ($productsMap) {

            $codeOdoo   = is_array($r['code_id']) ? $r['code_id'][0] : $r['code_id'];
            $product    = $productsMap->get($codeOdoo);

            $productId   = $product?->id;
            $productCode = $product?->product_code ?? '';

            // Periodo con y sin guiones
            $period       = Carbon::parse($r['publication_date'])->toDateString(); // 2025-07-15
            $periodPlain  = str_replace('-', '', $period);                        // 20250715

            // Código requerido:  H{product_code}Sa2GOxxxT{periodPlain}
            $customCode = "H{$productCode}Sa2GOxxxT{$periodPlain}";

            return [
                'period'      => $period,     // se sigue guardando con guiones en la columna period
                'area_id'     => 1,
                'product_id'  => $productId,
                'value'       => $r['value'],
                'code'        => $customCode, // fecha sin guiones en la cadena
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
        })->all();


        //--------------------------------------------------------------
        // Insertar en BD
        //--------------------------------------------------------------
        Argus::insert($rows);

        $this->info(count($rows) . ' registros insertados.');
        return self::SUCCESS;
    }
}
