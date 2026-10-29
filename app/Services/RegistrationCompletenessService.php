<?php

namespace App\Services;

use App\Models\BpomProduct;
use App\Models\Hki;
use App\Models\PurchaseOrderItem;

class RegistrationCompletenessService
{
    public const HKI_CATEGORY = 'HKI';

    /**
     * Cek kelengkapan data sumber untuk proses registrasi sebuah item PO.
     *
     * - Kategori HKI  : dicocokkan dengan data Registrasi HKI berdasarkan BRAND.
     * - Kategori lain : dicocokkan dengan data Registrasi BPOM berdasarkan formula (+ brand).
     */
    public function check(PurchaseOrderItem $item): array
    {
        $categoryCode = $item->purchaseOrder?->category?->code;

        if ($categoryCode === self::HKI_CATEGORY) {
            return $this->checkHki($item);
        }

        return $this->checkBpom($item);
    }

    private function checkHki(PurchaseOrderItem $item): array
    {
        $po = $item->purchaseOrder;
        $brandId = $item->brand_id ?: $po?->brand_id;
        $brandName = $item->brand?->brand_name
            ?? $po?->brand?->brand_name
            ?? '-';

        $hki = null;
        if ($brandId) {
            // Matching HKI menggunakan BRAND (bukan customer).
            $hki = Hki::with(['classes', 'brand'])
                ->where('brand_id', $brandId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();
        }

        $classes = $hki
            ? $hki->classes->pluck('class_number')->sort()->implode(', ')
            : null;

        $checks = [
            $this->row(
                'hki_brand',
                'Merek',
                (bool) $brandId,
                $hki?->brand?->brand_name
                    ?? ($brandName !== '-' ? $brandName : 'Belum ada merek/brand pada PO atau item')
            ),
            $this->row(
                'hki_record',
                'Pengajuan HKI',
                (bool) $hki,
                $hki
                    ? 'Brand ' . $brandName . ' — diajukan ' . ($hki->created_at?->translatedFormat('d M Y') ?? '-')
                    : 'Belum ada pengajuan HKI untuk brand ' . $brandName
            ),
            $this->row(
                'hki_logo',
                'Logo merek',
                (bool) ($hki?->logo_file),
                $hki?->logo_file ? basename($hki->logo_file) : 'Belum diunggah',
                $hki?->logo_file
            ),
            $this->row(
                'hki_ktp',
                'KTP pemilik merek',
                (bool) ($hki?->ktp_file),
                $hki?->ktp_file ? basename($hki->ktp_file) : 'Belum diunggah',
                $hki?->ktp_file
            ),
            $this->row(
                'hki_signature',
                'TTD elektronik pemilik merek',
                (bool) ($hki?->signature_file),
                $hki?->signature_file ? basename($hki->signature_file) : 'Belum diunggah',
                $hki?->signature_file
            ),
            $this->row(
                'hki_classes',
                'Kelas HKI',
                (bool) $classes,
                $classes ? 'Kelas ' . $classes : 'Belum ada kelas HKI'
            ),
            $this->row(
                'hki_email',
                'Email',
                filled($hki?->email),
                $hki?->email ?: 'Belum diisi'
            ),
            $this->row(
                'hki_phone',
                'No. HP',
                filled($hki?->phone),
                $hki?->phone ?: 'Belum diisi'
            ),
            $this->row(
                'hki_address',
                'Alamat surat menyurat',
                filled($hki?->mailing_address),
                $hki?->mailing_address ?: 'Belum diisi'
            ),
        ];

        return $this->result('HKI', 'Registrasi HKI', $hki?->id, $checks);
    }

    private function checkBpom(PurchaseOrderItem $item): array
    {
        $po = $item->purchaseOrder;
        $brandId = $item->brand_id ?: $po?->brand_id;

        $bpomProduct = null;
        if ($item->formula_id) {
            $query = BpomProduct::with(['bpom.brand', 'nettos', 'packagingTypes'])
                ->where('formula_id', $item->formula_id);

            if ($brandId) {
                $query->whereHas('bpom', fn ($q) => $q->where('brand_id', $brandId));
            }

            $bpomProduct = $query->first();
        }

        $nettos = $bpomProduct?->nettos ?? collect();
        $packagings = $bpomProduct?->packagingTypes ?? collect();

        $nettoText = $nettos->map(function ($netto) {
            $value = rtrim(rtrim(number_format((float) $netto->netto_value, 2, '.', ''), '0'), '.');
            return $value . ' ' . ($netto->uom->symbol ?? '');
        })->implode(', ');

        $packagingText = $packagings->pluck('package_name')->implode(', ');

        $checks = [
            $this->row(
                'formula',
                'Formula produk',
                (bool) $item->formula_id,
                $item->formula?->formula_no ?: 'Belum ada formula pada item PO'
            ),
            $this->row(
                'bpom_record',
                'Pengajuan BPOM',
                (bool) $bpomProduct,
                $bpomProduct
                    ? ($bpomProduct->bpom?->code ?? '-') . ' — ' . ($bpomProduct->bpom?->brand?->brand_name ?? '-')
                    : 'Tidak ada produk BPOM untuk formula/brand ini'
            ),
            $this->row(
                'product_name',
                'Penamaan dalam notifikasi',
                filled($bpomProduct?->product_name),
                $bpomProduct?->product_name ?: 'Belum diisi'
            ),
            $this->row(
                'nettos',
                'Netto',
                $nettos->isNotEmpty(),
                $nettoText ?: 'Belum diisi'
            ),
            $this->row(
                'packaging',
                'Kemasan primer',
                $packagings->isNotEmpty(),
                $packagingText ?: 'Belum diisi'
            ),
            $this->row(
                'product_form',
                'Bentuk sediaan',
                filled($bpomProduct?->product_form),
                $bpomProduct?->product_form ?: 'Belum diisi'
            ),
            $this->row(
                'product_color',
                'Warna',
                filled($bpomProduct?->product_color),
                $bpomProduct?->product_color ?: 'Belum diisi'
            ),
        ];

        return $this->result('BPOM', 'Registrasi BPOM', $bpomProduct?->bpom_id, $checks);
    }

    private function row(string $key, string $label, bool $ok, ?string $value = null, ?string $file = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'ok' => $ok,
            'value' => $value ?: '-',
            'file' => $file,
        ];
    }

    private function result(string $source, string $sourceLabel, ?int $sourceId, array $checks): array
    {
        $passed = count(array_filter($checks, fn ($check) => $check['ok']));

        return [
            'source' => $source,
            'source_label' => $sourceLabel,
            'source_id' => $sourceId,
            'checks' => $checks,
            'passed' => $passed,
            'total' => count($checks),
            'complete' => $passed === count($checks),
            'missing' => array_values(array_map(
                fn ($check) => $check['label'],
                array_filter($checks, fn ($check) => !$check['ok'])
            )),
        ];
    }
}
