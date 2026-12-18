# Sistem Pendataan Anggota IPR-Y Yogyakarta

Aplikasi web fungsional berbasis **PHP Native (PDO)** dan **MySQL/MariaDB** untuk **Ikatan Pelajar Riau Yogyakarta (IPR-Y) — Bidang Kesekretariatan & Pendataan Anggota**, dibangun berdasarkan desain UI/UX Google Stitch.

---

## 1. Persyaratan Sistem

- **XAMPP** (versi 8.0+ / PHP 8.1+ disarankan; diuji pada PHP 8.3.37)
- **Apache HTTP Server** (termasuk dalam XAMPP)
- **MySQL / MariaDB** + **phpMyAdmin** (termasuk dalam XAMPP)
- Browser modern (Chrome, Edge, Firefox, atau Safari)
- Koneksi internet opsional untuk memuat Google Fonts (`Plus Jakarta Sans`, `Inter`, `JetBrains Mono`), `Material Symbols Outlined`, dan Tailwind CSS CDN.

---

## 2. Cara Instalasi XAMPP

1. Unduh installer XAMPP untuk Windows dari situs resmi Apache Friends.
2. Jalankan installer dan pastikan komponen **Apache**, **MySQL**, **PHP**, dan **phpMyAdmin** tercentang.
3. Instal ke direktori default (misalnya `C:\xampp` atau `D:\xampp`).
4. Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **Apache** dan **MySQL** hingga status keduanya berwarna hijau.

---

## 3. Cara Menempatkan Project

Letakkan seluruh folder project ini ke dalam direktori `htdocs` XAMPP, misalnya:

```text
d:\xampp\htdocs\ipryriau\stitch_comprehensive_product_design_brief\
```

Atau Anda dapat menyalin isinya ke nama folder lebih singkat seperti `d:\xampp\htdocs\ipryriau\`. Aplikasi mendeteksi path `BASE_URL` secara otomatis relatif terhadap `DOCUMENT_ROOT` Apache.

---

## 4. Cara Membuat dan Mengimport Database

1. Buka browser dan akses **`http://localhost/phpmyadmin`**.
2. Klik tab **Import** (atau buat database baru bernama `ipry_riau` dengan collation `utf8mb4_unicode_ci`).
3. Pilih file **`database/database.sql`** dari folder project ini.
4. Klik **Go / Import** di bagian bawah halaman.
5. Pastikan 7 tabel (`komisariat`, `universities`, `admins`, `members`, `verification_logs`, `export_logs`, `system_settings`) beserta data awal berhasil dibuat.

Alternatif via Command Prompt / PowerShell:
```powershell
d:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\database.sql
```

---

## 5. Konfigurasi Koneksi Database & API Key (`.env`)

Salin file `.env.example` menjadi `.env` (file `.env` otomatis diabaikan oleh `.gitignore` sehingga secret tidak ikut ter-commit ke Git):

```env
IPRY_DB_HOST=127.0.0.1
IPRY_DB_PORT=3306
IPRY_DB_NAME=ipry_riau
IPRY_DB_USER=root
IPRY_DB_PASS=

TELEGRAM_BOT_USERNAME=ipry_pendataan_bot
TELEGRAM_BOT_TOKEN=
TELEGRAM_ADMIN_CHAT_ID=
TELEGRAM_WEBHOOK_SECRET=
```

Konfigurasi default pada [config/database.php](config/database.php) otomatis membaca variabel `IPRY_DB_*` dari `.env` (jika tidak diisi di `.env`, akan memakai default lokal XAMPP: host `127.0.0.1`, database `ipry_riau`, user `root`, password kosong). Untuk **Telegram Bot Token** dan **Admin Chat ID**, nilai non-kosong di `.env` akan diprioritaskan oleh sistem.

---

## 6. Cara Menjalankan Aplikasi

1. Pastikan **Apache** dan **MySQL** di XAMPP Control Panel dalam kondisi berjalan.
2. Buka browser dan kunjungi URL sesuai lokasi folder di `htdocs`, misalnya:
   - **`http://localhost/ipryriau/stitch_comprehensive_product_design_brief/`**
3. Halaman utama Dashboard IPR-Y akan langsung tampil dengan data statistik real-time dari database.

---

## 7. Informasi Akun Demo

### Akun Pengurus (Admin Verifikator)
Gunakan halaman **`login.php`** (atau klik menu **Verifikasi Admin** / **Ekspor CSV**):

| Peran | Email | Username | Password |
| :--- | :--- | :--- | :--- |
| Sekretaris Umum (Sekum) | `sekum@ipry.or.id` | `sekum` | `admin123` |
| Verifikator | `verifikator@ipry.or.id` | `verifikator` | `admin123` |

### Contoh Data Anggota untuk Cek Status (`/status`)
- **VERIFIED:** `IPRY-KPR-2025-0042` atau NIK `1401041205080001` (*Raka Pratama*)
- **PENDING:** NIK `1471085204070003` (*Nadia Putri Lestari*)
- **REJECTED:** NIK `1404091201060009` (*Bayu Kurniawan*, dapat menguji fitur **Daftar Ulang**)

---

## 8. Daftar Fitur yang Sudah Berfungsi

1. **Dashboard Publik (`index.php`)**:
   - Ringkasan KPI real-time (Mahasiswa Aktif, Menunggu Verifikasi, Komisariat Asal `X / 12`, Perguruan Tinggi DIY).
   - Showcase Kartu Anggota Digital terbaru.
   - Tabel rekap 12 Komisariat Kabupaten/Kota Riau dengan bar proporsi otomatis.
   - Kartu pratinjau antrean verifikasi teratas & Top 5 Perguruan Tinggi di DIY.
2. **Registrasi Bertahap 8 Langkah (`daftar.php`)**:
   - Wizard interaktif 8 tahap (Nama Lengkap, NIK/NIM dengan cek duplikasi AJAX, Pilihan 12 Komisariat, Pencarian Kampus DIY + opsi Kampus Lainnya, Jenjang/Prodi/Angkatan, WhatsApp & Telegram, Domisili DIY, Upload KTM/KTP JPG/PNG/WEBP/PDF maks. 5 MB).
   - Simpan draf otomatis di `localStorage`, tombol `/batal`, ringkasan sementara real-time, serta mode **Daftar Ulang** (`?reapply=`).
3. **Status & Kartu Anggota Digital (`status.php`)**:
   - Pencarian berdasarkan NIA atau NIK/NIM.
   - Penanganan status `VERIFIED` (kartu NIA Emerald Melayu, salin NIA, cetak kartu, pratinjau dokumen bukti aman via token), `PENDING` (estimasi SLA < 24 jam), `REJECTED` (alasan penolakan & tombol daftar ulang), serta Empty State.
   - Modal **Perbarui Domisili & WhatsApp** yang tersimpan ke database dan tercatat di riwayat verifikasi.
4. **Workspace Verifikasi Admin (`verifikasi.php`)**:
   - Dilindungi autentikasi session & role admin (`login.php` / `logout.php`).
   - Filter status (`PENDING`, `VERIFIED`, `REJECTED`) dan pencarian nama/NIK/kampus.
   - **Optimistic locking** (`locked_by`, `locked_at` 15 menit) untuk mencegah verifikasi ganda oleh dua admin.
   - Lightbox perbesar dokumen KTM/KTP (`file.php`).
   - Persetujuan pendaftar dengan penerbitan NIA otomatis (`IPRY-KOD-YYYY-NNNN`), penolakan dengan alasan cepat/kustom, dan penghapusan arsip ditolak.
5. **Ekspor Database CSV (`export.php`)**:
   - Filter berdasarkan Komisariat dan Tahun Angkatan.
   - Pratinjau tabel berpaginasi (hanya anggota `VERIFIED`).
   - Unduhan file CSV UTF-8 BOM (`database_ipry_YYYYMMDD.csv`) dengan proteksi CSV formula injection dan pencatatan riwayat di `export_logs`.
   - Pengaturan & integrasi pengiriman CSV ke Chat Admin Telegram melalui Bot API.
6. **Endpoint Webhook Bot Telegram (`api/telegram_webhook.php`)**:
   - Mendukung perintah `/start`, `/daftar`, `/status <NIA|NIK>`, `/statistik`, dan `/export`.

---

## 9. Catatan & Fitur yang Memerlukan Konfigurasi Eksternal

- **Kirim ke Chat Admin Telegram & Webhook Bot Telegram**: Endpoint backend (`actions/telegram_action.php` dan `api/telegram_webhook.php`) sudah terimplementasi penuh. Untuk pengiriman nyata ke server Telegram, masukkan `TELEGRAM_BOT_TOKEN` (dari `@BotFather`) dan `TELEGRAM_ADMIN_CHAT_ID` di file `.env` lokal (atau melalui tombol **Pengaturan Bot** di halaman `export.php`), serta pastikan ekstensi `php_curl` aktif di XAMPP.
- **Knowledge Base Terpisah**: Folder Knowledge Base terpisah tidak tersedia dalam paket sumber awal; seluruh aturan bisnis, struktur data, alur 8 langkah, dan komponen fungsional diturunkan langsung dari 5 file desain Google Stitch pada folder `stitch_comprehensive_product_design_brief/`.
