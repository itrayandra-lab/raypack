# DAFTAR PERMISSION — ERP

## MONITORING R&D
1. `monitoring formulas` — Akses ke menu Monitoring R&D (index & show)
2. `view breakdown inciname percentages` — Visibilitas angka (Fungsi, Konversi, info kalkulasi) di tabel Breakdown INCINAME

## PURCHASE REQUISITION
3. `view purchase requests` — akses halaman utama
4. `view all purchase requests` — lihat semua PR (bukan hanya milik sendiri)
5. `create purchase requests` — membuat PR baru
6. `edit purchase requests` — mengedit PR
7. `edit purchase requests any status` — edit PR di status tertentu
8. `delete purchase requests` — menghapus PR
9. `approve purchase requests` — approve/review item PR
10. `reject purchase requests` — menolak PR (hanya di view show)

## PROCUREMENT
11. `view procurement orders` — akses halaman utama, detail, search PR items
12. `create procurement orders` — membuat PO baru
13. `edit procurement orders` — edit PO, ubah status PO (Draft → Sent → Open → Closed)
14. `delete procurement orders` — hapus PO (khusus status Draft)

## RAW MATERIAL WAREHOUSE
15. `wh-ing.purchase.view` — lihat halaman pembelian (list PO & detail item)
16. `wh-ing.purchase.receive` — menerima barang (tombol Terima Barang)
17. `wh-ing.stock.view` — lihat daftar & detail stok
18. `wh-ing.stock.create` — tambah stok manual (penerimaan manual)
19. `wh-ing.stock.edit` — edit data stok
20. `wh-ing.stock.delete` — hapus stok
21. `wh-ing.stock.release` — lihat & proses pengeluaran barang (termasuk buat pengeluaran, proses keluar)
22. `wh-ing.booking.cancel` — batalkan booking PPIC
23. `wh-ing.return.view` — lihat daftar & detail retur
24. `wh-ing.return.create` — buat retur barang
25. `wh-ing.return.delete` — hapus retur barang

## PACKAGING WAREHOUSE
26. `wh-bk.purchase.view` — lihat daftar & detail pembelian
27. `wh-bk.purchase.receive` — menerima barang (tombol Terima)
28. `wh-bk.stock.view` — lihat daftar & detail stok
29. `wh-bk.stock.create` — tambah stok manual
30. `wh-bk.stock.edit` — edit data stok
31. `wh-bk.stock.delete` — hapus stok
32. `wh-bk.stock.release` — lihat & proses pengeluaran barang
33. `wh-bk.return.view`
34. `wh-bk.return.create`
35. `wh-bk.return.delete`

## QUALITY CONTROL
36. `qc.view` — lihat antrian & riwayat QC
37. `qc.process` — proses QC (sampling, update status, upload COA)

## PPIC — MATERIAL CHECK
38. `ppic.material-check.view` — lihat daftar PO, detail sesi cek, riwayat cek
39. `ppic.material-check.create` — buat sesi cek kebutuhan baru
40. `ppic.material-check.manage` — update ingredient, refresh stok, buat PR, booking stok
41. `ppic.material-check.cancel-booking` — batalkan alokasi/booking stok

## PPIC — FORMULA REVISION
42. `ppic.formula-revision.view` — lihat daftar & detail pengajuan revisi formulasi (termasuk tombol Detail)
43. `ppic.formula-revision.create` — ajukan revisi formulasi baru (tombol Buat Revisi Baru)
44. `ppic.formula-revision.process` — Proses revisi (tombol Proses, R&D mulai kerjakan)
45. `ppic.formula-revision.complete` — Selesaikan revisi (tombol Selesai, R&D tautkan formula baru)
46. `ppic.formula-revision.reject` — Tolak pengajuan revisi (tombol Tolak)
47. `view all formula revisions` — lihat semua pengajuan (bukan hanya milik sendiri)

## PPIC — PRODUCTION
48. `ppic.produksi.view` — lihat daftar produksi, detail produksi, cetak rencana & batch
49. `ppic.produksi.create` — buat rencana produksi baru
50. `ppic.produksi.update` — edit item produksi, update rencana, ubah status

|------------------------Belum dimasukan-----------------------------------------------------|
## GUIDENCE — PRODUCT
51. `guidance.view` — lihat daftar guidance, detail guidance, cetak
52. `guidance.create` — buat rencana guidance baru
53. `guidance.update` — edit item guidance
54. `guidance.delete` — delete item guidance

## CASH FLOW
55. `view cash flows` — akses halaman index & detail cash flow
56. `create cash flows` — membuat entry cash flow baru
57. `edit cash flows` — mengedit entry cash flow
58. `cancel cash flows` — membatalkan entry (ubah status → cancelled)
59. `verify cash flows` — memverifikasi entry (ubah status → verified)

## Referensi PO Produk
60. `view po product` - melihat referensi produk

## REPORT
61. `view report sample request` — Akses menu Report Sample Request
62. `view report formulasi` — Akses menu Report Formulasi
63. `view report feedback sample` — Akses menu Report Feedback Sample
64. `view report purchase order` — Akses menu Report Purchase Order

## PPIC CHECK BAHAN BAKU UPDATE STATUS
65. `ppic.material-check.update-status-po` — ppic update status po

## PURCHASE REQUEST — WAREHOUSE CHECK
66. `warehouse check purchase requests` — Cek ketersediaan barang di gudang (PPIC/WH), ubah status Pending → Available/Unavailable

## PURCHASE REQUEST — VISIBILITY
67. `view all purchase requests` — (existing) Lihat semua PR tanpa batas
68. *(tanpa permission ini, user hanya lihat PR sendiri)*
69. — Khusus divisi warehouse: tanpa `view all purchase requests`, dengan `warehouse check purchase requests` → lihat PR sendiri + forwardan dari requester lain (yg masih Pending) 

## PURCHASE ORDER PRICE INVOICE
70. `view purchase order price invoic` - UNTUK MELIHAT HARGA DI DETAIL INVOICE

## PPIC — PRODUKSI MODUL (per menu)
71. `ppic.penimbangan.view` — akses menu & halaman Penimbangan
72. `ppic.mixing.view` — akses menu & halaman Mixing
73. `ppic.filling.view` — akses menu & halaman Filling
74. `ppic.sekunder.view` — akses menu & halaman Sekunder
75. `ppic.sekunder.receiving` — akses menu & halaman Penerimaan Sekunder
76. `ppic.scan.view` — akses menu & halaman Scan QR

## QR CODE GLOBAL
77. `scan-qr-global.view` — halaman Scan QR (AI ERP)

## R&D — STABILITY TEST
78. `view stability` — akses halaman index, detail (show) stability test
79. `create stability` — membuat stability test baru (halaman create & store)
80. `edit stability` — mengedit stability test (halaman edit & update)
81. `delete stability` — menghapus stability test (tombol hapus)


## EXPORT
82. `export marketing sample requests` — export data marketing sample requests
83. `export sample feedback` — export data sample feedback
84. `export purchase orders in` — export data purchase orders in
85. `export invoices` — export data invoices

## R&D — HALAL
86. `view halal` — akses halaman index dan detail (show) data halal
87. `view halal produk` — akses data halal produk
88. `view halal bahan baku` — akses data halal bahan baku
89. `view formula bahan produk` — akses data formula bahan produk
90. `update halal produk` — mengubah data halal produk
91. `update halal bahan baku` — mengubah data halal bahan baku

## REPORT GUDANG BB
92. `view report wh-ing` — Akses menu & lihat Report Gudang BB (Rekap, Mutasi, Pergerakan, Opname, grafik) + cetak PDF
93. `export report wh-ing` — Export/download data Report Gudang BB (Export Excel)

## REPORT REGISTRASI
94. `view report registrasi` — Akses menu Report Registrasi (pengajuan BPOM): list & grafik, export Excel (index & export)
95. `export report registrasi` — Export/download data Report Registrasi (Export Excel)

## REPORT PURCHASING
96. `view report purchasing` — Akses menu Report Purchasing (analisis procurement): list header & list item, grafik (tren nominal, top barang, top supplier, top BB), filter supplier/item nama (index & export)
97. `export report purchasing` — Export/download data Report Purchasing (Export Excel: Daftar PO, Top Barang, Top Supplier, Top Bahan Baku)

## SURAT JALAN (Universal)
98. `view surat jalan` — akses halaman daftar & detail (show), pencarian PO/produk, generate nomor, daftar alamat customer, data batch & produksi
99. `create surat jalan` — membuat surat jalan baru (create & store) + tambah stok FG dari form
100. `edit surat jalan` — edit/update surat jalan, tanda tangan internal Gudang/QC, ubah status manual (Tunda/Batalkan/Aktifkan Lagi)
101. `delete surat jalan` — menghapus surat jalan (tombol Hapus di daftar)
102. `print surat jalan` — cetak/print PDF surat jalan

## PPIC — SEKUNDER LABEL
103. `ppic.sekunder-label.view` — akses halaman daftar (/portal/ppic/sekunder-label) & detail batch (/{item}): lihat tabel label dus + tombol Detail
104. `ppic.sekunder-label.create` — tombol "Tambah Sekunder Label", halaman create (Tampilkan batch, Generate, Simpan Label/save)
105. `ppic.sekunder-label.edit` — tombol "Edit / Tambah Qty" (daftar & detail) + halaman edit (Generate tambah qty, Simpan Perubahan/update)
106. `ppic.sekunder-label.delete` — tombol "Hapus" batch di daftar (hapus semua label 1 batch)
107. `ppic.sekunder-label.print` — tombol "Print Label" (daftar & detail batch) + cetak PDF label
108. `ppic.sekunder-label.send` — tombol "Kirim ke Gudang Produk Jadi" + proses kirim (draft → dikirim)
109. `ppic.sekunder-label.box-detail` — akses halaman detail dus hasil scan QR (/portal/ppic/sekunder-label/dus/{uuid}) — pasang juga untuk role QC & Gudang PJ

Catatan tombol di halaman detail dus (`ppic.sekunder-label.box-detail`):
- Aksi QC (QC Release / Dikarantina / Ditolak) — memakai permission lama: `qc.process` (no. 37) atau `ppic.produksi.update` (no. 50)
- Aksi Gudang "Diterima" — memakai permission `gudang-pj.receiving.receive` (no. 111)
- Aksi Gudang "Keluarkan Stok" — memakai permission `gudang-pj.release` (no. 116)

## GUDANG PRODUK JADI

### Penerimaan
110. `gudang-pj.receiving.view` — menu & halaman Penerimaan Gudang Produk Jadi (sidebar "Gudang Produk Jadi → Penerimaan") + halaman detail penerimaan + tombol "Detail" (ikon mata) di tabel penerimaan
111. `gudang-pj.receiving.receive` — tombol "Terima" per dus & "Terima Dus Terpilih" di halaman detail penerimaan + tombol "Diterima" di halaman detail dus hasil scan QR (/portal/ppic/sekunder-label/dus/{uuid}) + proses terima (terima-box, terima-batch, scan gudang terima)

### Stok
112. `gudang-pj.stock.view` — menu & halaman Stok Gudang Produk Jadi (sidebar "Gudang Produk Jadi → Stok") + halaman detail stok + tombol "Detail" (ikon mata) di tabel stok
113. `gudang-pj.stock.create` — tombol "Tambah Produk Jadi" di tabel stok + halaman create & simpan (store) + pencarian produk & preview batch
114. `gudang-pj.stock.edit` — tombol "Edit" (ikon pensil) di tabel stok & halaman detail + halaman edit & simpan perubahan (update)
115. `gudang-pj.stock.delete` — tombol "Hapus" di halaman detail stok + proses hapus (destroy)

### Pengeluaran
116. `gudang-pj.release` — menu & halaman Pengeluaran Gudang Produk Jadi (sidebar "Gudang Produk Jadi → Pengeluaran") + tombol "Pengeluaran" (ikon keluar) di tabel stok & halaman detail + tombol "Keluarkan Stok" di halaman detail dus hasil scan QR + proses keluar (prosesKeluar, keluar-dus, keluar-tanpa-dus, scan gudang keluarkan)
117. `gudang-pj.release.edit` — aksi "Edit" pada tabel riwayat pengeluaran + halaman edit & simpan perubahan (update)
118. `gudang-pj.release.delete` — aksi "Hapus" pada tabel riwayat pengeluaran + proses hapus (destroy, stok dikembalikan)

## REGISTRASI HKI
119. `view hki` — akses menu Registrasi HKI (sidebar Registrasi → HKI), halaman daftar (index) & detail pengajuan (show)
120. `create hki` — tombol "Tambah Pengajuan" di daftar + halaman create & simpan (store) + pencarian customer (`search-customers`) & brand (`brands-by-customer`)
121. `edit hki` — tombol "Edit" (daftar & detail) + halaman edit & simpan perubahan (update) + pencarian customer (`search-customers`)
122. `delete hki` — tombol "Hapus" (daftar & detail) + proses hapus (destroy)

## R&D — STABILITY TEST IMPORT & EXPORT
123. `export stability` — tombol "Export Excel" di daftar stability test + proses export
124. `import stability` — dropdown "Import" (Download Template & Import Excel) + modal import + proses import via Excel