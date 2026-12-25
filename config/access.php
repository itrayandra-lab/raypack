<?php

// Hak akses per fitur. Owner selalu boleh semuanya; kolom "roles" adalah bawaan yang bisa diubah di menu Hak Akses.
// "needs" = izin yang otomatis ikut diberikan, supaya tidak ada tombol yang berujung halaman 403.
return [
    'roles' => ['sales' => 'Sales', 'purchasing' => 'Purchasing', 'finance' => 'Finance'],

    'groups' => [
        'Master data' => [
            'customers.manage' => ['label' => 'Kelola customer', 'roles' => ['sales']],
            'suppliers.manage' => ['label' => 'Kelola supplier', 'roles' => ['purchasing']],
            'products.manage' => ['label' => 'Kelola produk', 'roles' => ['purchasing'], 'needs' => ['cost.view']],
        ],
        'Stok' => [
            'stock.adjust' => ['label' => 'Penyesuaian stok', 'roles' => ['purchasing']],
            'stock.value' => ['label' => 'Lihat nilai persediaan', 'roles' => ['purchasing', 'finance']],
            'cost.view' => ['label' => 'Lihat harga modal (HPP)', 'roles' => ['purchasing', 'finance']],
        ],
        'Penjualan' => [
            'quotations.view' => ['label' => 'Lihat quotation', 'roles' => ['sales', 'finance']],
            'quotations.manage' => ['label' => 'Buat, kirim, setujui, dan jadikan PO', 'roles' => ['sales'], 'needs' => ['quotations.view']],
            'quotations.approve-low' => ['label' => 'Setujui margin di bawah batas', 'roles' => [], 'needs' => ['quotations.manage', 'quotations.view']],
            'quotations.reject' => ['label' => 'Tolak quotation', 'roles' => [], 'needs' => ['quotations.manage', 'quotations.view']],
            'po-customers.cancel' => ['label' => 'Batalkan PO Customer', 'roles' => ['sales']],
            'po-customers.file' => ['label' => 'Buka file PO asli', 'roles' => ['sales', 'finance']],
        ],
        'Pengiriman' => [
            'delivery.view' => ['label' => 'Lihat Surat Jalan', 'roles' => ['sales', 'finance']],
            'delivery.manage' => ['label' => 'Buat dan ubah status Surat Jalan', 'roles' => ['sales'], 'needs' => ['delivery.view']],
        ],
        'Pembelian' => [
            'po-suppliers.view' => ['label' => 'Lihat PO Supplier', 'roles' => ['purchasing', 'finance'], 'needs' => ['cost.view']],
            'po-suppliers.manage' => ['label' => 'Buat, pesan, terima, batalkan', 'roles' => ['purchasing'], 'needs' => ['po-suppliers.view', 'cost.view']],
            'po-suppliers.pay' => ['label' => 'Catat dan batalkan pembayaran supplier', 'roles' => ['finance'], 'needs' => ['po-suppliers.view', 'cost.view']],
        ],
        'Tagihan & laporan' => [
            'invoices.view' => ['label' => 'Lihat invoice', 'roles' => ['sales', 'finance']],
            'invoices.create' => ['label' => 'Buat invoice', 'roles' => ['sales'], 'needs' => ['invoices.view']],
            'invoices.manage' => ['label' => 'Pembayaran, verifikasi, biaya, hapus', 'roles' => ['finance'], 'needs' => ['invoices.view']],
            'reports.view' => ['label' => 'Laporan keuangan', 'roles' => ['finance'], 'needs' => ['invoices.view', 'po-suppliers.view', 'cost.view']],
        ],
    ],
];
