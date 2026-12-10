# PRD — Sistem Pencatatan Agenda & Dokumentasi Kegiatan Harian
**BPVP Kendari (Balai Pelatihan Vokasi dan Produktivitas Kendari)**

| Atribut | Nilai |
|---|---|
| Versi Dokumen | 1.0 (MVP) |
| Status | Draft untuk review |
| Tipe Aplikasi | Web internal, mobile-first |
| Zona Waktu Sistem | `Asia/Makassar` (WITA) |

---

## 1. Ringkasan Produk & Tujuan

### 1.1 Ringkasan
Aplikasi web internal untuk mencatat agenda harian kantor (rapat, kunjungan tamu perusahaan, kegiatan lain) beserta dokumentasi foto ber-watermark waktu, yang diinput langsung dari HP oleh pegawai di lapangan/kantor.

### 1.2 Masalah yang Diselesaikan
- Notulensi rapat dan catatan kegiatan tersebar (WA, kertas, file pribadi) dan sulit dilacak.
- Foto dokumentasi tidak memiliki bukti waktu/kegiatan yang melekat pada gambar.
- Informasi lowongan kerja dari perusahaan yang berkunjung tidak terdata terstruktur, sehingga tim penempatan alumni kehilangan peluang.

### 1.3 Tujuan (Measurable)
| # | Tujuan | Indikator |
|---|---|---|
| G1 | Seluruh kegiatan harian tercatat di satu sistem | ≥ 90% kegiatan kantor tercatat dalam 1 bulan pertama |
| G2 | Input cepat dari HP | Agenda + 1 foto tersimpan ≤ 2 menit |
| G3 | Dokumentasi tervalidasi waktu | 100% foto memiliki watermark & `uploaded_at` |
| G4 | Data lowongan terstruktur | 100% kunjungan dengan info lowongan memiliki posisi, kuota, kualifikasi |

### 1.4 Target Pengguna
- **Staff/Pegawai BPVP Kendari** — pencatat utama, mayoritas via smartphone.
- **Admin** (Pengelola Sistem/Pimpinan) — pengawasan data, manajemen akun & master kategori.
- **Tim Pemberdayaan/Penempatan Alumni** — konsumen data lowongan (menggunakan akun Staff/Admin; tidak ada role khusus di MVP).

### 1.5 Tech Stack
| Layer | Teknologi |
|---|---|
| Framework | Laravel versi stabil terbaru (min. 12.x), PHP ≥ 8.2 (ikuti requirement PHP versi Laravel yang dipakai) |
| Auth scaffolding | Laravel Breeze (stack Blade) |
| Frontend | Blade + Tailwind CSS + Alpine.js (via Vite) |
| Database | MySQL 8 / MariaDB 10.6+ (`utf8mb4`) |
| Image Processing | Intervention Image v3 (driver GD; Imagick opsional) |
| Storage | Disk `public` (`storage/app/public`) + `php artisan storage:link` |

---

## 2. User Roles & Matriks Hak Akses

### 2.1 Definisi Role
- **staff** — membuat agenda, melihat seluruh daftar agenda (read-only untuk milik orang lain), mengubah/menghapus agenda miliknya sendiri.
- **admin** — akses penuh ke semua agenda, manajemen user, manajemen master kategori.

> Asumsi: Staff dapat **melihat** agenda staf lain (transparansi kegiatan kantor). Jika perlu dibatasi, cukup ubah `AgendaPolicy::view()`.

### 2.2 Matriks Hak Akses

| Resource / Aksi | Staff | Admin |
|---|:---:|:---:|
| Login / Logout / Ubah password sendiri | ✅ | ✅ |
| Lihat dashboard & daftar agenda | ✅ | ✅ |
| Lihat detail agenda | ✅ | ✅ |
| Buat agenda | ✅ | ✅ |
| Edit agenda milik sendiri | ✅ | ✅ |
| Edit agenda milik orang lain | ❌ | ✅ |
| Hapus agenda milik sendiri | ✅ | ✅ |
| Hapus agenda milik orang lain | ❌ | ✅ |
| Upload / hapus foto pada agenda sendiri | ✅ | ✅ |
| Upload / hapus foto pada agenda orang lain | ❌ | ✅ |
| Filter agenda per pegawai | ❌ | ✅ |
| Kelola user (tambah/edit/nonaktifkan/reset password) | ❌ | ✅ |
| Kelola master kategori | ❌ | ✅ |

### 2.3 Implementasi
- Kolom `users.role` (`enum: admin, staff`) + `users.is_active`.
- Middleware `EnsureUserIsActive` (logout paksa jika `is_active = false`) dan `role:admin` untuk route admin.
- `AgendaPolicy`:
  - `viewAny`, `view`, `create` → semua user aktif.
  - `update`, `delete` → `$user->isAdmin() || $agenda->user_id === $user->id`.
- Gate `manage-users`, `manage-categories` → admin saja.
- Admin **tidak dapat** menonaktifkan akun dirinya sendiri (cegah lock-out).

---

## 3. User Flow Utama

### 3.1 Flow: Login → Simpan Agenda

```mermaid
flowchart TD
    A[Buka aplikasi] --> B{Sudah login?}
    B -- Tidak --> C[Halaman Login: email + password]
    C --> D{Kredensial valid & akun aktif?}
    D -- Tidak --> C
    D -- Ya --> E[Dashboard Harian - agenda hari ini]
    B -- Ya --> E
    E --> F[Tombol + Tambah Agenda]
    F --> G[Form Informasi Umum<br/>tanggal/jam default now, judul, lokasi, kategori]
    G --> H{Kategori?}
    H -- Rapat --> I[Pimpinan, Peserta, Notulensi]
    H -- Tamu Perusahaan --> J[Perusahaan, Perwakilan, Kontak, Keperluan]
    J --> K{Toggle Ada Info Lowongan?}
    K -- Ya --> L[Repeater posisi: nama posisi, kuota, kualifikasi]
    K -- Tidak --> M
    L --> M
    H -- Kegiatan Lainnya --> N[Uraian & Hasil Kegiatan]
    I --> M[Dokumentasi Foto: kamera / galeri]
    N --> M
    M --> O[Submit]
    O --> P{Validasi server lolos?}
    P -- Tidak --> Q[Kembali ke form + pesan error, input & kategori dipertahankan]
    Q --> O
    P -- Ya --> R[DB Transaction: simpan agenda + detail + proses foto watermark]
    R --> S[Redirect ke Detail Agenda + flash sukses]
```

### 3.2 Langkah Rinci
1. **Login** — email + password. Akun nonaktif ditolak dengan pesan "Akun Anda dinonaktifkan, hubungi admin."
2. **Dashboard** — otomatis menampilkan agenda tanggal hari ini (WITA), urut jam ascending.
3. **Tambah Agenda** — tombol FAB (floating) di kanan bawah pada mobile, tombol biasa di desktop.
4. **Isi Informasi Umum** — field kategori menentukan section dinamis (Alpine.js `x-show`).
5. **Isi section kategori** — hanya section aktif yang dikirim & divalidasi.
6. **Tambah foto** — ambil dari kamera (`capture="environment"`) atau galeri; preview thumbnail sebelum submit, bisa dihapus dari antrean.
7. **Simpan** — tombol disabled + indikator loading selama upload untuk mencegah double submit.
8. **Hasil** — halaman detail agenda dengan foto ber-watermark.

### 3.3 Flow Pendukung
- **Edit agenda:** Detail → Edit → form terisi → simpan. Jika kategori diubah, data detail kategori lama dihapus (dengan konfirmasi di UI).
- **Hapus agenda:** Detail → Hapus → modal konfirmasi → soft delete.
- **Admin kelola user:** Menu Pengguna → Tambah/Edit/Nonaktifkan/Reset Password.

---

## 4. Spesifikasi Fungsional & Aturan Validasi Form Dinamis

### 4.1 F-01 Autentikasi
- Login via email + password (Breeze), "Ingat saya", rate limit 5 percobaan/menit per email+IP.
- Registrasi publik **dinonaktifkan**; akun hanya dibuat oleh Admin.
- User dapat mengubah password sendiri (halaman Profil).
- Session timeout mengikuti `SESSION_LIFETIME` (rekomendasi 480 menit).

### 4.2 F-02 Dashboard Harian
| Elemen | Spesifikasi |
|---|---|
| Default | `whereDate('started_at', today('Asia/Makassar'))` |
| Filter tanggal | Date picker tunggal; navigasi cepat "← Kemarin / Hari Ini / Besok →" |
| Pencarian | Keyword pada `title`, `location`, `agenda_guest_visits.company_name` |
| Filter kategori | Dropdown kategori aktif |
| Filter pegawai | Dropdown user (**admin saja**) |
| Kartu agenda | Jam, badge kategori (warna per kategori), judul, lokasi, nama penginput, jumlah foto, ikon 💼 jika ada info lowongan |
| Pagination | 15 item/halaman, query string dipertahankan |
| Empty state | "Belum ada agenda pada tanggal ini" + tombol Tambah Agenda |
| Ringkasan | Counter jumlah agenda per kategori pada tanggal terpilih |

### 4.3 F-03 Informasi Umum (semua kategori)

| Field | Input | Default | Validasi |
|---|---|---|---|
| `started_at` | `datetime-local` | waktu sekarang (WITA) | `required\|date` |
| `ended_at` | `datetime-local` | kosong | `nullable\|date\|after_or_equal:started_at` |
| `title` | text | — | `required\|string\|max:200` |
| `location` | text | — | `required\|string\|max:200` |
| `category_id` | select/radio card | — | `required\|exists:categories,id` + kategori `is_active = 1` |

### 4.4 F-04 Form Dinamis per Kategori

Logika form ditentukan oleh `categories.form_type` (`rapat`, `tamu`, `lainnya`), **bukan** nama kategori, sehingga admin dapat mengganti label tanpa merusak logika.

**Frontend (Alpine.js):**
- State `formType` di-update dari atribut `data-form-type` pada opsi kategori.
- Section non-aktif disembunyikan dengan `x-show` **dan** input di dalamnya diberi `:disabled="formType !== '...'"` agar tidak ikut terkirim.
- Saat validasi gagal, `formType` diinisialisasi dari `old('category_id')` sehingga section yang benar tetap terbuka.

**Backend:** `StoreAgendaRequest` / `UpdateAgendaRequest` me-resolve `form_type` di `prepareForValidation()`, lalu menerapkan `Rule::requiredIf()`.

#### A. Kategori `rapat`
| Field | Input | Validasi |
|---|---|---|
| `meeting.chairperson` | text | `required_if rapat\|string\|max:150` |
| `meeting.participants` | textarea (satu nama per baris) | `required_if rapat\|string\|max:5000` |
| `meeting.discussion` | textarea | `required_if rapat\|string\|max:20000` |
| `meeting.decisions` | textarea | `nullable\|string\|max:10000` |
| `meeting.follow_ups` | textarea | `nullable\|string\|max:10000` |

#### B. Kategori `tamu`
| Field | Input | Validasi |
|---|---|---|
| `guest.company_name` | text | `required_if tamu\|string\|max:200` |
| `guest.representative_name` | text | `required_if tamu\|string\|max:150` |
| `guest.representative_contact` | tel/text (HP/email) | `required_if tamu\|string\|max:100` |
| `guest.representative_position` | text | `nullable\|string\|max:100` |
| `guest.purpose` | textarea | `required_if tamu\|string\|max:5000` |
| `guest.has_job_vacancy` | toggle (boolean) | `boolean` |

**Sub-form lowongan** — tampil jika `has_job_vacancy = true`; berbentuk *repeater* (tombol "+ Tambah Posisi", maks 20 baris):

| Field | Validasi |
|---|---|
| `vacancies` | `required_if has_job_vacancy=1\|array\|min:1\|max:20` |
| `vacancies.*.position` | `required\|string\|max:150` |
| `vacancies.*.quota` | `required\|integer\|min:1\|max:9999` |
| `vacancies.*.qualifications` | `required\|string\|max:5000` |
| `vacancies.*.work_location` | `nullable\|string\|max:150` |
| `vacancies.*.deadline` | `nullable\|date` |

Jika toggle dimatikan saat edit, seluruh baris `job_vacancies` terkait dihapus.

#### C. Kategori `lainnya`
| Field | Input | Validasi |
|---|---|---|
| `other.description` | textarea | `required_if lainnya\|string\|max:20000` |
| `other.result` | textarea | `nullable\|string\|max:10000` |

#### Aturan Perubahan Kategori (Edit)
Dalam satu `DB::transaction`: hapus record detail kategori lama (dan `job_vacancies` bila ada) → simpan detail kategori baru. UI menampilkan peringatan sebelum ganti kategori: "Data detail kategori sebelumnya akan dihapus."

### 4.5 F-05 Dokumentasi Foto & Watermark

**Input:**
```html
<!-- Kamera -->
<input type="file" name="photos[]" accept="image/*" capture="environment">
<!-- Galeri (multiple) -->
<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
```
Dua tombol terpisah ("📷 Ambil Foto" & "🖼️ Pilih dari Galeri") karena atribut `capture` memaksa kamera di sebagian besar perangkat. Preview via `URL.createObjectURL`.

**Validasi:**
| Rule | Nilai |
|---|---|
| `photos` | `nullable\|array\|max:10` (per submit) |
| `photos.*` | `image\|mimes:jpg,jpeg,png,webp\|max:10240` (10 MB) |
| Batas total per agenda | 20 foto |
| Server | `upload_max_filesize=12M`, `post_max_size=128M`, `max_file_uploads=20` |

**Pipeline pemrosesan (`PhotoWatermarkService`):**
1. Baca file via Intervention Image v3 (auto-orient EXIF aktif → foto HP tidak miring).
2. `scaleDown(width: 1920)` — perkecil jika lebih besar, tidak memperbesar.
3. Gambar kotak latar hitam semi-transparan (opacity ±55%) di **pojok kiri bawah**.
4. Tulis teks putih (font TTF dibundel di `resources/fonts/`, mis. Inter/Roboto), ukuran font proporsional ±2.2% lebar gambar:
   ```
   Kamis, 10 Desember 2026
   14:35:12 WITA
   Oleh: {Nama Penginput}
   {Judul Kegiatan — dipotong maks 60 karakter + "…"}
   ```
5. Encode JPEG quality 80 → simpan ke `agenda-photos/{Y}/{m}/{uuid}.jpg`.
6. Buat thumbnail 400px → `agenda-photos/{Y}/{m}/thumbs/{uuid}.jpg`.
7. Simpan metadata ke `agenda_photos` termasuk `uploaded_at` (waktu server, **bukan** waktu dari klien/EXIF) dan `watermark_text`.

**Aturan:**
- Waktu watermark = waktu server saat upload (WITA), konsisten dengan kolom `uploaded_at`.
- Nama penginput = user yang **mengunggah** foto (`uploaded_by`), bukan pemilik agenda (relevan bila admin menambah foto).
- Watermark bersifat permanen; file asli tanpa watermark **tidak disimpan** di MVP.
- Judul agenda yang diubah kemudian **tidak** memperbarui watermark foto lama.
- Proses upload + DB dalam transaksi; jika pemrosesan gambar gagal, file yang sudah tertulis dihapus (cleanup) dan transaksi di-rollback.
- Hapus foto → hapus file utama + thumbnail dari disk.
- Penamaan file UUID; nama asli disimpan di kolom `original_name` hanya sebagai metadata.

### 4.6 F-06 Detail Agenda
- Menampilkan informasi umum, section detail sesuai kategori, tabel lowongan (jika ada), galeri foto (thumbnail → klik untuk ukuran penuh / lightbox Alpine.js).
- Footer metadata: dibuat oleh, `created_at`, terakhir diubah `updated_at`.
- Tombol Edit/Hapus hanya tampil jika `@can('update'/'delete', $agenda)`.

### 4.7 F-07 Manajemen User (Admin)
| Field | Validasi |
|---|---|
| `name` | `required\|string\|max:150` |
| `email` | `required\|email\|unique:users,email,{id}` |
| `nip` | `nullable\|string\|max:30\|unique:users,nip,{id}` |
| `position` (jabatan) | `nullable\|string\|max:100` |
| `role` | `required\|in:admin,staff` |
| `password` | create: `required\|min:8\|confirmed`; edit: `nullable` |
| `is_active` | `boolean` |

User **tidak dihapus permanen** (menjaga relasi agenda); gunakan nonaktifkan.

### 4.8 F-08 Master Kategori (Admin)
- Admin dapat mengubah `name`, `color`, `sort_order`, `is_active`.
- `form_type` **dikunci** pada 3 nilai (`rapat`, `tamu`, `lainnya`) dan di-seed; tambah kategori baru wajib memilih salah satu `form_type` (mis. "Rapat Koordinasi Eksternal" → `rapat`).
- Kategori yang sudah dipakai agenda tidak bisa dihapus, hanya dinonaktifkan.
- Seeder default: `Rapat` (rapat), `Tamu Perusahaan` (tamu), `Kegiatan Lainnya` (lainnya).

### 4.9 Kebutuhan Non-Fungsional (Ringkas)
| Aspek | Kriteria |
|---|---|
| Responsif | Optimal di lebar 360px; target sentuh ≥ 44px; satu kolom di mobile |
| Performa | Dashboard < 2 detik pada 4G; eager loading (`with(['user','category','photos'])`) untuk hindari N+1 |
| Keamanan | CSRF, Policy di setiap aksi, validasi MIME server-side, escape output Blade, HTTPS wajib di produksi |
| Waktu | `APP_TIMEZONE=Asia/Makassar`; tampilan tanggal locale `id` (Carbon) |
| Integritas | Soft delete untuk `agendas`; FK `restrictOnDelete` untuk `users` & `categories` |
| Backup | Backup harian DB + folder `storage/app/public/agenda-photos` |

### 4.10 Daftar Route (Ringkas)
| Method | URI | Aksi | Akses |
|---|---|---|---|
| GET | `/` | Redirect ke `/dashboard` | auth |
| GET | `/dashboard` | Dashboard harian + filter | auth |
| GET/POST | `/agendas`, `/agendas/create` | Resource agenda | auth + policy |
| GET/PUT/DELETE | `/agendas/{agenda}` , `/agendas/{agenda}/edit` | Resource agenda | auth + policy |
| POST | `/agendas/{agenda}/photos` | Tambah foto | policy update |
| DELETE | `/photos/{photo}` | Hapus foto | policy update agenda |
| * | `/admin/users` | Resource user | admin |
| * | `/admin/categories` | Resource kategori | admin |

---

## 5. Rancangan Struktur Database

### 5.1 ERD

```mermaid
erDiagram
    users ||--o{ agendas : "membuat"
    users ||--o{ agenda_photos : "mengunggah"
    categories ||--o{ agendas : "mengelompokkan"
    agendas ||--o| agenda_meetings : "detail rapat"
    agendas ||--o| agenda_guest_visits : "detail tamu"
    agendas ||--o| agenda_other_activities : "detail lainnya"
    agendas ||--o{ job_vacancies : "info lowongan"
    agendas ||--o{ agenda_photos : "dokumentasi"
```

### 5.2 Definisi Tabel

#### `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(150) | |
| email | VARCHAR(191) UNIQUE | |
| nip | VARCHAR(30) NULL UNIQUE | NIP pegawai |
| position | VARCHAR(100) NULL | Jabatan |
| role | ENUM('admin','staff') | default `staff` |
| is_active | BOOLEAN | default `true` |
| password | VARCHAR(255) | |
| last_login_at | TIMESTAMP NULL | |
| remember_token, timestamps | | |

#### `categories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| name | VARCHAR(100) | Label tampilan |
| slug | VARCHAR(100) UNIQUE | |
| form_type | ENUM('rapat','tamu','lainnya') | Penentu form dinamis |
| color | VARCHAR(20) | Kode warna badge (mis. `blue`) |
| sort_order | SMALLINT | |
| is_active | BOOLEAN | default `true` |
| timestamps | | |

#### `agendas`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT UNSIGNED PK | |
| user_id | FK → users.id | Pemilik/penginput, `restrictOnDelete` |
| category_id | FK → categories.id | `restrictOnDelete` |
| title | VARCHAR(200) | |
| location | VARCHAR(200) | |
| started_at | DATETIME | Waktu kegiatan (WITA) |
| ended_at | DATETIME NULL | |
| updated_by | FK → users.id NULL | Pengubah terakhir |
| timestamps, deleted_at | | Soft delete |

Index: `(started_at)`, `(user_id, started_at)`, `(category_id, started_at)`, FULLTEXT opsional `(title, location)`.

#### `agenda_meetings` (1:1)
| Kolom | Tipe |
|---|---|
| id | PK |
| agenda_id | FK UNIQUE → agendas.id, `cascadeOnDelete` |
| chairperson | VARCHAR(150) |
| participants | TEXT |
| discussion | LONGTEXT |
| decisions | TEXT NULL |
| follow_ups | TEXT NULL |
| timestamps | |

#### `agenda_guest_visits` (1:1)
| Kolom | Tipe |
|---|---|
| id | PK |
| agenda_id | FK UNIQUE → agendas.id, `cascadeOnDelete` |
| company_name | VARCHAR(200) — index |
| representative_name | VARCHAR(150) |
| representative_contact | VARCHAR(100) |
| representative_position | VARCHAR(100) NULL |
| purpose | TEXT |
| has_job_vacancy | BOOLEAN default `false` |
| timestamps | |

#### `job_vacancies` (1:N terhadap agenda bertipe tamu)
| Kolom | Tipe |
|---|---|
| id | PK |
| agenda_id | FK → agendas.id, `cascadeOnDelete` |
| position | VARCHAR(150) |
| quota | UNSIGNED INT |
| qualifications | TEXT |
| work_location | VARCHAR(150) NULL |
| deadline | DATE NULL |
| timestamps | |

> `job_vacancies` direlasikan ke `agenda_id` (bukan `agenda_guest_visits.id`) agar query lintas modul (mis. rekap lowongan untuk tim penempatan) sederhana.

#### `agenda_other_activities` (1:1)
| Kolom | Tipe |
|---|---|
| id | PK |
| agenda_id | FK UNIQUE → agendas.id, `cascadeOnDelete` |
| description | LONGTEXT |
| result | TEXT NULL |
| timestamps | |

#### `agenda_photos` (1:N)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | PK | |
| agenda_id | FK → agendas.id, `cascadeOnDelete` | |
| uploaded_by | FK → users.id, `restrictOnDelete` | Nama di watermark |
| path | VARCHAR(255) | File ber-watermark |
| thumbnail_path | VARCHAR(255) | |
| original_name | VARCHAR(255) NULL | |
| mime_type | VARCHAR(50) | |
| size_bytes | UNSIGNED INT | Ukuran setelah diproses |
| width, height | UNSIGNED SMALLINT | |
| watermark_text | TEXT | Teks persis yang ditempel |
| uploaded_at | DATETIME | Waktu server (WITA) |
| timestamps | | |

> Karena `agendas` memakai soft delete, `cascadeOnDelete` hanya berlaku saat force delete. File foto dihapus fisik hanya saat force delete (via model event / observer).

### 5.3 Model & Relasi Eloquent
```php
Agenda: belongsTo(User), belongsTo(Category),
        hasOne(AgendaMeeting), hasOne(AgendaGuestVisit), hasOne(AgendaOtherActivity),
        hasMany(JobVacancy), hasMany(AgendaPhoto)
User:   hasMany(Agenda), hasMany(AgendaPhoto, 'uploaded_by')
Category: hasMany(Agenda)
```
Casts: `started_at`, `ended_at`, `uploaded_at` → `datetime`; `has_job_vacancy`, `is_active` → `boolean`.

---

## 6. Kriteria Penerimaan (Acceptance Criteria) — MVP

### AC-01 Autentikasi & Akses
- [ ] Halaman `/register` tidak dapat diakses (404/redirect).
- [ ] User dengan `is_active = false` tidak bisa login dan sesi aktifnya terputus pada request berikutnya.
- [ ] Staff yang mengakses `/admin/*` menerima HTTP 403.
- [ ] Staff yang memanggil `PUT/DELETE /agendas/{id}` milik staf lain menerima HTTP 403 (diuji via Feature Test, bukan hanya UI).
- [ ] Tombol Edit/Hapus tidak tampil pada agenda milik orang lain untuk Staff.

### AC-02 Dashboard
- [ ] Tanpa filter, dashboard hanya menampilkan agenda dengan `started_at` = tanggal hari ini menurut WITA.
- [ ] Filter tanggal, pencarian keyword, dan filter kategori dapat dikombinasikan dan dipertahankan saat pindah halaman.
- [ ] Filter pegawai hanya muncul dan berfungsi untuk Admin.
- [ ] Tampilan dapat digunakan tanpa horizontal scroll pada lebar 360px.

### AC-03 Form Dinamis
- [ ] Memilih kategori `rapat` hanya menampilkan field rapat; `tamu` hanya field tamu; `lainnya` hanya field kegiatan lainnya.
- [ ] Field dari section tersembunyi tidak tersimpan di database.
- [ ] Field `started_at` terisi otomatis dengan waktu saat ini (WITA) pada form create.
- [ ] Toggle "Ada Info Lowongan Kerja?" menampilkan repeater posisi; submit dengan toggle aktif tanpa satu posisi pun ditolak dengan pesan error.
- [ ] Validasi gagal mengembalikan form dengan input lama, kategori yang sama terbuka, dan pesan error berbahasa Indonesia di bawah field terkait.
- [ ] Mengubah kategori saat edit menghapus data detail kategori lama dan menyimpan data kategori baru dalam satu transaksi.

### AC-04 Foto & Watermark
- [ ] Tombol "Ambil Foto" membuka kamera belakang di Android Chrome dan iOS Safari.
- [ ] File non-gambar atau > 10 MB ditolak dengan pesan error.
- [ ] Setiap foto tersimpan memiliki watermark terbaca di pojok kiri bawah berisi tanggal, jam (WITA), nama pengunggah, dan judul kegiatan.
- [ ] Waktu di watermark sama (selisih ≤ 1 menit) dengan kolom `uploaded_at`.
- [ ] Foto portrait dari HP tersimpan dengan orientasi benar.
- [ ] Foto lebih lebar dari 1920px di-resize; ukuran file hasil ≤ ±1 MB untuk foto kamera HP umum.
- [ ] Jika pemrosesan foto gagal, agenda tidak tersimpan setengah jadi dan tidak ada file yatim di storage.
- [ ] Menghapus foto menghapus file utama dan thumbnail.

### AC-05 Admin
- [ ] Admin dapat membuat user baru (role staff/admin), mengedit, menonaktifkan/mengaktifkan, dan reset password.
- [ ] Admin tidak bisa menonaktifkan akunnya sendiri.
- [ ] Kategori yang sudah dipakai tidak bisa dihapus; kategori nonaktif tidak muncul di form create tetapi tetap tampil pada agenda lama.
- [ ] Admin dapat mengedit dan menghapus agenda milik siapa pun.

### AC-06 Kualitas
- [ ] Feature test mencakup: policy agenda, validasi tiap kategori, toggle lowongan, upload foto (menggunakan `Storage::fake` & `UploadedFile::fake()->image()`).
- [ ] Tidak ada N+1 query pada dashboard (dicek dengan Laravel Debugbar/Telescope di dev).
- [ ] Seeder menghasilkan 1 admin default, 3 kategori default, dan data contoh (khusus env `local`).

---

## 7. Out of Scope (Ditunda Pasca-MVP)

| # | Fitur | Alasan Ditunda / Catatan |
|---|---|---|
| 1 | Export PDF notulensi & Excel rekap agenda/lowongan | Prioritas fase 2 — paling cepat memberi nilai berikutnya |
| 2 | Modul rekap lowongan khusus tim penempatan (status follow-up, pencocokan alumni) | Data sudah terstruktur di `job_vacancies`; UI menyusul |
| 3 | Master data perusahaan terpisah (normalisasi `company_name`) | MVP cukup teks bebas + index |
| 4 | Integrasi dengan sistem pemetaan lowongan / nominatif peserta BPVP | Butuh kesepakatan API/skema lintas sistem |
| 5 | Role tambahan (Pimpinan read-only, Tim Penempatan) | MVP cukup admin/staff |
| 6 | Penyimpanan foto asli tanpa watermark | Hemat storage; dapat ditambah untuk kebutuhan audit |
| 7 | Mode offline / PWA & sinkronisasi | Kompleksitas tinggi |
| 8 | Kompresi foto di sisi klien sebelum upload | Optimasi kuota data; MVP proses di server |
| 9 | Dukungan HEIC/HEIF dari galeri iPhone | Butuh Imagick + libheif |
| 10 | Geotagging/lokasi GPS pada foto | Pertimbangan privasi & izin |
| 11 | Notifikasi (email/WhatsApp) & pengingat agenda | |
| 12 | Kalender bulanan/mingguan & agenda berulang | Dashboard harian cukup untuk MVP |
| 13 | Tanda tangan digital notulensi & daftar hadir peserta (QR) | |
| 14 | Audit log detail (riwayat perubahan per field) | MVP: `updated_by` + timestamps |
| 15 | Lampiran non-foto (PDF, dokumen) | |
| 16 | SSO / login via akun pemerintah | |
