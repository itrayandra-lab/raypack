<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\MasterData\Attribute;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Uom;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PurchaseOrderExcelSeeder extends Seeder
{
    public int $limit = 10;

    const EXCEL_PATH = 'Book1.xlsx';
    const PO_TYPE = 'in';
    const STATUS_ORDER_CODE = 'DRAFT_PO';
    const CURRENCY_CODE = 'IDR';
    const PO_SOURCE_COMPANY_ID = 9;

    protected array $warnings = [];
    protected array $customerMap = [];
    protected array $customerCodeMap = [];
    protected array $brandMap = [];
    protected array $supplierMap = [];
    protected array $categoryMap = [];
    protected array $uomMap = [];
    protected int $statusOrderId;
    protected int $currencyId;

    public function run(): void
    {
        $dryRun = env('PO_IMPORT_DRY_RUN') === '1';
        $limit = (int) env('PO_IMPORT_LIMIT', $this->limit);

        $path = base_path(self::EXCEL_PATH);
        if (!file_exists($path)) {
            throw new \Exception("File Excel tidak ditemukan: {$path}");
        }

        $rows = $this->readExcel($path);
        $groups = $this->groupRows($rows);

        $this->loadLookups();

        $this->command->info('=====================================================');
        $this->command->info($dryRun ? 'MODE: DRY RUN (tidak ada data ditulis)' : 'MODE: IMPORT BENERAN');
        $this->command->info("Baris Excel: {$rows->count()} | Grup PO unik: {$groups->count()} | Limit: " . ($limit > 0 ? "{$limit} PO pertama" : 'SEMUA'));
        $this->command->info('=====================================================');

        $targets = $limit > 0 ? $groups->take($limit) : $groups;

        $existingNumbers = PurchaseOrder::whereIn('po_number', $targets->keys())
            ->pluck('po_number')
            ->flip();

        $created = 0;
        $skipped = 0;

        foreach ($targets as $poNumber => $items) {
            if ($existingNumbers->has($poNumber)) {
                $this->command->warn("SKIP (po_number sudah ada di DB): {$poNumber}");
                $skipped++;
                continue;
            }

            $first = $items->first();
            $customerName = trim((string) $first['customer']);
            $customerId = $this->resolveCustomer($customerName, $items);
            $customerSource = $customerId ? 'nama' : null;
            if (!$customerId) {
                $customerId = $this->resolveCustomerByPoCode($poNumber);
                $customerSource = $customerId ? 'kode' : null;
            }
            if (!$customerId) {
                $customerId = $this->resolveCustomerByBrand((string) $first['brand']);
                $customerSource = $customerId ? 'brand' : null;
            }
            if (!$customerId) {
                $this->warnings[] = "PO {$poNumber}: customer tidak dikenali (diisi NULL)";
            }

            $brandId = $this->resolveBrand((string) $first['brand'], $customerId);
            $supplierId = $this->resolveSupplier((string) $first['supplier']);
            $categoryId = $this->resolveCategory($items);

            $noteParts = [];
            $excelNote = trim((string) $first['note']);
            if ($excelNote !== '') {
                $noteParts[] = $excelNote;
            }
            foreach ($items as $item) {
                $formulasi = trim((string) $item['no_formulasi']);
                if ($formulasi !== '') {
                    $noteParts[] = 'No. Formulasi (' . trim((string) $item['deskripsi']) . '): ' . $formulasi;
                }
            }
            $note = count($noteParts) > 0 ? implode("\n", $noteParts) : null;

            $subtotal = 0.0;
            foreach ($items as $item) {
                $qty = (float) $item['qty'];
                $price = $this->toNumber($item['price']);
                $subtotal += $qty * $price;

                $excelSubtotal = $this->toNumber($item['subtotal']);
                $diff = abs(($qty * $price) - $excelSubtotal);
                if ($excelSubtotal > 0 && $diff > 1) {
                    $this->warnings[] = "Subtotal mismatch di {$poNumber} ({$item['deskripsi']}): hitung=" . number_format($qty * $price) . " vs excel=" . number_format($excelSubtotal);
                }
            }

            $createdAt = $this->toDate($items->min('waktu'));
            $poDate = $this->toDate($first['tanggal']);

            $summary = sprintf(
                '%s | cust:%s | brand:%s | sup:%s | kat:%s | item:%d | sub:%s',
                $poNumber,
                $customerId
                    ? ($customerName !== '' ? $customerId . '(' . $customerName . ')' : $customerId . '(' . $customerSource . ')')
                    : 'NULL',
                $brandId ? $brandId . '(' . trim((string) $first['brand']) . ')' : 'NULL',
                $supplierId ? $supplierId . '(' . trim((string) $first['supplier']) . ')' : 'NULL',
                $categoryId,
                $items->count(),
                number_format($subtotal, 0, ',', '.')
            );

            if ($dryRun) {
                $this->command->line('[DRY] ' . $summary);
            } else {
                DB::transaction(function () use (&$created, $poNumber, $poDate, $customerId, $brandId, $supplierId, $categoryId, $note, $subtotal, $createdAt, $items, $summary) {
                    $po = PurchaseOrder::create([
                        'po_number' => $poNumber,
                        'order_number' => substr($poNumber, 0, 3),
                        'type' => self::PO_TYPE,
                        'po_date' => $poDate,
                        'customer_id' => $customerId,
                        'po_source' => self::PO_SOURCE_COMPANY_ID,
                        'brand_id' => $brandId,
                        'supplier_id' => $supplierId,
                        'po_category' => $categoryId,
                        'status_order_id' => $this->statusOrderId,
                        'is_locked' => 0,
                        'note' => $note,
                        'subtotal' => round($subtotal, 2),
                        'tax_status' => 0,
                        'tax' => 0,
                        'grand_total' => round($subtotal, 2),
                        'currency_id' => $this->currencyId,
                        'created_by' => null,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);

                    foreach ($items as $item) {
                        PurchaseOrderItem::create([
                            'purchase_orders_id' => $po->id,
                            'product_id' => null,
                            'item_type' => null,
                            'item_id' => null,
                            'description' => trim((string) $item['deskripsi']) ?: null,
                            'netto' => $this->toNumber($item['netto']),
                            'uom_id' => $this->resolveUom((string) $item['satuan']),
                            'formula_id' => null,
                            'qty' => (int) $this->toNumber($item['qty']),
                            'price_per_qty' => $this->toNumber($item['price']),
                            'currency_rate' => 1,
                            'notes' => null,
                            'created_at' => $createdAt,
                            'updated_at' => $createdAt,
                        ]);
                    }

                    $created++;
                    $this->command->line('[OK] id:' . $po->id . ' ' . $summary);
                });
            }
        }

        $this->command->info('=====================================================');
        $this->command->info($dryRun ? 'Selesai (dry run). Tidak ada data ditulis.' : "Selesai. PO dibuat: {$created}, dilewati: {$skipped}");

        if (count($this->warnings) > 0) {
            $this->command->warn('--- PERINGATAN (' . count($this->warnings) . ') ---');
            foreach (array_unique($this->warnings) as $w) {
                $this->command->warn('  ' . $w);
            }
        }
    }

    protected function readExcel(string $path): \Illuminate\Support\Collection
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = collect($sheet->toArray(null, true, false, false));

        $keyMap = [
            'no po supplier' => 'no_po',
            'brand' => 'brand',
            'customer' => 'customer',
            'tanggal' => 'tanggal',
            'deskripsi' => 'deskripsi',
            'netto' => 'netto',
            'satuan' => 'satuan',
            'no formulasi' => 'no_formulasi',
            'qty' => 'qty',
            'price' => 'price',
            'sub total' => 'subtotal',
            'supplier' => 'supplier',
            'note' => 'note',
            'waktu' => 'waktu',
            'kategori' => 'kategori',
        ];

        $headers = collect($rows->shift())->map(fn ($h) => mb_strtolower(trim((string) $h)));
        if (!$headers->contains('no po supplier') || !$headers->contains('deskripsi') || !$headers->contains('qty') || !$headers->contains('price')) {
            throw new \Exception('Header Excel tidak sesuai format. Header terbaca: ' . $headers->implode(', '));
        }

        return $rows
            ->map(function ($row) use ($headers, $keyMap) {
                $combined = $headers->combine(array_values($row));
                $mapped = [];
                foreach ($combined as $header => $value) {
                    $key = $keyMap[$header] ?? null;
                    if ($key !== null) {
                        $mapped[$key] = $value;
                    }
                }
                return collect($mapped);
            })
            ->filter(function ($row) {
                return trim((string) ($row['no_po'] ?? '')) !== ''
                    || trim((string) ($row['deskripsi'] ?? '')) !== '';
            })
            ->values();
    }

    protected function groupRows(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        return $rows
            ->groupBy(fn ($row) => trim((string) $row['no_po']))
            ->map(fn ($g) => $g->values());
    }

    protected function loadLookups(): void
    {
        foreach (Customer::select('id', 'nama_customer', 'code_cust')->get() as $c) {
            $norm = $this->norm($c->nama_customer);
            if ($norm !== '') {
                $this->customerMap[$norm] = $c->id;
            }
            $code = strtolower(trim((string) $c->code_cust));
            if ($code !== '') {
                $this->customerCodeMap[$code] = $c->id;
            }
        }

        foreach (Brand::select('id', 'brand_name', 'customer_id')->orderBy('id')->get() as $b) {
            $norm = $this->norm($b->brand_name);
            if ($norm !== '') {
                $this->brandMap[$norm][] = ['id' => $b->id, 'customer_id' => $b->customer_id];
            }
        }

        foreach (Supplier::select('id', 'prefix', 'supplier_name')->get() as $s) {
            $norm = $this->norm($s->supplier_name);
            if ($norm !== '') {
                $this->supplierMap[$norm] = $s->id;
            }
            $full = $this->norm(trim(($s->prefix ? $s->prefix . ' ' : '') . $s->supplier_name));
            if ($full !== '') {
                $this->supplierMap[$full] = $s->id;
            }
        }

        foreach (Attribute::whereHas('group', fn ($q) => $q->where('code', 'SLS_CATEGORY'))->get() as $a) {
            $this->categoryMap[$a->code] = $a->id;
        }

        $status = Attribute::whereHas('group', fn ($q) => $q->where('code', 'STS_ORDER'))
            ->where('code', self::STATUS_ORDER_CODE)->first();
        if (!$status) {
            throw new \Exception('Status order "' . self::STATUS_ORDER_CODE . '" tidak ditemukan di m_attribute');
        }
        $this->statusOrderId = $status->id;

        $currency = Attribute::whereHas('group', fn ($q) => $q->where('code', 'CURRENCY'))
            ->where('code', self::CURRENCY_CODE)->first();
        if (!$currency) {
            throw new \Exception('Currency "' . self::CURRENCY_CODE . '" tidak ditemukan di m_attribute');
        }
        $this->currencyId = $currency->id;

        foreach (Uom::all() as $u) {
            $this->uomMap[$this->norm($u->name)] = $u->id;
        }
        $aliasMap = ['ml' => 'milliliter', 'gr' => 'gram', 'gram' => 'gram', 'liter' => 'liter', 'ltr' => 'liter'];
        foreach ($aliasMap as $from => $to) {
            if (!isset($this->uomMap[$from]) && isset($this->uomMap[$to])) {
                $this->uomMap[$from] = $this->uomMap[$to];
            }
        }
    }

    protected function resolveCustomer(string $name, $items = null): ?int
    {
        $key = $this->norm($name);
        if ($key === '') {
            return null;
        }
        if (isset($this->customerMap[$key])) {
            return $this->customerMap[$key];
        }

        $alt = preg_replace('/^(pak|bu)\s+/i', '', $key);
        if (is_string($alt) && isset($this->customerMap[$alt])) {
            return $this->customerMap[$alt];
        }

        $candidates = [];
        foreach ($this->customerMap as $normName => $id) {
            if (str_contains($normName, $key) || str_contains((string) $alt, $normName)) {
                $candidates[$id] = $normName;
            }
        }

        if (count($candidates) === 1) {
            return array_key_first($candidates);
        }
        if (count($candidates) > 1) {
            $this->warnings[] = "Customer '{$name}' ambigu: " . implode('; ', $candidates);
            return null;
        }

        return null;
    }

    protected function resolveCustomerByBrand(string $brandName): ?int
    {
        $key = $this->norm($brandName);
        if ($key === '' || !isset($this->brandMap[$key])) {
            return null;
        }

        $customerIds = array_unique(array_column($this->brandMap[$key], 'customer_id'));
        if (count($customerIds) === 1) {
            return (int) reset($customerIds);
        }

        $this->warnings[] = "Customer PO dengan brand '{$brandName}' ambigu (brand ini milik beberapa customer: " . implode(', ', $customerIds) . ')';
        return null;
    }

    protected function resolveCustomerByPoCode(string $poNumber): ?int
    {
        if (preg_match('/\/([A-Z0-9]+)-([A-Z0-9]{2,10})\//i', $poNumber, $m)) {
            $code = strtolower($m[2]);
            if (isset($this->customerCodeMap[$code])) {
                return $this->customerCodeMap[$code];
            }
            if (!isset($this->customerCodeMap[strtolower($m[1])])) {
                $this->warnings[] = "Kode customer '{$m[2]}' dari PO {$poNumber} tidak ditemukan di m_customer.code_cust";
            }
        }
        return null;
    }

    protected function resolveBrand(string $name, ?int $customerId): ?int
    {
        $key = $this->norm($name);
        if ($key === '' || !isset($this->brandMap[$key])) {
            if ($key !== '') {
                $this->warnings[] = "Brand '{$name}' tidak ditemukan di m_brand (diisi NULL)";
            }
            return null;
        }

        $list = $this->brandMap[$key];
        if (count($list) > 1) {
            foreach ($list as $b) {
                if ($b['customer_id'] === $customerId) {
                    return $b['id'];
                }
            }
        }

        return $list[0]['id'];
    }

    protected function resolveSupplier(string $name): ?int
    {
        $key = $this->norm($name);
        if ($key === '') {
            return null;
        }
        if (isset($this->supplierMap[$key])) {
            return $this->supplierMap[$key];
        }
        $this->warnings[] = "Supplier '{$name}' tidak ditemukan di m_supplier (diisi NULL)";
        return null;
    }

    protected function resolveCategory($items): int
    {
        $first = $items->first();
        $kategori = mb_strtolower(trim((string) $first['kategori']));
        $desc = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $first['deskripsi'])));

        $code = null;
        if (str_contains($desc, 'halal')) {
            $code = 'HALAL';
        } elseif (str_contains($desc, 'bpom') || str_contains($desc, 'kemenkes')) {
            $code = 'REG';
        } elseif (str_contains($desc, 'uji')) {
            $code = 'UJI';
        } elseif (str_contains($desc, 'waarmerking') || str_contains($desc, 'watermark') || str_contains($desc, 'merek') || str_contains($desc, 'haki')) {
            $code = 'HKI';
        } elseif ($kategori === 'bulk') {
            $code = 'FG';
        } elseif ($kategori === 'halal') {
            $code = 'HALAL';
        } elseif ($kategori === 'bpom' || $kategori === 'kemenkes') {
            $code = 'REG';
        } elseif ($kategori === 'uji') {
            $code = 'UJI';
        } elseif ($kategori === 'watermaking merk') {
            $code = 'HKI';
        } elseif ($kategori !== '') {
            $code = 'ADMIN';
        }

        if ($code === null || !isset($this->categoryMap[$code])) {
            throw new \Exception('Kategori tidak bisa dipetakan: "' . $kategori . '" / "' . $desc . '"');
        }

        return $this->categoryMap[$code];
    }

    protected function resolveUom(string $satuan): ?int
    {
        $key = strtolower(trim($satuan));
        return $this->uomMap[$key] ?? null;
    }

    protected function toNumber($val): float
    {
        if ($val === null || $val === '') {
            return 0.0;
        }
        if (is_numeric($val)) {
            return (float) $val;
        }
        $clean = str_replace(['Rp', ' ', "\xc2\xa0"], '', (string) $val);
        if (preg_match('/,\d{1,4}$/', $clean)) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } else {
            $clean = str_replace([',', '.'], '', $clean);
        }
        return (float) $clean;
    }

    protected function toDate($val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        if ($val instanceof \DateTimeInterface) {
            return $val->format('Y-m-d H:i:s');
        }
        if (is_numeric($val)) {
            return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d H:i:s');
        }
        try {
            return Carbon::parse(trim((string) $val))->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function norm(?string $s): string
    {
        return trim(mb_strtolower(preg_replace('/\s+/', ' ', (string) $s)));
    }
}
