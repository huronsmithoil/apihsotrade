<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ArgusProduct;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;

class FetchArgusProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fetchargusproducts {--date= : YYYY-MM-DD  día cuyas publicaciones se leerán}
                            {--limit=100 : Límite de filas por petición}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /* -----------------------------------------------------------------
     | 1. Parámetros y variables básicas
     * -----------------------------------------------------------------*/
        $date = $this->option('date')
            ? Carbon::createFromFormat('Y-m-d', $this->option('date'))
            : now();

        $limit = (int) $this->option('limit') ?: 100;

        $endpoint = 'https://hsoinc.odoo.com/jsonrpc';
        $database = config('services.odoo.db',  'huronsmithoil-v3-main-19710570');
        $uid      = (int) config('services.odoo.uid', 75);
        $password =       config('services.odoo.pass', '123456');

        $from = $date->copy()->startOfDay()->format('Y-m-d H:i:s');
        $to   = $date->copy()->endOfDay()->format('Y-m-d H:i:s');

        /* -----------------------------------------------------------------
     | 2. Cuerpo JSON-RPC (pedimos code_id)
     * -----------------------------------------------------------------*/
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
                    [[
                        ['publication_date', '>=', $from],
                        ['publication_date', '<=', $to]
                    ]],
                    [
                        'fields' => ['product_description', 'code_id'], // ← 🔸
                        'limit'  => $limit,
                    ],
                ],
            ],
        ];

        /* -----------------------------------------------------------------
     | 3. Llamada HTTP
     * -----------------------------------------------------------------*/
        $response = Http::timeout(30)
            ->acceptJson()
            ->withOptions(['verify' => storage_path('certs/cacert.pem')])
            ->post($endpoint, $body);

        if ($response->failed()) {
            $this->error('❌  Error al llamar a Odoo: ' . $response->status());
            return self::FAILURE;
        }

        $payload = $response->json();

        if (isset($payload['error'])) {
            $this->error('❌  Error JSON-RPC: '
                . json_encode($payload['error'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return self::FAILURE;
        }

        $records = collect($payload['result'] ?? []);
        if ($records->isEmpty()) {
            $this->info('No se encontraron productos para ' . $date->toDateString());
            return self::SUCCESS;
        }

        /* -----------------------------------------------------------------
     | 4. Códigos ya tomados
     * -----------------------------------------------------------------*/
        $takenCodes = ArgusProduct::pluck('product_code')->filter()->toArray();
        $newCodes   = [];

        /* -----------------------------------------------------------------
     | 5. Normalizar y generar datos
     * -----------------------------------------------------------------*/
        $products = $records->map(function ($r) use (&$takenCodes, &$newCodes) {

            /* ---- nombre “slug” ---- */
            $raw  = trim($r['product_description'] ?? '');
            $slug = preg_replace('/\s+/', '_', $raw);
            if ($slug === '') {
                return null;
            }

            /* ---- product_code único ---- */
            $code = $this->generateUniqueCode($slug, $takenCodes, $newCodes);

            /* ---- code_id recibido de Odoo ---- */
            $codeIdArgus = null;
            if (isset($r['code_id'])) {
                // si viene como relación [id, "Nombre"], obtén el id; si no, ya es el id
                $codeIdArgus = is_array($r['code_id']) ? $r['code_id'][0] : $r['code_id'];
            }

            return [
                'name'           => $slug,
                'product_code'   => $code,
                'code_id_argus'  => $codeIdArgus,  // ← 🔸 nuevo campo
                'created_at'     => now(),
                'updated_at'     => now(),
            ];
        })
            ->filter()
            ->unique('name')
            ->values();

        /* -----------------------------------------------------------------
     | 6. Mostrar en consola
     * -----------------------------------------------------------------*/
        $this->table(
            ['name', 'product_code', 'code_id_argus'],
            $products->map(fn($p) => [$p['name'], $p['product_code'], $p['code_id_argus']])
        );

        /* -----------------------------------------------------------------
     | 7. Guardar / actualizar
     * -----------------------------------------------------------------*/
        ArgusProduct::upsert(
            $products->toArray(),
            ['name'],                                   // clave única
            ['product_code', 'code_id_argus', 'updated_at'] // ← 🔸 campos a actualizar
        );

        $this->info($products->count() . ' productos sincronizados.');
        return self::SUCCESS;
    }

    /* ================================================================
 |  Auxiliar: genera un código alfanumérico único
 * ================================================================*/
    private function generateUniqueCode(string $slug, array &$taken, array &$generated): string
    {
        // Palabras separadas por "_" u otros separadores no alfanuméricos
        $words = array_values(array_filter(
            preg_split('/[^A-Za-z0-9]+/', $slug),
            fn($w) => $w !== ''
        ));

        // Convertimos a mayúsculas para el código
        $words = array_map('strtoupper', $words);

        $maxLen = max(array_map('strlen', $words));

        // 1. Intentos incrementando longitud por palabra (1,2,3…)
        for ($len = 1; $len <= $maxLen; $len++) {
            // concatenamos substr(word,0,$len)
            $candidate = implode('', array_map(
                fn($w) => substr($w, 0, min($len, strlen($w))),
                $words
            ));

            if (!$this->codeTaken($candidate, $taken, $generated)) {
                $taken[]     = $candidate;
                $generated[] = $candidate;
                return $candidate;
            }
        }

        // 2. Si todas las combinaciones chocan, usar slug sin "_" y truncar a 10
        $base = substr(strtoupper(preg_replace('/_+/', '', $slug)), 0, 10);
        $suffix = 0;
        $candidate = $base;
        while ($this->codeTaken($candidate, $taken, $generated)) {
            $suffix++;
            $candidate = $base . $suffix;  // GASOIL10P1, GASOIL10P2…
        }

        $taken[]     = $candidate;
        $generated[] = $candidate;
        return $candidate;
    }

    private function codeTaken(string $code, array $taken, array $generated): bool
    {
        return in_array($code, $taken, true) || in_array($code, $generated, true);
    }
}
