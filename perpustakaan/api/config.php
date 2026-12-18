<?php

define('DB_DRIVER', getenv('PERPUS_DB_DRIVER') ?: 'mysql');

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'db_perpustakaan');
define('DB_USER', 'root');
define('DB_PASS', '');        

define('DB_SQLITE_FILE', __DIR__ . '/../data/perpustakaan.sqlite');

const KATEGORI_BUKU = [
    'Novel',
    'Pendidikan',
    'Sains',
    'Sejarah',
    'Teknologi',
    'Agama',
    'Anak-anak',
    'Pengembangan Diri',
    'Umum',
];

function koneksiDatabase()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $opsi = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (DB_DRIVER === 'sqlite') {
        $folder = dirname(DB_SQLITE_FILE);
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $pdo = new PDO('sqlite:' . DB_SQLITE_FILE, null, null, $opsi);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opsi);
        } catch (PDOException $e) {
            // 1049 = database belum ada → buat dulu, lalu pakai
            if ((int) $e->getCode() !== 1049 && strpos($e->getMessage(), '1049') === false) {
                throw $e;
            }
            $dsnTanpaDb = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', DB_HOST, DB_PORT);
            $pdo = new PDO($dsnTanpaDb, DB_USER, DB_PASS, $opsi);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . DB_NAME . '`');
        }
    }

    siapkanTabel($pdo);
    return $pdo;
}

function siapkanTabel(PDO $pdo)
{
    if (DB_DRIVER === 'sqlite') {
        $sudahAda = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'buku'")->fetchColumn();
        if ($sudahAda) {
            return;
        }
        $pdo->exec("
            CREATE TABLE buku (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                judul           TEXT    NOT NULL,
                penulis         TEXT    NOT NULL,
                penerbit        TEXT,
                tahun_terbit    INTEGER,
                edisi           TEXT,
                isbn            TEXT    UNIQUE,
                kategori        TEXT    NOT NULL DEFAULT 'Umum',
                stok            INTEGER NOT NULL DEFAULT 0 CHECK (stok >= 0),
                dibuat_pada     TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diperbarui_pada TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        ");
    } else {
        $sudahAda = $pdo->query("SHOW TABLES LIKE 'buku'")->fetchColumn();
        if ($sudahAda) {
            return;
        }
        $pdo->exec("
            CREATE TABLE buku (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }
    
    $contoh = [
        ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Edisi 1', 'Novel', 6],
        ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2005, 'Edisi 1', 'Novel', 3],
        ['Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 'Edisi 1', 'Novel', 4],
        ['Hujan', 'Tere Liye', 'Gramedia Pustaka Utama', 2016, 'Edisi 1', 'Novel', 0],
        ['Filosofi Teras', 'Henry Manampiring', 'Penerbit Buku Kompas', 2018, 'Edisi 1', 'Pengembangan Diri', 5],
        ['Atomic Habits', 'James Clear', 'Gramedia Pustaka Utama', 2019, 'Edisi Bahasa Indonesia', 'Pengembangan Diri', 2],
        ['Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'Kepustakaan Populer Gramedia', 2017, 'Edisi 1', 'Sejarah', 2],
        ['Algoritma dan Pemrograman', 'Rinaldi Munir', 'Informatika', 2016, 'Edisi 6', 'Teknologi', 7],
    ];
    $sql = 'INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, edisi, kategori, stok) VALUES (?, ?, ?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    foreach ($contoh as $baris) {
        $stmt->execute($baris);
    }
}
