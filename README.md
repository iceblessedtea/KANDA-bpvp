# KANDA: Sistem Pencatatan Agenda & Dokumentasi Kegiatan Harian

Aplikasi web internal **mobile-first** untuk **BPVP Kendari (Balai Pelatihan Vokasi dan Produktivitas Kendari)** guna mencatat agenda harian kantor (rapat, kunjungan tamu perusahaan, dan kegiatan lainnya), mendata informasi lowongan kerja mitra industri secara terstruktur, serta mengarsipkan dokumentasi foto dengan watermark waktu server (WITA) secara otomatis.

## Latar Belakang & Manfaat (Usefulness)

Sebelum adanya KANDA, catatan kegiatan harian di lapangan menghadapi tiga kendala utama:
1. **Catatan tersebar:** notulensi rapat dan laporan kegiatan tercecer di grup WhatsApp, kertas, atau file pribadi sehingga sulit ditelusuri kembali.
2. **Foto tanpa bukti waktu:** dokumentasi lapangan tidak memuat stempel waktu, nama pengunggah, maupun konteks kegiatan pada gambar.
3. **Peluang lowongan terlewat:** informasi lowongan kerja dari perusahaan yang berkunjung belum tercatat terstruktur untuk ditindaklanjuti tim penempatan alumni.

### Nilai Guna KANDA per Pengguna
- **Pegawai / Staff:** input agenda + foto langsung dari kamera HP di lokasi kegiatan, riwayat kegiatan pribadi tersusun rapi pada kalender bulanan.
- **Pimpinan / Admin:** visibilitas penuh atas seluruh kegiatan pegawai per tanggal (termasuk membuka tanggal kemarin atau bulan sebelumnya), filter per pegawai/kategori, serta manajemen akun dan master kategori.
- **Tim Pemberdayaan & Penempatan Alumni:** data lowongan kerja dari kunjungan mitra perusahaan tercatat terstruktur (nama posisi, kuota, kualifikasi, lokasi penempatan, batas waktu lamaran).

## Fitur Utama (MVP)

- **Autentikasi Internal:** login email + password, rate limit 5 percobaan/menit, registrasi publik dinonaktifkan (akun dibuat oleh Admin), middleware paksa logout untuk akun nonaktif, dan ubah password mandiri.
- **Dashboard Kalender Bulanan:** navigasi bulan, penanda jumlah agenda riil per tanggal, klik tanggal untuk melihat daftar kronologis agenda (WITA), pencarian judul/lokasi/nama perusahaan, filter kategori, dan filter pegawai (khusus Admin).
- **Batasan Akses Berbasis Role:**
  - **Staff:** hanya melihat, mengubah, dan menghapus agenda yang diinput sendiri.
  - **Admin:** melihat, mengubah, dan menghapus seluruh agenda dari semua pegawai, serta mengelola pengguna dan master kategori.
- **Form Dinamis per Kategori (`form_type`):**
  - **Rapat (`rapat`):** pimpinan rapat, daftar peserta, pembahasan/notulensi, keputusan, tindak lanjut.
  - **Tamu Perusahaan (`tamu`):** nama perusahaan, perwakilan, jabatan, kontak, keperluan, serta toggle **Ada Info Lowongan Kerja?** dengan repeater hingga 20 posisi.
  - **Kegiatan Lainnya (`lainnya`):** uraian dan hasil kegiatan.
- **Dokumentasi Foto & Watermark Server-Side:**
  - Input terpisah untuk **Ambil Foto (Kamera)** (`capture="environment"`) dan **Pilih dari Galeri** (multiple).
  - Pemrosesan otomatis oleh `PhotoWatermarkService` (Intervention Image v3 + GD): auto-orient EXIF, resize `scaleDown(width: 1920)`, kotak latar hitam semi-transparan di pojok kiri bawah, teks putih (tanggal, jam WITA server, `Oleh: {Nama Pengunggah}`, judul kegiatan maks 60 karakter), JPEG quality 80 + thumbnail 400px.
  - Transaksi database atomik dengan pembersihan file otomatis (*rollback cleanup*) jika terjadi kegagalan olah gambar.
- **Antarmuka Mobile-First & Tema Terang/Gelap:** optimal di layar `360px`, dukungan keyboard penuh (`Tab`, `Enter`, `Escape`), serta toggle mode terang dan gelap.

## Tech Stack

| Layer | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP 8.4+), `Asia/Makassar` (WITA), locale `id` |
| Frontend | Blade + Tailwind CSS v4 + Alpine.js (via Vite 8) |
| Database | MariaDB 10.6+ / MySQL 8 (`utf8mb4`) |
| Image Processing | Intervention Image v3 (GD driver + auto-orient EXIF) |
| Testing | PHPUnit 12 (25 Feature & Unit Tests, 140 Assertions) |
| CI/CD & Hosting | GitHub Actions -> AWS EC2 Ubuntu (Nginx + PHP-FPM + MariaDB) |

## Instalasi Lokal (Pengembangan)

```bash
# 1. Clone repository
git clone https://github.com/iceblessedtea/KANDA-bpvp.git
cd KANDA-bpvp

# 2. Pasang dependensi PHP & Node
composer install
npm install

# 3. Salin konfigurasi lingkungan & generate key
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database pada `.env` lokal (`DB_DATABASE=kanda`, `APP_ENV=local`, `APP_DEBUG=true`), lalu jalankan:

```bash
# 4. Migrasi, seeder, symlink storage, dan build aset
php artisan migrate --seed
php artisan storage:link
npm run build

# 5. Jalankan server lokal
php artisan serve
```

### Akun Default Seeder
- **Admin (semua environment):** `admin@bpvpkendari.go.id` / `admin12345` *(segera ganti di production)*
- **Staff Contoh (khusus `APP_ENV=local`):**
  - `staff@bpvpkendari.go.id` / `staff12345`
  - `pemberdayaan@bpvpkendari.go.id` / `staff12345`

## Pengujian Otomatis

```bash
vendor/bin/phpunit --testdox
```

Cakupan pengujian meliputi autentikasi & policy (`AuthAccessTest`), kalender & filter tanpa N+1 (`DashboardTest`), form dinamis & transaksi ganti kategori (`AgendaDynamicFormTest`), olah foto watermark & rollback (`PhotoWatermarkTest`), serta manajemen user & kategori admin (`AdminManagementTest`).

## Deployment ke AWS EC2 (CI/CD)

Panduan lengkap instalasi awal Ubuntu EC2, Nginx, MariaDB, dan konfigurasi GitHub Actions Secrets tersedia pada [DEPLOY-EC2.md](DEPLOY-EC2.md).

---

## Cara Generate Presentasi menjadi PowerPoint (`.pptx`)

Materi slide presentasi proyek ini telah disiapkan pada file [PRESENTASI-KANDA.md](PRESENTASI-KANDA.md) dengan format standar **Marp Markdown** (dipisahkan oleh `---` antar slide dan dilengkapi catatan pembicara). Anda dapat mengubahnya menjadi file PowerPoint (`.pptx`) dengan salah satu dari 3 cara berikut:

### Opsi 1: Generate Otomatis via Marp CLI (Paling Cepat, 1 Perintah)
Pastikan Node.js sudah terpasang, lalu jalankan perintah berikut di terminal folder proyek:

```bash
# Hasilkan file PowerPoint (.pptx)
npx @marp-team/marp-cli PRESENTASI-KANDA.md --pptx --allow-local-files --no-stdin -o Presentasi-KANDA.pptx

# Opsional: Hasilkan PowerPoint yang teks & elemennya bisa diedit (membutuhkan LibreOffice)
npx @marp-team/marp-cli PRESENTASI-KANDA.md --pptx --pptx-editable --allow-local-files --no-stdin -o Presentasi-KANDA-Editable.pptx

# Opsional: Export ke PDF
npx @marp-team/marp-cli PRESENTASI-KANDA.md --pdf --allow-local-files --no-stdin -o Presentasi-KANDA.pdf
```

### Opsi 2: Menggunakan Ekstensi VS Code (Marp for VS Code)
1. Pasang ekstensi **Marp for VS Code** (`marp-team.marp-vscode`).
2. Buka file `PRESENTASI-KANDA.md`.
3. Klik ikon Marp di pojok kanan atas editor -> pilih **Export Slide Deck...** -> pilih format **PowerPoint document (`.pptx`)**.

### Opsi 3: Import ke Microsoft PowerPoint / Gamma / Canva (Jika Ingin Desain Custom)
- **Microsoft PowerPoint (Outline):** Salin isi tiap slide dari `PRESENTASI-KANDA.md` atau konversi ke `.docx` via Pandoc (`pandoc PRESENTASI-KANDA.md -o Presentasi-KANDA.pptx`), lalu terapkan tema template resmi BPVP Kendari di menu **Design -> Themes**.
- **Gamma.app / Canva Docs to Decks:** Klik *Paste in text*, tempel seluruh isi `PRESENTASI-KANDA.md` (hapus blok YAML frontmatter di bagian paling atas), pilih opsi *Card-by-card* berdasarkan pemisah `---`, lalu export sebagai `.pptx`.
