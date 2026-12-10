# Panduan CI/CD & Deploy KANDA ke AWS EC2 (Ubuntu)

Arsitektur yang digunakan:
- **Git & CI/CD:** GitHub + GitHub Actions ([.github/workflows/ci-cd.yml](.github/workflows/ci-cd.yml))
- **Server:** AWS EC2 Ubuntu (22.04 / 24.04) dengan Nginx + PHP 8.4-FPM + MariaDB di server yang sama
- **Alur Otomatis:** Setiap `git push origin main` -> GitHub Actions menjalankan seluruh PHPUnit tests + build Vite -> jika lulus, otomatis menyinkronkan `public/build` dan menjalankan `deploy/deploy.sh` di EC2 melalui SSH.

---

## Langkah 1: Push Proyek KANDA ke GitHub (dari Komputer Lokal)

1. Buat repository baru (disarankan **Private**) di GitHub, misalnya `kanda-bpvp-kendari`. Jangan centang "Add a README" atau ".gitignore".
2. Di terminal PowerShell pada folder `d:\MAGANGHUB_BPVP\KANDA`, jalankan:

```powershell
git init
git branch -M main
git add .
git commit -m "Initial commit: KANDA BPVP Kendari MVP + CI/CD"
git remote add origin https://github.com/USERNAME_ANDA/kanda-bpvp-kendari.git
git push -u origin main
```

> Catatan: File `.env`, `vendor/`, `node_modules/`, dan `public/build/` sudah otomatis diabaikan oleh `.gitignore` sehingga kredensial lokal tidak ikut terunggah.

---

## Langkah 2: Siapkan Security Group & Server EC2

### 2.1 Pastikan Inbound Rules Security Group EC2 di AWS Console
| Type | Protocol | Port | Source |
|---|---|---|---|
| SSH | TCP | 22 | IP Anda (dan GitHub Actions jika perlu / `0.0.0.0/0` dengan proteksi SSH key) |
| HTTP | TCP | 80 | `0.0.0.0/0` |
| HTTPS (opsional nanti) | TCP | 443 | `0.0.0.0/0` |

### 2.2 Login ke EC2 via SSH
```bash
ssh -i /path/ke/keypair-aws.pem ubuntu@IP_PUBLIK_EC2
```

### 2.3 Jalankan Script Instalasi Awal (1 Kali Saja)
Buat folder, clone repo, atau jalankan `setup-ec2.sh`:

1. Pasang Git dulu jika belum ada, atau langsung unduh & jalankan:
```bash
sudo apt-get update && sudo apt-get install -y git
sudo mkdir -p /var/www/kanda
sudo chown -R $USER:www-data /var/www/kanda
```

2. Clone repository GitHub ke `/var/www/kanda`:
   - **Jika repo Private:** buat **Deploy Key** (read-only) di EC2:
     ```bash
     ssh-keygen -t ed25519 -C "ec2-kanda-read" -f ~/.ssh/id_github_kanda -N ""
     cat ~/.ssh/id_github_kanda.pub
     ```
     Salin output `.pub` lalu tempel di GitHub repo Anda: **Settings -> Deploy keys -> Add deploy key**.
     Tambahkan ke `~/.ssh/config`:
     ```bash
     cat >> ~/.ssh/config <<'EOF'
     Host github.com
       IdentityFile ~/.ssh/id_github_kanda
       IdentitiesOnly yes
     EOF
     chmod 600 ~/.ssh/config
     ```
     Lalu clone via SSH:
     ```bash
     git clone git@github.com:USERNAME_ANDA/kanda-bpvp-kendari.git /var/www/kanda
     ```
   - **Jika repo Public:**
     ```bash
     git clone https://github.com/USERNAME_ANDA/kanda-bpvp-kendari.git /var/www/kanda
     ```

3. Jalankan script setup Nginx + PHP 8.4-FPM + MariaDB + Composer:
```bash
sudo bash /var/www/kanda/deploy/setup-ec2.sh
```

---

## Langkah 3: Konfigurasi Database, `.env`, dan Nginx di EC2

### 3.1 Buat Database & User MariaDB
```bash
sudo mysql <<'SQL'
CREATE DATABASE IF NOT EXISTS kanda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'kanda_user'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_DB_KUAT';
GRANT ALL PRIVILEGES ON kanda.* TO 'kanda_user'@'localhost';
FLUSH PRIVILEGES;
SQL
```

### 3.2 Buat File `.env` Production
```bash
cd /var/www/kanda
cp .env.example .env
nano .env
```
Sesuaikan nilai berikut di `.env`:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=http://IP_PUBLIK_EC2`
- `DB_DATABASE=kanda`
- `DB_USERNAME=kanda_user`
- `DB_PASSWORD=GANTI_PASSWORD_DB_KUAT`

Lalu jalankan inisialisasi pertama:
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link
chgrp -R www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache
```
> **Penting:** Setelah login pertama sebagai `admin@bpvpkendari.go.id` (`admin12345`), segera ubah password di menu **Profil & Password**!

### 3.3 Aktifkan Konfigurasi Nginx
```bash
sudo cp /var/www/kanda/deploy/nginx-kanda.conf /etc/nginx/sites-available/kanda
sudo ln -sf /etc/nginx/sites-available/kanda /etc/nginx/sites-enabled/kanda
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

---

## Langkah 4: Hubungkan GitHub Actions ke EC2 (SSH Key Khusus CI/CD)

### 4.1 Buat SSH Key Khusus Deploy (di EC2)
```bash
ssh-keygen -t ed25519 -C "github-actions-kanda" -f ~/.ssh/id_github_actions -N ""
cat ~/.ssh/id_github_actions.pub >> ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
cat ~/.ssh/id_github_actions
```
Salin **seluruh isi private key** (dari `-----BEGIN OPENSSH PRIVATE KEY-----` sampai `-----END OPENSSH PRIVATE KEY-----`), lalu hapus file private key sementara di EC2 (`rm ~/.ssh/id_github_actions`).

### 4.2 Tambahkan Repository Secrets di GitHub
Buka repo GitHub Anda -> **Settings -> Secrets and variables -> Actions -> New repository secret**, lalu tambahkan:

| Nama Secret | Nilai |
|---|---|
| `EC2_HOST` | IP Publik EC2 Anda (mis. `13.212.xx.xx`) |
| `EC2_USER` | `ubuntu` |
| `EC2_SSH_KEY` | Isi private key dari langkah 4.1 |
| `EC2_PORT` | `22` (opsional, default `22`) |
| `EC2_APP_PATH` | `/var/www/kanda` (opsional, default `/var/www/kanda`) |

---

## Langkah 5: Uji Auto-Deploy CI/CD

1. Buka tab **Actions** di GitHub, pilih workflow **KANDA CI/CD (Test, Build & Deploy to EC2)**, lalu klik **Run workflow** (atau lakukan `git push origin main`).
2. Pastikan job `Test PHPUnit & Build Vite Assets` lulus hijau (25 tests), diikuti `Deploy to AWS EC2` lulus hijau.
3. Akses `http://IP_PUBLIK_EC2` di browser!

---

## Lampiran: Pasang HTTPS Domain & Backup Harian (Saat Siap)

### Pasang HTTPS Gratis dengan Let's Encrypt (jika sudah punya domain)
1. Arahkan DNS A-Record domain (mis. `kanda.bpvpkendari.go.id`) ke IP Publik EC2.
2. Ubah `server_name _;` di `/etc/nginx/sites-available/kanda` menjadi `server_name kanda.bpvpkendari.go.id;` lalu `sudo systemctl reload nginx`.
3. Jalankan Certbot:
   ```bash
   sudo apt-get install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d kanda.bpvpkendari.go.id
   ```
4. Ubah `APP_URL=https://kanda.bpvpkendari.go.id` di `/var/www/kanda/.env`, lalu `php artisan config:cache`.

### Cron Backup Harian Database & Foto (PRD 4.9)
Tambahkan di `crontab -e` pada EC2 (berjalan setiap pukul 02.00 WITA):
```cron
0 2 * * * mkdir -p /var/backups/kanda && mysqldump -u kanda_user -p'GANTI_PASSWORD_DB_KUAT' kanda | gzip > /var/backups/kanda/db-$(date +\%F).sql.gz && tar -czf /var/backups/kanda/photos-$(date +\%F).tar.gz -C /var/www/kanda/storage/app/public agenda-photos && find /var/backups/kanda -type f -mtime +14 -delete
```
