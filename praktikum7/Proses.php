<?php
require_once 'Kucing.php';
require_once 'Anjing.php';

$nama  = $_POST['nama'];
$umur  = $_POST['umur'];
$jenis = $_POST['jenis'];

if ($jenis == "Kucing") {
    $hewan = new Kucing();
} else {
    $hewan = new Anjing();
}

$hewan->setNama($nama);
$hewan->setUmur($umur);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Hewan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }
        h2 { color: #2c3e50; }
        table {
            border-collapse: collapse;
            background: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,.1);
        }
        th, td {
            padding: 12px 18px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #2c3e50;
            color: #fff;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #2980b9;
            font-weight: bold;
        }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h2>🐾 Data Hewan</h2>

    <table>
        <tr>
            <th>Nama</th>
            <th>Umur</th>
            <th>Jenis</th>
            <th>Suara</th>
        </tr>
        <tr>
            <td><?php echo $hewan->getNama(); ?></td>
            <td><?php echo $hewan->getUmur(); ?> tahun</td>
            <td><?php echo $jenis; ?></td>
            <td><?php echo $hewan->getSuara(); ?></td>
        </tr>
    </table>

    <a href="index.html">← Input Data Lagi</a>
</body>
</html>