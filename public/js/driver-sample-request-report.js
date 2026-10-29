// Driver.js tour untuk halaman Report Sample Request
// Cara pakai: pastikan driver.js (CDN) sudah dimuat, lalu panggil startSampleRequestTour()
(function () {
    function startSampleRequestTour() {
        if (!window.driver || !window.driver.js) {
            console.warn('driver.js belum dimuat.');
            return;
        }

        var steps = [
            {
                element: '#filter-company ~ .select2-container',
                popover: {
                    title: 'Company',
                    description: 'Pilih perusahaan untuk memfilter data laporan berdasarkan company tersebut. Pilih "All Company" untuk melihat semua perusahaan.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#filter-type ~ .select2-container',
                popover: {
                    title: 'Sumber',
                    description: 'Filter berdasarkan sumber permintaan: Marketing, RND (Request Marketing), atau RND (Produk Inovasi). Pilih "Semua" untuk semua sumber.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#filter-status ~ .select2-container',
                popover: {
                    title: 'Status',
                    description: 'Filter berdasarkan status sample request: Baru, Menunggu Review, Disetujui, Ditolak, Dibatalkan, atau Hold.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#filter-start',
                popover: {
                    title: 'Dari Tanggal',
                    description: 'Pilih tanggal mulai periode laporan.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#filter-end',
                popover: {
                    title: 'Sampai Tanggal',
                    description: 'Pilih tanggal akhir periode laporan. Maksimal rentang 1 tahun (365 hari).',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#btn-view-list',
                popover: {
                    title: 'Tab List',
                    description: 'Menampilkan data dalam bentuk tabel daftar sample request.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#btn-view-chart',
                popover: {
                    title: 'Tab Grafik',
                    description: 'Menampilkan ringkasan dalam bentuk grafik dan kartu statistik.',
                    side: 'bottom',
                    align: 'start'
                }
            },
            {
                element: '#btn-filter',
                popover: {
                    title: 'Tombol Filter',
                    description: 'Klik untuk menerapkan filter yang sudah dipilih di atas ke tabel dan grafik.',
                    side: 'top',
                    align: 'start'
                }
            },
            {
                element: '#btn-reset',
                popover: {
                    title: 'Tombol Reset',
                    description: 'Klik untuk mengembalikan semua filter ke setelan awal.',
                    side: 'top',
                    align: 'start'
                }
            },
            {
                element: '#btn-export-excel',
                popover: {
                    title: 'Export Excel',
                    description: 'Ekspor data hasil filter saat ini ke file Excel.',
                    side: 'top',
                    align: 'start'
                }
            }
        ].filter(function (s) { return document.querySelector(s.element); });

        var driverObj = window.driver.js.driver({
            showProgress: true,
            animate: true,
            overlayColor: 'rgba(0,0,0,0.6)',
            stagePadding: 6,
            popoverClass: 'driverjs-theme',
            steps: steps
        });

        driverObj.drive();
    }

    window.startSampleRequestTour = startSampleRequestTour;
})();
