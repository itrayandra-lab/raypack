// Driver.js tour untuk halaman laporan (report) ERP
// Cara pakai di tiap halaman laporan:
//   1. Sertakan driver.js (CDN) di halaman
//   2. Sertakan file ini
//   3. Panggil startReportTour('<key>')
// Key tersedia: 'sample-request', 'formulasi', 'registrasi', 'purchasing', 'bahan-baku',
// 'feedback-sample', 'purchase-order', 'invoice', 'packaging', 'produksi'
(function () {
    try {
        var style = document.createElement('style');
        style.textContent =
            '@keyframes tourBounce {' +
            '0%, 20%, 50%, 80%, 100% { transform: translateY(0); }' +
            '40% { transform: translateY(-14px); }' +
            '60% { transform: translateY(-7px); }' +
            '}' +
            '.tour-bounce { animation: tourBounce 1.2s ease-in-out 3; }';
        document.head.appendChild(style);
    } catch (e) {}

    function step(element, title, description, side) {
        return {
            element: element,
            popover: {
                title: title,
                description: description,
                side: side || 'bottom',
                align: 'start'
            }
        };
    }

    var STEPS = {
        'sample-request': [
            step('#filter-company', 'Company', 'Pilih perusahaan untuk memfilter data berdasarkan company. Pilih "All Company" untuk semua.'),
            step('#filter-type', 'Sumber', 'Filter berdasarkan sumber permintaan: Marketing, RND (Request Marketing), atau RND (Produk Inovasi).'),
            step('#filter-status', 'Status', 'Filter berdasarkan status sample request: Baru, Menunggu Review, Disetujui, Ditolak, Dibatalkan, atau Hold.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan. Maksimal rentang 1 tahun (365 hari).'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik dan kartu statistik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter ke tabel dan grafik.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan semua filter ke setelan awal.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter saat ini ke file Excel.', 'top')
        ],
        'formulasi': [
            step('#filter-company', 'Company', 'Filter formulasi berdasarkan perusahaan.'),
            step('#filter-formula-no', 'No. Formula', 'Cari formulasi berdasarkan nomor formulasi, atau ketik "inovasi" untuk memfilter produk inovasi.'),
            step('#filter-customer', 'Customer', 'Filter formulasi berdasarkan customer.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status formulasi: Draft, Checking, Release, atau Update.'),
            step('#filter-innovation', 'Produk Inovasi', 'Filter hanya Produk Inovasi, Bukan Inovasi, atau semuanya.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik dan kartu statistik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter ke tabel dan grafik.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke file Excel.', 'top')
        ],
        'registrasi': [
            step('#filter-company', 'Company', 'Filter berdasarkan perusahaan.'),
            step('#filter-category', 'Kategori', 'Filter berdasarkan kategori registrasi.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status registrasi.'),
            step('#filter-customer', 'Customer', 'Filter berdasarkan customer.'),
            step('#filter-brand', 'Brand', 'Filter berdasarkan brand.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke Excel.', 'top')
        ],
        'purchasing': [
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-supplier', 'Supplier', 'Filter pembelian berdasarkan supplier.'),
            step('#filter-item-name', 'Nama Item', 'Cari item / bahan baku berdasarkan nama.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status pembelian.'),
            step('#filter-item-type', 'Tipe Item', 'Filter berdasarkan tipe item.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke Excel.', 'top')
        ],
        'bahan-baku': [
            step('#filter-item', 'Item', 'Filter berdasarkan bahan baku / item.'),
            step('#filter-supplier', 'Supplier', 'Filter berdasarkan supplier.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status mutasi stok.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-movement', 'Jenis Mutasi', 'Filter berdasarkan jenis pergerakan stok.'),
            step('#filter-search', 'Pencarian', 'Ketik untuk mencari data.'),
            step('#btn-print-pdf', 'Print PDF', 'Cetak laporan dalam format PDF.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke file Excel.', 'top'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('[data-tab="rekap"]', 'Tab Rekap Stok', 'Daftar seluruh batch stok bahan baku di Gudang BB saat ini.'),
            step('[data-tab="mutasi"]', 'Tab Mutasi (Kartu Stok)', 'Rekapitulasi saldo per item: saldo awal, masuk, keluar, dan saldo akhir.'),
            step('[data-tab="pergerakan"]', 'Tab Pergerakan Detail', 'Riwayat seluruh transaksi pergerakan stok per batch.'),
            step('[data-tab="opname"]', 'Tab Opname', 'Daftar batch untuk keperluan stock opname, kolom stok real diisi manual.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top')
        ],
        'packaging': [
            step('#filter-item', 'Item', 'Filter berdasarkan jenis kemasan / item.'),
            step('#filter-supplier', 'Supplier', 'Filter berdasarkan supplier kemasan.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status mutasi stok.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-movement', 'Jenis Mutasi', 'Filter berdasarkan jenis pergerakan stok.'),
            step('#filter-search', 'Pencarian', 'Ketik untuk mencari data.'),
            step('#btn-print-pdf', 'Print PDF', 'Cetak laporan dalam format PDF.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke file Excel.', 'top'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('[data-tab="rekap"]', 'Tab Rekap Stok', 'Daftar seluruh batch stok bahan pengemas di Gudang PK saat ini.'),
            step('[data-tab="mutasi"]', 'Tab Mutasi (Kartu Stok)', 'Rekapitulasi saldo per item: saldo awal, masuk, keluar, dan saldo akhir.'),
            step('[data-tab="pergerakan"]', 'Tab Pergerakan Detail', 'Riwayat seluruh transaksi pergerakan stok per batch.'),
            step('[data-tab="opname"]', 'Tab Opname', 'Daftar batch untuk keperluan stock opname, kolom stok real diisi manual.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top')
        ],
        'feedback-sample': [
            step('#filter-company ~ .select2-container', 'Company', 'Filter berdasarkan perusahaan.'),
            step('#filter-customer ~ .select2-container', 'Customer', 'Filter berdasarkan customer.'),
            step('#filter-status ~ .select2-container', 'Status', 'Filter berdasarkan status feedback.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-sj-no', 'No SJ', 'Cari berdasarkan nomor surat jalan.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke Excel.', 'top')
        ],
        'purchase-order': [
            step('#filter-company ~ .select2-container', 'Company', 'Filter berdasarkan perusahaan.'),
            step('#filter-customer ~ .select2-container', 'Customer', 'Filter berdasarkan customer.'),
            step('#filter-status ~ .select2-container', 'Status', 'Filter berdasarkan status PO.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-category ~ .select2-container', 'Kategori', 'Filter berdasarkan kategori PO.'),
            step('#filter-brand ~ .select2-container', 'Brand', 'Filter berdasarkan brand PO.'),
            step('#filter-sales-pic ~ .select2-container', 'Sales PIC', 'Filter berdasarkan sales PIC customer.'),
            step('#filter-creator ~ .select2-container', 'Dibuat Oleh', 'Filter berdasarkan pembuat PO.'),
            step('#filter-po-number', 'No PO', 'Cari berdasarkan nomor PO.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor data hasil filter ke Excel.', 'top')
        ],
        'invoice': [
            step('#filter-company', 'Company', 'Filter berdasarkan perusahaan.'),
            step('#filter-customer', 'Customer', 'Filter berdasarkan customer.'),
            step('#filter-type', 'Tipe', 'Filter berdasarkan tipe invoice.'),
            step('#filter-payment', 'Pembayaran', 'Filter berdasarkan status pembayaran.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode laporan.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode laporan.'),
            step('#filter-po-number', 'No PO', 'Cari berdasarkan nomor PO.'),
            step('#filter-invoice-no', 'No Invoice', 'Cari berdasarkan nomor invoice.'),
            step('#btn-view-list', 'Tab List', 'Menampilkan data dalam bentuk tabel.'),
            step('#btn-view-rekap', 'Tab Rekap', 'Menampilkan data dalam bentuk rekap.'),
            step('#btn-view-chart', 'Tab Grafik', 'Menampilkan ringkasan dalam bentuk grafik.'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top'),
            step('#btn-export-excel', 'Tombol Export', 'Pilihan ekspor hasil filter ke Excel.', 'top')
        ],
        'produksi': [
            step('#filter-product', 'Produk', 'Filter berdasarkan produk yang diproduksi.'),
            step('#filter-status', 'Status', 'Filter berdasarkan status produksi: Pending, Direncanakan, Diproses, Selesai, atau Ditolak.'),
            step('#filter-category', 'Kategori', 'Filter antara Finished Goods dan Sample.'),
            step('#filter-start', 'Dari Tanggal', 'Pilih tanggal mulai periode produksi.'),
            step('#filter-end', 'Sampai Tanggal', 'Pilih tanggal akhir periode produksi. Maksimal rentang 3 bulan.'),
            step('#filter-po', 'No PO', 'Cari berdasarkan nomor PO.'),
            step('#filter-batch', 'No Batch', 'Cari berdasarkan nomor batch produksi.'),
            step('#btn-view-list', 'Tampilan List', 'Menampilkan rekap produksi dalam bentuk tabel.'),
            step('#btn-view-chart', 'Tampilan Grafik', 'Menampilkan ringkasan, status, kategori, tren bulanan, dan produk terbanyak. Grafik mengikuti filter aktif.'),
            step('#btn-print-pdf', 'Print PDF', 'Cetak rekap produksi dalam format PDF.', 'top'),
            step('#btn-export-excel', 'Export Excel', 'Ekspor rekap produksi hasil filter ke Excel.', 'top'),
            step('#btn-filter', 'Tombol Filter', 'Klik untuk menerapkan filter ke tabel.', 'top'),
            step('#btn-reset', 'Tombol Reset', 'Klik untuk mengembalikan filter.', 'top')
        ]
    };

    function startReportTour(pageKey) {
        var steps = STEPS[pageKey];
        if (!steps) {
            console.warn('Tour untuk "' + pageKey + '" belum tersedia.');
            return;
        }
        if (!window.driver || !window.driver.js) {
            console.warn('driver.js belum dimuat.');
            return;
        }

        var valid = steps.filter(function (s) { return document.querySelector(s.element); });

        var driverObj = window.driver.js.driver({
            showProgress: true,
            animate: true,
            overlayColor: 'rgba(0,0,0,0.6)',
            stagePadding: 6,
            popoverClass: 'driverjs-theme',
            steps: valid
        });

        driverObj.drive();
    }

    function initReportTour(pageKey, storageKey) {
        var btn = document.getElementById('btn-tour-filter');
        if (!btn) {
            btn = document.createElement('button');
            btn.id = 'btn-tour-filter';
            btn.className = 'btn btn-info';
            btn.style.cssText = 'position: fixed; bottom: 24px; right: 24px; z-index: 999; border-radius: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.3);';
            btn.innerHTML = '<i class="fa fa-question-circle"></i> Panduan Report';
            document.body.appendChild(btn);
        }
        btn.addEventListener('click', function () { startReportTour(pageKey); });
        try {
            if (!localStorage.getItem(storageKey)) {
                if (btn) {
                    btn.classList.add('tour-bounce');
                    setTimeout(function () { btn.classList.remove('tour-bounce'); }, 4000);
                }
                setTimeout(function () { startReportTour(pageKey); }, 800);
                localStorage.setItem(storageKey, '1');
            }
        } catch (e) {}
    }

    window.startReportTour = startReportTour;
    window.initReportTour = initReportTour;
})();
