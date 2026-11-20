# Project Instructions — ERP

## Aturan 1 — Semua alert dan konfirmasi memakai SweetAlert2

SweetAlert2 **sudah dimuat secara global** oleh layout admin:

- `resources/views/layouts/admin/app.blade.php` memuat `@include('components.confrm_session_swal')`
- `resources/views/components/confrm_session_swal.blade.php` sudah berisi `<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>` beserta handler session `success`, `error`, `warning`, `info`, validasi, dan helper `confirmDelete()`

Karena itu:

1. **Jangan pernah menambahkan CDN atau import SweetAlert lagi** di blade/view manapun. Tidak perlu `<script src="...sweetalert2...">`, tidak perlu `import Swal`, tidak perlu duplikasi include komponen.
2. **Dilarang memakai `confirm()`, `alert()`, dan `prompt()` bawaan browser** di view maupun JavaScript. Semua konfirmasi/user feedback wajib memanggil `Swal.fire({ ... })`.
3. Untuk konfirmasi aksi selain hapus (ACC, revisi, approve, dll.), gunakan `showCancelButton: true`, `confirmButtonText`, `cancelButtonText`, dan `icon: 'warning'` untuk aksi destruktif. Jalankan aksi hanya di `result.isConfirmed`.

4. **Khusus alert hapus: ikuti contoh yang sudah dipakai di halaman lain — jangan membuat teks, judul, atau warna sendiri.** Acuan: helper `confirmDelete(formElement)` di `resources/views/components/confrm_session_swal.blade.php` dan pola `deleteData(id)` di halaman master data (misalnya `pages/admin/purchasing/ingredients/index.blade.php`). Pakai helper global bila tersedia; kalau tidak, salin pola ini persis:

   ```js
   Swal.fire({
       title: 'Apakah Anda yakin?',
       text: 'Data yang dihapus tidak dapat dikembalikan!',
       icon: 'warning',
       showCancelButton: true,
       confirmButtonColor: '#d33',
       cancelButtonColor: '#3085d6',
       confirmButtonText: 'Ya, hapus!',
       cancelButtonText: 'Batal'
   }).then(function (result) {
       if (result.isConfirmed) {
           form.submit();
       }
   });
   ```

   Jangan mengganti judul jadi "Hapus HPP?" atau menulis kalimat unik lain untuk hapus — biarkan seragam di seluruh aplikasi.

5. Untuk response AJAX, pakai `Swal.fire({ icon: 'success', ... })` atau `Swal.fire({ toast: true, position: 'top-end', ... })` untuk notifikasi ringan, dan `Swal.fire('Gagal!', '...', 'error')` untuk error. Contoh implementasi ada di `resources/views/pages/admin/costing/quotations/show.blade.php`.
6. Session flash `with('success')`, `with('error')`, `with('warning')`, `with('info')` sudah ditampilkan otomatis oleh komponen global — **jangan membuat alert success/error manual** di blade untuk session tersebut.
7. Saat mengubah atau membuat view, ganti `confirm()` yang ditemukan di file yang disentuh ke `Swal.fire()`. Jika ragu, cek dulu apakah komponen global sudah menangani kasus tersebut.

Referensi: `resources/views/components/confrm_session_swal.blade.php`.

## Aturan 2 — AJAX + loading button untuk semua aksi data

Setiap aksi yang **memproses data** — klik tombol, submit form, `fetch`, hapus, approve, share, simpan/update, import, ubah status, dll. — **wajib memakai AJAX** dan **tombolnya wajib menampilkan kondisi loading**. Halaman tidak boleh reload; konteks user harus tetap terjaga dan user harus tahu request sedang berjalan.

Ketentuan:

1. Jangan pakai submit form biasa, `window.location.reload()`, atau redirect penuh untuk aksi data. Pengecualian hanya untuk **navigasi yang memang disengaja**: `Kembali`, buka halaman detail, **PDF/download** (`/{id}/pdf` dengan `target="_blank"`), dan logout.
2. Tombol pemicu request: simpan HTML awalnya, set `disabled = true`, ganti isi dengan spinner `<i class="fa fa-spinner fa-spin"></i> Memproses...`, lalu kembalikan di `.finally()` — baik sukses maupun gagal. Contoh nyata: `btn-share-quotation` di `resources/views/pages/admin/costing/quotations/show.blade.php`.
3. Kirim CSRF dan header AJAX: `X-CSRF-TOKEN` diambil dari `<meta name="csrf-token">` untuk `fetch` (atau `_token` untuk jQuery Ajax), plus `Accept: application/json` dan `X-Requested-With: XMLHttpRequest` supaya controller bisa membedakan request AJAX.
4. Controller harus bisa membalas JSON untuk request AJAX (`response()->json([...])`), dengan redirect biasa tetap dipertahankan sebagai fallback. Contoh: `QuotationController::share()`.
5. Feedback hasil pakai SweetAlert sesuai Aturan 1. Setelah sukses, **update DOM yang berubah saja** (baris tabel, badge status, kotak link) — jangan reload seluruh halaman. Untuk data tabel, panggil `table.ajax.reload(null, false)` supaya posisi halaman tidak reset.
6. Menampilkan data dalam jumlah banyak **wajib DataTables server-side** (`Yajra\DataTables\Facades\DataTables`) dengan pagination/search, bukan `foreach` semua row langsung di blade.
7. Untuk proses berat (import, generate, upload), tampilkan loading juga, misalnya `Swal.fire({ allowOutsideClick: false, didOpen: () => Swal.showLoading() })`, lalu tutup dan kembalikan tombol ke normal setelah selesai.

Pola loading yang dipakai:

```js
(function () {
    var btn = document.getElementById('btn-save');
    if (! btn) return;

    var original = btn.innerHTML;

    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Memproses...';

        fetch(btn.dataset.url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: new FormData(document.getElementById('form-save'))
        })
        .then(function (response) {
            if (! response.ok) throw new Error('HTTP ' + response.status);
            return response.json();
        })
        .then(function (data) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', showConfirmButton: false, timer: 1500 });
            if (window.dataTable) window.dataTable.ajax.reload(null, false);
        })
        .catch(function () {
            Swal.fire('Gagal!', 'Terjadi kesalahan. Coba lagi.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
            btn.innerHTML = original;
        });
    });
})();
```

## Aturan 3 — Tombol aksi tidak boleh di dalam `panel-heading`

Header panel hanya untuk judul dan badge status. **Semua tombol aksi wajib diletakkan di dalam `panel-body`**, bukan di `panel-heading` (tidak boleh `pull-right` di header, tidak boleh sejajar dengan judul panel).

Ketentuan:

1. `panel-heading` cukup berisi judul, misalnya `<h3 class="panel-title">Quotation ...</h3>` plus badge status bila perlu.
2. Tombol (Kembali, Buat/Edit, Hapus, ACC, Bagikan Link, Preview PDF, dll.) ditaruh di awal `panel-body`.
3. Supaya rapi dan konsisten, letakkan tombol **sejajar dengan informasi utama di baris pertama panel-body**, di pojok kanan:

   ```blade
   <div class="panel-body">
       <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:15px;">
           <p style="margin:0;"><strong>Customer:</strong> {{ $quotation->customer?->full_name ?? '-' }}</p>

           <div class="hpp-actions">
               {{-- tombol-tombol aksi di sini --}}
           </div>
       </div>

       {{-- konten/table berikutnya --}}
   </div>
   ```

4. Referensi implementasi yang sudah sesuai: `resources/views/pages/admin/costing/quotations/index.blade.php` (tombol "Buat Quotation" di dalam `panel-body`) dan `resources/views/pages/admin/costing/quotations/show.blade.php` (tombol sejajar dengan info Customer di kanan).
5. Saat mengubah atau membuat view baru, cek dulu `panel-heading`-nya. Kalau masih ada tombol di sana, pindahkan ke `panel-body` sesuai pola di atas.

## Aturan 4 — Permission sendiri untuk fitur/menu baru

Kalau yang dibuat adalah **fitur baru, menu baru, atau fitur/proses yang berdiri sendiri**, buatkan **permission-nya sendiri**. Jangan meminjam permission fitur lain hanya karena mirip.

Ketentuan:

1. Buat nama permission yang jelas dan konsisten, misalnya: `view <fitur>`, `create <fitur>`, `edit <fitur>`, `delete <fitur>`, `approve <fitur>`, plus `import <fitur>` / `export <fitur>` bila proses itu memang terpisah.
2. Pasang permission tersebut di kode:
   - middleware route: `->middleware('permission:view <fitur>|create <fitur>|...')`
   - blade: `@can('edit <fitur>') ... @endcan`
   - controller: `abort_unless(auth()->user()->can('...'), 403)`
3. **DILARANG**: membuat seeder, membuat data dummy, atau mengecek/query database untuk keperluan ini. Yang dibuat cukup **nama permission + pemasangannya di kode** + pendaftaran di dokumentasi.
4. Daftarkan di **`permission.md`**:
   - **APPEND di paling akhir**, jangan hapus atau ubah entri yang sudah ada.
   - **Lanjutkan nomor urut terakhir** (saat aturan ini dibuat: nomor terakhir `151`, jadi mulai dari `152`).
   - Beri penanda `new` pada heading dengan format:

     ```md
     ## NAMA FITUR (new 20 nov 2026)
     152. `view nama fitur` — penjelasan singkat
     153. `create nama fitur` — penjelasan singkat
     ```

   - Contoh yang sudah ada dan boleh dilihat: `## QUOTATION (new 10 sep 2026)` di `permission.md` (nomor `148`–`151`). Pola inilah yang diikuti: heading dengan tanggal `new`, nomor berurutan, satu baris per permission.

5. Jangan mengubah nomor entri lama hanya karena ada penambahan — cukup lanjut di bawahnya supaya riwayat tetap terbaca.

## Aturan 5 — Hindari query N+1, pakai eager loading dan join

Dilarang menulis query di dalam loop. Setiap kali mengambil banyak row lalu mengakses relasi di view/loop, **wajib eager load** relasinya; gunakan **join** bila filter/order bergantung pada kolom relasi.

Ketentuan:

1. Akses relasi seperti `$row->customer->nama`, `$item->hpp->formula->product_name`, `$quotation->items` di dalam `foreach` **harus** didahului eager loading:

   ```php
   Quotation::with(['customer', 'company', 'items.hpp.formula', 'items.hpp.quotationRows'])->get();

   // untuk satu model yang sudah ada:
   $quotation->load(['customer', 'items.hpp.formula']);
   ```

   Contoh yang sudah benar: `QuotationController::loadForPdf()` dan `publicPage()`.

2. Untuk DataTables server-side, siapkan query dengan `with()` untuk relasi yang tampil di kolom, tambahkan `join()` bila ada filter/search/order pada kolom relasi. Gunakan `select` eksplisit (alias kolom) agar tidak tabrakan `id`/`name` antar tabel.
3. Dilarang pola ini:

   ```php
   foreach ($rows as $row) {
       $customer = Customer::find($row->customer_id); // N+1!
   }
   ```

   Atau memanggil `$row->relasi` di blade tanpa relasi tersebut di-`with()`/`load()`.

4. Untuk menghitung relasi, pakai `withCount()` / `withExists()`, bukan `count()` per row di loop.
5. Saat development, cek jumlah query (Debugbar / `DB::enableQueryLog()`). Kalau jumlah query bertambah seiring jumlah row, itu N+1 dan harus diperbaiki sebelum selesai.

Aturan lain akan ditambahkan kemudian.
