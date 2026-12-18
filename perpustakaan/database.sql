CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE db_perpustakaan;

CREATE TABLE IF NOT EXISTS buku (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    judul           VARCHAR(200)  NOT NULL,
    penulis         VARCHAR(150)  NOT NULL,
    penerbit        VARCHAR(150)  NULL,
    tahun_terbit    SMALLINT      NULL,
    edisi           VARCHAR(50)   NULL,
    isbn            VARCHAR(13)   NULL UNIQUE,
    kategori        VARCHAR(50)   NOT NULL DEFAULT 'Umum',
    stok            INT           NOT NULL DEFAULT 0,
    dibuat_pada     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diperbarui_pada DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data contoh
INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, edisi, kategori, stok) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Edisi 1', 'Novel', 6),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2005, 'Edisi 1', 'Novel', 3),
('Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 'Edisi 1', 'Novel', 4),
('Hujan', 'Tere Liye', 'Gramedia Pustaka Utama', 2016, 'Edisi 1', 'Novel', 0),
('Filosofi Teras', 'Henry Manampiring', 'Penerbit Buku Kompas', 2018, 'Edisi 1', 'Pengembangan Diri', 5),
('Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2019, 'Edisi Bahasa Indonesia', 'Pengembangan Diri', 2),
('Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'Kepustakaan Populer Gramedia', 2017, 'Edisi 1', 'Sejarah', 2),
('Algoritma dan Pemrograman', 'Rinaldi Munir', 'Informatika', 2016, 'Edisi 6', 'Teknologi', 7);
