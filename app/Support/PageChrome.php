<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\PoCustomer;
use App\Models\PoSupplier;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;

// Bingkai tiap halaman: ilustrasi, pengantar, ringkasan angka, dan panduan formulir.
// Halaman sudah dijaga middleware peran, jadi angka di sini hanya tampil bagi yang boleh membukanya.
class PageChrome
{
    // Foto di public/images/photo (dibuat di Google Flow).
    private const ART = [
        'dashboard' => 'produk', 'customers' => 'brand', 'suppliers' => 'pabrik', 'products' => 'produk', 'stock' => 'gudang',
        'quotations' => 'penawaran', 'po-customers' => 'brand', 'delivery-orders' => 'kirim', 'invoices' => 'keuangan',
        'po-suppliers' => 'pabrik', 'reports' => 'keuangan', 'users' => 'brand', 'activity' => 'penawaran', 'settings' => 'produk', 'password' => 'produk', 'access' => 'brand',
        'search' => 'gudang',
    ];

    private const LEADS = [
        'customers.index' => 'Data pembeli, kontak, alamat kirim, dan termin pembayaran.',
        'suppliers.index' => 'Pabrik dan pemasok lokal maupun impor, lengkap dengan mata uang dan kurs.',
        'products.index' => 'Katalog kemasan: foto, spesifikasi karton, MOQ, dan HPP terakhir.',
        'quotations.index' => 'Penawaran harga, revisi, dan persetujuan sebelum menjadi pesanan.',
        'po-customers.index' => 'Pesanan yang sudah disepakati dan progres pengirimannya.',
        'delivery-orders.index' => 'Surat jalan per karton, dari draft sampai diterima customer.',
        'invoices.index' => 'Tagihan, pembayaran masuk, jatuh tempo, dan verifikasi.',
        'po-suppliers.index' => 'Pemesanan barang ke supplier, penerimaan, dan pembayarannya.',
        'reports.profit' => 'Omzet, HPP, JIS, dan laba dari invoice.',
        'reports.jis' => 'Rekap JIS / Infak dan status penyalurannya.',
        'reports.zizah' => 'Rekap pembagian Zizah per periode.',
        'reports.receivables' => 'Sisa tagihan customer menurut lama keterlambatan.',
        'reports.payables' => 'Sisa yang harus dibayar ke supplier.',
        'users.index' => 'Akun tim dan peran masing-masing.',
        'settings.edit' => 'Aturan harga, identitas perusahaan, dan isi dokumen cetak.',
        'password.edit' => 'Ganti password akun Anda sendiri.',
    ];

    private const TIPS = [
        'customers.create' => ['Kode customer dibuat otomatis.', 'TOP 0 hari berarti dibayar saat invoice terbit.', 'Centang PKP bila invoice dikenai PPN.'],
        'customers.edit' => ['Perubahan termin hanya berlaku untuk invoice baru.', 'Alamat kirim dipakai di Surat Jalan.'],
        'suppliers.create' => ['Pilih mata uang sesuai tagihan supplier.', 'Kurs di sini jadi isian awal PO Supplier.'],
        'suppliers.edit' => ['PO lama tetap memakai mata uang dan kurs saat dibuat.'],
        'products.create' => ['Foto tampil di quotation dan PDF.', 'Isi per karton dipakai menghitung Surat Jalan.', 'HPP diperbarui otomatis saat PO Supplier diterima.'],
        'products.edit' => ['Mengubah HPP tidak mengubah dokumen yang sudah dibuat.', 'Stok dikelola di menu Stok.'],
        'quotations.create' => ['Pilih customer, lalu tambahkan produk dan jumlah.', 'Margin di bawah batas hanya bisa disetujui Owner.', 'Tandai opsi untuk pilihan alternatif yang tidak ikut dijumlah.'],
        'quotations.edit' => ['Hanya quotation Draft yang bisa diubah.', 'Setelah terkirim, gunakan Revisi.'],
        'quotations.convert.form' => ['Isi nomor PO dari customer bila ada.', 'Lampirkan file PO asli sebagai arsip.'],
        'po-suppliers.create' => ['Harga beli diisi dalam mata uang supplier.', 'Ongkir dan bea masuk ikut membentuk HPP.', 'Tandai Dipesan setelah order dikirim ke supplier.'],
        'delivery-orders.create' => ['Jumlah kirim tidak bisa melebihi sisa pesanan.', 'Stok baru berkurang saat status Dikirim.'],
        'invoices.create' => ['Pilih menagih seluruh PO atau per Surat Jalan.', 'Jatuh tempo mengikuti termin customer.', 'Periksa dasar tagihan sebelum menyimpan.'],
        'settings.edit' => ['Perubahan JIS tidak mengubah dokumen lama.', 'Rekening pembayaran tercetak di PDF invoice.'],
        'users.create' => ['Beri peran sesuai tugas: Sales, Purchasing, Finance, atau Owner.', 'Password minimal 8 karakter.'],
        'users.edit' => ['Kosongkan password bila tidak ingin menggantinya.'],
        'password.edit' => ['Gunakan password yang tidak dipakai di tempat lain.', 'Minimal 8 karakter.'],
    ];

    public static function for(?string $route, User $user): array
    {
        $module = explode('.', (string) $route)[0];

        return [
            'art' => self::ART[$module] ?? null,
            'lead' => self::LEADS[$route] ?? null,
            'tips' => self::TIPS[$route] ?? [],
            'stats' => self::stats((string) $route, $user),
        ];
    }

    // [label, nilai, tautan, sorot merah]
    private static function stats(string $route, User $user): array
    {
        $n = fn ($v) => number_format($v, 0, ',', '.');
        $tile = fn (string $label, $value, ?string $href = null, bool $alert = false) => [$label, $value, $href, $alert];
        $by = fn (string $model, string $column = 'status') => $model::query()->selectRaw("$column as k, count(*) as c")->groupBy($column)->pluck('c', 'k');
        $status = fn (string $index, $counts, array $keys) => array_map(
            fn ($k) => $tile(status_label($k), $n($counts[$k] ?? 0), route($index, ['status' => $k])), $keys);

        switch ($route) {
            case 'customers.index':
                return [
                    $tile('Total customer', $n(Customer::count())),
                    $tile('Customer PKP', $n(Customer::where('is_pkp', true)->count())),
                    $tile('Memakai tempo', $n(Customer::where('top_days', '>', 0)->count())),
                    $tile('Punya pesanan', $n(PoCustomer::where('status', '!=', 'CANCELLED')->distinct()->count('customer_id'))),
                ];
            case 'suppliers.index':
                $origin = $by(Supplier::class, 'origin_type');

                return [
                    $tile('Total supplier', $n($origin->sum())),
                    $tile('Impor', $n($origin['IMPORT'] ?? 0)),
                    $tile('Lokal', $n($origin['LOKAL'] ?? 0)),
                    $tile('Mata uang asing', $n(Supplier::where('currency', '!=', 'IDR')->count())),
                ];
            case 'products.index':
                $origin = $by(Product::class, 'origin_type');

                return [
                    $tile('Total produk', $n($origin->sum())),
                    $tile('Impor', $n($origin['IMPORT'] ?? 0)),
                    $tile('Lokal', $n($origin['LOKAL'] ?? 0)),
                    $tile('Belum berfoto', $n(Product::whereNull('image_path')->count())),
                ];
            case 'stock.index':
                $stock = collect(app(StockService::class)->summary());

                return [
                    $tile('Stok fisik', $n($stock->sum('on_hand'))),
                    $tile('Akan masuk', $n($stock->sum('incoming'))),
                    $tile('Perlu dikirim', $n($stock->sum('to_ship'))),
                    $tile('Produk kurang stok', $n($stock->where('available', '<', 0)->count()), route('stock.index', ['kurang' => 1]), $stock->contains(fn ($s) => $s['available'] < 0)),
                ];
            case 'quotations.index':
                $counts = $by(Quotation::class);

                return $status('quotations.index', $counts->put('SENT', Quotation::where('status', 'SENT')->notSuperseded()->count()), ['DRAFT', 'SENT', 'APPROVED', 'REJECTED']);
            case 'po-customers.index':
                return $status('po-customers.index', $by(PoCustomer::class), ['OPEN', 'PARTIAL_DELIVERED', 'COMPLETED', 'CANCELLED']);
            case 'delivery-orders.index':
                return $status('delivery-orders.index', $by(DeliveryOrder::class), ['DRAFT', 'SHIPPED', 'DELIVERED']);
            case 'po-suppliers.index':
                return $status('po-suppliers.index', $by(PoSupplier::class), ['DRAFT', 'ORDERED', 'RECEIVED', 'CANCELLED']);
            case 'invoices.index':
                Invoice::syncOverdue();
                $late = Invoice::pastDue()->count();

                return [
                    $tile('Total invoice', $n(Invoice::count())),
                    $tile('Belum lunas', $n(Invoice::where('payment_status', '!=', 'PAID')->count())),
                    $tile('Lewat jatuh tempo', $n($late), route('invoices.index', ['overdue' => 1]), $late > 0),
                    $tile('Sisa tagihan', rp((float) Invoice::where('payment_status', '!=', 'PAID')->selectRaw('coalesce(sum(total_amount - paid_amount), 0) as sisa')->value('sisa'))),
                ];
            case 'users.index':
                return array_map(
                    fn ($r) => $tile(ucfirst($r), $n(User::whereHas('roles', fn ($q) => $q->where('name', $r))->count())),
                    ['owner', 'sales', 'purchasing', 'finance']);
            case 'activity.index':
                return [
                    $tile('Catatan hari ini', $n(ActivityLog::where('created_at', '>=', today())->count())),
                    $tile('Pengguna aktif hari ini', $n(ActivityLog::where('created_at', '>=', today())->distinct()->count('user_id'))),
                    $tile('Total catatan', $n(ActivityLog::count())),
                ];
            default:
                return [];
        }
    }
}
