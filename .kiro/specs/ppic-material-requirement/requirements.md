# Dokumen Requirements

## Fitur: PPIC Material Requirement Check (Cek Kebutuhan Bahan Baku)

## Pendahuluan

Fitur PPIC Material Requirement Check adalah modul dalam sistem ERP yang memungkinkan tim PPIC (Production Planning and Inventory Control) untuk menghitung kebutuhan bahan baku berdasarkan Purchase Order (PO) dengan kategori Finish Good. Sistem menghitung total produksi berdasarkan qty produksi yang diinput, mengambil formulasi produk, menghitung kebutuhan setiap bahan baku, membandingkan dengan stok gudang yang tersedia, dan memfasilitasi proses booking bahan baku yang mencukupi.

Fitur ini terintegrasi dengan modul yang sudah ada: `t_purchase_orders`, `t_purchase_orders_items`, `t_formula`, `t_formula_detail`, `t_stock`, dan `t_stock_reserve`.

## Glosarium

- **PPIC**: Production Planning and Inventory Control — departemen yang merencanakan kebutuhan produksi dan mengelola inventori bahan baku.
- **Role_PPIC**: Pengguna dengan role PPIC yang memiliki akses ke fitur cek kebutuhan bahan baku dan booking stok.
- **Role_Admin**: Pengguna dengan akses penuh ke semua fitur termasuk monitoring dan laporan.
- **PO_Finish_Good**: Purchase Order dengan kategori produk Finish Good (produk jadi yang dipesan oleh customer).
- **Sistem_PPIC**: Modul PPIC Material Requirement Check dalam aplikasi ERP ini.
- **Sesi_Cek**: Satu sesi pengecekan kebutuhan bahan baku yang dilakukan PPIC untuk satu PO tertentu, mencakup input qty produksi, perhitungan kebutuhan, dan opsional booking.
- **Qty_Produksi**: Jumlah unit produk yang akan diproduksi dalam satu sesi, dapat berupa sebagian (partial) dari qty PO.
- **Netto_Produk**: Berat/volume netto satu unit produk dalam satuan terendah (gr atau ml), diambil dari field `netto` di `t_purchase_orders_items`.
- **Overhead**: Penambahan buffer produksi di atas kebutuhan teoritis, dapat berupa persentase (%) atau nominal absolut (gr/ml).
- **Total_Produksi**: Jumlah total bahan yang dibutuhkan untuk produksi = (Qty_Produksi × Netto_Produk) + Overhead.
- **Formulasi**: Komposisi bahan baku suatu produk yang tersimpan di `t_formula` (header) dan `t_formula_detail` (detail per bahan baku).
- **Formula_ID**: Identifier formulasi yang terhubung ke item PO melalui field `formula_id` di `t_purchase_orders_items`.
- **Kebutuhan_Bahan_Baku**: Jumlah setiap bahan baku yang dibutuhkan = (percentage / 100) × Total_Produksi.
- **Stok_Tersedia**: Jumlah stok bahan baku yang siap digunakan = `qty_available` dari `t_stock` dengan `status_qc = 'Release'` dan belum kadaluwarsa.
- **Status_Ketersediaan**: Status per bahan baku: `CUKUP` jika Stok_Tersedia >= Kebutuhan_Bahan_Baku, atau `KURANG` jika Stok_Tersedia < Kebutuhan_Bahan_Baku.
- **Selisih_Kekurangan**: Jumlah kekurangan stok = Kebutuhan_Bahan_Baku - Stok_Tersedia (hanya berlaku jika status KURANG).
- **Booking**: Proses reservasi stok bahan baku oleh PPIC, mengurangi `qty_available` dan menambah `qty_reserved` di `t_stock`, serta membuat record di `t_stock_reserve`.
- **t_purchase_orders**: Tabel header Purchase Order.
- **t_purchase_orders_items**: Tabel item per PO, berisi `product_id`, `qty`, `netto`, `formula_id`.
- **t_formula**: Tabel header formulasi produk.
- **t_formula_detail**: Tabel detail komposisi bahan baku per formulasi, berisi `ingredient_master_id`, `percentage`, `quantity_weighted`.
- **t_stock**: Tabel stok gudang bahan baku, berisi `qty_available`, `qty_reserved`, `qty_total`, `status_qc`.
- **t_stock_reserve**: Tabel reservasi/booking stok oleh PPIC.
- **t_ppic_material_check**: Tabel baru untuk menyimpan riwayat sesi cek kebutuhan bahan baku.
- **t_ppic_material_check_detail**: Tabel baru untuk menyimpan detail hasil perhitungan per bahan baku dalam satu sesi cek.
- **Satuan_Terendah**: Satuan penyimpanan terkecil: `gr` untuk massa, `ml` untuk volume.

## Requirements

---

### Requirement 1: Pemilihan PO Finish Good

**User Story:** Sebagai Role_PPIC, saya ingin memilih Purchase Order dengan kategori Finish Good, sehingga saya dapat memulai proses pengecekan kebutuhan bahan baku untuk produksi yang direncanakan.

#### Acceptance Criteria

1. WHEN Role_PPIC membuka halaman Cek Kebutuhan Bahan Baku, THE Sistem_PPIC SHALL menampilkan daftar PO dari `t_purchase_orders` yang memiliki `po_category` = Finish Good.
2. THE Sistem_PPIC SHALL menampilkan kolom berikut pada daftar PO: nomor PO, tanggal PO, nama customer, nama produk (dari item PO), qty PO, dan status PO.
3. WHEN Role_PPIC memilih satu PO dari daftar, THE Sistem_PPIC SHALL menampilkan detail PO yang mencakup: nomor PO, nama produk, qty PO, netto produk (dalam satuan terendah), dan nomor formulasi (formula_no dari `t_formula`).
4. THE Sistem_PPIC SHALL memungkinkan pencarian dan filter PO berdasarkan: nomor PO, nama customer, nama produk, dan rentang tanggal PO.
5. IF PO yang dipilih tidak memiliki `formula_id` pada item PO-nya, THEN THE Sistem_PPIC SHALL menampilkan pesan peringatan "Produk ini belum memiliki formulasi. Hubungi tim R&D untuk melengkapi data formulasi." dan mencegah proses pengecekan dilanjutkan.
6. IF PO yang dipilih memiliki item dengan `formula_id` yang merujuk ke formulasi berstatus selain `release`, THEN THE Sistem_PPIC SHALL menampilkan pesan peringatan "Formulasi produk ini belum berstatus Release. Pengecekan kebutuhan bahan baku tidak dapat dilakukan." dan mencegah proses dilanjutkan.
7. WHERE Role_Admin, THE Sistem_PPIC SHALL mengizinkan akses ke halaman Cek Kebutuhan Bahan Baku untuk keperluan monitoring.

#### Business Rules

- Hanya PO dengan `po_category` = Finish Good yang ditampilkan di halaman ini.
- Satu PO dapat memiliki lebih dari satu item produk; setiap item dihitung kebutuhannya secara terpisah.
- PO yang sudah selesai (status selesai/closed) tetap dapat dicek untuk keperluan referensi historis.

---

### Requirement 2: Input Qty Produksi

**User Story:** Sebagai Role_PPIC, saya ingin menginput jumlah qty produksi secara manual (yang bisa berbeda dari qty PO), sehingga saya dapat merencanakan produksi secara bertahap (partial production).

#### Acceptance Criteria

1. WHEN Role_PPIC memilih PO, THE Sistem_PPIC SHALL menampilkan form input dengan field: qty produksi (wajib), jenis overhead (pilihan: Persentase atau Nominal), dan nilai overhead (opsional, default 0).
2. THE Sistem_PPIC SHALL menampilkan informasi referensi di samping form: qty PO sebagai acuan maksimum dan netto produk per unit.
3. WHEN Role_PPIC menginput qty produksi, THE Sistem_PPIC SHALL memvalidasi bahwa nilai qty produksi adalah bilangan positif lebih dari 0.
4. IF qty produksi yang diinput kurang dari atau sama dengan 0, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Qty produksi harus lebih dari 0."
5. IF qty produksi yang diinput melebihi qty PO, THEN THE Sistem_PPIC SHALL menampilkan pesan peringatan "Qty produksi melebihi qty PO ([qty_po] unit). Apakah Anda yakin ingin melanjutkan?" dan meminta konfirmasi sebelum melanjutkan.
6. WHEN jenis overhead dipilih "Persentase", THE Sistem_PPIC SHALL memvalidasi bahwa nilai overhead adalah bilangan antara 0 dan 100 (inklusif).
7. WHEN jenis overhead dipilih "Nominal", THE Sistem_PPIC SHALL memvalidasi bahwa nilai overhead adalah bilangan non-negatif.
8. IF nilai overhead persentase yang diinput di luar rentang 0–100, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Nilai overhead persentase harus antara 0 dan 100."
9. IF nilai overhead nominal yang diinput bernilai negatif, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Nilai overhead nominal tidak boleh negatif."
10. THE Sistem_PPIC SHALL mengizinkan overhead bernilai 0 (tidak ada overhead).

#### Business Rules

- Qty produksi bersifat partial: PPIC dapat menginput nilai lebih kecil dari qty PO untuk produksi bertahap.
- Overhead berfungsi sebagai buffer untuk mengantisipasi susut produksi atau kebutuhan tambahan.
- Jika jenis overhead tidak dipilih, sistem mengasumsikan overhead = 0.

---

### Requirement 3: Perhitungan Total Produksi

**User Story:** Sebagai Role_PPIC, saya ingin sistem menghitung total produksi secara otomatis berdasarkan qty produksi dan overhead yang saya input, sehingga saya mendapatkan angka kebutuhan bahan baku yang akurat termasuk buffer.

#### Acceptance Criteria

1. WHEN Role_PPIC menginput qty produksi dan overhead, THE Sistem_PPIC SHALL menghitung Total_Produksi secara otomatis sebelum proses pengecekan dimulai.
2. WHEN jenis overhead adalah Persentase, THE Sistem_PPIC SHALL menghitung Total_Produksi dengan rumus: `Total_Produksi = (Qty_Produksi × Netto_Produk) × (1 + overhead_persen / 100)`.
3. WHEN jenis overhead adalah Nominal, THE Sistem_PPIC SHALL menghitung Total_Produksi dengan rumus: `Total_Produksi = (Qty_Produksi × Netto_Produk) + overhead_nominal`.
4. WHEN overhead bernilai 0 atau tidak diisi, THE Sistem_PPIC SHALL menghitung Total_Produksi dengan rumus: `Total_Produksi = Qty_Produksi × Netto_Produk`.
5. THE Sistem_PPIC SHALL menampilkan rincian perhitungan Total_Produksi kepada PPIC sebelum melanjutkan ke pengecekan stok, mencakup: qty produksi, netto produk, nilai overhead, dan hasil Total_Produksi beserta satuannya.
6. THE Sistem_PPIC SHALL menyimpan nilai Total_Produksi, Qty_Produksi, jenis overhead, dan nilai overhead pada record sesi cek di `t_ppic_material_check`.

#### Business Rules

- Total_Produksi selalu >= Qty_Produksi × Netto_Produk (overhead tidak boleh bernilai negatif).
- Satuan Total_Produksi mengikuti satuan netto produk (gr atau ml).
- Nilai Total_Produksi disimpan dalam satuan terendah (gr atau ml).

---

### Requirement 4: Pengambilan dan Tampilan Formulasi

**User Story:** Sebagai Role_PPIC, saya ingin sistem mengambil formulasi produk secara otomatis berdasarkan nomor formulasi yang terhubung ke item PO, sehingga saya tidak perlu mencari formulasi secara manual.

#### Acceptance Criteria

1. WHEN Role_PPIC memulai pengecekan, THE Sistem_PPIC SHALL mengambil data formulasi dari `t_formula` berdasarkan `formula_id` yang tersimpan di `t_purchase_orders_items`.
2. THE Sistem_PPIC SHALL mengambil semua detail bahan baku dari `t_formula_detail` yang terhubung ke formulasi tersebut, mencakup: nama bahan baku (dari `ingredient_master_id`), persentase komposisi, dan `quantity_weighted`.
3. THE Sistem_PPIC SHALL menampilkan informasi formulasi kepada PPIC: nomor formulasi (`formula_no`), nama produk, netto formulasi, total persentase, dan daftar bahan baku beserta persentasenya.
4. IF total persentase formulasi tidak sama dengan 100%, THEN THE Sistem_PPIC SHALL menampilkan pesan peringatan "Total persentase formulasi adalah [total]%, bukan 100%. Hasil perhitungan mungkin tidak akurat. Hubungi tim R&D." namun tetap mengizinkan proses dilanjutkan.
5. THE Sistem_PPIC SHALL menampilkan jumlah bahan baku dalam formulasi (total baris `t_formula_detail`).

#### Business Rules

- Formulasi yang digunakan adalah formulasi yang terhubung langsung ke item PO melalui `formula_id`.
- Jika satu PO memiliki beberapa item produk dengan formulasi berbeda, setiap item dihitung secara terpisah.
- Hanya formulasi berstatus `release` yang dapat digunakan untuk pengecekan.

---

### Requirement 5: Perhitungan Kebutuhan Bahan Baku

**User Story:** Sebagai Role_PPIC, saya ingin sistem menghitung kebutuhan setiap bahan baku secara otomatis berdasarkan formulasi dan total produksi, sehingga saya mendapatkan daftar kebutuhan bahan baku yang akurat.

#### Acceptance Criteria

1. WHEN formulasi berhasil diambil, THE Sistem_PPIC SHALL menghitung kebutuhan setiap bahan baku dengan rumus: `Kebutuhan_Bahan_Baku = (percentage / 100) × Total_Produksi`.
2. THE Sistem_PPIC SHALL menghitung kebutuhan untuk semua bahan baku yang terdaftar dalam `t_formula_detail` tanpa terkecuali.
3. THE Sistem_PPIC SHALL menampilkan hasil perhitungan dalam tabel dengan kolom: nama bahan baku, persentase dalam formulasi, dan kebutuhan qty (dalam satuan terendah).
4. THE Sistem_PPIC SHALL menampilkan total kebutuhan semua bahan baku yang merupakan penjumlahan seluruh Kebutuhan_Bahan_Baku.
5. THE Sistem_PPIC SHALL menyimpan hasil perhitungan kebutuhan setiap bahan baku ke `t_ppic_material_check_detail` sebagai bagian dari sesi cek.

#### Business Rules

- Kebutuhan bahan baku dihitung dalam satuan terendah (gr atau ml).
- Jika formulasi memiliki N bahan baku, maka N baris kebutuhan akan dihitung dan ditampilkan.
- Jumlah total kebutuhan semua bahan baku = Total_Produksi (jika total persentase formulasi = 100%).

---

### Requirement 6: Pengecekan Ketersediaan Stok

**User Story:** Sebagai Role_PPIC, saya ingin sistem membandingkan kebutuhan bahan baku dengan stok gudang yang tersedia, sehingga saya dapat mengetahui bahan baku mana yang cukup dan mana yang kurang sebelum memulai produksi.

#### Acceptance Criteria

1. WHEN kebutuhan bahan baku selesai dihitung, THE Sistem_PPIC SHALL mengambil data stok dari `t_stock` untuk setiap bahan baku dengan kondisi: `status_qc = 'Release'` dan `expiry_date` belum terlewati (atau NULL).
2. THE Sistem_PPIC SHALL menghitung Stok_Tersedia per bahan baku sebagai jumlah total `qty_available` dari semua batch yang memenuhi kondisi pada kriteria 1.
3. THE Sistem_PPIC SHALL membandingkan Kebutuhan_Bahan_Baku dengan Stok_Tersedia untuk setiap bahan baku dan menetapkan Status_Ketersediaan: `CUKUP` jika Stok_Tersedia >= Kebutuhan_Bahan_Baku, atau `KURANG` jika Stok_Tersedia < Kebutuhan_Bahan_Baku.
4. WHEN Status_Ketersediaan adalah `KURANG`, THE Sistem_PPIC SHALL menghitung dan menampilkan Selisih_Kekurangan = Kebutuhan_Bahan_Baku - Stok_Tersedia.
5. THE Sistem_PPIC SHALL menampilkan hasil pengecekan dalam tabel dengan kolom: nama bahan baku, kebutuhan qty, stok tersedia, status (CUKUP/KURANG), dan selisih kekurangan (jika KURANG).
6. THE Sistem_PPIC SHALL menampilkan ringkasan: jumlah bahan baku CUKUP, jumlah bahan baku KURANG, dan apakah produksi dapat dimulai (semua bahan CUKUP).
7. THE Sistem_PPIC SHALL menampilkan indikator visual yang jelas: warna hijau untuk status CUKUP dan warna merah untuk status KURANG.
8. WHEN bahan baku tidak ditemukan sama sekali di `t_stock` (stok = 0), THE Sistem_PPIC SHALL menampilkan Status_Ketersediaan = `KURANG` dengan Stok_Tersedia = 0 dan Selisih_Kekurangan = Kebutuhan_Bahan_Baku.
9. THE Sistem_PPIC SHALL menyimpan hasil pengecekan (Status_Ketersediaan, Stok_Tersedia, Selisih_Kekurangan) ke `t_ppic_material_check_detail`.

#### Business Rules

- Stok yang diperhitungkan hanya yang berstatus `Release` dan belum kadaluwarsa.
- Stok yang sudah di-booking (qty_reserved) tidak dihitung sebagai stok tersedia karena sudah dikurangi dari qty_available.
- Pengecekan stok dilakukan secara real-time pada saat PPIC menjalankan proses cek.
- Stok dari berbagai batch untuk bahan baku yang sama dijumlahkan untuk mendapatkan total Stok_Tersedia.

---

### Requirement 7: Booking Bahan Baku

**User Story:** Sebagai Role_PPIC, saya ingin melakukan booking bahan baku yang statusnya CUKUP, sehingga bahan baku yang sudah direncanakan tidak dapat diambil oleh pihak lain sebelum proses produksi dimulai.

#### Acceptance Criteria

1. WHEN hasil pengecekan ditampilkan, THE Sistem_PPIC SHALL menampilkan tombol "Booking" hanya untuk bahan baku dengan Status_Ketersediaan = `CUKUP`.
2. WHEN Role_PPIC memilih bahan baku untuk di-booking, THE Sistem_PPIC SHALL menampilkan form booking dengan field: qty yang akan di-booking (pre-filled dengan Kebutuhan_Bahan_Baku), pilihan batch (dari batch yang tersedia), nomor referensi (pre-filled dengan nomor PO), dan keterangan.
3. THE Sistem_PPIC SHALL menampilkan daftar batch yang tersedia untuk setiap bahan baku, mencakup: kode batch, qty_available, tanggal kedaluwarsa, dan supplier.
4. WHEN Role_PPIC mengkonfirmasi booking, THE Sistem_PPIC SHALL memanggil `StockService::bookStock()` untuk setiap batch yang dipilih.
5. WHEN booking berhasil, THE Sistem_PPIC SHALL mengurangi `qty_available` dan menambah `qty_reserved` pada record `t_stock` yang bersangkutan.
6. WHEN booking berhasil, THE Sistem_PPIC SHALL membuat record baru di `t_stock_reserve` dengan status = `Pending`, `reference_no` = nomor PO, dan `keterangan` berisi informasi sesi cek.
7. WHEN booking berhasil, THE Sistem_PPIC SHALL memperbarui status bahan baku di tampilan hasil cek menjadi "SUDAH DIBOOKING".
8. IF qty yang akan di-booking melebihi `qty_available` batch yang dipilih, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Stok tidak mencukupi untuk dibooking. Tersedia: [qty_available] [satuan]."
9. IF batch yang dipilih sudah kadaluwarsa, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Stok tidak dapat dibooking karena sudah kadaluwarsa."
10. IF batch yang dipilih berstatus selain `Release`, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Stok tidak dapat dibooking karena status QC: [status_qc]."
11. THE Sistem_PPIC SHALL mengizinkan booking dari beberapa batch sekaligus untuk satu bahan baku jika satu batch tidak mencukupi kebutuhan.
12. WHEN booking dilakukan secara bersamaan oleh dua pengguna pada batch yang sama, THE Sistem_PPIC SHALL menggunakan mekanisme database locking (`lockForUpdate`) untuk mencegah race condition.
13. THE Sistem_PPIC SHALL menyimpan referensi `stock_reserve_id` pada `t_ppic_material_check_detail` untuk setiap booking yang berhasil.

#### Business Rules

- Booking hanya dapat dilakukan untuk bahan baku dengan Status_Ketersediaan = `CUKUP`.
- Booking menggunakan `StockService::bookStock()` yang sudah ada untuk menjaga konsistensi data.
- PPIC dapat memilih untuk tidak melakukan booking (hanya cek ketersediaan tanpa booking).
- Booking dapat dilakukan sebagian (partial booking): tidak semua bahan baku harus di-booking sekaligus.
- Qty yang di-booking tidak harus sama persis dengan Kebutuhan_Bahan_Baku; PPIC dapat menyesuaikan.

---

### Requirement 8: Pembatalan Booking dari Sesi Cek

**User Story:** Sebagai Role_PPIC, saya ingin dapat membatalkan booking yang sudah dilakukan dari sesi cek, sehingga stok dapat dikembalikan ke kondisi tersedia jika rencana produksi berubah.

#### Acceptance Criteria

1. WHEN Role_PPIC membuka riwayat sesi cek, THE Sistem_PPIC SHALL menampilkan daftar booking aktif (status `Pending`) yang terhubung ke sesi tersebut.
2. WHEN Role_PPIC memilih untuk membatalkan booking, THE Sistem_PPIC SHALL memanggil `StockService::cancelBooking()` untuk membatalkan reservasi.
3. WHEN pembatalan berhasil, THE Sistem_PPIC SHALL mengembalikan `qty_available` dan mengurangi `qty_reserved` pada record `t_stock` yang bersangkutan.
4. WHEN pembatalan berhasil, THE Sistem_PPIC SHALL mengupdate status `t_stock_reserve` menjadi `Cancelled`.
5. IF booking yang akan dibatalkan sudah berstatus `Consumed`, THEN THE Sistem_PPIC SHALL menampilkan pesan error "Booking tidak dapat dibatalkan karena stok sudah dikeluarkan (status: Consumed)."
6. WHERE Role_Admin, THE Sistem_PPIC SHALL mengizinkan pembatalan booking dari sesi cek manapun.

#### Business Rules

- Pembatalan booking hanya dapat dilakukan selama status `t_stock_reserve` masih `Pending`.
- Pembatalan menggunakan `StockService::cancelBooking()` yang sudah ada.
- Setelah pembatalan, stok kembali tersedia untuk di-booking oleh PPIC lain.

---

### Requirement 9: Penyimpanan Riwayat Sesi Cek

**User Story:** Sebagai Role_PPIC, saya ingin setiap sesi pengecekan kebutuhan bahan baku tersimpan sebagai riwayat, sehingga saya dapat melihat kembali hasil pengecekan sebelumnya dan melacak rencana produksi.

#### Acceptance Criteria

1. WHEN Role_PPIC menjalankan proses pengecekan, THE Sistem_PPIC SHALL menyimpan sesi cek ke `t_ppic_material_check` dengan data: `po_id`, `po_item_id`, `formula_id`, `qty_produksi`, `netto_produk`, `overhead_type`, `overhead_value`, `total_produksi`, `created_by`, dan `created_at`.
2. THE Sistem_PPIC SHALL menyimpan detail hasil pengecekan per bahan baku ke `t_ppic_material_check_detail` dengan data: `check_id`, `ingredient_master_id`, `percentage`, `qty_kebutuhan`, `qty_tersedia`, `status_ketersediaan`, `selisih_kekurangan`, dan `stock_reserve_id` (nullable).
3. THE Sistem_PPIC SHALL menampilkan halaman riwayat sesi cek yang dapat diakses oleh Role_PPIC dan Role_Admin.
4. THE Sistem_PPIC SHALL menampilkan daftar riwayat sesi cek dengan kolom: tanggal cek, nomor PO, nama produk, qty produksi, total produksi, jumlah bahan CUKUP, jumlah bahan KURANG, dan status booking.
5. WHEN Role_PPIC membuka detail riwayat sesi cek, THE Sistem_PPIC SHALL menampilkan semua informasi sesi termasuk detail per bahan baku dan status booking masing-masing.
6. THE Sistem_PPIC SHALL memungkinkan filter riwayat berdasarkan: rentang tanggal, nomor PO, nama produk, dan status (ada booking/tidak ada booking).

#### Business Rules

- Setiap kali PPIC menjalankan pengecekan (menekan tombol "Cek Kebutuhan"), satu record sesi baru dibuat.
- Riwayat sesi tidak dapat dihapus; hanya dapat diarsipkan oleh Admin.
- Sesi cek yang belum ada booking ditandai dengan status "Hanya Cek".
- Sesi cek yang memiliki booking aktif ditandai dengan status "Ada Booking Aktif".
- Sesi cek yang semua bookingnya sudah Consumed atau Cancelled ditandai dengan status "Selesai".

---

### Requirement 10: Validasi Integritas Data dan Konsistensi Stok

**User Story:** Sebagai sistem, saya ingin memastikan semua operasi booking menjaga konsistensi data stok, sehingga laporan inventori selalu akurat dan tidak ada stok yang ter-booking melebihi ketersediaan.

#### Acceptance Criteria

1. THE Sistem_PPIC SHALL memastikan `qty_available` tidak pernah bernilai negatif setelah operasi booking.
2. THE Sistem_PPIC SHALL memastikan `qty_reserved` tidak pernah melebihi `qty_total` setelah operasi booking.
3. THE Sistem_PPIC SHALL memastikan invariant: `qty_available = qty_total - qty_reserved` selalu terpenuhi setelah setiap operasi booking dan pembatalan.
4. WHEN operasi booking dilakukan secara bersamaan (concurrent) pada batch yang sama, THE Sistem_PPIC SHALL menggunakan `lockForUpdate` pada record `t_stock` untuk mencegah race condition.
5. IF terjadi kegagalan saat menyimpan record `t_stock_reserve` setelah mengubah qty di `t_stock`, THEN THE Sistem_PPIC SHALL melakukan rollback seluruh transaksi untuk menjaga konsistensi data.
6. THE Sistem_PPIC SHALL memastikan setiap operasi booking dan pembatalan dijalankan dalam satu database transaction.

#### Correctness Properties (untuk Property-Based Testing)

**Invariant Stok setelah Booking:**
- UNTUK SEMUA operasi booking dengan qty q pada batch dengan qty_available a dan qty_reserved r:
  - Setelah booking: `qty_available_baru = a - q` dan `qty_reserved_baru = r + q`
  - Invariant: `qty_available_baru + qty_reserved_baru = qty_total` (tidak berubah)
  - Invariant: `qty_available_baru >= 0`

**Round-Trip Booking dan Pembatalan:**
- UNTUK SEMUA booking yang valid: `state_stok_setelah_cancel(book(state_awal, qty)) = state_awal`
- Artinya: booking lalu dibatalkan mengembalikan stok ke kondisi semula persis.

**Perhitungan Total Produksi (Metamorphic):**
- UNTUK SEMUA qty_produksi > 0 dan netto > 0:
  - `Total_Produksi(qty, netto, overhead=0) = qty × netto`
  - `Total_Produksi(qty, netto, overhead_persen=p) >= qty × netto` (overhead tidak mengurangi)
  - `Total_Produksi(qty, netto, overhead_persen=p) = Total_Produksi(qty, netto, overhead_nominal = qty × netto × p/100)`

**Perhitungan Kebutuhan Bahan Baku (Invariant):**
- UNTUK SEMUA formulasi dengan total_percentage = 100%:
  - `SUM(Kebutuhan_Bahan_Baku_i) = Total_Produksi`
- UNTUK SEMUA bahan baku i dalam formulasi:
  - `Kebutuhan_Bahan_Baku_i = (percentage_i / 100) × Total_Produksi`
  - `Kebutuhan_Bahan_Baku_i >= 0`

**Status Ketersediaan (Metamorphic):**
- UNTUK SEMUA bahan baku: `Status = CUKUP ⟺ Stok_Tersedia >= Kebutuhan`
- UNTUK SEMUA bahan baku: `Status = KURANG ⟺ Stok_Tersedia < Kebutuhan`
- UNTUK SEMUA bahan baku dengan status KURANG: `Selisih_Kekurangan = Kebutuhan - Stok_Tersedia > 0`

**Idempotence Pengecekan:**
- Menjalankan pengecekan dua kali berturut-turut tanpa ada perubahan stok menghasilkan Status_Ketersediaan yang sama untuk setiap bahan baku.

**Concurrent Booking (Invariant):**
- UNTUK SEMUA skenario concurrent booking: `qty_available` tidak pernah bernilai negatif setelah semua transaksi selesai.

---

### Requirement 11: Akses dan Otorisasi

**User Story:** Sebagai Role_Admin, saya ingin memastikan hanya Role_PPIC yang dapat melakukan pengecekan dan booking bahan baku, sehingga proses perencanaan produksi terkontrol dan dapat diaudit.

#### Acceptance Criteria

1. THE Sistem_PPIC SHALL membatasi akses halaman Cek Kebutuhan Bahan Baku hanya untuk Role_PPIC dan Role_Admin.
2. THE Sistem_PPIC SHALL membatasi operasi booking stok hanya untuk Role_PPIC.
3. WHERE Role_Admin, THE Sistem_PPIC SHALL mengizinkan akses ke semua halaman fitur ini termasuk riwayat sesi cek semua pengguna PPIC.
4. WHERE Role_PPIC, THE Sistem_PPIC SHALL membatasi tampilan riwayat sesi cek hanya untuk sesi yang dibuat oleh pengguna tersebut, kecuali jika diberi izin khusus oleh Admin.
5. WHEN pengguna tanpa Role_PPIC atau Role_Admin mencoba mengakses halaman Cek Kebutuhan Bahan Baku, THE Sistem_PPIC SHALL menampilkan halaman error 403 (Forbidden).
6. THE Sistem_PPIC SHALL mencatat `created_by` (user ID) pada setiap sesi cek dan setiap record booking.

#### Business Rules

- Role_PPIC dapat melihat riwayat sesi cek miliknya sendiri.
- Role_Admin dapat melihat semua riwayat sesi cek dari semua pengguna.
- Pembatalan booking dapat dilakukan oleh PPIC yang membuat booking atau oleh Admin.

---

## Database Schema

### Tabel Baru: `t_ppic_material_check`

Tabel ini menyimpan header setiap sesi pengecekan kebutuhan bahan baku yang dilakukan oleh PPIC.

```sql
CREATE TABLE t_ppic_material_check (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    po_id               BIGINT UNSIGNED NOT NULL,           -- FK ke t_purchase_orders
    po_item_id          BIGINT UNSIGNED NOT NULL,           -- FK ke t_purchase_orders_items
    formula_id          BIGINT UNSIGNED NOT NULL,           -- FK ke t_formula
    qty_produksi        DECIMAL(15,3) NOT NULL,             -- Qty produksi yang diinput PPIC
    netto_produk        DECIMAL(15,3) NOT NULL,             -- Netto produk per unit (dari PO item)
    overhead_type       ENUM('Persentase','Nominal','None') DEFAULT 'None',
    overhead_value      DECIMAL(10,3) DEFAULT 0,            -- Nilai overhead (% atau nominal)
    total_produksi      DECIMAL(15,3) NOT NULL,             -- Hasil perhitungan total produksi
    uom_id              BIGINT UNSIGNED NULL,               -- FK ke m_uom (satuan total_produksi)
    notes               TEXT NULL,                          -- Catatan tambahan dari PPIC
    created_by          BIGINT UNSIGNED NOT NULL,           -- FK ke users
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_pmc_po FOREIGN KEY (po_id) REFERENCES t_purchase_orders(id),
    CONSTRAINT fk_pmc_po_item FOREIGN KEY (po_item_id) REFERENCES t_purchase_orders_items(id),
    CONSTRAINT fk_pmc_formula FOREIGN KEY (formula_id) REFERENCES t_formula(id),
    CONSTRAINT fk_pmc_created_by FOREIGN KEY (created_by) REFERENCES users(id)
);
```

### Tabel Baru: `t_ppic_material_check_detail`

Tabel ini menyimpan detail hasil pengecekan per bahan baku dalam satu sesi cek.

```sql
CREATE TABLE t_ppic_material_check_detail (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    check_id                BIGINT UNSIGNED NOT NULL,       -- FK ke t_ppic_material_check
    ingredient_master_id    BIGINT UNSIGNED NOT NULL,       -- FK ke m_ingredient_master (bahan baku)
    formula_detail_id       BIGINT UNSIGNED NOT NULL,       -- FK ke t_formula_detail
    percentage              DECIMAL(8,3) NOT NULL,          -- Persentase dalam formulasi
    qty_kebutuhan           DECIMAL(15,3) NOT NULL,         -- Kebutuhan qty bahan baku
    qty_tersedia            DECIMAL(15,3) NOT NULL DEFAULT 0, -- Stok tersedia saat pengecekan
    status_ketersediaan     ENUM('CUKUP','KURANG') NOT NULL,
    selisih_kekurangan      DECIMAL(15,3) DEFAULT 0,        -- 0 jika CUKUP, > 0 jika KURANG
    stock_reserve_id        BIGINT UNSIGNED NULL,           -- FK ke t_stock_reserve (jika dibooking)
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_pmcd_check FOREIGN KEY (check_id) REFERENCES t_ppic_material_check(id),
    CONSTRAINT fk_pmcd_ingredient FOREIGN KEY (ingredient_master_id) REFERENCES m_ingredient_master(id),
    CONSTRAINT fk_pmcd_formula_detail FOREIGN KEY (formula_detail_id) REFERENCES t_formula_detail(id),
    CONSTRAINT fk_pmcd_reserve FOREIGN KEY (stock_reserve_id) REFERENCES t_stock_reserve(id)
);
```

### Tabel yang Digunakan (Sudah Ada)

| Tabel | Kolom Relevan | Keterangan |
|---|---|---|
| `t_purchase_orders` | `id`, `po_number`, `po_category`, `customer_id`, `po_date` | Header PO, filter `po_category` = Finish Good |
| `t_purchase_orders_items` | `id`, `purchase_orders_id`, `product_id`, `qty`, `netto`, `formula_id`, `uom_id` | Item PO, sumber `netto` dan `formula_id` |
| `t_formula` | `id`, `formula_no`, `product_name`, `netto`, `unit`, `total_percentage`, `status` | Header formulasi, filter `status = 'release'` |
| `t_formula_detail` | `id`, `formula_id`, `ingredient_master_id`, `percentage`, `quantity_weighted` | Detail komposisi bahan baku |
| `t_stock` | `id`, `item_id`, `qty_available`, `qty_reserved`, `qty_total`, `status_qc`, `expiry_date` | Stok gudang, filter `status_qc = 'Release'` |
| `t_stock_reserve` | `id`, `stock_id`, `qty_number`, `requester_id`, `status`, `reference_no`, `keterangan` | Booking stok oleh PPIC |

---

## Ringkasan Akses per Role

| Fitur | Role_PPIC | Role_Admin |
|---|---|---|
| Lihat daftar PO Finish Good | ✓ | ✓ |
| Input qty produksi & overhead | ✓ | ✗ |
| Lihat hasil pengecekan kebutuhan | ✓ | ✓ |
| Booking bahan baku | ✓ | ✗ |
| Batalkan booking milik sendiri | ✓ | ✓ |
| Batalkan booking milik PPIC lain | ✗ | ✓ |
| Lihat riwayat sesi cek milik sendiri | ✓ | ✓ |
| Lihat semua riwayat sesi cek | ✗ | ✓ |
