# Panduan Koneksi MCP ERP

Dokumen ini menjelaskan cara menghubungkan aplikasi AI/MCP client (contoh: OpenCode) ke **RND Formula Server** milik ERP.

Server ini bersifat **read-only** dan hanya menyediakan data formula R&D. Data formula **tidak difilter berdasarkan company**; akses tetap mengikuti permission user ERP yang login.

> Ganti `https://erp.example.com` pada contoh di bawah dengan URL ERP yang diberikan admin.
> Untuk development lokal, URL yang dipakai saat ini adalah `https://erp_new_latest.test`. URL `.test` hanya bisa diakses dari mesin/hosts yang sesuai.

---

## 1. Ringkasan

| Item | Nilai |
|---|---|
| MCP endpoint | `https://erp.example.com/mcp/rnd` |
| Metode | `POST` (JSON-RPC 2.0) |
| Autentikasi | OAuth 2.0 Authorization Code + PKCE (S256) |
| Scope | `mcp:use` |
| Registrasi client | Dynamic Client Registration (DCR), otomatis untuk client yang mendukung |
| Token access | 8 jam |
| Refresh token | 30 hari |
| Rate limit MCP | 60 request/menit per IP |
| Rate limit registrasi | 10 request/menit per IP |
| Format data | JSON |
| Akses tulis | Tidak ada (read-only) |

Endpoint metadata:

- Authorization server: `https://erp.example.com/.well-known/oauth-authorization-server`
- Protected resource: `https://erp.example.com/.well-known/oauth-protected-resource/mcp/rnd`

---

## 2. Siapa yang bisa memakai

User harus:

1. Memiliki akun ERP yang **aktif**.
2. Bisa login ke ERP melalui browser.
3. Memiliki akses formula melalui salah satu jalur berikut:
   - Permission `view formulas` **dan** minimal salah satu permission status:
     - `view formulas draft`
     - `view formulas checking`
     - `view formulas release`
     - `view formulas all status` (melihat semua status)
   - Permission `monitoring formulas` (akses Monitoring RND); user ini otomatis dapat melihat semua status formula.
4. Menyetujui halaman consent OAuth saat aplikasi meminta akses.

Role `Super Admin` dan `IT Raycorp` otomatis memiliki semua ability melalui konfigurasi ERP.

Jika user tidak memiliki akses formula sama sekali, koneksi OAuth bisa berhasil tetapi tool formula tidak akan tersedia atau akan mengembalikan error permission.

---

## 3. Tool yang tersedia

| Tool | Parameter | Fungsi |
|---|---|---|
| `whoami` | Tidak ada | Menampilkan user, role, permission, jalur akses formula (`formula`/`monitoring`), dan status formula yang boleh diakses |
| `list_formulas` | `search`, `status`, `page`, `per_page` | Menampilkan daftar formula |
| `get_formula` | `formula_id` | Menampilkan detail formula, komposisi, dan prosedur |

### Parameter `list_formulas`

| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `search` | string | - | Mencari `formula_no`, `product_name`, dan nama customer. Kata `inovasi`/`innovation` juga mencocokkan formula inovasi |
| `status` | enum | `all` | `all`, `draft`, `checking`, `release`, `update` |
| `page` | integer | `1` | Halaman, mulai dari 1 |
| `per_page` | integer | `10` | Jumlah baris per halaman, maksimal `100` |

### Parameter `get_formula`

| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `formula_id` | integer | Ya | ID formula yang didapat dari `list_formulas` |

Contoh prompt setelah terhubung:

```text
Tampilkan 10 formula release terbaru.
Cari formula yang mengandung kata "inovasi".
Tampilkan detail formula dengan ID 123.
Siapa saya, dan status formula apa yang boleh saya lihat?
```

---

## 4. Cara tercepat: OpenCode

OpenCode mendukung remote MCP dan OAuth otomatis, termasuk Dynamic Client Registration.

### 4.1 Tambahkan server

```bash
opencode mcp add erp-rnd --url https://erp.example.com/mcp/rnd
```

Atau tambahkan manual ke file konfigurasi OpenCode (`opencode.json` / `opencode.jsonc`):

```json
{
  "$schema": "https://opencode.ai/config.json",
  "mcp": {
    "erp-rnd": {
      "type": "remote",
      "url": "https://erp.example.com/mcp/rnd",
      "enabled": true
    }
  }
}
```

Tidak perlu mengisi `clientId` atau `clientSecret`. OpenCode akan mendaftar sendiri melalui DCR saat menemukan respons `401`.

### 4.2 Login dan authorize

```bash
opencode mcp auth erp-rnd
```

Langkah yang terjadi:

1. OpenCode membuka browser.
2. Browser diarahkan ke halaman login ERP (jika belum login).
3. User login memakai akun ERP.
4. Muncul halaman consent OAuth. Periksa nama aplikasi, lalu setujui.
5. OpenCode menerima authorization code, menukarnya dengan token, dan menyimpan token.

Setelah berhasil, cek status:

```bash
opencode mcp list
```

Atau untuk melihat status autentikasi:

```bash
opencode mcp auth list
```

### 4.3 Gunakan tool

Setelah terhubung, tool dari server akan tersedia di OpenCode. Contoh prompt:

```text
Gunakan erp-rnd untuk menampilkan 10 formula release terbaru.
```

### 4.4 Logout

```bash
opencode mcp logout erp-rnd
```

Token akan dihapus dari penyimpanan kredensial OpenCode.

### 4.5 Debug

Jika koneksi gagal:

```bash
opencode mcp debug erp-rnd
```

Perintah ini menampilkan status autentikasi, tes konektivitas HTTP, dan alur discovery OAuth.

---

## 5. Alur OAuth untuk client lain

Client lain bisa terhubung jika mendukung:

- Remote MCP over HTTP
- OAuth 2.0 Authorization Code
- PKCE S256
- Dynamic Client Registration (disarankan), atau client yang didaftarkan manual oleh admin

Alur standar:

```text
1. GET  /.well-known/oauth-authorization-server
2. POST /oauth/register
3. Buka /oauth/authorize di browser (PKCE S256)
4. User login ERP + consent
5. Terima authorization code di redirect URI
6. POST /oauth/token (tukar code dengan token)
7. POST /mcp/rnd dengan header Authorization: Bearer <access_token>
```

### 5.1 Discovery

```http
GET https://erp.example.com/.well-known/oauth-authorization-server
```

Contoh respons:

```json
{
  "issuer": "https://erp.example.com",
  "authorization_endpoint": "https://erp.example.com/oauth/authorize",
  "token_endpoint": "https://erp.example.com/oauth/token",
  "registration_endpoint": "https://erp.example.com/oauth/register",
  "response_types_supported": ["code"],
  "code_challenge_methods_supported": ["S256"],
  "scopes_supported": ["mcp:use"],
  "grant_types_supported": ["authorization_code", "refresh_token"],
  "token_endpoint_auth_methods_supported": ["none", "client_secret_basic", "client_secret_post"]
}
```

Jika MCP endpoint dipanggil tanpa token, server mengembalikan `401` dengan header:

```http
WWW-Authenticate: Bearer realm="mcp", resource_metadata="https://erp.example.com/.well-known/oauth-protected-resource/mcp/rnd"
```

### 5.2 Registrasi client (DCR)

```http
POST https://erp.example.com/oauth/register
Content-Type: application/json
```

Contoh body:

```json
{
  "client_name": "Aplikasi Saya",
  "redirect_uris": [
    "http://localhost:3000/oauth/callback"
  ]
}
```

Contoh respons `201`:

```json
{
  "client_id": "01a16c37-38a1-7359-adad-95bde018c033",
  "grant_types": ["authorization_code", "refresh_token"],
  "response_types": ["code"],
  "redirect_uris": ["http://localhost:3000/oauth/callback"],
  "scope": "mcp:use",
  "token_endpoint_auth_method": "none"
}
```

Catatan:

- `redirect_uris` wajib diisi, minimal 1 dan maksimal 10.
- Callback `http://localhost:<port>/...` dan `http://127.0.0.1:<port>/...` didukung untuk aplikasi desktop/CLI.
- Client hasil DCR adalah **public client**: tidak ada `client_secret`.
- DCR otomatis memberi scope `mcp:use`.
- Jangan mendaftar ulang setiap kali connect; simpan `client_id`.

### 5.3 Authorization + PKCE

Buka URL berikut di browser:

```text
https://erp.example.com/oauth/authorize
  ?client_id=<client_id>
  &redirect_uri=<redirect_uri>
  &response_type=code
  &scope=mcp:use
  &state=<state_acak>
  &code_challenge=<S256_challenge>
  &code_challenge_method=S256
```

Ketentuan:

- Gunakan PKCE `S256`.
- `state` harus dibuat acak dan diverifikasi saat callback.
- `redirect_uri` harus sama persis dengan yang didaftarkan.
- Jika `scope` tidak dikirim, server tetap memberi default `mcp:use`.
- User harus login dan menyetujui consent.

Setelah disetujui, browser diarahkan ke:

```text
<redirect_uri>?code=<authorization_code>&state=<state>
```

### 5.4 Tukar code dengan token

```http
POST https://erp.example.com/oauth/token
Content-Type: application/x-www-form-urlencoded
```

Body:

```text
grant_type=authorization_code
&client_id=<client_id>
&redirect_uri=<redirect_uri>
&code=<authorization_code>
&code_verifier=<pkce_verifier>
```

Untuk public client tidak perlu `client_secret`.

Contoh respons:

```json
{
  "token_type": "Bearer",
  "expires_in": 28800,
  "access_token": "<access_token>",
  "refresh_token": "<refresh_token>"
}
```

Access token berlaku 8 jam. Refresh token berlaku 30 hari.

### 5.5 Refresh token

```http
POST https://erp.example.com/oauth/token
Content-Type: application/x-www-form-urlencoded
```

Body:

```text
grant_type=refresh_token
&client_id=<client_id>
&refresh_token=<refresh_token>
```

### 5.6 Panggil MCP

```http
POST https://erp.example.com/mcp/rnd
Authorization: Bearer <access_token>
Content-Type: application/json
Accept: application/json, text/event-stream
```

Contoh body `tools/list`:

```json
{
  "jsonrpc": "2.0",
  "id": 1,
  "method": "tools/list",
  "params": {}
}
```

Contoh body `tools/call`:

```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "list_formulas",
    "arguments": {
      "status": "release",
      "page": 1,
      "per_page": 10
    }
  }
}
```

Endpoint MCP hanya menerima `POST`. `GET` atau `DELETE` akan mengembalikan `405 Method Not Allowed`.

---

## 6. Client yang tidak mendukung DCR

Jika client belum mendukung Dynamic Client Registration, admin bisa mendaftarkan client secara manual melalui Passport, lalu memberikan `client_id` dan `client_secret` (jika confidential) kepada pemilik aplikasi.

Syarat client manual:

- Grant type: `authorization_code`
- Redirect URI: callback aplikasi
- Scope: `mcp:use`
- PKCE: didukung
- Jika public client: tidak memakai secret

Untuk client yang memakai custom URI scheme (misalnya `cursor://`, `vscode://`), admin harus menambahkan scheme tersebut ke `config/mcp.php` pada bagian `custom_schemes`. Saat ini daftar tersebut kosong.

---

## 7. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| `401 Unauthorized` saat memanggil MCP | Belum login, token hilang, atau token kedaluwarsa | Jalankan ulang `opencode mcp auth erp-rnd` atau refresh token |
| `403 The access token is missing the mcp:use scope` | Token tidak memiliki scope MCP | Gunakan DCR, atau pastikan client manual memiliki scope `mcp:use` |
| `403 User account is inactive` | Akun ERP tidak aktif | Minta admin mengaktifkan akun |
| `403 You do not have permission to view formulas` | User tidak punya akses formula | Minta admin memberikan `view formulas` + permission status, atau `monitoring formulas` |
| `403 This OAuth client is not allowed...` | `MCP_ALLOWED_CLIENT_IDS` diisi dan client tidak ada di daftar | Tambahkan client ID atau kosongkan allowlist |
| `405 Method Not Allowed` | Memanggil MCP dengan `GET`/`DELETE` | Gunakan `POST` |
| `invalid_redirect_uri` | Callback tidak valid atau domain tidak diizinkan | Gunakan `http/https`, localhost, atau minta admin menambah domain/scheme |
| `429 Too Many Requests` | Melebihi rate limit | Tunggu lalu coba lagi |
| `list_formulas` kosong | Tidak ada data yang cocok atau user tidak punya status yang boleh dilihat | Cek `whoami`: `formula_access` harus `formula`/`monitoring` dan `allowed_formula_statuses` tidak kosong |
| Browser tidak terbuka saat auth | Lingkungan headless/SSH | Salin URL authorization dari terminal ke browser, atau gunakan port forwarding |
| Sertifikat TLS ditolak | Sertifikat lokal/self-signed belum dipercaya | Percayakan sertifikat di OS/client; jangan matikan verifikasi TLS di production |
| OpenCode tidak menemukan server | URL salah atau server tidak bisa diakses | Cek `opencode mcp debug erp-rnd` dan pastikan URL MCP benar |

### Cek cepat server

```bash
curl -i https://erp.example.com/.well-known/oauth-authorization-server
curl -i https://erp.example.com/.well-known/oauth-protected-resource/mcp/rnd
```

### Cek cepat DCR

```bash
curl -X POST https://erp.example.com/oauth/register \
  -H "Content-Type: application/json" \
  -d '{"client_name":"Test Client","redirect_uris":["http://localhost:3000/oauth/callback"]}'
```

Di PowerShell, gunakan `Invoke-RestMethod` atau simpan body JSON ke file agar quoting tidak bermasalah.

---

## 8. Catatan keamanan

- MCP server ini **read-only**; tidak ada tool untuk membuat, mengubah, atau menghapus data.
- Data formula tidak difilter per company. Berikan akses hanya kepada user yang berwenang.
- Jangan membagikan `access_token` atau `refresh_token`.
- Token hanya boleh dikirim melalui header `Authorization: Bearer`, bukan query string.
- Halaman consent menampilkan aplikasi yang meminta akses. Periksa nama aplikasi sebelum menyetujui.
- Access token berlaku 8 jam; refresh token 30 hari. Gunakan logout/revoke jika perangkat berpindah tangan.
- DCR saat ini terbuka untuk client yang bisa mencapai server. Untuk production, admin sebaiknya:
  - Mengganti `redirect_domains => ['*']` dengan domain yang tepercaya.
  - Menambahkan `http://localhost` dan `http://127.0.0.1` hanya jika client desktop/CLI memang dibutuhkan.
  - Menghapus client OAuth yang tidak dipakai.
  - Mempertimbangkan allowlist `MCP_ALLOWED_CLIENT_IDS` jika memakai client manual.
  - Memastikan ERP hanya diakses melalui HTTPS dengan sertifikat tepercaya.

---

## 9. Audit log

Setiap aktivitas MCP dicatat ke `storage/logs/laravel.log` dengan prefix `MCP_AUDIT`. Event yang dicatat:

| Event | Kapan dicatat |
|---|---|
| `mcp.request` | Setiap request ke `/mcp/rnd`, termasuk request tanpa token, `initialize`, `tools/list`, `tools/call`, dan notifikasi |
| `mcp.oauth_register` | Setiap registrasi client baru melalui `/oauth/register` |
| `mcp.token_issued` | Setiap access token OAuth dengan scope `mcp:use` diterbitkan |

Field utama:

- Identitas: `user_id`, `user_email`, `oauth_client_id`, `ip`, `user_agent`
- Aktivitas: `kind`, `route`, `jsonrpc_calls`, `tools`, `arguments`, `status`
- Performa: `duration_ms`, `cpu_ms`, `memory_peak_mb`, `db_queries`, `db_time_ms`, `slowest_query`
- Hasil: `response` (ringkasan, bukan seluruh data), `flags`, `exception` jika ada error
- Korelasi: `request_id`, `started_at`, `logged_at`

Argumen tool dipotong setelah 2.000 karakter. SQL terpotong setelah 500 karakter. Teks response dipotong setelah 1.000 karakter. Access token dan refresh token tidak pernah ditulis ke log.

Contoh membaca log:

```bash
tail -f storage/logs/laravel.log | grep MCP_AUDIT
```

PowerShell:

```powershell
Get-Content storage\logs\laravel.log -Wait -Tail 50 | Select-String MCP_AUDIT
```

Filter tool tertentu:

```powershell
Select-String -Path storage\logs\laravel.log -Pattern '"tool":"list_formulas"'
```

Flag yang perlu diperhatikan:

| Flag | Arti |
|---|---|
| `auth_denied` | Request ditolak karena belum login, token tidak punya scope, atau akun tidak aktif |
| `rate_limited` | Request terkena rate limit |
| `all_statuses` | AI meminta `status=all` secara eksplisit |
| `max_page_size` | AI meminta `per_page=100` |
| `many_queries` | Jumlah query melewati ambang batas |
| `slow_db` | Total waktu query melewati ambang batas |
| `slow_request` | Durasi request melewati ambang batas |
| `high_memory` | Kenaikan memori melewati ambang batas |
| `large_request` / `large_response` | Ukuran request/response besar |
| `tool_error` | Tool mengembalikan error |

Ambang batas dapat diatur melalui environment:

```env
MCP_AUDIT_ENABLED=true
MCP_AUDIT_MANY_QUERIES=50
MCP_AUDIT_SLOW_DB_MS=1000
MCP_AUDIT_SLOW_REQUEST_MS=5000
MCP_AUDIT_HIGH_MEMORY_MB=64
MCP_AUDIT_LARGE_RESPONSE_KB=1024
```

Untuk menonaktifkan audit sementara, set `MCP_AUDIT_ENABLED=false`, lalu jalankan `php artisan config:clear`.

---

## 10. Checklist admin

1. Pastikan migrasi OAuth sudah dijalankan, termasuk kolom `scopes` pada `oauth_clients`.
2. Pastikan `APP_URL` sesuai URL publik ERP.
3. Atur `config/mcp.php`:
   - `redirect_domains`
   - `custom_schemes` (jika ada client desktop dengan custom scheme)
   - `allowed_client_ids` melalui `MCP_ALLOWED_CLIENT_IDS` (opsional)
4. Atur `MCP_RATE_LIMIT` jika perlu (default 60/menit).
5. Jalankan `php artisan optimize:clear` setelah mengubah konfigurasi.
6. Uji metadata OAuth dan endpoint MCP.
7. Pastikan user yang akan memakai MCP sudah memiliki permission `view formulas` + permission status, atau `monitoring formulas`.
8. Periksa `storage/logs/laravel.log` secara berkala untuk event `MCP_AUDIT`, terutama flag `auth_denied`, `max_page_size`, `many_queries`, dan `slow_request`.

---

## 11. Batasan

- Hanya tersedia data formula R&D.
- Tidak ada akses ke modul ERP lain melalui MCP ini.
- Tidak ada operasi tulis.
- Tidak ada API key authentication; autentikasi harus OAuth.
- Data tidak difilter berdasarkan company.
- Status formula yang terlihat mengikuti permission user; user dengan `monitoring formulas` melihat semua status.
- Maksimal `per_page` adalah 100.
