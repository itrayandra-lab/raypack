<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 't_invoices';

    protected $fillable = [
        'po_id',
        'company_id',
        'bank_account_id',
        'tax_attribute_id',
        'invoice_no',
        'type',
        'dp_percentage',
        'dp_amount',
        'discount_amount',
        'discount_percentage',
        'due_date',
        'notes',
        'is_ppn',
        'tax_rate_value',
        'is_pph23',
        'pph23_rate',
        'pph23_amount',
        'grand_total',
        'total_paid',
        'unpaid_balance',
        'upload_token',
        'sign_token',
        'signed_by',
        'signed_at',
        'closed_at',
        'final_invoice_id',
    ];

    protected $casts = [
        'is_ppn' => 'boolean',
        'is_pph23' => 'boolean',
        'dp_percentage' => 'decimal:2',
        'dp_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'tax_rate_value' => 'decimal:2',
        'pph23_rate' => 'decimal:2',
        'pph23_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'unpaid_balance' => 'decimal:2',
        'due_date' => 'date',
        'signed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function po()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function taxAttribute()
    {
        return $this->belongsTo(\App\Models\MasterData\Attribute::class, 'tax_attribute_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function paymentLogs()
    {
        return $this->hasMany(PaymentLog::class, 'invoice_id');
    }

    public function finalInvoice()
    {
        return $this->belongsTo(Invoice::class, 'final_invoice_id');
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'invoice_id');
    }

    /**
     * Label item invoice: [Deskripsi] - [Merek Produk].
     *
     * Item invoice hanya menyimpan description, sehingga merek & produk
     * dilengkapi dari item PO yang cocok (terutama untuk invoice lama).
     *
     * @return array<int, string> [invoice_item_id => label]
     */
    public function itemLabels(): array
    {
        $po = $this->po;

        if ($po && !$po->relationLoaded('items')) {
            $po->load([
                'brand',
                'items.brand',
                'items.product.brand',
                'items.ingredient',
                'items.packaging',
            ]);
        }

        $poItems = $po ? $po->items : collect();
        $used    = [];
        $labels  = [];

        foreach ($this->items as $item) {
            $match = self::matchInvoiceItemToPoItem($item, $poItems, $used);
            if ($match) {
                $used[$match->id] = true;
            }

            $labels[$item->id] = self::composeInvoiceItemLabel($item, $match, $po);
        }

        return $labels;
    }

    protected static function cleanInvoiceItemDescription($description): string
    {
        $desc = trim(preg_replace('/\s+/', ' ', (string) $description));

        return trim(preg_replace('/\s*[-\x{2013}\x{2014}]\s*$/u', '', $desc));
    }

    protected static function normalizeInvoiceText($value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) $value));
    }

    protected static function poItemProductName(?PurchaseOrderItem $poItem): string
    {
        if (!$poItem) {
            return '';
        }

        if ($poItem->item_type === 'INGREDIENT' && $poItem->ingredient) {
            return (string) ($poItem->ingredient->ingredient_name ?? '');
        }

        if ($poItem->item_type === 'PACKAGING' && $poItem->packaging) {
            return (string) \App\Models\PackagingType::formatDisplayName($poItem->packaging);
        }

        return (string) ($poItem->product->name ?? '');
    }

    protected static function matchInvoiceItemToPoItem(InvoiceItem $invoiceItem, $poItems, array $used): ?PurchaseOrderItem
    {
        $desc     = self::cleanInvoiceItemDescription($invoiceItem->description);
        $normDesc = self::normalizeInvoiceText($desc);
        $netto    = (float) $invoiceItem->netto;
        $qty      = (float) $invoiceItem->qty;
        $price    = (float) $invoiceItem->price;

        $best      = null;
        $bestScore = 0;

        foreach ($poItems as $poItem) {
            if (isset($used[$poItem->id])) {
                continue;
            }

            $score = 0;

            $productNorm = self::normalizeInvoiceText(self::poItemProductName($poItem));
            if ($productNorm !== '' && $normDesc !== ''
                && ($productNorm === $normDesc || str_contains($normDesc, $productNorm) || str_contains($productNorm, $normDesc))) {
                $score += 100;
            }

            $poDescNorm = self::normalizeInvoiceText($poItem->description);
            if ($poDescNorm !== '' && $normDesc !== '') {
                if ($poDescNorm === $normDesc) {
                    $score += 80;
                } elseif (str_contains($normDesc, $poDescNorm) || str_contains($poDescNorm, $normDesc)) {
                    $score += 30;
                }
            }

            if ($netto > 0 && abs((float) $poItem->netto - $netto) < 0.001) {
                $score += 20;
            }
            if ($qty > 0 && abs((float) $poItem->qty - $qty) < 0.001) {
                $score += 10;
            }
            if ($price > 0 && abs((float) $poItem->price_per_qty - $price) < 0.01) {
                $score += 5;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best      = $poItem;
            }
        }

        return $bestScore >= 20 ? $best : null;
    }

    protected static function composeInvoiceItemLabel(InvoiceItem $invoiceItem, ?PurchaseOrderItem $poItem, $po): string
    {
        $desc = self::cleanInvoiceItemDescription($invoiceItem->description);

        if (!$poItem) {
            return $desc;
        }

        $brand = trim((string) ($poItem->brand?->brand_name
            ?? $poItem->product?->brand?->brand_name
            ?? $po?->brand?->brand_name
            ?? ''));

        $product = trim(self::poItemProductName($poItem));

        // Format: merek kapital semua, nama produk kapital di awal kata.
        $brandUpper   = mb_strtoupper($brand);
        $productTitle = $product === '' ? '' : ucwords(mb_strtolower($product));
        $brandProduct = trim($brandUpper . ' ' . $productTitle);

        if ($brandProduct === '') {
            return $desc;
        }

        // Label yang sudah memuat merek & produk tidak ditambah lagi,
        // cukup diformat ulang.
        $normDesc   = self::normalizeInvoiceText($desc);
        $hasBrand   = self::descriptionContainsBrand($normDesc, $brand);
        $hasProduct = $product !== '' && str_contains($normDesc, self::normalizeInvoiceText($product));

        if ($desc !== '' && $hasBrand && ($hasProduct || $product === '')) {
            if ($product !== '') {
                $desc = str_ireplace($product, $productTitle, $desc);
            }

            // Ganti merek hanya di kemunculan pertama dan jangan bila merek
            // sudah menjadi bagian dari nama produk (biar tetap Title Case).
            $brandInsideProduct = $product !== '' && mb_stripos($product, $brand) !== false;
            if ($brand !== '' && !$brandInsideProduct) {
                $desc = preg_replace('/' . preg_quote($brand, '/') . '/iu', $brandUpper, $desc, 1);
            }

            return $desc;
        }

        return $desc === '' ? $brandProduct : $desc . ' - ' . $brandProduct;
    }

    /**
     * Cek apakah deskripsi sudah memuat merek, termasuk saat merek panjang
     * hanya ditulis sebagian (mis. "NONIS BEAUTE" dari
     * "NONIS BEAUTE YOUR FAVORITE BEAUTY CHOICE").
     */
    protected static function descriptionContainsBrand(string $normDesc, string $brand): bool
    {
        $brandNorm = self::normalizeInvoiceText($brand);
        if ($brandNorm === '' || $normDesc === '') {
            return false;
        }

        if (str_contains($normDesc, $brandNorm)) {
            return true;
        }

        foreach (preg_split('/\s+/', trim($brand)) ?: [] as $token) {
            $normToken = self::normalizeInvoiceText($token);
            if (mb_strlen($normToken) >= 3 && str_contains($normDesc, $normToken)) {
                return true;
            }
        }

        return false;
    }
}
