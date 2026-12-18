# Perpustakaan – Aplikasi CRUD Buku

Aplikasi web sederhana untuk mengelola katalog buku perpustakaan dengan
**HTML, CSS, JavaScript, PHP, dan MySQL**.

| Operasi | Fitur di halaman | Di kode |
|---|---|---|
| **Create** | Tombol **Tambah buku** → isi formulir → **Simpan buku** | `tambahBuku()` di `js/script.js` → `POST api/buku.php` |
| **Read** | Daftar buku tampil otomatis, bisa dicari, difilter kategori, dan diurutkan | `muatBuku()` → `GET api/buku.php` |
| **Update** | Tombol **− / +** untuk ubah stok cepat, atau **Ubah** untuk mengganti jumlah stok & edisi | `simpanPerubahan()`, `ubahStokCepat()` → `PUT api/buku.php?id=…` |
| **Delete** | Tombol **Hapus** → konfirmasi **Hapus buku** | `hapusBuku()` → `DELETE api/buku.php?id=…` |

## Struktur folder

```
perpustakaan/
├── index.html        ← halaman utama
├── css/style.css     ← tampilan
├── js/script.js      ← logika halaman (fetch ke PHP)
├── api/
│   ├── config.php    ← pengaturan & koneksi database
│   └── buku.php      ← API CRUD (Create, Read, Update, Delete)
├── data/             ← dipakai hanya jika memilih SQLite
└── database.sql      ← opsional, untuk impor manual lewat phpMyAdmin
```

## Cara menjalankan dengan XAMPP

1. Salin folder `perpustakaan` ke `C:\xampp\htdocs\`
   (hasilnya: `C:\xampp\htdocs\perpustakaan\index.html`).
2. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.
3. Buka browser ke **http://localhost/perpustakaan**

Database `db_perpustakaan` dan tabel `buku` **dibuat otomatis** beserta 8 buku
contoh saat halaman pertama kali dibuka. Tidak perlu impor apa pun.

> Jangan membuka `index.html` dengan klik dua kali — PHP hanya berjalan
> lewat alamat `http://localhost/...`.

### Kalau MySQL Anda memakai password

Buka `api/config.php` lalu ubah:

```php
define('DB_USER', 'root');
define('DB_PASS', 'password_anda');
```

### Impor manual (opsional)

Jika ingin membuat database sendiri: buka **http://localhost/phpmyadmin** →
tab **Import** → pilih `database.sql` → **Go**.

### Tanpa MySQL (SQLite)

Di `api/config.php`, ganti `'mysql'` menjadi `'sqlite'`:

```php
define('DB_DRIVER', getenv('PERPUS_DB_DRIVER') ?: 'sqlite');
```

Data akan disimpan di `data/perpustakaan.sqlite`. Bisa dijalankan tanpa XAMPP:

```
php -S localhost:8000
```

lalu buka http://localhost:8000

## Struktur tabel `buku`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | INT, auto increment | kunci utama |
| judul | VARCHAR(200) | wajib |
| penulis | VARCHAR(150) | wajib |
| penerbit | VARCHAR(150) | opsional |
| tahun_terbit | SMALLINT | opsional |
| edisi | VARCHAR(50) | opsional, bisa diubah |
| isbn | VARCHAR(13) | opsional, tidak boleh dobel |
| kategori | VARCHAR(50) | default “Umum” |
| stok | INT | wajib, minimal 0, bisa diubah |
| dibuat_pada / diperbarui_pada | DATETIME | diisi otomatis |

## Keamanan yang sudah diterapkan

- Semua query memakai **prepared statement** (aman dari SQL injection).
- Input divalidasi di server (judul/penulis wajib, stok ≥ 0, tahun & ISBN dicek).
- Teks ditampilkan lewat `textContent` di JavaScript (aman dari XSS).
- Stok tidak bisa menjadi minus, termasuk saat tombol − diklik cepat berkali-kali.

Catatan: data buku bawaan hanya contoh — silakan hapus atau ganti.
