# DAFTAR PERMISSION â€” ERP

## MONITORING R&D
1. `monitoring formulas` â€” Akses ke menu Monitoring R&D (index & show)
2. `view breakdown inciname percentages` â€” Visibilitas angka (Fungsi, Konversi, info kalkulasi) di tabel Breakdown INCINAME

## PURCHASE REQUISITION
3. `view purchase requests` â€” akses halaman utama
4. `view all purchase requests` â€” lihat semua PR (bukan hanya milik sendiri)
5. `create purchase requests` â€” membuat PR baru
6. `edit purchase requests` â€” mengedit PR
7. `edit purchase requests any status` â€” edit PR di status tertentu
8. `delete purchase requests` â€” menghapus PR
9. `approve purchase requests` â€” approve/review item PR
10. `reject purchase requests` â€” menolak PR (hanya di view show)

## PROCUREMENT
11. `view procurement orders` â€” akses halaman utama, detail, search PR items
12. `create procurement orders` â€” membuat PO baru
13. `edit procurement orders` â€” edit PO, ubah status PO (Draft â†’ Sent â†’ Open â†’ Closed)
14. `delete procurement orders` â€” hapus PO (khusus status Draft)

## RAW MATERIAL WAREHOUSE
15. `wh-ing.purchase.view` â€” lihat halaman pembelian (list PO & detail item)
16. `wh-ing.purchase.receive` â€” menerima barang (tombol Terima Barang)
17. `wh-ing.stock.view` â€” lihat daftar & detail stok
18. `wh-ing.stock.create` â€” tambah stok manual (penerimaan manual)
19. `wh-ing.stock.edit` â€” edit data stok
20. `wh-ing.stock.delete` â€” hapus stok
21. `wh-ing.stock.release` â€” lihat & proses pengeluaran barang (termasuk buat pengeluaran, proses keluar)
22. `wh-ing.booking.cancel` â€” batalkan booking PPIC
23. `wh-ing.return.view` â€” lihat daftar & detail retur
24. `wh-ing.return.create` â€” buat retur barang
25. `wh-ing.return.delete` â€” hapus retur barang

## PACKAGING WAREHOUSE
26. `wh-bk.purchase.view` â€” lihat daftar & detail pembelian
27. `wh-bk.purchase.receive` â€” menerima barang (tombol Terima)
28. `wh-bk.stock.view` â€” lihat daftar & detail stok
29. `wh-bk.stock.create` â€” tambah stok manual
30. `wh-bk.stock.edit` â€” edit data stok
31. `wh-bk.stock.delete` â€” hapus stok
32. `wh-bk.stock.release` â€” lihat & proses pengeluaran barang
33. `wh-bk.return.view`
34. `wh-bk.return.create`
35. `wh-bk.return.delete`

## QUALITY CONTROL
36. `qc.view` â€” lihat antrian & riwayat QC
37. `qc.process` â€” proses QC (sampling, update status, upload COA)

## PPIC â€” MATERIAL CHECK
38. `ppic.material-check.view` â€” lihat daftar PO, detail sesi cek, riwayat cek
39. `ppic.material-check.create` â€” buat sesi cek kebutuhan baru
40. `ppic.material-check.manage` â€” update ingredient, refresh stok, buat PR, booking stok
41. `ppic.material-check.cancel-booking` â€” batalkan alokasi/booking stok

## PPIC â€” FORMULA REVISION
42. `ppic.formula-revision.view` â€” lihat daftar & detail pengajuan revisi formulasi (termasuk tombol Detail)
43. `ppic.formula-revision.create` â€” ajukan revisi formulasi baru (tombol Buat Revisi Baru)
44. `ppic.formula-revision.process` â€” Proses revisi (tombol Proses, R&D mulai kerjakan)
45. `ppic.formula-revision.complete` â€” Selesaikan revisi (tombol Selesai, R&D tautkan formula baru)
46. `ppic.formula-revision.reject` â€” Tolak pengajuan revisi (tombol Tolak)
47. `view all formula revisions` â€” lihat semua pengajuan (bukan hanya milik sendiri)

## PPIC â€” PRODUCTION
48. `ppic.produksi.view` â€” lihat daftar produksi, detail produksi, cetak rencana & batch
49. `ppic.produksi.create` â€” buat rencana produksi baru
50. `ppic.produksi.update` â€” edit item produksi, update rencana, ubah status

|------------------------Belum dimasukan-----------------------------------------------------|
## GUIDENCE â€” PRODUCT
51. `guidance.view` â€” lihat daftar guidance, detail guidance, cetak
52. `guidance.create` â€” buat rencana guidance baru
53. `guidance.update` â€” edit item guidance
54. `guidance.delete` â€” delete item guidance

## CASH FLOW
55. `view cash flows` â€” akses halaman index & detail cash flow
56. `create cash flows` â€” membuat entry cash flow baru
57. `edit cash flows` â€” mengedit entry cash flow
58. `cancel cash flows` â€” membatalkan entry (ubah status â†’ cancelled)
59. `verify cash flows` â€” memverifikasi entry (ubah status â†’ verified)

## Referensi PO Produk
60. `view po product` - melihat referensi produk
   - `view price po product` - melihat kolom Harga/Qty dan Total pada referensi PO produk
   - `view qty po product` - melihat kolom Qty pada referensi PO produk

## REPORT
61. `view report sample request` â€” Akses menu Report Sample Request
62. `view report formulasi` â€” Akses menu Report Formulasi
63. `view report feedback sample` â€” Akses menu Report Feedback Sample
64. `view report purchase order` â€” Akses menu Report Purchase Order

## PPIC CHECK BAHAN BAKU UPDATE STATUS
65. `ppic.material-check.update-status-po` â€” ppic update status po

## PURCHASE REQUEST â€” WAREHOUSE CHECK
66. `warehouse check purchase requests` â€” Cek ketersediaan barang di gudang (PPIC/WH), ubah status Pending â†’ Available/Unavailable

## PURCHASE REQUEST â€” VISIBILITY
67. `view all purchase requests` â€” (existing) Lihat semua PR tanpa batas
68. *(tanpa permission ini, user hanya lihat PR sendiri)*
69. â€” Khusus divisi warehouse: tanpa `view all purchase requests`, dengan `warehouse check purchase requests` â†’ lihat PR sendiri + forwardan dari requester lain (yg masih Pending) 

## PURCHASE ORDER PRICE INVOICE
70. `view purchase order price invoic` - UNTUK MELIHAT HARGA DI DETAIL INVOICE

## PPIC â€” PRODUKSI MODUL (per menu)
71. `ppic.penimbangan.view` â€” akses menu & halaman Penimbangan
72. `ppic.mixing.view` â€” akses menu & halaman Mixing
73. `ppic.filling.view` â€” akses menu & halaman Filling
74. `ppic.sekunder.view` â€” akses menu & halaman Sekunder
75. `ppic.sekunder.receiving` â€” akses menu & halaman Penerimaan Sekunder
76. `ppic.scan.view` â€” akses menu & halaman Scan QR

## QR CODE GLOBAL
77. `scan-qr-global.view` â€” halaman Scan QR (AI ERP)

## R&D â€” STABILITY TEST
78. `view stability` â€” akses halaman index, detail (show) stability test
79. `create stability` â€” membuat stability test baru (halaman create & store)
80. `edit stability` â€” mengedit stability test (halaman edit & update)
81. `delete stability` â€” menghapus stability test (tombol hapus)


## EXPORT
82. `export marketing sample requests` â€” export data marketing sample requests
83. `export sample feedback` â€” export data sample feedback
84. `export purchase orders in` â€” export data purchase orders in
85. `export invoices` â€” export data invoices

## R&D â€” HALAL
86. `view halal` â€” akses halaman index dan detail (show) data halal
87. `view halal produk` â€” akses data halal produk
88. `view halal bahan baku` â€” akses data halal bahan baku
89. `view formula bahan produk` â€” akses data formula bahan produk
90. `update halal produk` â€” mengubah data halal produk
91. `update halal bahan baku` â€” mengubah data halal bahan baku

## REPORT GUDANG BB
92. `view report wh-ing` â€” Akses menu & lihat Report Gudang BB (Rekap, Mutasi, Pergerakan, Opname, grafik) + cetak PDF
93. `export report wh-ing` â€” Export/download data Report Gudang BB (Export Excel)

## REPORT REGISTRASI
94. `view report registrasi` â€” Akses menu Report Registrasi (pengajuan BPOM): list & grafik, export Excel (index & export)
95. `export report registrasi` â€” Export/download data Report Registrasi (Export Excel)

## REPORT PURCHASING
96. `view report purchasing` â€” Akses menu Report Purchasing (analisis procurement): list header & list item, grafik (tren nominal, top barang, top supplier, top BB), filter supplier/item nama (index & export)
97. `export report purchasing` â€” Export/download data Report Purchasing (Export Excel: Daftar PO, Top Barang, Top Supplier, Top Bahan Baku)

## SURAT JALAN (Universal)
98. `view surat jalan` â€” akses halaman daftar & detail (show), pencarian PO/produk, generate nomor, daftar alamat customer, data batch & produksi
99. `create surat jalan` â€” membuat surat jalan baru (create & store) + tambah stok FG dari form
100. `edit surat jalan` â€” edit/update surat jalan, tanda tangan internal Gudang/QC, ubah status manual (Tunda/Batalkan/Aktifkan Lagi)
101. `delete surat jalan` â€” menghapus surat jalan (tombol Hapus di daftar)
102. `print surat jalan` â€” cetak/print PDF surat jalan

## PPIC â€” SEKUNDER LABEL
103. `ppic.sekunder-label.view` â€” akses halaman daftar (/portal/ppic/sekunder-label) & detail batch (/{item}): lihat tabel label dus + tombol Detail
104. `ppic.sekunder-label.create` â€” tombol "Tambah Sekunder Label", halaman create (Tampilkan batch, Generate, Simpan Label/save)
105. `ppic.sekunder-label.edit` â€” tombol "Edit / Tambah Qty" (daftar & detail) + halaman edit (Generate tambah qty, Simpan Perubahan/update)
106. `ppic.sekunder-label.delete` â€” tombol "Hapus" batch di daftar (hapus semua label 1 batch)
107. `ppic.sekunder-label.print` â€” tombol "Print Label" (daftar & detail batch) + cetak PDF label
108. `ppic.sekunder-label.send` â€” tombol "Kirim ke Gudang Produk Jadi" + proses kirim (draft â†’ dikirim)
109. `ppic.sekunder-label.box-detail` â€” akses halaman detail dus hasil scan QR (/portal/ppic/sekunder-label/dus/{uuid}) â€” pasang juga untuk role QC & Gudang PJ

Catatan tombol di halaman detail dus (`ppic.sekunder-label.box-detail`):
- Aksi QC (QC Release / Dikarantina / Ditolak) â€” memakai permission lama: `qc.process` (no. 37) atau `ppic.produksi.update` (no. 50)
- Aksi Gudang "Diterima" â€” memakai permission `gudang-pj.receiving.receive` (no. 111)
- Aksi Gudang "Keluarkan Stok" â€” memakai permission `gudang-pj.release` (no. 116)

## GUDANG PRODUK JADI

### Penerimaan
110. `gudang-pj.receiving.view` â€” menu & halaman Penerimaan Gudang Produk Jadi (sidebar "Gudang Produk Jadi â†’ Penerimaan") + halaman detail penerimaan + tombol "Detail" (ikon mata) di tabel penerimaan
111. `gudang-pj.receiving.receive` â€” tombol "Terima" per dus & "Terima Dus Terpilih" di halaman detail penerimaan + tombol "Diterima" di halaman detail dus hasil scan QR (/portal/ppic/sekunder-label/dus/{uuid}) + proses terima (terima-box, terima-batch, scan gudang terima)

### Stok
112. `gudang-pj.stock.view` â€” menu & halaman Stok Gudang Produk Jadi (sidebar "Gudang Produk Jadi â†’ Stok") + halaman detail stok + tombol "Detail" (ikon mata) di tabel stok
113. `gudang-pj.stock.create` â€” tombol "Tambah Produk Jadi" di tabel stok + halaman create & simpan (store) + pencarian produk & preview batch
114. `gudang-pj.stock.edit` â€” tombol "Edit" (ikon pensil) di tabel stok & halaman detail + halaman edit & simpan perubahan (update)
115. `gudang-pj.stock.delete` â€” tombol "Hapus" di halaman detail stok + proses hapus (destroy)

### Pengeluaran
116. `gudang-pj.release` â€” menu & halaman Pengeluaran Gudang Produk Jadi (sidebar "Gudang Produk Jadi â†’ Pengeluaran") + tombol "Pengeluaran" (ikon keluar) di tabel stok & halaman detail + tombol "Keluarkan Stok" di halaman detail dus hasil scan QR + proses keluar (prosesKeluar, keluar-dus, keluar-tanpa-dus, scan gudang keluarkan)
117. `gudang-pj.release.edit` â€” aksi "Edit" pada tabel riwayat pengeluaran + halaman edit & simpan perubahan (update)
118. `gudang-pj.release.delete` â€” aksi "Hapus" pada tabel riwayat pengeluaran + proses hapus (destroy, stok dikembalikan)

## REGISTRASI HKI
119. `view hki` â€” akses menu Registrasi HKI (sidebar Registrasi â†’ HKI), halaman daftar (index) & detail pengajuan (show)
120. `create hki` â€” tombol "Tambah Pengajuan" di daftar + halaman create & simpan (store) + pencarian customer (`search-customers`) & brand (`brands-by-customer`)
121. `edit hki` â€” tombol "Edit" (daftar & detail) + halaman edit & simpan perubahan (update) + pencarian customer (`search-customers`)
122. `delete hki` â€” tombol "Hapus" (daftar & detail) + proses hapus (destroy)

## R&D â€” STABILITY TEST IMPORT & EXPORT
123. `export stability` â€” tombol "Export Excel" di daftar stability test + proses export
124. `import stability` â€” dropdown "Import" (Download Template & Import Excel) + modal import + proses import via Excel
## QC - CHECKING RUHAN
125. `qc.ruahan.view` — akses halaman daftar & detail QC Checking Ruahan (/portal/ppic/ruahan-qc), export
126. `qc.ruahan.process` — proses QC Checking Ruahan: cek ruahan baru (create/store), edit, cek ulang, import migrasi, download template

127. `qc.ruahan.create` — proses: cek ruahan baru (halaman create & store)
128. `qc.ruahan.edit` — proses: edit, update, cek ulang (recheck)
129. `qc.ruahan.import` — proses: import migrasi Excel, download template
130. `qc.ruahan.export` — proses: export Excel

## WAREHOUSE — GUDANG RUHAN
131. `gudang-ruahan.stock.view` — akses menu & halaman Stok Gudang Ruahan (daftar & detail stok)
132. `gudang-ruahan.stock.create` — tombol "Tambah Stok Manual" + halaman create & store (tambah stok manual)
133. `gudang-ruahan.stock.edit` — edit data stok (jika diaktifkan)
134. `gudang-ruahan.stock.delete` — hapus data stok (jika diaktifkan)
135. `gudang-ruahan.release` — menu & halaman Pengeluaran Gudang Ruahan + tombol "Proses Keluar" (keluar stok)
136. `gudang-ruahan.release.edit` — tombol "Edit" pada riwayat pengeluaran + halaman edit & simpan perubahan (update)
137. `gudang-ruahan.release.delete` — tombol "Hapus" pada riwayat pengeluaran + proses hapus (destroy)

## QC — COA PRODUK JADI
138. `coa.produkjadi.view` — akses menu, daftar, detail, data batch, dan cetak/print COA Produk Jadi
139. `coa.produkjadi.process` — buat (create/store) dan edit/update COA Produk Jadi

## PRODUCT COSTING — HPP & HARGA PRODUK
140. `view hpp calculations` — akses menu Perhitungan HPP (sidebar Manajemen Biaya); daftar, detail, dan export HPP
141. `create hpp calculations` — buat HPP baru (create/store), pencarian formula & customer
142. `edit hpp calculations` — mengedit perhitungan HPP
143. `delete hpp calculations` — menghapus perhitungan HPP
144. `approve hpp calculations` — approve perhitungan HPP
145. `override hpp prices` — override harga pada perhitungan HPP
146. `manage costing parameters` — akses menu Parameter Biaya (sidebar Manajemen Biaya); create/edit/delete parameter biaya
147. `view raw prices` — akses menu Harga Produk (sidebar Manajemen Biaya) + halaman & data harga (index, detail, export, template)

## QUOTATION (new 10 sep 2026)
148. `view quotations` — akses menu Quotation (sidebar Manajemen Biaya); daftar, detail, preview PDF, dan cetak PDF quotation
149. `create quotations` — buat quotation baru (create/store), ambil baris HPP (hpp-rows), dan ajukan revisi quotation
150. `edit quotations` — edit/update quotation, tambah/hapus item, update baris harga, dan bagikan link quotation
151. `approve quotations` — approve/ACC quotation (`POST /portal/costing/quotations/{quotation}/approve`)

## SAMPLE REQUEST TRACKING (new 21 nov 2026)
152. `view sample request tracking` — akses mode tracking pada tool MCP `sample_requests` (ringkasan progress formula, pengiriman, feedback, product approval, BPOM) dan detail lintas modul bila permission modul terkait juga dimiliki

## PEMULIHAN STOK GUDANG BAHAN BAKU (new 23 nov 2026)
153. `wh-ing.stock.restore` — tombol "Pulihkan" pada baris stok terhapus di daftar stok Gudang Bahan Baku (mode "Tampilkan semua (termasuk terhapus)") + proses restore (`POST /portal/warehouse/raw-material/{stock}/restore`)


## SPESIFIKASI QC (new 24 nov 2026)
154. `view spesifikasi bahan baku` — akses menu QC > Spesifikasi > Bahan Baku: daftar dan cetak PDF spesifikasi
155. `create spesifikasi bahan baku` — buat spesifikasi baru (create/store) bahan baku
156. `edit spesifikasi bahan baku` — edit/update spesifikasi bahan baku
157. `delete spesifikasi bahan baku` — hapus spesifikasi bahan baku
158. `view spesifikasi bahan pengemas` — akses menu QC > Spesifikasi > Bahan Pengemas: daftar dan cetak PDF spesifikasi
159. `create spesifikasi bahan pengemas` — buat spesifikasi baru (create/store) bahan pengemas
160. `edit spesifikasi bahan pengemas` — edit/update spesifikasi bahan pengemas
161. `delete spesifikasi bahan pengemas` — hapus spesifikasi bahan pengemas
162. `view spesifikasi produk ruahan` — akses menu QC > Spesifikasi > Produk Ruahan: daftar dan cetak PDF spesifikasi
163. `create spesifikasi produk ruahan` — buat spesifikasi baru (create/store) produk ruahan
164. `edit spesifikasi produk ruahan` — edit/update spesifikasi produk ruahan
165. `delete spesifikasi produk ruahan` — hapus spesifikasi produk ruahan
166. `view spesifikasi produk jadi` — akses menu QC > Spesifikasi > Produk Jadi: daftar dan cetak PDF spesifikasi
167. `create spesifikasi produk jadi` — buat spesifikasi baru (create/store) produk jadi
168. `edit spesifikasi produk jadi` — edit/update spesifikasi produk jadi
169. `delete spesifikasi produk jadi` — hapus spesifikasi produk jadi

## REPORT GUDANG PK (new 26 nov 2026)
170. `view report wh-pk` - Akses menu Report > Gudang PK (Bahan Pengemas): lihat Rekap Stok, Mutasi (Kartu Stok), Pergerakan Detail, Opname, grafik, dan cetak PDF
171. `export report wh-pk` - Export/download data Report Gudang PK ke Excel (`/portal/report/packaging/export-excel`)

## REPORT PRODUKSI (new 26 nov 2026)
172. `view report produksi` - Akses menu Report > Produksi: lihat Rekap Produksi per batch (PO, produk, formula, qty, mesin, kemasan, status) dan cetak PDF
173. `export report produksi` - Export/download data Rekap Produksi ke Excel (`/portal/report/produksi/export-excel`)

## PEMISAHAN PERMISSION QC PENGECEKAN (new 26 nov 2026)
174. `qc.bahan-baku.view` - Akses menu QC > Pengecekan > Bahan Baku: lihat antrian, detail, PDF, dan riwayat QC bahan baku
175. `qc.kemasan.view` - Akses menu QC > Pengecekan > Bahan Pengemas: lihat antrian, detail, PDF, dan riwayat QC kemasan
176. `qc.produk-jadi.view` - Akses menu QC > Pengecekan > Produk Jadi: lihat antrian, detail, dan PDF QC produk jadi

Catatan: tiga menu Pengecekan di atas memakai permission sendiri dan tidak lagi meminjam `qc.view`. Proses QC tetap memakai `qc.process`.

## HAPUS QUOTATION (new 27 nov 2026)
177. `delete quotations` - Menghapus quotation berstatus Draft (beserta item dan keterangannya); quotation yang sudah disetujui tidak bisa dihapus

## RIWAYAT BAHAN FORMULA (new 27 nov 2026)
178. `view formula ingredient history` - Melihat riwayat perubahan bahan baku (tambah/ubah/hapus/import) pada halaman detail formula; hanya dicatat saat status Checking atau Release

## MCP AKSES (new 28 nov 2026)
179. `view mcp access` - Akses menu Manajemen Akses > MCP Akses: melihat daftar token OAuth yang dipakai untuk akses MCP (pengguna/client, scope, status, waktu dibuat dan kedaluwarsa)

## CABUT KONEKSI MCP (new 28 nov 2026)
180. `revoke mcp access` - Mencabut koneksi/token akses MCP dari halaman MCP Akses: menandai token OAuth beserta refresh token-nya sebagai dicabut sehingga koneksi tidak bisa dipakai atau diperpanjang kembali

## REPORT STABILITY TEST (new 07 dec 2026)
181. `view report stabtest` - Akses menu Report > Stability Test: lihat daftar & grafik stabtest per bulan, status per tahun, dan formulasi sudah/belum registrasi per tahun
182. `export report stabtest` - Export/download data Report Stability Test ke Excel (`/portal/report/stabtest/export-excel`)

## FORMULASI CUSTOMER REQUEST PRICE (new 5 des 2026)
183. `view customer request price formulas` — akses menu Formulasi CRP dan melihat daftar CRP, termasuk daftar sumber pada halaman import R&D
184. `create customer request price formulas` — membuat formulasi CRP baru dari menu khusus CRP
185. `edit customer request price formulas` — mengubah data dan komposisi formulasi CRP yang masih Draft
186. `import customer request price formulas` — akses daftar sumber CRP dan menyalin formulasi terpilih menjadi formulasi LCA baru tanpa mengubah sumber
187. `delete customer request price formulas` — hapus formulasi CRP yang masih Draft dan belum dipakai di produk, permintaan BPOM, surat jalan sample, atau HPP (tombol Hapus di daftar Formulasi CRP, `DELETE /portal/formulas-crp/{formula}`)

## REVIEW FORMULASI CRP (new 08 des 2026)
188. `request review customer request price formulas` — HPP mengajukan review formulasi CRP ke RnD (tombol Ajukan Review RnD di daftar Formulasi CRP)
189. `review customer request price formulas` — RnD menerima atau meminta revisi formulasi CRP beserta catatan (tombol ACC Review / Revisi)

## RESI SURAT JALAN (new 08 des 2026)
190. `upload resi surat jalan` — mengisi no resi dan mengunggah/mengganti file resi pengiriman di halaman detail Surat Jalan (`POST /portal/delivery-note/{delivery}/resi`)

## REQUEST HARGA (new 09 des 2026)
191. `view price requests` — melihat daftar request harga (menu Manajemen Biaya > Permintaan Harga)
192. `create price requests` — membuat request harga baru beserta brief dan formulasi opsional
193. `delete price requests` — menghapus request harga beserta itemnya (tombol Hapus di daftar Permintaan Harga)
194. `attach quotation price requests` — mencari dan menghubungkan penawaran harga (quotation) ke request harga lewat menu Aksi > Penawaran Harga

## REVIEW FORMULASI CRP HALAMAN (new 09 des 2026)
195. `view review customer request price formulas` — melihat halaman Review Formulasi CRP (daftar formulasi yang diajukan review oleh tim HPP)

## BATAL AJUKAN REVIEW FORMULASI CRP (new 10 des 2026)
196. `cancel review customer request price formulas` - HPP membatalkan pengajuan review yang masih Menunggu RnD (tombol Batal Ajukan di halaman Review Formulasi CRP), supaya bisa diperbaiki lalu diajukan ulang

## PERMISSION DATA PERMINTAAN HARGA (new 11 des 2026)
197. `view all price requests` - melihat semua permintaan harga dari semua perusahaan, tanpa batasan filter perusahaan
198. `view all column price requests` - melihat semua kolom permintaan harga (Diajukan Oleh, Tanggal). Tanpa permission ini hanya kolom No, No Request, Customer, Jumlah Item, dan Penawaran Harga yang terlihat
