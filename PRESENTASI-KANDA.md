---
marp: true
theme: default
paginate: true
size: 16:9
backgroundColor: #F7F6F2
color: #182230
style: |
  section {
    font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
    padding: 48px 56px;
    border-top: 6px solid #12314C;
  }
  h1 {
    color: #12314C;
    font-size: 2.1rem;
    margin-bottom: 0.4rem;
  }
  h2 {
    color: #12314C;
    font-size: 1.55rem;
    border-bottom: 2px solid #E2DFD7;
    padding-bottom: 0.3rem;
    margin-bottom: 0.9rem;
  }
  strong {
    color: #12314C;
  }
  code {
    background: #EFECE4;
    color: #12314C;
    padding: 2px 6px;
    border-radius: 4px;
  }
  table {
    font-size: 0.82rem;
    width: 100%;
    border-collapse: collapse;
  }
  th {
    background: #12314C;
    color: #FFFFFF;
  }
  td, th {
    border: 1px solid #D6D2C7;
    padding: 8px 10px;
  }
  blockquote {
    border-left: 4px solid #B85D19;
    background: #FFFFFF;
    padding: 12px 16px;
    margin: 14px 0;
    color: #334155;
  }
---

<!-- _class: lead -->
![w:96](public/images/logo-kanda.png)

# KANDA
### Sistem Pencatatan Agenda & Dokumentasi Kegiatan Harian
**BPVP Kendari (Balai Pelatihan Vokasi dan Produktivitas Kendari)**

Aplikasi Web Internal Mobile-First | Zona Waktu WITA (`Asia/Makassar`)

<!--
Speaker Notes:
Perkenalkan KANDA sebagai aplikasi web internal mobile-first untuk BPVP Kendari yang dirancang khusus agar pegawai dapat mencatat rapat, kunjungan perusahaan, dan dokumentasi lapangan langsung dari smartphone.
-->

---

## 1. Masalah yang Sering Terjadi di Lapangan

Sebelum KANDA dibangun, dokumentasi kegiatan harian menghadapi 3 kendala operasional:

1. **Catatan kegiatan tersebar**
   Notulensi rapat dan laporan kegiatan tercecer di grup WhatsApp, catatan kertas, atau file pribadi sehingga sulit dicari ulang saat dibutuhkan pimpinan.
2. **Foto dokumentasi tanpa bukti waktu melekat**
   Foto di galeri HP rawan tercampur tanggalnya dan tidak menunjukkan keterangan kegiatan atau nama pengunggah secara permanen pada gambar.
3. **Informasi lowongan kerja mitra belum terstruktur**
   Saat perusahaan berkunjung ke BPVP Kendari dan membawa info rekrutmen, detail posisi, kuota, dan kualifikasi sering hanya tersimpan sebagai pesan singkat.

<!--
Speaker Notes:
Tekankan bahwa KANDA lahir dari masalah nyata sehari-hari di kantor dan bengkel pelatihan, bukan sekadar sistem administrasi tambahan.
-->

---

## 2. Solusi KANDA: Satu Tempat untuk Catatan & Bukti Lapangan

> Mencatat agenda harian, notulensi, info lowongan mitra, dan foto ber-watermark waktu langsung dari HP dalam satu alur cepat.

| Aspek | Sebelum KANDA | Dengan KANDA |
|---|---|---|
| Penyimpanan catatan | Tersebar di WA / kertas / file lokal | Terpusat di kalender & database kantor |
| Bukti foto lapangan | Foto mentah tanpa keterangan | Watermark otomatis waktu server WITA, pengunggah, & judul |
| Info lowongan mitra | Pesan teks bebas, sulit direkap | Form terstruktur: posisi, kuota, kualifikasi, lokasi, deadline |
| Pemantauan pimpinan | Harus tanya satu per satu ke staf | Admin klik tanggal di kalender untuk melihat semua kegiatan |

<!--
Speaker Notes:
Gunakan tabel perbandingan ini untuk langsung memperlihatkan nilai guna (usefulness) sebelum masuk ke rincian fitur.
-->

---

## 3. Nilai Guna (Usefulness) bagi Setiap Peran

### Bagi Staff / Pegawai Lapangan
- **Input cepat dari smartphone** (optimal di lebar layar `360px`, tombol sentuh besar).
- **Kamera langsung terbuka** (`Ambil Foto`) atau pilih banyak foto dari galeri sekaligus.
- **Kalender pribadi yang rapi:** staf melihat catatan yang ia input sendiri per tanggal tanpa tercampur catatan orang lain.

### Bagi Pimpinan / Admin
- **Monitoring menyeluruh berbasis kalender:** klik tanggal hari ini, kemarin, atau bulan lalu untuk melihat daftar seluruh kegiatan semua staf.
- **Filter cepat:** cari berdasarkan judul, lokasi, nama perusahaan, kategori, atau pegawai tertentu.
- **Kontrol penuh:** kelola akun pegawai (aktif/nonaktif, reset password) dan master kategori.

### Bagi Tim Pemberdayaan & Penempatan Alumni
- Kunjungan perusahaan yang membawa info lowongan langsung ditandai **Info Lowongan** lengkap dengan tabel posisi, kuota, kualifikasi, dan batas lamaran.

<!--
Speaker Notes:
Soroti pembagian privasi & visibilitas yang jelas: staf fokus pada pekerjaannya sendiri, sementara admin/pimpinan punya visibilitas penuh lintas pegawai.
-->

---

## 4. Alur Penggunaan Sehari-hari (Target <= 2 Menit)

1. **Login akun pegawai** (registrasi publik ditutup; akun dibuat oleh Admin).
2. **Buka Kalender Agenda** (otomatis menampilkan tanggal hari ini WITA).
3. **Klik "Tambah Agenda"**, waktu mulai otomatis terisi jam WITA saat ini.
4. **Pilih Kategori** -> formulir otomatis menyesuaikan isiannya:
   - **Rapat:** pimpinan, peserta, pembahasan, keputusan, tindak lanjut.
   - **Tamu Perusahaan:** perusahaan, perwakilan, kontak, keperluan + toggle **Info Lowongan Kerja** (bisa tambah hingga 20 posisi).
   - **Kegiatan Lainnya:** uraian dan hasil kegiatan.
5. **Ambil foto dari kamera / galeri** -> klik **Simpan Agenda** -> foto otomatis diberi watermark & tersimpan di halaman detail.

<!--
Speaker Notes:
Jelaskan bahwa form dinamis membuat staf tidak perlu mengisi kolom yang tidak relevan, sehingga pencatatan di sela rapat atau kunjungan bisa selesai kurang dari 2 menit.
-->

---

## 5. Fitur Dokumentasi Foto & Watermark Otomatis

Setiap foto yang diunggah diproses langsung di server (`PhotoWatermarkService`):

- **Anti-miring (EXIF Auto-Orient):** foto portrait dari kamera HP otomatis tegak.
- **Hemat ruang penyimpanan:** foto > 1920px di-resize proporsional + dibuatkan thumbnail `400px` agar loading galeri cepat di jaringan 4G.
- **Watermark permanen di pojok kiri bawah** menggunakan **waktu server WITA** (bukan jam HP yang bisa diubah):
  ```text
  Kamis, 10 Desember 2026
  14:35:12 WITA
  Oleh: Nama Pengunggah
  Judul Kegiatan (maks 60 karakter)
  ```
- **Aman dari data setengah jadi:** jika pemrosesan foto gagal, transaksi database dibatalkan dan file sementara otomatis dihapus.

<!--
Speaker Notes:
Poin penting untuk pimpinan: stempel waktu berasal dari server (WITA) sehingga integritas bukti dokumentasi lebih terjamin.
-->

---

## 6. Gambaran Teknis Singkat (Arsitektur)

Aplikasi dibangun dengan stack yang stabil, ringan, dan mudah dipelihara jangka panjang:

| Komponen | Pilihan Teknologi | Alasan Teknis |
|---|---|---|
| Framework | **Laravel 13 (PHP 8.4+)** | Standar industri, kuat pada autentikasi, policy, & validasi |
| Antarmuka | **Blade + Tailwind CSS v4 + Alpine.js** | Ringan di HP, tanpa kompleksitas SPA berat, dukung mode terang/gelap |
| Database | **MariaDB (`utf8mb4`)** | Relasional, mendukung soft delete & integritas foreign key |
| Olah Gambar | **Intervention Image v3 (GD)** | Resize, EXIF orientasi, & watermark TTF langsung di server |
| Kualitas Kode | **PHPUnit (25 tests, 140 assertions)** | Memastikan hak akses, validasi dinamis, & watermark selalu terjaga |

<!--
Speaker Notes:
Bagian teknis dibuat ringkas: fokus pada alasan kenapa stack ini dipilih (ringan di HP, mudah dipelihara tim internal, dan teruji otomatis).
-->

---

## 7. Keamanan & Kontrol Akses

- **Tidak ada registrasi publik:** halaman `/register` dinonaktifkan (`404`); hanya Admin yang dapat membuat akun pegawai.
- **Proteksi akun nonaktif:** jika pegawai dinonaktifkan Admin, sesi aktifnya otomatis terputus pada request berikutnya (`EnsureUserIsActive`).
- **Otorisasi di level server (`AgendaPolicy`):**
  - Staff tidak bisa melihat, mengedit, atau menghapus agenda staf lain (HTTP `403`), baik di tampilan maupun akses URL langsung.
  - Admin tidak bisa menonaktifkan akunnya sendiri (mencegah *lock-out*).
- **Integritas data:** penghapusan agenda memakai *soft delete*, kategori yang sudah dipakai tidak bisa dihapus (hanya dinonaktifkan), dan pencarian kalender bebas N+1 query.

<!--
Speaker Notes:
Tekankan bahwa keamanan tidak hanya menyembunyikan tombol di tampilan, tetapi diverifikasi lewat Policy dan Feature Test di sisi server.
-->

---

## 8. Infrastruktur Cloud & CI/CD Otomatis (AWS EC2)

Pembaruan aplikasi berjalan otomatis melalui **GitHub Actions -> AWS EC2 (Ubuntu)**:

1. Developer melakukan `git push` ke branch `main`.
2. **Continuous Integration (CI):** GitHub Actions menjalankan seluruh 25 PHPUnit tests dan build aset frontend (`Vite`). Jika ada test gagal, deploy otomatis dibatalkan.
3. **Continuous Deployment (CD):** aset hasil build dikirim aman via `rsync` over SSH, lalu `deploy.sh` menjalankan migrasi database, cache optimasi, reload `PHP-FPM`, dan health check `/up`.
4. **Data aman saat update:** file `.env` dan seluruh foto dokumentasi di `storage/` tidak tertimpa saat deploy.

<!--
Speaker Notes:
Sampaikan bahwa dengan CI/CD ini, perbaikan fitur atau bug ke depan bisa dirilis cepat tanpa downtime panjang dan tanpa risiko merusak fitur lama.
-->

---

## 9. Dampak & Rencana Pengembangan Selanjutnya

### Dampak Langsung MVP
- Seluruh aktivitas harian BPVP Kendari terekam dalam kalender digital yang mudah ditelusuri.
- Bukti foto kegiatan tervalidasi waktu WITA secara seragam.
- Informasi lowongan kerja dari mitra industri siap dimanfaatkan tim penempatan alumni.

### Roadmap Fase 2 (Siap Dikembangkan di Atas Fondasi MVP)
1. **Export PDF Notulensi & Excel Rekap** agenda harian dan daftar lowongan kerja.
2. **Dashboard Khusus Penempatan Alumni** untuk melacak status tindak lanjut lowongan mitra.
3. **HTTPS Domain Resmi & Backup Harian Otomatis** database serta arsip foto dokumentasi.

**Terima kasih.** Silakan mencoba demo langsung di server EC2 KANDA.

<!--
Speaker Notes:
Tutup presentasi dengan mengajak audiens melihat demo langsung (login Admin vs Staff, klik kalender kemarin/hari ini, tambah agenda dengan info lowongan dan foto watermark).
-->
