# Memasang Catatan Gurun di hPanel (Hostinger)

Paket: **`catatan-gurun-hpanel.zip`**. Berisi aplikasi + server login (PHP). Butuh paket hosting yang punya **PHP 8.1+** dan **MySQL** (semua paket Hostinger Web Hosting sudah ada).

---

## 1. Buat database MySQL

1. Masuk **hPanel** → pilih website/domain-mu.
2. Menu **Database** → **Manajemen** (MySQL Databases).
3. Isi **Nama database**, **Nama pengguna**, dan **Password** → klik **Buat**.
4. **Catat** tiga hal yang tampil di daftar (lengkap dengan awalan `u…_`):
   - Nama database, mis. `u123456789_catatan`
   - Nama pengguna, mis. `u123456789_admin`
   - Password yang kamu buat

> Tidak perlu membuat tabel. Aplikasi membuatnya sendiri saat pertama dibuka.

## 2. Unggah file

1. hPanel → **File** → **File Manager** → buka folder **`public_html`**.
   - Ingin di alamat khusus, mis. `domainmu.com/catatan`? Buat folder `catatan` di dalam `public_html` dan unggah ke sana.
2. Klik **Upload** → pilih `catatan-gurun-hpanel.zip`.
3. Klik kanan file zip → **Extract** → ekstrak ke folder yang sama. Setelah itu, file zip boleh dihapus.
4. Pastikan isinya seperti ini (file `.htaccess` mungkin tersembunyi; aktifkan *Show hidden files*):

   ```
   public_html/
   ├── index.html   sw.js   manifest.json   .htaccess   panduan-tema.md
   ├── icons/
   ├── tema-contoh/
   └── api/
       ├── index.php   config.sample.php   .htaccess
   ```

## 3. Isi konfigurasi database

1. Di File Manager buka folder **`api`**.
2. Klik kanan **`config.sample.php`** → **Copy** → beri nama **`config.php`**.
3. Klik kanan `config.php` → **Edit**, isi dengan data dari langkah 1:

   ```php
   'db_host' => 'localhost',
   'db_name' => 'u123456789_catatan',
   'db_user' => 'u123456789_admin',
   'db_pass' => 'password-database-kamu',
   'allow_register' => true,
   ```
4. **Simpan**.

## 4. Aktifkan HTTPS

hPanel → **Keamanan** → **SSL** → pastikan SSL **aktif** untuk domainmu (gratis di Hostinger).
Login dan instalasi aplikasi di HP butuh `https://`.

## 5. Coba

1. Buka `https://domainmu.com` (atau `https://domainmu.com/catatan`).
2. Muncul layar **Catatan Gurun** → tab **Daftar** → isi nama, email, password (min. 8 karakter) → **Buat akun**.
3. Selesai! Buka alamat yang sama di HP, **Masuk** dengan akun itu, dan datanya akan sama.

**Cek cepat server:** buka `https://domainmu.com/api/index.php?a=status`
- Muncul `{"allowRegister":true}` → server siap.
- Muncul pesan tentang `config.php` atau database → ulangi langkah 3 (biasanya nama/password database salah ketik).

## 6. (Disarankan) Tutup pendaftaran

Setelah akunmu (dan keluarga) dibuat, edit `api/config.php`:

```php
'allow_register' => false,
```

Sekarang orang lain yang membuka situsmu tidak bisa membuat akun. Tab "Daftar" otomatis hilang.

---

## Pindahkan data lama dari HP / GitHub Pages

Data di versi lama (arifsy23.github.io) **tidak otomatis pindah**, karena alamatnya berbeda.

1. Di versi lama: ⚙️ **Pengaturan** → **💾 Backup** → kirim file-nya ke perangkat yang akan dipakai.
2. Di versi hPanel: masuk akun → ⚙️ **Pengaturan** → **📂 Pulihkan** → pilih file backup.
3. Data langsung tersinkron ke akunmu dan muncul di semua perangkat.

## Cara kerja & keamanan (ringkas)

- Data tetap tersimpan di perangkat, jadi aplikasi **tetap jalan saat offline**. Begitu online, perubahan dikirim otomatis (ikon ☁️ di kanan atas: hijau = tersinkron, kuning = sedang mengirim, merah = belum).
- Mengedit di HP dan laptop bersamaan aman: perubahan digabung per catatan, yang terbaru dipakai.
- Password disimpan dalam bentuk *hash* (tidak bisa dibaca, termasuk oleh pemilik server). Login dikunci 15 menit setelah 8 kali salah password.
- Tema kustom (wallpaper SVG) **tidak** ikut tersinkron karena ukurannya besar. Upload ulang di tiap perangkat.
- **Lupa password** belum ada (butuh pengiriman email). Untuk sementara, ganti lewat ⚙️ Pengaturan → 🔑 Password selagi masih masuk di salah satu perangkat.

## Memperbarui aplikasi nanti

Unggah ulang file yang berubah (biasanya `index.html` dan `sw.js`) ke tempat yang sama. **Jangan timpa `api/config.php`**.
