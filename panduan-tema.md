# Panduan Membuat Tema untuk Aplikasi "Catatan Gurun"

> **Untuk AI yang membaca file ini:** tolong buatkan **satu file SVG** yang menjadi tema
> (wallpaper + palet warna) untuk aplikasi catatan di HP. Ikuti semua aturan di bawah.
> Balas **hanya dengan kode SVG lengkap** dalam satu blok kode, tanpa penjelasan panjang,
> supaya pengguna bisa langsung menyimpannya sebagai file `.svg`.

**Tema yang diinginkan pengguna:** _(tulis di sini, mis. "pantai senja dengan ombak bergerak", "hutan pinus berkabut", "kota malam neon", "taman sakura")_

---

## 1. Tentang aplikasinya

Aplikasi catatan, to-do, pengingat, dan pencatatan kendaraan. Tampilannya tenang, ramah, gaya
ilustrasi datar (flat illustration) dengan sudut membulat. Layar berbentuk potret seperti HP.

Wallpaper dipasang **di belakang seluruh layar**, dan bagian atasnya juga dipakai sebagai
gambar kartu besar di beranda. Di atas wallpaper ada: judul sapaan di bagian atas, deretan
tanggal, lalu kartu-kartu catatan berwarna polos.

## 2. Aturan teknis SVG (wajib)

1. Elemen akar: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 900" preserveAspectRatio="xMidYMid slice">`
2. **Ukuran potret 420 × 900.** Isi seluruh area (jangan ada bagian transparan).
3. **Komposisi:**
   - **0–300 px teratas**: langit / pemandangan utama yang paling menarik (bagian ini juga jadi gambar kartu beranda). Teks judul putih/terang akan ada di 0–90 px, jadi area itu sebaiknya agak gelap atau polos agar teks terbaca.
   - **300–900 px**: lebih tenang dan polos (gradien lembut, tekstur halus), karena tertutup kartu catatan. Jangan taruh detail penting di sini.
4. **Animasi boleh, tapi halus dan pelan**, memakai CSS `@keyframes` di dalam `<style>` di SVG
   (atau SMIL `<animate>`). Contoh: awan bergeser, ombak naik-turun, bintang berkelip,
   daun bergoyang, matahari berdenyut. Durasi 4–20 detik, `infinite`, tidak berkedip cepat.
5. **DILARANG** (akan dibuang otomatis oleh aplikasi):
   `<script>`, atribut `on...` (onclick, onload), `<foreignObject>`, `<image>` dari URL luar,
   font dari internet, `@import`, tautan ke file lain. Semua harus berupa bentuk vektor di dalam file.
6. Ukuran file sebaiknya **di bawah 300 KB** (maksimal 1 MB).
7. Gaya: warna harmonis, tidak terlalu ramai, nyaman dilihat lama.

## 3. Palet warna (wajib, di dalam `<metadata>`)

Taruh **JSON** di dalam elemen `<metadata id="tema">` tepat setelah tag `<svg>` pembuka.
Semua warna dalam format hex `#rrggbb`. Pastikan kontras teks cukup (teks gelap di kartu terang,
atau teks terang di kartu gelap).

```json
{
  "nama": "Nama Tema",
  "mode": "light",
  "warna": {
    "kartu":  "#fdf4bd",
    "garis":  "#ead57c",
    "teks":   "#3b2a1c",
    "teks2":  "#8b7650",
    "judul":  "#ffffff",
    "nav":    "#4a3424",
    "tombol": "#8c7a2e",
    "aktif":  "#e8c94e",
    "aksen":  "#f08a2c"
  }
}
```

| Kunci | Dipakai untuk |
|---|---|
| `mode` | `"light"` jika kartu berwarna terang, `"dark"` jika kartu berwarna gelap |
| `kartu` | Latar kartu catatan, form, kolom input |
| `garis` | Garis tepi kartu dan bayangan tipis (sedikit lebih gelap dari `kartu`) |
| `teks` | Teks utama di atas kartu |
| `teks2` | Teks sekunder / keterangan kecil |
| `judul` | Teks sapaan & jam di atas wallpaper (biasanya putih) |
| `nav` | Latar bilah navigasi bawah (warna gelap/kuat) |
| `tombol` | Tombol bulat di bilah navigasi |
| `aktif` | Tombol navigasi yang sedang dipilih |
| `aksen` | Sorotan: centang selesai, saklar aktif, pengingat berikutnya |

## 4. Contoh kerangka

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 900" preserveAspectRatio="xMidYMid slice">
  <metadata id="tema">{"nama":"Pantai Senja","mode":"light","warna":{"kartu":"#fff1e0","garis":"#f2c9a0","teks":"#3a2618","teks2":"#9a7458","judul":"#ffffff","nav":"#2e3c5a","tombol":"#4f6a8f","aktif":"#ffb36b","aksen":"#ff7a59"}}</metadata>
  <style>
    .awan { animation: geser 30s linear infinite; }
    .ombak { animation: ombak 6s ease-in-out infinite; }
    @keyframes geser { to { transform: translateX(80px); } }
    @keyframes ombak { 50% { transform: translateY(6px); } }
  </style>
  <defs>
    <linearGradient id="langit" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#3b4d7a"/>
      <stop offset="0.35" stop-color="#f28c6b"/>
      <stop offset="1" stop-color="#ffe3c2"/>
    </linearGradient>
  </defs>
  <rect width="420" height="900" fill="url(#langit)"/>
  <!-- matahari, awan, laut, dll. -->
</svg>
```

## 5. Cara pakai (untuk pengguna)

1. Ubah baris **"Tema yang diinginkan pengguna"** di atas sesuai selera.
2. Berikan file ini ke AI (ChatGPT, Claude, Gemini, dll.) dan minta: *"Buatkan tema sesuai panduan ini."*
3. Salin kode SVG dari jawabannya, simpan sebagai file, mis. `pantai-senja.svg`
   (di Notepad: *Simpan sebagai* → *Semua file* → akhiri nama dengan `.svg`).
4. Di aplikasi: ketuk tombol 🎨 di kanan atas → **Upload tema .svg** → pilih filenya.
