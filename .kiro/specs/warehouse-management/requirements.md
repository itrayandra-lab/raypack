# Dokumen Requirements

## Sistem Manajemen Gudang (Warehouse Management System)

## Pendahuluan

Sistem Manajemen Gudang (WMS) adalah modul dalam sistem ERP perusahaan kosmetik/farmasi yang mengelola tiga jenis gudang: Gudang Bahan Baku, Gudang Bahan Pengemas, dan Gudang Produk Jadi. Sistem ini mencakup penerimaan barang, tracking batch, proses QC, pengeluaran stok, dan pelaporan inventori.

Setiap gudang memiliki menu grup tersendiri di sidebar aplikasi. Sistem terintegrasi dengan modul Purchasing untuk data pembelian dan modul Produksi untuk data produk jadi.

## Glosarium

- **WMS**: Warehouse Management System — sistem manajemen gudang dalam aplikasi ERP ini.
- **Gudang_Bahan_Baku**: Gudang yang menyimpan bahan baku produksi (cairan, padat, setengah padat, parfum, butiran, serbuk).
- **Gudang_Bahan_Pengemas**: Gudang yang menyimpan bahan pengemas (case botol, tube, pot, pouch, sachet, jerigen, dus, stiker, sheet mask, plastik shrink, spons).
- **Gudang_Produk_Jadi**: Gudang yang menyimpan produk jadi hasil produksi.
- **Batch**: Kelompok barang yang masuk dalam satu transaksi penerimaan, diidentifikasi dengan kode unik per kemasan.
- **Kode_Batch**: Kode unik per kemasan dalam satu batch penerimaan. Format: `[Prefix][MMYY][NomorUrut][HurufKemasan]`.
- **Prefix_BB**: Prefix kode batch untuk Bahan Baku = `BB`.
- **Prefix_BK**: Prefix kode batch untuk Bahan Pengemas = `BK`.
- **Prefix_PJ**: Kode batch Produk Jadi menggunakan nomor batch produksi.
- **QC**: Quality Control — proses pengecekan kualitas barang masuk.
- **Status_QC**: Status kualitas stok: `Check QC`, `Release`, `Tolak`, `Karantina`.
- **qty_total**: Jumlah fisik total barang di gudang (dalam satuan terendah).
- **qty_available**: Jumlah stok yang sudah berstatus Release dan siap digunakan (qty_total dikurangi qty_reserved).
- **qty_reserved**: Jumlah stok yang sudah di-booking/reservasi tetapi belum keluar secara fisik.
- **Satuan_Terendah**: Satuan penyimpanan terkecil dalam sistem: `ml` untuk volume, `gr` untuk massa.
- **UoM**: Unit of Measure — satuan ukur barang.
- **PO**: Purchase Order — dokumen pembelian dari modul Purchasing.
- **Surat_Jalan**: Dokumen pengiriman barang dari supplier.
- **Stock_Movement**: Catatan setiap perubahan stok (masuk, keluar, sampling, reject, stok awal).
- **COA**: Certificate of Analysis — sertifikat analisis kualitas dari supplier.
- **Sampling**: Pengambilan sebagian stok oleh QC untuk keperluan pengujian.
- **RND**: Research and Development — departemen yang dapat meminta pengeluaran stok.
- **Produksi**: Departemen produksi yang dapat meminta pengeluaran stok.
- **Role_Gudang**: Pengguna dengan akses input penerimaan dan pengeluaran barang.
- **Role_QC**: Pengguna dengan akses proses pengecekan kualitas dan update status QC.
- **Role_RND**: Pengguna dengan akses request pengeluaran stok untuk R&D.
- **Role_Produksi**: Pengguna dengan akses request pengeluaran stok untuk produksi.
- **Role_Admin**: Pengguna dengan akses monitoring semua stok dan laporan.
- **Role_PPIC**: Production Planning and Inventory Control — menghitung kebutuhan bahan baku & kemasan untuk produksi, melakukan booking/reservasi stok.
- **t_stock**: Tabel utama stok, satu record per kemasan/batch.
- **t_stock_coa**: Tabel Certificate of Analysis per batch stok.
- **t_stock_movement**: Tabel log semua pergerakan stok (masuk/keluar/sampling/dll).
- **t_stock_reserve**: Tabel reservasi/booking stok oleh PPIC.
- **t_penerimaan_barang**: Tabel header dokumen penerimaan barang (sudah ada).
- **t_penerimaan_barang_item**: Tabel item per dokumen penerimaan (sudah ada).
- **Booking**: Proses PPIC mereservasi stok yang dibutuhkan untuk produksi, mengurangi qty_available.

## Requirements

---

### Requirement 1: Struktur Menu Gudang & Quality Control

**User Story:** Sebagai pengguna sistem ERP, saya ingin melihat menu gudang dan menu Quality Control yang terpisah di sidebar, sehingga setiap departemen hanya mengakses menu yang relevan dengan tugasnya.

#### Acceptance Criteria

**Menu Gudang (3 grup terpisah):**
1. THE WMS SHALL menampilkan tiga menu grup gudang terpisah di sidebar: "Gudang Bahan Baku", "Gudang Bahan Pengemas", dan "Gudang Produk Jadi".
2. THE WMS SHALL menampilkan sub-menu berikut di setiap grup gudang:
   - **Pembelian** — daftar PO dari modul Purchasing sesuai kategori gudang
   - **Penerimaan / Stok Masuk** — input barang masuk (dari PO atau manual)
   - **Stok** — daftar stok dengan tracking per batch
3. WHEN pengguna membuka sub-menu "Pembelian" pada Gudang Bahan Baku, THE WMS SHALL menampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Baku.
4. WHEN pengguna membuka sub-menu "Pembelian" pada Gudang Bahan Pengemas, THE WMS SHALL menampilkan daftar PO dari modul Purchasing dengan filter kategori Bahan Pengemas.
5. WHERE Role_Gudang, THE WMS SHALL mengizinkan akses ke semua tiga menu grup gudang (Pembelian, Penerimaan, Stok).
6. WHERE Role_PPIC, THE WMS SHALL mengizinkan akses ke sub-menu "Stok" pada Gudang Bahan Baku dan Gudang Bahan Pengemas untuk keperluan booking.
7. WHERE Role_Admin, THE WMS SHALL mengizinkan akses ke semua menu gudang dan Quality Control.

**Menu Quality Control (grup terpisah):**
8. THE WMS SHALL menampilkan satu menu grup "Quality Control" yang terpisah dari menu gudang di sidebar.
9. THE WMS SHALL menampilkan sub-menu berikut di grup Quality Control:
   - **Antrian QC** — daftar stok berstatus 'Check QC' yang menunggu pengecekan
   - **Proses QC** — form untuk melakukan sampling dan update status QC
   - **Riwayat QC** — histori semua hasil pengecekan QC
10. WHEN barang baru diterima di gudang (status_qc = 'Check QC'), THE WMS SHALL menampilkan barang tersebut secara otomatis di sub-menu "Antrian QC".
11. WHERE Role_QC, THE WMS SHALL mengizinkan akses ke semua sub-menu di grup Quality Control.
12. WHERE Role_QC, THE WMS SHALL TIDAK mengizinkan akses ke menu grup gudang (Gudang Bahan Baku, Gudang Bahan Pengemas, Gudang Produk Jadi).

**Ringkasan Akses per Role:**

| Sub-menu | Role_Gudang | Role_QC | Role_PPIC | Role_RND | Role_Produksi | Role_Admin |
|---|---|---|---|---|---|---|
| Gudang BB - Pembelian | ✓ | ✗ | ✗ | ✗ | ✗ | ✓ |
| Gudang BB - Penerimaan | ✓ | ✗ | ✗ | ✗ | ✗ | ✓ |
| Gudang BB - Stok | ✓ | ✗ | ✓ | ✓ | ✗ | ✓ |
| Gudang BK - Pembelian | ✓ | ✗ | ✗ | ✗ | ✗ | ✓ |
| Gudang BK - Penerimaan | ✓ | ✗ | ✗ | ✗ | ✗ | ✓ |
| Gudang BK - Stok | ✓ | ✗ | ✓ | ✗ | ✗ | ✓ |
| Gudang PJ - Penerimaan | ✓ | ✗ | ✗ | ✗ | ✓ | ✓ |
| Gudang PJ - Stok | ✓ | ✗ | ✗ | ✗ | ✓ | ✓ |
| QC - Antrian QC | ✗ | ✓ | ✗ | ✗ | ✗ | ✓ |
| QC - Proses QC | ✗ | ✓ | ✗ | ✗ | ✗ | ✓ |
| QC - Riwayat QC | ✗ | ✓ | ✗ | ✗ | ✗ | ✓ |

---

### Requirement 2: Penerimaan Barang (Stok Masuk)

**User Story:** Sebagai Role_Gudang, saya ingin mencatat penerimaan barang masuk dari PO atau secara manual, sehingga stok gudang selalu akurat dan terlacak.

#### Acceptance Criteria

1. WHEN Role_Gudang membuat penerimaan baru dari PO, THE WMS SHALL mengisi otomatis data supplier, item, dan satuan dari data PO yang dipilih.
2. WHEN Role_Gudang membuat penerimaan baru secara manual, THE WMS SHALL mewajibkan input: jenis gudang, item, supplier, tanggal masuk, tanggal kedaluwarsa, jumlah total, jumlah kemasan, dan satuan.
3. WHEN penerimaan barang disimpan, THE WMS SHALL menetapkan kategori gudang secara otomatis berdasarkan jenis gudang yang dipilih (Gudang Bahan Baku, Gudang Bahan Pengemas, atau Gudang Produk Jadi).
4. WHEN penerimaan barang disimpan, THE WMS SHALL membuat record Stock dengan status_qc = 'Check QC' untuk setiap kemasan yang diterima.
5. WHEN penerimaan barang disimpan, THE WMS SHALL mencatat satu record Stock_Movement dengan movement_type = 'Masuk' dan qty_change bernilai positif untuk setiap kemasan.
6. WHEN penerimaan barang disimpan, THE WMS SHALL menetapkan qty_total = jumlah barang yang diterima dan qty_available = 0 hingga status QC menjadi 'Release'.
7. IF jumlah kemasan yang diinput kurang dari 1, THEN THE WMS SHALL menampilkan pesan error "Jumlah kemasan harus minimal 1".
8. IF tanggal kedaluwarsa lebih awal dari tanggal masuk, THEN THE WMS SHALL menampilkan pesan error "Tanggal kedaluwarsa tidak boleh sebelum tanggal masuk".
9. WHERE penerimaan berasal dari PO, THE WMS SHALL menyimpan referensi nomor PO pada field reference_no di Stock_Movement.
10. THE WMS SHALL mengizinkan upload file COA (Certificate of Analysis) pada saat penerimaan barang.

---

### Requirement 3: Generasi Kode Batch Otomatis

**User Story:** Sebagai Role_Gudang, saya ingin sistem membuat kode batch secara otomatis untuk setiap kemasan yang diterima, sehingga setiap unit stok dapat dilacak secara unik.

#### Acceptance Criteria

1. WHEN penerimaan Bahan Baku disimpan dengan N kemasan, THE WMS SHALL membuat N kode batch dengan format `BB` + MMYY + nomor urut 3 digit + huruf kemasan (A, B, C, ...).
2. WHEN penerimaan Bahan Pengemas disimpan dengan N kemasan, THE WMS SHALL membuat N kode batch dengan format `BK` + MMYY + nomor urut 3 digit + huruf kemasan (A, B, C, ...).
3. WHEN penerimaan Produk Jadi disimpan, THE WMS SHALL menggunakan nomor batch produksi sebagai kode batch.
4. THE WMS SHALL memastikan nomor urut dalam kode batch bersifat unik dan berurutan dalam bulan dan tahun yang sama.
5. WHEN penerimaan dengan 2 kemasan disimpan pada bulan April 2026 sebagai batch pertama bulan tersebut, THE WMS SHALL menghasilkan kode batch `BB0426-001A` dan `BB0426-001B`.
6. IF kode batch yang dihasilkan sudah ada di database, THEN THE WMS SHALL menginkremen nomor urut hingga ditemukan kode yang unik.
7. THE WMS SHALL menyimpan kode batch pada field `batch` di tabel Stock dan field `batch_number` di tabel Stock_Movement.

#### Business Rules

- Huruf kemasan dimulai dari A dan berurutan: A, B, C, ..., Z. Jika lebih dari 26 kemasan, lanjut ke AA, AB, dst.
- Nomor urut di-reset ke 001 setiap awal bulan baru (MMYY berubah).
- Nomor urut adalah nomor urut transaksi penerimaan dalam bulan tersebut, bukan per kemasan.

---

### Requirement 4: Konversi Satuan Otomatis

**User Story:** Sebagai Role_Gudang, saya ingin menginput jumlah barang dalam satuan yang familiar (kg, L, dll), sehingga sistem secara otomatis menyimpan dalam satuan terendah tanpa saya harus menghitung manual.

#### Acceptance Criteria

1. WHEN pengguna menginput jumlah dalam satuan kilogram (kg), THE WMS SHALL menyimpan nilai dalam gram (gr) dengan rumus: nilai_tersimpan = nilai_input × 1000.
2. WHEN pengguna menginput jumlah dalam satuan liter (L), THE WMS SHALL menyimpan nilai dalam mililiter (ml) dengan rumus: nilai_tersimpan = nilai_input × 1000.
3. WHEN pengguna menginput jumlah dalam satuan gram (gr), THE WMS SHALL menyimpan nilai dalam gram (gr) tanpa konversi.
4. WHEN pengguna menginput jumlah dalam satuan mililiter (ml), THE WMS SHALL menyimpan nilai dalam mililiter (ml) tanpa konversi.
5. THE WMS SHALL menampilkan nilai stok dalam antarmuka dengan satuan yang dapat dipilih pengguna (tampilan dalam kg/L atau gr/ml).
6. IF satuan yang diinput tidak dikenali sistem, THEN THE WMS SHALL menampilkan pesan error "Satuan tidak valid. Gunakan: kg, gr, L, ml, pcs, atau satuan yang terdaftar".
7. THE WMS SHALL menyimpan referensi UoM (satuan terendah) pada field uom_id di tabel Stock.

#### Business Rules

- Semua nilai qty (qty_total, qty_available, qty_reserved, qty_change) disimpan dalam satuan terendah.
- Konversi hanya berlaku satu arah: dari satuan lebih besar ke satuan terendah saat penyimpanan.
- Tampilan ke pengguna dapat dikonversi balik sesuai preferensi, tetapi nilai database selalu dalam satuan terendah.

---

### Requirement 5: Proses Quality Control (QC)

**User Story:** Sebagai Role_QC, saya ingin memproses pengecekan kualitas barang yang baru masuk ke gudang melalui menu Quality Control tersendiri, sehingga saya tidak perlu masuk ke menu gudang dan hanya fokus pada tugas QC.

#### Acceptance Criteria

1. WHEN barang baru diterima di gudang (status_qc = 'Check QC'), THE WMS SHALL menampilkan barang tersebut secara otomatis di halaman "Antrian QC" dalam menu grup Quality Control.
2. THE WMS SHALL menampilkan informasi berikut di Antrian QC: kode batch, nama item, jenis gudang asal, tanggal masuk, qty_total, dan supplier.
3. WHEN Role_QC membuka detail antrian, THE WMS SHALL menampilkan form Proses QC dengan field: qty sampling, catatan QC, upload COA, dan pilihan status (Release/Tolak/Karantina).
4. WHEN Role_QC melakukan sampling, THE WMS SHALL mengurangi qty_total sejumlah qty sampel yang diambil.
5. WHEN Role_QC melakukan sampling, THE WMS SHALL mencatat record Stock_Movement dengan movement_type = 'Sampling' dan qty_change bernilai negatif.
6. WHEN Role_QC mengupdate status menjadi 'Release', THE WMS SHALL menetapkan qty_available = qty_total - qty_reserved dan memindahkan item dari Antrian QC ke Riwayat QC.
7. WHEN Role_QC mengupdate status menjadi 'Tolak', THE WMS SHALL menetapkan qty_available = 0, mencatat Stock_Movement dengan movement_type = 'Reject', dan memindahkan item ke Riwayat QC.
8. WHEN Role_QC mengupdate status menjadi 'Karantina', THE WMS SHALL menetapkan qty_available = 0 dan item tetap tampil di Antrian QC dengan label "Karantina" hingga diproses ulang.
9. WHILE status_qc = 'Check QC' atau 'Karantina' atau 'Tolak', THE WMS SHALL mencegah pengeluaran stok dari batch tersebut.
10. THE WMS SHALL mencatat semua perubahan status QC beserta timestamp dan user yang melakukan perubahan di tabel t_stock_movement.
11. THE WMS SHALL mengizinkan Role_QC untuk mengupload file COA ke tabel t_stock_coa pada saat proses QC.
12. THE WMS SHALL menampilkan halaman "Riwayat QC" yang berisi semua batch yang sudah diproses QC beserta hasilnya.

#### Business Rules

- Hanya Role_QC yang dapat mengubah status_qc melalui menu Quality Control.
- Role_QC tidak memiliki akses ke menu grup gudang.
- Sampling dapat dilakukan berkali-kali selama status masih 'Check QC'.
- qty_total tidak boleh kurang dari 0 setelah sampling.
- Setelah Release, qty_available = qty_total (sisa setelah sampling) - qty_reserved.

---

### Requirement 6: Manajemen Stok dan Inventori

**User Story:** Sebagai Role_Admin atau Role_Gudang, saya ingin melihat daftar stok lengkap dengan informasi batch, status QC, dan jumlah tersedia, sehingga saya dapat memantau kondisi inventori secara real-time.

#### Acceptance Criteria

1. THE WMS SHALL menampilkan daftar stok per gudang dengan kolom: kode batch, nama item, supplier, tanggal masuk, tanggal kedaluwarsa, qty_total, qty_available, qty_reserved, dan status_qc.
2. THE WMS SHALL memungkinkan filter stok berdasarkan: status_qc, kategori barang, supplier, dan rentang tanggal masuk.
3. THE WMS SHALL memungkinkan pencarian stok berdasarkan kode batch atau nama item.
4. WHEN stok ditampilkan, THE WMS SHALL menghitung dan menampilkan qty_available = qty_total - qty_reserved untuk setiap batch berstatus 'Release'.
5. WHEN tanggal kedaluwarsa suatu batch kurang dari 30 hari dari tanggal hari ini, THE WMS SHALL menampilkan indikator peringatan visual pada baris stok tersebut.
6. WHEN tanggal kedaluwarsa suatu batch sudah terlewati, THE WMS SHALL menampilkan label "KADALUWARSA" dan mencegah pengeluaran stok tersebut.
7. THE WMS SHALL menampilkan ringkasan total stok per item (agregasi dari semua batch aktif berstatus 'Release').
8. THE WMS SHALL menampilkan riwayat Stock_Movement per batch dengan detail: tanggal, jenis movement, jumlah, referensi, dan user.
9. IF qty_available suatu item mencapai 0, THEN THE WMS SHALL menampilkan indikator "STOK HABIS" pada tampilan daftar stok.

---

### Requirement 7: Pengeluaran Stok

**User Story:** Sebagai Role_Gudang, saya ingin memproses pengeluaran stok berdasarkan booking dari PPIC atau permintaan dari RND, sehingga setiap pengeluaran tercatat dan stok selalu akurat.

#### Acceptance Criteria

1. WHEN Role_Gudang membuka halaman pengeluaran, THE WMS SHALL menampilkan daftar booking aktif (status 'Pending') dari PPIC yang siap diproses.
2. WHEN Role_Gudang memproses pengeluaran dari booking PPIC, THE WMS SHALL mengurangi qty_available dan qty_reserved secara bersamaan sejumlah qty yang dikeluarkan.
3. WHEN pengeluaran diproses, THE WMS SHALL mencatat record Stock_Movement dengan movement_type = 'Keluar' dan qty_change bernilai negatif.
4. WHEN pengeluaran diproses, THE WMS SHALL mengupdate status t_stock_reserve menjadi 'Consumed'.
5. WHEN pengeluaran diproses, THE WMS SHALL menyimpan nomor referensi pada field reference_no di Stock_Movement.
6. WHEN Role_RND membuat permintaan pengeluaran langsung (tanpa booking PPIC), THE WMS SHALL mewajibkan input: batch, qty, nomor referensi permintaan RND.
7. IF qty yang diminta melebihi qty_available, THEN THE WMS SHALL menampilkan pesan error "Stok tidak mencukupi. Tersedia: [qty_available] [satuan]".
8. IF batch yang dipilih berstatus selain 'Release', THEN THE WMS SHALL menampilkan pesan error "Stok tidak dapat dikeluarkan karena status QC: [status_qc]".
9. IF batch sudah melewati tanggal kedaluwarsa, THEN THE WMS SHALL menampilkan pesan error "Stok tidak dapat dikeluarkan karena sudah kadaluwarsa".
10. THE WMS SHALL mencatat user yang memproses pengeluaran pada field created_by di Stock_Movement.
11. WHEN pengeluaran diproses, THE WMS SHALL memperbarui field last_updated pada record t_stock.

#### Business Rules

- Pengeluaran hanya dapat dilakukan dari stok berstatus 'Release'.
- Pengeluaran tidak boleh membuat qty_available menjadi negatif.
- Pengeluaran dari booking PPIC: mengurangi qty_available DAN qty_reserved.
- Pengeluaran langsung (RND): hanya mengurangi qty_available.

---

### Requirement 8: Booking Stok oleh PPIC

**User Story:** Sebagai Role_PPIC, saya ingin menghitung kebutuhan bahan baku dan kemasan untuk produksi lalu melakukan booking stok, sehingga bahan yang sudah direncanakan tidak diambil oleh pihak lain dan qty_available berkurang sesuai yang sudah dibooking.

#### Acceptance Criteria

1. WHEN Role_PPIC membuka sub-menu "Stok" di Gudang Bahan Baku atau Gudang Bahan Pengemas, THE WMS SHALL menampilkan daftar stok berstatus 'Release' beserta qty_available terkini.
2. WHEN Role_PPIC melakukan booking, THE WMS SHALL mewajibkan input: batch yang dipilih, qty yang dibooking, nomor referensi produksi, dan keterangan.
3. WHEN booking disimpan, THE WMS SHALL menambah qty_reserved sejumlah qty yang dibooking pada record t_stock.
4. WHEN booking disimpan, THE WMS SHALL mengurangi qty_available sejumlah qty yang dibooking (qty_available = qty_total - qty_reserved).
5. WHEN booking disimpan, THE WMS SHALL membuat record di tabel t_stock_reserve dengan status = 'Pending'.
6. IF qty yang dibooking melebihi qty_available saat ini, THEN THE WMS SHALL menampilkan pesan error "Stok tidak mencukupi untuk dibooking. Tersedia: [qty_available] [satuan]".
7. IF batch yang dipilih berstatus selain 'Release', THEN THE WMS SHALL menampilkan pesan error "Stok tidak dapat dibooking karena status QC: [status_qc]".
8. WHEN booking dibatalkan oleh PPIC, THE WMS SHALL mengurangi qty_reserved dan mengembalikan qty_available, serta mengupdate status t_stock_reserve menjadi 'Cancelled'.
9. WHEN pengeluaran fisik diproses oleh Gudang dari stok yang sudah dibooking, THE WMS SHALL mengupdate status t_stock_reserve menjadi 'Consumed' dan mencatat Stock_Movement dengan movement_type = 'Keluar'.
10. THE WMS SHALL menampilkan daftar semua booking aktif (status 'Pending') milik PPIC beserta detail batch dan qty.
11. THE WMS SHALL memastikan invariant: `qty_available = qty_total - qty_reserved` selalu terpenuhi setelah setiap operasi booking.

#### Business Rules

- Hanya Role_PPIC yang dapat melakukan booking stok.
- Booking hanya dapat dilakukan dari stok berstatus 'Release'.
- qty_reserved tidak boleh melebihi qty_total.
- qty_available tidak boleh bernilai negatif.
- Pembatalan booking hanya dapat dilakukan oleh PPIC atau Admin selama status masih 'Pending'.
- Setelah status 'Consumed', booking tidak dapat dibatalkan.

---

### Requirement 9: Kategori Barang Otomatis

**User Story:** Sebagai Role_Gudang, saya ingin kategori barang ditetapkan secara otomatis berdasarkan jenis gudang, sehingga tidak ada kesalahan kategorisasi saat input data.

#### Acceptance Criteria

1. WHEN barang diinput ke Gudang Bahan Baku, THE WMS SHALL menetapkan warehouses_category = 'Gudang Bahan Baku' secara otomatis.
2. WHEN barang diinput ke Gudang Bahan Pengemas, THE WMS SHALL menetapkan warehouses_category = 'Gudang Bahan Pengemas' secara otomatis.
3. WHEN barang diinput ke Gudang Produk Jadi, THE WMS SHALL menetapkan warehouses_category = 'Gudang Produk Jadi' secara otomatis.
4. THE WMS SHALL membatasi pilihan sub-kategori barang berdasarkan jenis gudang: Bahan Baku (Cairan, Padat, Setengah Padat, Parfum, Butiran, Serbuk), Bahan Pengemas (Case Botol, Tube, Pot, Pouch, Sachet, Jerigen, Dus, Stiker, Sheet Mask, Plastik Shrink, Spons).
5. IF pengguna mencoba menyimpan barang dengan kategori yang tidak sesuai jenis gudang, THEN THE WMS SHALL menampilkan pesan error "Kategori tidak valid untuk jenis gudang ini".
6. THE WMS SHALL tidak mengizinkan perubahan warehouses_category setelah record Stock disimpan.

---

### Requirement 10: Produk Jadi dari Proses Produksi

**User Story:** Sebagai Role_Produksi atau Role_Gudang, saya ingin mencatat produk jadi yang masuk ke gudang dari proses produksi sekunder, sehingga inventori produk jadi selalu akurat.

#### Acceptance Criteria

1. WHEN produk jadi diinput dari proses produksi sekunder, THE WMS SHALL mewajibkan input nomor batch produksi sebagai kode batch.
2. WHEN produk jadi disimpan, THE WMS SHALL menetapkan warehouses_category = 'Gudang Produk Jadi' secara otomatis.
3. WHEN produk jadi disimpan, THE WMS SHALL membuat record Stock dengan status_qc = 'Check QC' dan qty_available = 0.
4. WHEN produk jadi disimpan, THE WMS SHALL mencatat Stock_Movement dengan movement_type = 'Masuk'.
5. IF nomor batch produksi yang diinput sudah ada di database Gudang Produk Jadi, THEN THE WMS SHALL menampilkan peringatan duplikasi dan meminta konfirmasi sebelum menyimpan.

---

### Requirement 11: Stok Awal (Initial Stock)

**User Story:** Sebagai Role_Admin atau Role_Gudang, saya ingin menginput stok awal saat sistem pertama kali digunakan, sehingga data inventori yang sudah ada dapat dimigrasi ke sistem.

#### Acceptance Criteria

1. WHEN stok awal diinput, THE WMS SHALL mencatat Stock_Movement dengan movement_type = 'Stok Awal'.
2. WHEN stok awal diinput, THE WMS SHALL mengizinkan penetapan status_qc langsung ke 'Release' tanpa melalui proses QC normal.
3. WHEN stok awal berstatus 'Release' disimpan, THE WMS SHALL menetapkan qty_available = qty_total - qty_reserved.
4. THE WMS SHALL membatasi operasi input stok awal hanya untuk Role_Admin.

---

### Requirement 12: Laporan dan Monitoring

**User Story:** Sebagai Role_Admin atau Role_Manager, saya ingin melihat laporan stok dan pergerakan barang, sehingga saya dapat membuat keputusan bisnis berdasarkan data inventori yang akurat.

#### Acceptance Criteria

1. THE WMS SHALL menyediakan laporan ringkasan stok per gudang yang menampilkan total qty_available per item.
2. THE WMS SHALL menyediakan laporan Stock_Movement dengan filter berdasarkan: rentang tanggal, jenis gudang, movement_type, dan item.
3. THE WMS SHALL menyediakan laporan stok mendekati kedaluwarsa (dalam 30, 60, dan 90 hari ke depan).
4. THE WMS SHALL menyediakan laporan stok dengan status QC selain 'Release' (Check QC, Karantina, Tolak).
5. WHEN laporan dihasilkan, THE WMS SHALL menampilkan data dalam format tabel yang dapat diekspor ke format Excel atau PDF.
6. THE WMS SHALL menampilkan dashboard ringkasan yang menampilkan: total stok aktif, stok mendekati kedaluwarsa, stok dalam proses QC, dan stok ditolak.

---

### Requirement 13: Integrasi dengan Modul Purchasing

**User Story:** Sebagai Role_Gudang, saya ingin melihat data PO dari modul Purchasing langsung di menu gudang, sehingga proses penerimaan barang dapat dilakukan dengan referensi PO yang akurat.

#### Acceptance Criteria

1. WHEN Role_Gudang membuka sub-menu "Pembelian" di Gudang Bahan Baku, THE WMS SHALL menampilkan daftar PO dari modul Purchasing yang memiliki item berkategori Bahan Baku.
2. WHEN Role_Gudang membuka sub-menu "Pembelian" di Gudang Bahan Pengemas, THE WMS SHALL menampilkan daftar PO dari modul Purchasing yang memiliki item berkategori Bahan Pengemas.
3. WHEN Role_Gudang memilih PO untuk penerimaan, THE WMS SHALL mengisi otomatis form penerimaan dengan data dari PO: supplier, item, jumlah yang dipesan, dan satuan.
4. THE WMS SHALL menampilkan status penerimaan per PO: belum diterima, sebagian diterima, atau sudah diterima penuh.
5. IF PO sudah diterima penuh, THEN THE WMS SHALL menampilkan label "SELESAI" dan mencegah penerimaan tambahan dari PO tersebut.

---

### Requirement 14: Validasi Integritas Data Stok

**User Story:** Sebagai sistem, saya ingin memastikan konsistensi data stok di semua kondisi, sehingga laporan inventori selalu akurat dan dapat dipercaya.

#### Acceptance Criteria

1. THE WMS SHALL memastikan qty_available tidak pernah bernilai negatif pada semua operasi.
2. THE WMS SHALL memastikan qty_reserved tidak pernah melebihi qty_total pada semua operasi.
3. THE WMS SHALL memastikan qty_total tidak pernah bernilai negatif setelah operasi sampling.
4. WHEN operasi apapun yang mengubah qty dilakukan secara bersamaan (concurrent), THE WMS SHALL menggunakan mekanisme locking untuk mencegah race condition.
5. THE WMS SHALL memastikan setiap perubahan qty pada tabel Stock selalu disertai record Stock_Movement yang sesuai.
6. IF terjadi kegagalan saat menyimpan Stock_Movement setelah mengubah qty di tabel Stock, THEN THE WMS SHALL melakukan rollback perubahan qty untuk menjaga konsistensi data.

#### Correctness Properties (untuk Property-Based Testing)

**Invariant Stok:**
- UNTUK SEMUA batch berstatus 'Release': `qty_available = qty_total - qty_reserved`
- UNTUK SEMUA batch: `qty_total >= 0`
- UNTUK SEMUA batch: `qty_reserved >= 0`
- UNTUK SEMUA batch: `qty_available >= 0`
- UNTUK SEMUA batch: `qty_reserved <= qty_total`

**Round-Trip Konversi Satuan:**
- UNTUK SEMUA nilai input v dalam satuan kg: `konversi_ke_kg(simpan_dari_kg(v)) = v`
- UNTUK SEMUA nilai input v dalam satuan L: `konversi_ke_liter(simpan_dari_liter(v)) = v`

**Idempotence Generasi Kode Batch:**
- Memanggil fungsi generate_batch_code dengan parameter yang sama dua kali menghasilkan kode yang berbeda (karena nomor urut berinkrement).

**Metamorphic Property Stok:**
- `total_stok_setelah_masuk(qty) = total_stok_sebelum + qty`
- `total_stok_setelah_keluar(qty) = total_stok_sebelum - qty`
- `jumlah_record_movement = jumlah_operasi_yang_dilakukan`

**Round-Trip Serialisasi:**
- UNTUK SEMUA data Stock yang valid: `deserialize(serialize(stock)) = stock`

---

### Requirement 15: Audit Trail dan Keamanan

**User Story:** Sebagai Role_Admin, saya ingin setiap operasi pada sistem gudang tercatat dengan lengkap, sehingga saya dapat melakukan audit dan investigasi jika terjadi ketidaksesuaian data.

#### Acceptance Criteria

1. THE WMS SHALL mencatat field `created_by` pada setiap record Stock_Movement dengan ID pengguna yang melakukan operasi.
2. THE WMS SHALL mencatat timestamp pada setiap perubahan data stok melalui field `last_updated` dan `created_at`.
3. WHEN pengguna mengakses menu gudang yang tidak sesuai dengan role-nya, THE WMS SHALL menampilkan halaman error 403 dan mencatat percobaan akses tidak sah.
4. THE WMS SHALL memastikan Role_QC hanya dapat mengubah field status_qc dan tidak dapat mengubah qty secara langsung (perubahan qty hanya melalui operasi sampling yang tercatat).
5. THE WMS SHALL memastikan Role_Gudang tidak dapat mengubah status_qc secara langsung.

---

---

## Database Schema

Berdasarkan diagram database yang telah ditentukan:

### Tabel: `t_stock`
```sql
id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
batch_number          VARCHAR(50) UNIQUE NOT NULL          -- Kode batch unik per kemasan
item_type             VARCHAR(50)                          -- Jenis item
item_id               BIGINT UNSIGNED                      -- FK ke m_ingredients_technical atau produk
supplier_id           BIGINT UNSIGNED                      -- FK ke m_supplier
warehouse_id          BIGINT UNSIGNED                      -- FK ke m_warehouse (lokasi fisik)
warehouses_category   ENUM('Gudang Bahan Baku','Gudang Bahan Pengemas','Gudang Produk Jadi')
item_category         VARCHAR(100)                         -- Sub-kategori (Cairan, Padat, dll)
uom_id                BIGINT UNSIGNED                      -- FK ke m_uom (satuan TERENDAH: gr/ml)
date_in               DATE
expiry_date           DATE NULL
qty_total             DECIMAL(15,3) DEFAULT 0              -- Total fisik di gudang
qty_available         DECIMAL(15,3) DEFAULT 0              -- Siap pakai (Release - reserved)
qty_reserved          DECIMAL(15,3) DEFAULT 0              -- Di-booking belum keluar
status_qc             ENUM('Check QC','Release','Tolak','Karantina') DEFAULT 'Check QC'
coa_id                BIGINT UNSIGNED NULL                 -- FK ke t_stock_coa
po_reference          VARCHAR(100) NULL                    -- Nomor PO referensi
note                  TEXT NULL
last_updated          TIMESTAMP
created_by            BIGINT UNSIGNED
created_at            TIMESTAMP
updated_at            TIMESTAMP
```

### Tabel: `t_stock_coa` (Certificate of Analysis)
```sql
id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
stock_id              BIGINT UNSIGNED                      -- FK ke t_stock
expired_date          DATE NULL
file                  VARCHAR(255)                         -- Path file COA
created_at            TIMESTAMP
updated_at            TIMESTAMP
```

### Tabel: `t_stock_movement`
```sql
id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
transaction_date      DATE
batch_number          VARCHAR(50)                          -- Referensi ke t_stock.batch_number
stock_id              BIGINT UNSIGNED                      -- FK ke t_stock
movement_type         ENUM('Masuk','Keluar','Sampling','Reject','Stok Awal')
qty_change            DECIMAL(15,3)                        -- Positif = masuk, Negatif = keluar
reference_no          VARCHAR(50) NULL                     -- No Surat Jalan / No Permintaan RND
notes                 TEXT NULL
created_by            BIGINT UNSIGNED                      -- FK ke users
created_at            TIMESTAMP
updated_at            TIMESTAMP
```

### Tabel: `t_stock_reserve` (Reservasi Stok)
```sql
id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
stock_id              BIGINT UNSIGNED                      -- FK ke t_stock
qty_number            DECIMAL(15,3)
requester_id          BIGINT UNSIGNED                      -- FK ke users (RND/Produksi)
status                ENUM('Pending','Consumed','Cancelled') DEFAULT 'Pending'
created_at            TIMESTAMP
updated_at            TIMESTAMP
```

### Tabel: `t_penerimaan_barang` (Header Penerimaan — sudah ada)
```sql
-- Tabel ini sudah ada, digunakan sebagai dokumen penerimaan
-- Setiap penerimaan menghasilkan satu atau lebih record t_stock (per kemasan)
id, no_penerimaan, warehouse_id, date_in, surat_jalan,
supplier_id, customer_id, attachment_file, nama_pengirim,
keterangan, status, created_by, updated_by, timestamps
```

### Tabel: `t_penerimaan_barang_item` (Item Penerimaan — sudah ada)
```sql
-- Setiap item penerimaan menghasilkan N record t_stock sesuai jumlah kemasan
id, penerimaan_id, ingredient_technical_id, qty, uom_id,
attachment_file, timestamps
```

### Relasi Antar Tabel
```
t_penerimaan_barang (1) ──── (N) t_penerimaan_barang_item
t_penerimaan_barang_item (1) ──── (N) t_stock  [1 item = N kemasan = N batch]
t_stock (1) ──── (N) t_stock_movement
t_stock (1) ──── (1) t_stock_coa
t_stock (1) ──── (N) t_stock_reserve
m_ingredients_technical (1) ──── (N) t_stock
m_warehouse (1) ──── (N) t_stock
m_supplier (1) ──── (N) t_stock
m_uom (1) ──── (N) t_stock
```

### Contoh Data (dari diagram)
```
Barang masuk 100 kg → qty_total = 100.000 gr (disimpan dalam gr)
RND ambil sampling 20 kg → qty_total = 80.000 gr, dicatat di STOCK_MOVEMENT
Setelah di-release di STOCK: qty_total = 80.000, qty_available = 80.000 - qty_reserved
Jika ada Produksi datang mau ambil 10 kg → qty_available = 70.000 gr, Masukkan ke STOCK_RESERVE (70.000)
```

---

## Ringkasan Business Rules

### BR-01: Kode Batch
- Format BB: `BB` + MMYY + 3 digit nomor urut + huruf kemasan
- Format BK: `BK` + MMYY + 3 digit nomor urut + huruf kemasan
- Format PJ: menggunakan nomor batch produksi
- Nomor urut reset setiap bulan baru
- Kode batch bersifat unik di seluruh sistem

### BR-02: Alur Status QC
- Status awal selalu 'Check QC'
- Transisi yang valid: Check QC → Release, Check QC → Tolak, Check QC → Karantina
- Karantina → Release, Karantina → Tolak
- Tolak → (tidak ada transisi keluar, kecuali dengan konfirmasi Admin)
- Hanya Role_QC yang dapat mengubah status_qc melalui menu Quality Control
- Role_QC tidak memiliki akses ke menu gudang

### BR-03: Kalkulasi Qty
- qty_available = qty_total - qty_reserved (hanya berlaku saat status = 'Release')
- qty_available = 0 saat status = 'Check QC', 'Karantina', atau 'Tolak'
- Sampling (oleh QC) mengurangi qty_total
- Booking (oleh PPIC) menambah qty_reserved dan mengurangi qty_available
- Pengeluaran dari booking: mengurangi qty_available DAN qty_reserved
- Pengeluaran langsung (RND): hanya mengurangi qty_available
- Pembatalan booking: mengurangi qty_reserved dan mengembalikan qty_available

### BR-04: Satuan Penyimpanan
- Semua qty disimpan dalam satuan terendah (gr atau ml)
- Konversi: 1 kg = 1000 gr, 1 L = 1000 ml
- UoM yang tersimpan di database adalah satuan terendah

### BR-05: Integritas Referensial
- Setiap perubahan qty harus disertai Stock_Movement
- Operasi qty menggunakan database transaction untuk atomicity
- Concurrent access menggunakan row-level locking

### BR-06: Kedaluwarsa
- Stok yang sudah melewati expiry_date tidak dapat dikeluarkan atau dibooking
- Peringatan ditampilkan 30 hari sebelum kedaluwarsa

### BR-07: Kategori Otomatis
- Kategori gudang ditetapkan otomatis berdasarkan menu gudang yang digunakan
- Kategori tidak dapat diubah setelah record disimpan

### BR-08: Alur Booking PPIC
- Hanya Role_PPIC yang dapat melakukan booking stok
- Booking hanya dari stok berstatus 'Release' dan belum kadaluwarsa
- Status booking: Pending → Consumed (saat keluar fisik) atau Cancelled (dibatalkan)
- Pembatalan hanya bisa selama status masih 'Pending'

### BR-09: Pemisahan Akses Menu
- Role_QC: hanya akses menu "Quality Control", tidak akses menu gudang
- Role_PPIC: hanya akses sub-menu "Stok" di Gudang BB dan Gudang BK
- Role_Gudang: akses penuh ke semua menu gudang, tidak akses menu QC
- Role_RND: akses sub-menu "Stok" di Gudang BB untuk request pengeluaran langsung
- Role_Produksi: akses sub-menu "Stok" di Gudang PJ


---

## Alur Kerja Lengkap per User (User Flow)

---

### FLOW 1: Gudang — Penerimaan Barang Masuk

#### Flow 1A: Penerimaan dari PO Purchasing (Normal Flow)
```
[Supplier kirim barang]
        ↓
[Gudang buka menu: Gudang Bahan Baku > Pembelian]
        ↓
[Gudang lihat daftar PO yang belum/sebagian diterima]
        ↓
[Gudang pilih PO → klik "Buat Penerimaan"]
        ↓
[Form penerimaan ter-isi otomatis: supplier, item, qty PO, satuan]
        ↓
[Gudang input data aktual:]
  - Jumlah kemasan yang datang (misal: 2 kemasan)
  - Qty per kemasan (misal: 1 kg per kemasan)
  - Tanggal masuk
  - Tanggal kedaluwarsa
  - Sub-kategori (Cairan / Padat / dll)
  - No. Surat Jalan
  - Upload COA (opsional)
        ↓
[Sistem generate kode batch otomatis:]
  - Kemasan 1 → BB0426-001A
  - Kemasan 2 → BB0426-001B
        ↓
[Sistem konversi satuan: 1 kg → 1000 gr (disimpan dalam gr)]
        ↓
[Sistem buat 2 record t_stock:]
  - batch: BB0426-001A, qty_total: 1000, qty_available: 0, status_qc: Check QC
  - batch: BB0426-001B, qty_total: 1000, qty_available: 0, status_qc: Check QC
        ↓
[Sistem buat 2 record t_stock_movement: movement_type = 'Masuk']
        ↓
[Barang otomatis muncul di Antrian QC]
        ↓
[Status PO diupdate: sebagian/penuh diterima]
```

#### Flow 1B: Penerimaan Manual (Tanpa PO)
```
[Gudang buka menu: Gudang Bahan Baku > Penerimaan > Buat Manual]
        ↓
[Gudang input semua data manual:]
  - Pilih item dari m_ingredients_technical
  - Supplier (input bebas atau pilih dari master)
  - Jumlah kemasan
  - Qty per kemasan + satuan
  - Tanggal masuk & kedaluwarsa
  - Sub-kategori barang
  - No. Surat Jalan (opsional)
  - Upload COA (opsional)
        ↓
[Proses sama seperti Flow 1A dari langkah generate batch]
```

#### Flow 1C: Input Stok Awal (Migrasi Data)
```
[Admin buka menu: Gudang > Stok > Input Stok Awal]
        ↓
[Admin input data stok yang sudah ada:]
  - Item, batch (manual), qty, satuan
  - Status QC langsung bisa diset 'Release'
        ↓
[Sistem buat record t_stock_movement: movement_type = 'Stok Awal']
        ↓
[Jika status = Release: qty_available = qty_total - qty_reserved]
```

---

### FLOW 2: QC — Pengecekan Kualitas Barang

#### Flow 2A: QC Normal → Release (Happy Path)
```
[QC buka menu: Quality Control > Antrian QC]
        ↓
[QC lihat daftar batch berstatus 'Check QC']
  (info: kode batch, nama item, gudang asal, tanggal masuk, qty_total)
        ↓
[QC klik batch → buka form Proses QC]
        ↓
[QC input sampling:]
  - Qty sampel yang diambil (misal: 20 gr)
  - Catatan QC
        ↓
[Sistem update t_stock: qty_total = 1000 - 20 = 980 gr]
[Sistem catat t_stock_movement: movement_type = 'Sampling', qty_change = -20]
        ↓
[QC upload COA (opsional)]
        ↓
[QC pilih status: RELEASE]
        ↓
[Sistem update t_stock:]
  - status_qc = 'Release'
  - qty_available = qty_total - qty_reserved = 980 - 0 = 980 gr
        ↓
[Batch pindah dari Antrian QC → Riwayat QC]
[Stok sekarang tersedia untuk PPIC booking / RND ambil]
```

#### Flow 2B: QC → Tolak
```
[QC proses pengecekan → barang tidak memenuhi standar]
        ↓
[QC input sampling (jika ada) → qty_total berkurang]
        ↓
[QC pilih status: TOLAK + isi catatan alasan]
        ↓
[Sistem update t_stock:]
  - status_qc = 'Tolak'
  - qty_available = 0
        ↓
[Sistem catat t_stock_movement: movement_type = 'Reject']
        ↓
[Batch tampil di Riwayat QC dengan label DITOLAK]
[Stok tidak bisa digunakan / dikeluarkan]
        ↓
[Gudang koordinasi dengan supplier untuk retur/penggantian]
```

#### Flow 2C: QC → Karantina (Perlu Investigasi Lebih Lanjut)
```
[QC proses pengecekan → hasil meragukan, perlu investigasi]
        ↓
[QC pilih status: KARANTINA + isi catatan]
        ↓
[Sistem update t_stock:]
  - status_qc = 'Karantina'
  - qty_available = 0
        ↓
[Batch tetap di Antrian QC dengan label KARANTINA]
[Stok tidak bisa digunakan]
        ↓
[Setelah investigasi selesai, QC proses ulang:]
  → Jika lolos: update ke RELEASE (Flow 2A)
  → Jika gagal: update ke TOLAK (Flow 2B)
```

#### Flow 2D: QC Sampling Berkali-kali
```
[QC ambil sampel pertama: 20 gr → qty_total = 980]
        ↓
[Hasil belum konklusif → QC ambil sampel kedua: 10 gr → qty_total = 970]
        ↓
[Hasil sudah ada → QC update status ke Release/Tolak/Karantina]
[qty_available = 970 - qty_reserved (jika Release)]
```

---

### FLOW 3: PPIC — Booking Stok untuk Produksi

#### Flow 3A: Booking Bahan Baku (Normal Flow)
```
[PPIC hitung kebutuhan produksi (Bill of Material)]
        ↓
[PPIC buka menu: Gudang Bahan Baku > Stok]
        ↓
[PPIC lihat daftar stok berstatus 'Release' + qty_available]
        ↓
[PPIC pilih batch yang akan dibooking]
        ↓
[PPIC input:]
  - Qty yang dibooking (misal: 500 gr)
  - No. referensi produksi (misal: PROD-2026-001)
  - Keterangan
        ↓
[Sistem validasi: qty_booking ≤ qty_available?]
  → YA: lanjut
  → TIDAK: tampil error "Stok tidak mencukupi"
        ↓
[Sistem update t_stock:]
  - qty_reserved = qty_reserved + 500 = 500
  - qty_available = qty_total - qty_reserved = 980 - 500 = 480
        ↓
[Sistem buat record t_stock_reserve: status = 'Pending']
        ↓
[PPIC bisa booking beberapa batch sekaligus untuk satu order produksi]
```

#### Flow 3B: Booking Bahan Pengemas
```
[Proses sama seperti Flow 3A tapi di menu: Gudang Bahan Pengemas > Stok]
```

#### Flow 3C: Pembatalan Booking oleh PPIC
```
[PPIC buka daftar booking aktif (status Pending)]
        ↓
[PPIC pilih booking yang akan dibatalkan → klik Batalkan]
        ↓
[Sistem update t_stock:]
  - qty_reserved = qty_reserved - qty_booking
  - qty_available = qty_total - qty_reserved (naik kembali)
        ↓
[Sistem update t_stock_reserve: status = 'Cancelled']
```

#### Flow 3D: Booking Tidak Cukup Stok
```
[PPIC cek stok → qty_available tidak mencukupi kebutuhan]
        ↓
[PPIC koordinasi dengan Purchasing untuk buat PO baru]
  ATAU
[PPIC booking sebagian yang tersedia + tunggu stok baru datang]
```

---

### FLOW 4: Gudang — Pengeluaran Stok

#### Flow 4A: Pengeluaran dari Booking PPIC (Normal Flow)
```
[Gudang buka menu: Gudang Bahan Baku > Stok > Pengeluaran]
        ↓
[Gudang lihat daftar booking aktif (status Pending) dari PPIC]
        ↓
[Gudang proses pengeluaran fisik:]
  - Pilih booking yang akan diproses
  - Konfirmasi qty yang dikeluarkan
  - Input No. Surat Jalan keluar (opsional)
        ↓
[Sistem update t_stock:]
  - qty_available = qty_available - qty_keluar
  - qty_reserved = qty_reserved - qty_keluar
        ↓
[Sistem catat t_stock_movement: movement_type = 'Keluar', qty_change negatif]
        ↓
[Sistem update t_stock_reserve: status = 'Consumed']
```

#### Flow 4B: Pengeluaran Langsung untuk RND (Tanpa Booking PPIC)
```
[RND butuh bahan untuk eksperimen]
        ↓
[RND buka menu: Gudang Bahan Baku > Stok]
        ↓
[RND pilih batch → klik "Request Ambil"]
        ↓
[RND input: qty yang dibutuhkan + no. referensi permintaan RND]
        ↓
[Gudang terima notifikasi request RND]
        ↓
[Gudang proses pengeluaran:]
[Sistem update t_stock: qty_available = qty_available - qty_keluar]
[Sistem catat t_stock_movement: movement_type = 'Keluar', reference_no = no. permintaan RND]
```

#### Flow 4C: Pengeluaran Produk Jadi ke Distribusi
```
[Gudang buka menu: Gudang Produk Jadi > Stok > Pengeluaran]
        ↓
[Proses sama seperti Flow 4A/4B tapi untuk produk jadi]
```

---

### FLOW 5: Produksi — Input Produk Jadi

#### Flow 5A: Input Produk Jadi dari Proses Produksi Sekunder
```
[Produksi selesai proses produksi sekunder]
        ↓
[Produksi buka menu: Gudang Produk Jadi > Penerimaan > Buat dari Produksi]
        ↓
[Produksi input:]
  - No. Batch Produksi (digunakan sebagai kode batch)
  - Nama produk
  - Qty yang dihasilkan + satuan
  - Tanggal produksi & kedaluwarsa
        ↓
[Sistem validasi: no. batch produksi belum ada di database?]
  → Sudah ada: tampil peringatan duplikasi, minta konfirmasi
  → Belum ada: lanjut simpan
        ↓
[Sistem buat record t_stock:]
  - batch = no. batch produksi
  - warehouses_category = 'Gudang Produk Jadi'
  - status_qc = 'Check QC'
  - qty_available = 0
        ↓
[Sistem catat t_stock_movement: movement_type = 'Masuk']
        ↓
[Produk jadi muncul di Antrian QC untuk dicek oleh QC]
```

---

### FLOW 6: Admin — Monitoring & Laporan

#### Flow 6A: Monitoring Stok Real-time
```
[Admin buka dashboard gudang]
        ↓
[Admin lihat ringkasan:]
  - Total stok aktif (Release) per gudang
  - Stok dalam proses QC (Check QC)
  - Stok Karantina
  - Stok Ditolak
  - Stok mendekati kedaluwarsa (< 30 hari)
  - Stok kadaluwarsa
        ↓
[Admin bisa drill-down ke detail per gudang / per item / per batch]
```

#### Flow 6B: Laporan Pergerakan Stok
```
[Admin buka menu Laporan > Stock Movement]
        ↓
[Admin filter: rentang tanggal, gudang, movement_type, item]
        ↓
[Sistem tampilkan tabel: tanggal, batch, jenis movement, qty, referensi, user]
        ↓
[Admin export ke Excel / PDF]
```

---

### FLOW 7: Kemungkinan Alur Abnormal & Penanganannya

#### Skenario A: Stok Kadaluwarsa Saat Akan Dikeluarkan
```
[PPIC booking stok batch X]
        ↓
[Sebelum dikeluarkan, expiry_date batch X terlewati]
        ↓
[Gudang coba proses pengeluaran]
        ↓
[Sistem BLOKIR: "Stok tidak dapat dikeluarkan karena sudah kadaluwarsa"]
        ↓
[Gudang batalkan booking → qty_reserved kembali normal]
        ↓
[PPIC cari batch lain yang masih valid]
```

#### Skenario B: Stok Tidak Cukup untuk Semua Booking
```
[PPIC booking 800 gr dari batch BB0426-001A (qty_available = 980)]
        ↓
[PPIC lain booking 300 gr dari batch yang sama]
        ↓
[Sistem validasi: 980 - 800 = 180 gr tersisa, 300 > 180]
        ↓
[Sistem TOLAK booking kedua: "Stok tidak mencukupi. Tersedia: 180 gr"]
        ↓
[PPIC kedua harus pilih batch lain atau tunggu stok baru]
```

#### Skenario C: QC Tolak Stok yang Sudah Dibooking PPIC
```
[PPIC booking batch BB0426-001A saat masih Check QC]
  → TIDAK BISA: booking hanya dari stok Release
        ↓
[Jika QC menolak batch yang sudah Release dan sudah dibooking:]
  → Admin intervensi: batalkan booking → update status QC
  → PPIC cari pengganti
```

#### Skenario D: Penerimaan Barang Lebih dari Qty PO
```
[PO: 10 kg, Aktual datang: 12 kg]
        ↓
[Gudang input qty aktual: 12 kg]
        ↓
[Sistem tampil peringatan: "Qty melebihi PO sebesar 2 kg. Lanjutkan?"]
        ↓
[Gudang konfirmasi → sistem simpan dengan catatan over-delivery]
```

#### Skenario E: Barang Datang Tanpa PO (Pengiriman Mendadak)
```
[Supplier kirim barang tanpa PO terdaftar]
        ↓
[Gudang gunakan Flow 1B: Penerimaan Manual]
        ↓
[Gudang input no. surat jalan supplier sebagai referensi]
        ↓
[Purchasing dinotifikasi untuk membuat PO menyusul]
```

#### Skenario F: Sampling QC Melebihi Qty Total
```
[QC coba input sampling 1500 gr dari batch yang qty_total = 1000 gr]
        ↓
[Sistem BLOKIR: "Qty sampling tidak boleh melebihi qty total (1000 gr)"]
        ↓
[QC koreksi input sampling]
```

#### Skenario G: Concurrent Booking (Race Condition)
```
[PPIC-1 dan PPIC-2 booking batch yang sama secara bersamaan]
        ↓
[Sistem gunakan row-level locking pada t_stock]
        ↓
[PPIC-1 berhasil booking 500 gr]
[PPIC-2 mendapat error jika sisa tidak cukup]
```

---

### Ringkasan Alur per Role

| Role | Menu yang Diakses | Aksi Utama |
|---|---|---|
| **Gudang** | Gudang BB/BK/PJ (semua sub-menu) | Input penerimaan, proses pengeluaran |
| **QC** | Quality Control (Antrian, Proses, Riwayat) | Sampling, update status QC, upload COA |
| **PPIC** | Gudang BB > Stok, Gudang BK > Stok | Booking stok, batalkan booking |
| **RND** | Gudang BB > Stok | Request pengeluaran langsung |
| **Produksi** | Gudang PJ > Penerimaan & Stok | Input produk jadi, lihat stok PJ |
| **Admin** | Semua menu | Monitoring, laporan, stok awal, intervensi |

### Urutan Alur Normal Lengkap (End-to-End)
```
1. Purchasing buat PO
        ↓
2. Supplier kirim barang
        ↓
3. Gudang input penerimaan (dari PO atau manual)
   → Sistem generate kode batch
   → Sistem konversi satuan ke terendah
   → Status: Check QC, qty_available = 0
        ↓
4. QC cek barang (menu Quality Control)
   → Sampling → qty_total berkurang
   → Update status: Release / Tolak / Karantina
   → Jika Release: qty_available = qty_total - qty_reserved
        ↓
5. PPIC booking stok (untuk produksi)
   → qty_reserved naik, qty_available turun
        ↓
6. Gudang proses pengeluaran fisik
   → qty_available turun, qty_reserved turun
   → Status booking: Consumed
        ↓
7. (Untuk Produk Jadi) Produksi input hasil produksi
   → Masuk Gudang PJ → QC cek lagi
        ↓
8. Admin monitoring & laporan kapan saja
```
