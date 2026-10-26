
# Aplikasi ERP

Ini adalah aplikasi Enterprise Resource Planning (ERP) yang dibangun menggunakan **Laravel Framework v11**. Proyek ini dirancang untuk menyediakan solusi yang kuat dan skalabel untuk manajemen bisnis.

---

## Panduan Instalasi 🚀

Untuk menjalankan proyek ini di lingkungan lokal Anda, ikuti langkah-langkah di bawah ini.

### Prasyarat

Sebelum memulai, pastikan sistem Anda telah memenuhi persyaratan berikut:
* **PHP:** versi `8.2` atau lebih tinggi
* **Composer:** [Versi terbaru](https://getcomposer.org/)
* **Node.js & NPM:** [Versi LTS](https://nodejs.org/)
* **Database:** (Contoh: MySQL)

---

### Langkah-langkah Instalasi

1.  **Clone Repositori**
    Buka terminal Anda dan jalankan perintah berikut untuk mengunduh kode proyek:
    ```bash
    git clone [https://github.com/itrayandra-lab/erp.git](https://github.com/itrayandra-lab/erp.git)
    ```
    Lalu, masuk ke direktori proyek:
    ```bash
    cd erp
    ```

2.  **Instal Dependensi PHP**
    Instal semua paket yang dibutuhkan oleh Laravel menggunakan Composer. Jika ini instalasi pertama, gunakan `install`.
    ```bash
    composer install
    ```
    Jika Anda ingin memperbarui paket yang sudah ada, jalankan:
    ```bash
    composer update
    ```

3.  **Buat File Environment**
    Salin file konfigurasi dari contoh yang ada.
    ```bash
    cp .env.example .env
    ```

4.  **Hasilkan Kunci Aplikasi**
    Buat kunci enkripsi unik untuk aplikasi Anda. Ini adalah langkah keamanan yang penting.
    ```bash
    php artisan key:generate
    ```

5.  **Konfigurasi Database**
    Buka file `.env` yang baru Anda buat dan sesuaikan detail koneksi database sesuai dengan pengaturan lokal Anda.
    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=nama_database_anda
    DB_USERNAME=root
    DB_PASSWORD=
    ```

6.  **Jalankan Migrasi Database dan seeder**
    Buat semua tabel yang diperlukan dalam database Anda dengan menjalankan perintah migrasi.
    ```bash
    php artisan migrate
    ```
    ```bash
    php artisan db:seed
    ```
    Langkah ini akan menjalankan DatabaseSeeder Anda untuk membuat Peran (admin), Hak Akses, dan Pengguna Admin Awal (email: erp@lunaray.com, password: 123)

7.  **Instal Dependensi Frontend**
    Instal semua paket JavaScript yang diperlukan melalui NPM.
    ```bash
    npm install
    ```

8.  **Build Aset Frontend**
    Kompilasi file CSS dan JavaScript menggunakan Vite.
    * Untuk **production**:
        ```bash
        npm run build
        ```
    * Untuk **development** (dengan *hot-reloading*):
        ```bash
        npm run dev
        ```

9.  **Jalankan Server Pengembangan**
    Sekarang Anda siap menjalankan server lokal Laravel.
    ```bash
    php artisan serve
    ```
    Aplikasi Anda akan dapat diakses di **http://127.0.0.1:8000**. Selamat mencoba! ✅

10.  **Diagram database**

    ```bash
    https://runsql.com/r/2b914e3875b4613b
    ```

---

## MCP

Panduan koneksi MCP untuk aplikasi eksternal seperti OpenCode: [MCP_CONNECTION.md](MCP_CONNECTION.md)

Setiap aktivitas MCP dicatat ke `storage/logs/laravel.log` dengan prefix `MCP_AUDIT`. Detail event dan cara membaca log ada di [MCP_CONNECTION.md](MCP_CONNECTION.md#9-audit-log).
