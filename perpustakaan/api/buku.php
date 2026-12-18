<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');


function kirimJson($status, array $isi)
{
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function gagal($status, $pesan, array $galat = [])
{
    $isi = ['sukses' => false, 'pesan' => $pesan];
    if (!empty($galat)) {
        $isi['galat'] = $galat;
    }
    kirimJson($status, $isi);
}

function bacaInput()
{
    $mentah = file_get_contents('php://input');
    if ($mentah === false || trim($mentah) === '') {
        return $_POST;
    }
    $data = json_decode($mentah, true);
    if (!is_array($data)) {
        gagal(400, 'Data yang dikirim bukan JSON yang valid.');
    }
    return $data;
}

function ambilId()
{
    $id = filter_var(isset($_GET['id']) ? $_GET['id'] : null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false || $id === null) {
        gagal(400, 'ID buku tidak valid.');
    }
    return $id;
}

function teks($nilai)
{
    if ($nilai === null || is_array($nilai)) {
        return null;
    }
    $nilai = trim((string) $nilai);
    return $nilai === '' ? null : $nilai;
}

function panjang($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function formatBuku(array $baris)
{
    $baris['id']           = (int) $baris['id'];
    $baris['stok']         = (int) $baris['stok'];
    $baris['tahun_terbit'] = $baris['tahun_terbit'] === null ? null : (int) $baris['tahun_terbit'];
    return $baris;
}

function cariBuku(PDO $pdo, $id)
{
    $stmt = $pdo->prepare('SELECT * FROM buku WHERE id = ?');
    $stmt->execute([$id]);
    $baris = $stmt->fetch();
    return $baris ? formatBuku($baris) : null;
}

function ambilRingkasan(PDO $pdo)
{
    $r = $pdo->query('
        SELECT COUNT(*)                                  AS judul,
               COALESCE(SUM(stok), 0)                    AS eksemplar,
               COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) AS habis
        FROM buku
    ')->fetch();
    return [
        'judul'     => (int) $r['judul'],
        'eksemplar' => (int) $r['eksemplar'],
        'habis'     => (int) $r['habis'],
    ];
}

function validasiStok($nilai)
{
    if (is_string($nilai)) {
        $nilai = trim($nilai);
    }
    return filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
}

function validasiBukuBaru(array $input)
{
    $galat = [];
    $data  = [];

    $data['judul'] = teks(isset($input['judul']) ? $input['judul'] : null);
    if ($data['judul'] === null) {
        $galat['judul'] = 'Judul buku wajib diisi.';
    } elseif (panjang($data['judul']) > 200) {
        $galat['judul'] = 'Judul maksimal 200 karakter.';
    }

    $data['penulis'] = teks(isset($input['penulis']) ? $input['penulis'] : null);
    if ($data['penulis'] === null) {
        $galat['penulis'] = 'Nama penulis wajib diisi.';
    } elseif (panjang($data['penulis']) > 150) {
        $galat['penulis'] = 'Nama penulis maksimal 150 karakter.';
    }

    $data['penerbit'] = teks(isset($input['penerbit']) ? $input['penerbit'] : null);
    if ($data['penerbit'] !== null && panjang($data['penerbit']) > 150) {
        $galat['penerbit'] = 'Nama penerbit maksimal 150 karakter.';
    }

    $tahun = teks(isset($input['tahun_terbit']) ? $input['tahun_terbit'] : null);
    $data['tahun_terbit'] = null;
    if ($tahun !== null) {
        $tahunMaks = (int) date('Y') + 1;
        $tahunInt  = filter_var($tahun, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => $tahunMaks]]);
        if ($tahunInt === false) {
            $galat['tahun_terbit'] = "Tahun terbit harus angka 1000 – {$tahunMaks}.";
        } else {
            $data['tahun_terbit'] = $tahunInt;
        }
    }

    $data['edisi'] = teks(isset($input['edisi']) ? $input['edisi'] : null);
    if ($data['edisi'] !== null && panjang($data['edisi']) > 50) {
        $galat['edisi'] = 'Edisi maksimal 50 karakter.';
    }

    $isbn = teks(isset($input['isbn']) ? $input['isbn'] : null);
    $data['isbn'] = null;
    if ($isbn !== null) {
        $isbn = strtoupper(preg_replace('/[\s\-]/', '', $isbn));
        if (!preg_match('/^(\d{9}[\dX]|\d{13})$/', $isbn)) {
            $galat['isbn'] = 'ISBN harus 10 atau 13 digit (tanda hubung boleh).';
        } else {
            $data['isbn'] = $isbn;
        }
    }

    $data['kategori'] = teks(isset($input['kategori']) ? $input['kategori'] : null);
    if ($data['kategori'] === null) {
        $data['kategori'] = 'Umum';
    } elseif (!in_array($data['kategori'], KATEGORI_BUKU, true)) {
        $galat['kategori'] = 'Pilih kategori dari daftar.';
    }

    $stok = isset($input['stok']) ? $input['stok'] : null;
    if ($stok === null || $stok === '') {
        $galat['stok'] = 'Jumlah stok wajib diisi.';
    } else {
        $stokInt = validasiStok($stok);
        if ($stokInt === false) {
            $galat['stok'] = 'Stok harus bilangan bulat 0 atau lebih.';
        } else {
            $data['stok'] = $stokInt;
        }
    }

    return [$data, $galat];
}

function tambahBuku(PDO $pdo)
{
    list($data, $galat) = validasiBukuBaru(bacaInput());

    // ISBN tidak boleh dobel
    if (empty($galat['isbn']) && $data['isbn'] !== null) {
        $cek = $pdo->prepare('SELECT judul FROM buku WHERE isbn = ?');
        $cek->execute([$data['isbn']]);
        $pemilik = $cek->fetchColumn();
        if ($pemilik !== false) {
            $galat['isbn'] = "ISBN ini sudah dipakai oleh buku \"{$pemilik}\".";
        }
    }

    if (!empty($galat)) {
        gagal(422, 'Periksa kembali isian yang ditandai.', $galat);
    }

    $stmt = $pdo->prepare('
        INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, edisi, isbn, kategori, stok)
        VALUES (:judul, :penulis, :penerbit, :tahun_terbit, :edisi, :isbn, :kategori, :stok)
    ');
    $stmt->execute($data);

    $buku = cariBuku($pdo, (int) $pdo->lastInsertId());
    kirimJson(201, [
        'sukses'    => true,
        'pesan'     => "\"{$buku['judul']}\" ditambahkan ke katalog.",
        'data'      => $buku,
        'ringkasan' => ambilRingkasan($pdo),
    ]);
}

function daftarBuku(PDO $pdo)
{
    if (isset($_GET['id'])) {
        $buku = cariBuku($pdo, ambilId());
        if (!$buku) {
            gagal(404, 'Buku tidak ditemukan.');
        }
        kirimJson(200, ['sukses' => true, 'data' => $buku]);
    }

    $syarat = [];
    $param  = [];

    $cari = teks(isset($_GET['cari']) ? $_GET['cari'] : null);
    if ($cari !== null) {
        $pola     = '%' . $cari . '%';
        $polaIsbn = '%' . strtoupper(preg_replace('/[\s\-]/', '', $cari)) . '%';
        $syarat[] = '(judul LIKE ? OR penulis LIKE ? OR penerbit LIKE ? OR isbn LIKE ?)';
        array_push($param, $pola, $pola, $pola, $polaIsbn);
    }

    $kategori = teks(isset($_GET['kategori']) ? $_GET['kategori'] : null);
    if ($kategori !== null) {
        $syarat[] = 'kategori = ?';
        $param[]  = $kategori;
    }

    $pilihanUrut = [
        'judul'   => 'LOWER(judul) ASC',
        'terbaru' => 'id DESC',
        'stok'    => 'stok ASC, LOWER(judul) ASC',
    ];
    $urut = isset($_GET['urut'], $pilihanUrut[$_GET['urut']]) ? $pilihanUrut[$_GET['urut']] : $pilihanUrut['judul'];

    $sql = 'SELECT * FROM buku';
    if (!empty($syarat)) {
        $sql .= ' WHERE ' . implode(' AND ', $syarat);
    }
    $sql .= ' ORDER BY ' . $urut;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $buku = array_map('formatBuku', $stmt->fetchAll());

    kirimJson(200, [
        'sukses'    => true,
        'data'      => $buku,
        'jumlah'    => count($buku),
        'ringkasan' => ambilRingkasan($pdo),
    ]);
}

function ubahBuku(PDO $pdo)
{
    $id    = ambilId();
    $input = bacaInput();
    $lama  = cariBuku($pdo, $id);
    if (!$lama) {
        gagal(404, 'Buku tidak ditemukan. Mungkin sudah dihapus.');
    }

    $kolom = [];
    $param = [];
    $galat = [];

    if (array_key_exists('edisi', $input)) {
        $edisi = teks($input['edisi']);
        if ($edisi !== null && panjang($edisi) > 50) {
            $galat['edisi'] = 'Edisi maksimal 50 karakter.';
        }
        $kolom[] = 'edisi = ?';
        $param[] = $edisi;
    }

    if (array_key_exists('stok', $input)) {
        $stok = validasiStok($input['stok']);
        if ($stok === false) {
            $galat['stok'] = 'Stok harus bilangan bulat 0 atau lebih.';
        }
        $kolom[] = 'stok = ?';
        $param[] = $stok;
    }

    $selisih = 0;
    if (array_key_exists('ubah_stok', $input) && !array_key_exists('stok', $input)) {
        $selisih = filter_var($input['ubah_stok'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -1000, 'max_range' => 1000]]);
        if ($selisih === false || $selisih === 0) {
            $galat['stok'] = 'Perubahan stok tidak valid.';
        } elseif ($lama['stok'] + $selisih < 0) {
            $galat['stok'] = 'Stok tidak bisa kurang dari 0.';
        }
    }

    if (empty($kolom) && $selisih === 0 && empty($galat)) {
        gagal(422, 'Tidak ada perubahan yang dikirim. Isi stok atau edisi.');
    }
    if (!empty($galat)) {
        gagal(422, reset($galat), $galat);
    }

    if ($selisih !== 0) {
        $stmt = $pdo->prepare('UPDATE buku SET stok = stok + ?, diperbarui_pada = CURRENT_TIMESTAMP WHERE id = ? AND stok + ? >= 0');
        $stmt->execute([$selisih, $id, $selisih]);
        if ($stmt->rowCount() === 0) {
            gagal(422, 'Stok tidak bisa kurang dari 0.', ['stok' => 'Stok tidak bisa kurang dari 0.']);
        }
    }

    if (!empty($kolom)) {
        $kolom[] = 'diperbarui_pada = CURRENT_TIMESTAMP';
        $param[] = $id;
        $stmt = $pdo->prepare('UPDATE buku SET ' . implode(', ', $kolom) . ' WHERE id = ?');
        $stmt->execute($param);
    }

    $buku = cariBuku($pdo, $id);
    kirimJson(200, [
        'sukses'    => true,
        'pesan'     => "Perubahan pada \"{$buku['judul']}\" disimpan.",
        'data'      => $buku,
        'ringkasan' => ambilRingkasan($pdo),
    ]);
}

function hapusBuku(PDO $pdo)
{
    $id   = ambilId();
    $buku = cariBuku($pdo, $id);
    if (!$buku) {
        gagal(404, 'Buku tidak ditemukan. Mungkin sudah dihapus.');
    }

    $stmt = $pdo->prepare('DELETE FROM buku WHERE id = ?');
    $stmt->execute([$id]);

    kirimJson(200, [
        'sukses'    => true,
        'pesan'     => "\"{$buku['judul']}\" dihapus dari katalog.",
        'data'      => ['id' => $id],
        'ringkasan' => ambilRingkasan($pdo),
    ]);
}

try {
    $pdo = koneksiDatabase();
} catch (PDOException $e) {
    kirimJson(500, [
        'sukses' => false,
        'pesan'  => 'Tidak bisa terhubung ke database. Pastikan MySQL sudah berjalan (di XAMPP: klik Start pada MySQL) dan pengaturan di api/config.php sudah benar.',
        'detail' => $e->getMessage(),
    ]);
}

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            daftarBuku($pdo);
            break;
        case 'POST':
            tambahBuku($pdo);
            break;
        case 'PUT':
        case 'PATCH':
            ubahBuku($pdo);
            break;
        case 'DELETE':
            hapusBuku($pdo);
            break;
        default:
            header('Allow: GET, POST, PUT, PATCH, DELETE');
            gagal(405, 'Metode tidak didukung.');
    }
} catch (PDOException $e) {
    kirimJson(500, [
        'sukses' => false,
        'pesan'  => 'Terjadi kesalahan pada database.',
        'detail' => $e->getMessage(),
    ]);
}
