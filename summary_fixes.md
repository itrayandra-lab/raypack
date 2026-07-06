# PPIC - Revisi Formulasi & Perbaikan Menu

## Done (this session)
- DataTables server-side untuk index Revisi Formulasi (Yajra)
- Filter status card-style (Semua, Menunggu R&D, Diproses, Selesai, Ditolak) dengan count
- Pencarian global custom (PO, formula, alasan, pengaju, bahan) — semua kolom `searchable: false`
- Tombol "Buat Revisi Baru" pindah ke atas filter + submit via AJAX
- Aksi Proses/Tolak/Selesai via Swal + AJAX (ganti modal Bootstrap & confirm native)
- `@csrf` bocor di action DataTable → diperbaiki pake `csrf_field()`
- `500 error` di Proses → tambah `Request $request` parameter di method `process()`
- Halaman detail baru: `GET /portal/ppic/formula-revision/{revision}` dengan info lengkap + aksi Swal
- Revisi Formulasi di material check show: dari accordion jadi cards (border warna, status, alasan, perubahan, catatan R&D, link detail)
- Session flash alerts (success/warning/info/error) diganti SweetAlert di kedua halaman
- Notifikasi create/process/complete/reject dikirim ke RND, PUR, PRD (bukan per-user)
- Permission documented di `permission.md` item 42–47, renumber 48–60
- "Selesai" ganti dari Select2 dropdown ke input teks nomor formula
- Formulation verification (`VERIFIED_FORM`) auto-complete formula revision & update `formula_id` di `PpicMaterialCheck`
- Tombol "Sesuaikan dengan Formula" + controller method `syncFormula()` — update detail sesuai komposisi formula terbaru (skip yg sudah booking/PR)
- Header material check show: tampilkan nomor formula (dari DB yg sudah diupdate)
- **Menu Revisi Formulasi pindah ke dalam dropdown PPIC (paling atas)** ✅
