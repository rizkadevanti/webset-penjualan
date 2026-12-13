
<?php
session_start();

include '../config.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$id_user = $_SESSION['id_user'];

$pesan_error = '';
$data_produk = [];
$data_alamat = [];
$total_harga = 0;
$mode_checkout = '';
$id_produk_langsung = 0;
$jumlah_langsung = 1;
$id_alamat = 0;
$alamat_terpilih = null;
$berhasil = false;
$kode_pesanan_berhasil = '';
$kode_referensi_berhasil = '';

// Menghitung harga produk setelah diskon
function hitungHargaDiskon($produk)
{
    $harga = (float) $produk['harga'];
    $diskon = (int) $produk['diskon'];

    $sekarang = date('Y-m-d H:i:s');

    $diskon_aktif =
        $diskon > 0 &&
        (
            empty($produk['tanggal_mulai_diskon']) ||
            $sekarang >= $produk['tanggal_mulai_diskon']
        ) &&
        (
            empty($produk['tanggal_akhir_diskon']) ||
            $sekarang <= $produk['tanggal_akhir_diskon']
        );

    if ($diskon_aktif) {
        $harga = $harga - ($harga * $diskon / 100);
    }

    return $harga;
}


// Menghitung harga Buket Custom
function hitungHargaCustom($custom)
{
    $harga_kertas = 5000;

    $harga_ukuran = [
        'Kecil' => 10000,
        'Sedang' => 20000,
        'Besar' => 30000
    ];

    $harga_dekorasi = [
        'Tidak ada' => 0,
        'Pita' => 5000,
        'Boneka kecil' => 10000,
        'Pita dan boneka kecil' => 15000
    ];

    $jenis_bunga = $custom['jenis_bunga'] ?? '';
    $jumlah_bunga = (int) ($custom['jumlah_bunga'] ?? 0);
    $jenis_kertas = $custom['jenis_kertas'] ?? '';
    $ukuran = $custom['ukuran'] ?? '';
    $dekorasi = $custom['dekorasi_tambahan'] ?? '';
    $harga_custom = (float) ($custom['harga_custom'] ?? 0);

    if (
        !in_array($jenis_bunga, [
            'Bunga Asli - Mawar',
            'Bunga Asli - Tulip',
            'Bunga Asli - Daisy',
            'Bunga Kawat - Mawar',
            'Bunga Kawat - Tulip',
            'Bunga Kawat - Daisy',
            'Bunga Pita - Mawar',
            'Bunga Pita - Tulip',
            'Bunga Pita - Daisy'
        ]) ||
        $jumlah_bunga < 1 ||
        $jumlah_bunga > 100 ||
        !in_array($jenis_kertas, ['Kraft', 'Korea', 'Jaring']) ||
        !isset($harga_ukuran[$ukuran]) ||
        !isset($harga_dekorasi[$dekorasi]) ||
        $harga_custom <= 0
    ) {
        throw new Exception("Data Buket Custom tidak valid.");
    }

    return $harga_custom;
}



// Mengambil produk berdasarkan mode checkout
function ambilProdukCheckout($conn, $id_user, $mode_checkout, $selected, $id_produk_langsung, $jumlah_langsung, $lock = false)
{
    if ($mode_checkout == 'langsung') {

        $query = "
            SELECT
                p.id_produk,
                p.nama_produk,
                p.foto,
                p.harga,
                p.stok,
                p.diskon,
                p.status_produk,
                p.tanggal_mulai_diskon,
                p.tanggal_akhir_diskon,
                k.nama_kategori
            FROM produk p
            JOIN kategori k ON p.id_kategori = k.id_kategori
            WHERE p.id_produk = ?
        ";

        if ($lock) {
            $query .= " FOR UPDATE";
        }

        $stmt = $conn->prepare($query);
        $stmt->execute([$id_produk_langsung]);

        $produk = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produk) {
            return [];
        }

        // Memeriksa apakah produk merupakan Buket Custom
        if ($produk['nama_kategori'] == 'Buket Custom') {

            if (
                empty($_SESSION['custom_checkout']) ||
                (int) $_SESSION['custom_checkout']['id_produk'] != $id_produk_langsung
            ) {
                return [];
            }

            // Mengambil data custom pelanggan dari session
            $data_custom = $_SESSION['custom_checkout'];

            $produk['jenis_bunga'] = $data_custom['jenis_bunga'] ?? null;
            $produk['jumlah_bunga'] = $data_custom['jumlah_bunga'] ?? null;
            $produk['jenis_kertas'] = $data_custom['jenis_kertas'] ?? null;
            $produk['ukuran'] = $data_custom['ukuran'] ?? null;
            $produk['dekorasi_tambahan'] = $data_custom['dekorasi_tambahan'] ?? null;
            $produk['catatan_custom'] = $data_custom['catatan_custom'] ?? null;
            $produk['foto_referensi'] = $data_custom['foto_referensi'] ?? null;

            // Menghitung ulang harga custom di server
            $harga_custom = hitungHargaCustom($data_custom);

            $produk['harga'] = $harga_custom;
            $produk['diskon'] = 0;
            $produk['tanggal_mulai_diskon'] = null;
            $produk['tanggal_akhir_diskon'] = null;
            $produk['harga_custom'] = $harga_custom;

        } else {

            $produk['jenis_bunga'] = null;
            $produk['jumlah_bunga'] = null;
            $produk['jenis_kertas'] = null;
            $produk['ukuran'] = null;
            $produk['dekorasi_tambahan'] = null;
            $produk['catatan_custom'] = null;
            $produk['foto_referensi'] = null;
            $produk['harga_custom'] = null;

        }

        $produk['jumlah'] = $jumlah_langsung;

        return [$produk];

    } elseif ($mode_checkout == 'keranjang') {

        if (empty($selected)) {
            return [];
        }

        $placeholder = implode(',', array_fill(0, count($selected), '?'));

        $query = "
            SELECT
                k.id_keranjang,
                k.jumlah,
                p.id_produk,
                p.nama_produk,
                p.foto,
                p.harga,
                p.stok,
                p.diskon,
                p.status_produk,
                p.tanggal_mulai_diskon,
                p.tanggal_akhir_diskon
            FROM keranjang k
            INNER JOIN produk p ON k.id_produk = p.id_produk
            WHERE k.id_user = ?
            AND k.id_keranjang IN ($placeholder)
        ";

        if ($lock) {
            $query .= " FOR UPDATE";
        }

        $stmt = $conn->prepare($query);

        $params = array_merge([$id_user], $selected);

        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    return [];
}

// Mengambil data pilihan produk dari halaman sebelumnya
$selected = [];

if (isset($_POST['selected']) && is_array($_POST['selected'])) {

    $selected = array_values(array_unique(array_filter(
        array_map('intval', $_POST['selected']),
        function ($id) {
            return $id > 0;
        }
    )));
}



// Menentukan mode checkout
if (isset($_POST['mode_checkout'])) {

    $mode_checkout = $_POST['mode_checkout'];

} elseif (isset($_POST['beli_sekarang'])) {

    $mode_checkout = 'langsung';

    $id_produk_langsung = (int) ($_POST['id_produk'] ?? 0);

    $jumlah_langsung = (int) ($_POST['jumlah'] ?? 1);

} elseif (!empty($selected)) {

    $mode_checkout = 'keranjang';

} elseif (
    isset($_GET['mode']) &&
    $_GET['mode'] == 'langsung'
) {

    // Mengambil produk dari tombol Beli Sekarang
    $mode_checkout = 'langsung';

    $id_produk_langsung = (int) ($_GET['id_produk'] ?? 0);

    $jumlah_langsung = (int) ($_GET['jumlah'] ?? 1);

}



// Mengambil kembali data produk dari form
if ($mode_checkout == 'langsung') {

    $id_produk_langsung = (int) (
        $_POST['id_produk'] ?? $id_produk_langsung
    );

    $jumlah_langsung = (int) (
        $_POST['jumlah'] ?? $jumlah_langsung
    );

    if ($jumlah_langsung < 1) {
        $jumlah_langsung = 1;
    }
}


// Mengambil daftar alamat milik pelanggan
$query_alamat = "
    SELECT *
    FROM alamat
    WHERE id_user = ?
    ORDER BY alamat_utama DESC, id_alamat DESC
";

$stmt_alamat = $conn->prepare($query_alamat);
$stmt_alamat->execute([$id_user]);

$data_alamat = $stmt_alamat->fetchAll(PDO::FETCH_ASSOC);


// Memilih alamat utama secara otomatis
if (!empty($data_alamat)) {

    $alamat_terpilih = $data_alamat[0];

    $id_alamat = (int) $alamat_terpilih['id_alamat'];

}


// Mempertahankan alamat yang dipilih ketika form dikirim ulang
if (isset($_POST['id_alamat'])) {

    $id_alamat_post = (int) $_POST['id_alamat'];

    foreach ($data_alamat as $alamat) {

        if ((int) $alamat['id_alamat'] == $id_alamat_post) {

            $alamat_terpilih = $alamat;
            $id_alamat = $id_alamat_post;

            break;
        }
    }
}


// Memproses pesanan
if (isset($_POST['buat_pesanan'])) {

    if (empty($mode_checkout) || empty($data_alamat)) {

        $pesan_error = "Produk atau alamat pengiriman belum tersedia.";

    } elseif (empty($alamat_terpilih)) {

        $pesan_error = "Silakan pilih alamat pengiriman yang benar.";

    } else {

        try {

            $conn->beginTransaction();

            // Mengambil ulang produk dan mengunci data
            $data_produk = ambilProdukCheckout(
                $conn,
                $id_user,
                $mode_checkout,
                $selected,
                $id_produk_langsung,
                $jumlah_langsung,
                true
            );

            if (
                empty($data_produk) ||
                (
                    $mode_checkout == 'keranjang' &&
                    count($data_produk) != count($selected)
                )
            ) {
                throw new Exception(
                    "Produk tidak ditemukan. Silakan ulangi checkout."
                );
            }

            $total_harga = 0;

            // Memeriksa status produk dan ketersediaan stok
            foreach ($data_produk as $produk) {

                if ($produk['status_produk'] != 'aktif') {
                    throw new Exception(
                        "Produk " . $produk['nama_produk'] . " sudah tidak tersedia."
                    );
                }

                if ((int) $produk['stok'] < (int) $produk['jumlah']) {
                    throw new Exception(
                        "Stok produk " . $produk['nama_produk'] . " tidak mencukupi."
                    );
                }

                $harga = hitungHargaDiskon($produk);

                $subtotal = $harga * (int) $produk['jumlah'];

                $total_harga += $subtotal;
            }


            // Menyusun alamat pengiriman dari alamat yang dipilih
            $alamat_pengiriman =
                $alamat_terpilih['nama_penerima'] . ' | ' .
                $alamat_terpilih['no_hp'] . ' | ' .
                $alamat_terpilih['detail_alamat'] . ', ' .
                $alamat_terpilih['kecamatan'] . ', ' .
                $alamat_terpilih['kota'] . ', ' .
                $alamat_terpilih['provinsi'] . ' ' .
                $alamat_terpilih['kode_pos'];


            // Mengambil catatan pesanan
            $catatan = trim($_POST['catatan'] ?? '');


            // Membuat kode pesanan dan referensi pembayaran
            $kode_pesanan = 'MLN' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));

            $kode_referensi = 'QRIS' . date('YmdHis') . strtoupper(bin2hex(random_bytes(2)));


            // Menyimpan data pesanan
            $query_pesanan = "
                INSERT INTO pesanan
                (
                    kode_pesanan,
                    id_user,
                    total_harga,
                    catatan,
                    alamat_pengiriman
                )
                VALUES (?, ?, ?, ?, ?)
            ";

            $stmt_pesanan = $conn->prepare($query_pesanan);

            $stmt_pesanan->execute([
                $kode_pesanan,
                $id_user,
                $total_harga,
                $catatan,
                $alamat_pengiriman
            ]);

            $id_pesanan = $conn->lastInsertId();


            // Menyimpan detail setiap produk
            $query_detail = "
                INSERT INTO detail_pesanan
                (
                    id_pesanan,
                    id_produk,
                    nama_produk,
                    jumlah,
                    harga,
                    subtotal,
                    jenis_bunga,
                    jumlah_bunga,
                    jenis_kertas,
                    ukuran,
                    dekorasi_tambahan,
                    catatan_custom,
                    foto_referensi
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt_detail = $conn->prepare($query_detail);

            foreach ($data_produk as $produk) {

                $harga = hitungHargaDiskon($produk);

                $jumlah = (int) $produk['jumlah'];

                $subtotal = $harga * $jumlah;

                $stmt_detail->execute([
                    $id_pesanan,
                    $produk['id_produk'],
                    $produk['nama_produk'],
                    $jumlah,
                    $harga,
                    $subtotal,
                    $produk['jenis_bunga'] ?? null,
                    $produk['jumlah_bunga'] ?? null,
                    $produk['jenis_kertas'] ?? null,
                    $produk['ukuran'] ?? null,
                    $produk['dekorasi_tambahan'] ?? null,
                    $produk['catatan_custom'] ?? null,
                    $produk['foto_referensi'] ?? null
                ]);
            }


            // Menyimpan pembayaran QRIS
            $query_pembayaran = "
                INSERT INTO pembayaran
                (
                    id_pesanan,
                    metode_pembayaran,
                    kode_referensi,
                    jumlah_bayar
                )
                VALUES (?, ?, ?, ?)
            ";

            $stmt_pembayaran = $conn->prepare($query_pembayaran);

            $stmt_pembayaran->execute([
                $id_pesanan,
                'QRIS',
                $kode_referensi,
                $total_harga
            ]);


            // Menghapus produk keranjang yang sudah dipesan
            if ($mode_checkout == 'keranjang') {

                $placeholder = implode(',', array_fill(0, count($selected), '?'));

                $query_hapus = "
                    DELETE FROM keranjang
                    WHERE id_user = ?
                    AND id_keranjang IN ($placeholder)
                ";

                $stmt_hapus = $conn->prepare($query_hapus);

                $stmt_hapus->execute(
                    array_merge([$id_user], $selected)
                );
            }


            // Menyelesaikan transaksi database
            $conn->commit();

            // Menghapus data custom setelah pesanan berhasil disimpan
            if (isset($_SESSION['custom_checkout'])) {
                unset($_SESSION['custom_checkout']);
            }

            $berhasil = true;

            $kode_pesanan_berhasil = $kode_pesanan;
            $kode_referensi_berhasil = $kode_referensi;

        } catch (Exception $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $pesan_error = $e->getMessage();
        }
    }
}


// Mengambil produk untuk ditampilkan di halaman checkout
if (!$berhasil && !empty($mode_checkout)) {

    $data_produk = ambilProdukCheckout(
        $conn,
        $id_user,
        $mode_checkout,
        $selected,
        $id_produk_langsung,
        $jumlah_langsung
    );

    if (
        $mode_checkout == 'keranjang' &&
        count($data_produk) != count($selected)
    ) {

        $pesan_error = "Beberapa produk tidak ditemukan di keranjang.";

        $data_produk = [];
    }

    foreach ($data_produk as $produk) {

        $harga = hitungHargaDiskon($produk);

        $total_harga += $harga * (int) $produk['jumlah'];
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | Mellune</title>

    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        body {
            background: #fff8fc;
            font-family: Arial, sans-serif;
            color: #57465a;
        }

        .header-checkout {
            background: #b78acb;
            color: white;
            padding: 13px 25px;
        }

        .header-checkout a {
            color: white;
            text-decoration: none;
        }

        .judul-halaman {
            color: #80558f;
            font-weight: 700;
        }

        .card-checkout {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(160, 115, 170, 0.10);
            margin-bottom: 20px;
        }

        .card-checkout .card-header {
            background: white;
            border-bottom: 1px solid #f3e8f5;
            color: #80558f;
            font-weight: 700;
            padding: 17px 20px;
        }

        .card-checkout .card-body {
            padding: 20px;
        }

        .produk-checkout {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f3e8f5;
        }

        .produk-checkout:last-child {
            border-bottom: none;
        }

        .produk-checkout img {
            width: 75px;
            height: 75px;
            object-fit: cover;
            border-radius: 10px;
        }

        .nama-produk {
            font-weight: 600;
            color: #684775;
        }

        .harga-produk {
            color: #a477b3;
            font-weight: 600;
        }

        .alamat-option {
            display: block;
            border: 1px solid #ead9ef;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 12px;
            cursor: pointer;
        }

        .alamat-option:has(input:checked) {
            border: 2px solid #b78acb;
            background: #fcf7ff;
        }

        .alamat-option input {
            margin-right: 8px;
            accent-color: #a978bd;
        }

        .alamat-utama {
            background: #f4eafa;
            color: #80558f;
            font-size: 11px;
            padding: 4px 8px;
            border-radius: 10px;
            margin-left: 5px;
        }

        .btn-tambah-alamat {
            display: inline-block;
            color: #9562a9;
            border: 1px dashed #b78acb;
            padding: 10px 15px;
            border-radius: 9px;
            text-decoration: none;
        }

        .btn-tambah-alamat:hover {
            background: #fcf7ff;
            color: #80558f;
        }

        .form-control {
            border: 1px solid #ead9ef;
            border-radius: 9px;
            padding: 10px 12px;
        }

        .form-control:focus {
            border-color: #b78acb;
            box-shadow: 0 0 0 0.15rem rgba(183, 138, 203, 0.15);
        }

        .btn-pesan {
            background: #a978bd;
            color: white;
            border: none;
            border-radius: 9px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
        }

        .btn-pesan:hover {
            background: #9163a6;
            color: white;
        }

        .total-harga {
            color: #9562a9;
            font-size: 20px;
            font-weight: 700;
        }

        .alert-error {
            background: #fff0f0;
            color: #b64c5b;
            border: 1px solid #f5d1d5;
            border-radius: 10px;
            padding: 13px 15px;
            margin-bottom: 20px;
        }

        .alert-success-custom {
            background: white;
            border-radius: 15px;
            padding: 35px 25px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(160, 115, 170, 0.10);
        }

        .icon-success {
            font-size: 55px;
            color: #a978bd;
        }

        .kode-pesanan {
            background: #faf3fc;
            padding: 12px;
            border-radius: 9px;
            color: #80558f;
            font-weight: 700;
            margin: 12px 0;
        }

        .btn-kembali {
            display: inline-block;
            background: #a978bd;
            color: white;
            padding: 11px 22px;
            border-radius: 9px;
            text-decoration: none;
            margin-top: 15px;
        }

        .btn-kembali:hover {
            color: white;
            background: #9163a6;
        }

    </style>

</head>

<body>

    <div class="header-checkout">

        <a href="kranjang.php">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Keranjang
        </a>

    </div>


    <div class="container py-4">

        <?php if ($berhasil): ?>

            <div class="alert-success-custom">

                <div class="icon-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>

                <h3 class="judul-halaman mt-3">
                    Pesanan Berhasil Dibuat!
                </h3>

                <p>
                    Terima kasih sudah berbelanja di Mellune.
                    Pesanan kamu berhasil disimpan.
                </p>

                <p class="mb-1">Kode Pesanan:</p>

                <div class="kode-pesanan">
                    <?= htmlspecialchars($kode_pesanan_berhasil); ?>
                </div>

                <p class="mb-1">Kode Referensi Pembayaran:</p>

                <div class="kode-pesanan">
                    <?= htmlspecialchars($kode_referensi_berhasil); ?>
                </div>

                <p class="mt-3">
                    Metode pembayaran: <strong>QRIS</strong>
                </p>

                <p class="text-muted">
                    Status pembayaran masih menunggu.
                    Pembayaran QRIS belum diproses secara otomatis.
                </p>

                <a href="index.php" class="btn-kembali">
                    Kembali ke Beranda
                </a>

            </div>


        <?php else: ?>

            <h3 class="judul-halaman mb-4">
                <i class="bi bi-bag-check"></i>
                Checkout
            </h3>


            <?php if (!empty($pesan_error)): ?>

                <div class="alert-error">
                    <i class="bi bi-exclamation-circle"></i>
                    <?= htmlspecialchars($pesan_error); ?>
                </div>

            <?php endif; ?>


            <?php if (empty($data_alamat)): ?>

                <div class="card card-checkout">

                    <div class="card-body text-center py-5">

                        <i class="bi bi-geo-alt" style="font-size: 45px; color: #b78acb;"></i>

                        <h5 class="mt-3">Belum Ada Alamat Pengiriman</h5>

                        <p class="text-muted">
                            Tambahkan alamat terlebih dahulu sebelum membuat pesanan.
                        </p>

                        <a href="tambah_alamat.php" class="btn-kembali">
                            <i class="bi bi-plus-circle"></i>
                            Tambah Alamat
                        </a>

                    </div>

                </div>


            <?php elseif (!empty($data_produk)): ?>

                <form method="POST" action="checkout.php">

                    <input type="hidden" name="mode_checkout" value="<?= htmlspecialchars($mode_checkout); ?>">

                    <?php if ($mode_checkout == 'keranjang'): ?>

                        <?php foreach ($selected as $id): ?>

                            <input
                                type="hidden"
                                name="selected[]"
                                value="<?= (int) $id; ?>"
                            >

                        <?php endforeach; ?>

                    <?php elseif ($mode_checkout == 'langsung'): ?>

                        <input
                            type="hidden"
                            name="id_produk"
                            value="<?= (int) $id_produk_langsung; ?>"
                        >

                        <input
                            type="hidden"
                            name="jumlah"
                            value="<?= (int) $jumlah_langsung; ?>"
                        >

                    <?php endif; ?>


                    <div class="row">

                        <div class="col-lg-7">

                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-box-seam"></i>
                                    Produk yang Dipesan
                                </div>

                                <div class="card-body">

                                    <?php foreach ($data_produk as $produk): ?>

                                        <?php
                                            $harga = hitungHargaDiskon($produk);

                                            $subtotal = $harga * (int) $produk['jumlah'];
                                        ?>

                                        <div class="produk-checkout">

                                            <img
                                                src="../assets/image/produk/<?= htmlspecialchars($produk['foto'] ?? ''); ?>"
                                                alt="<?= htmlspecialchars($produk['nama_produk']); ?>"
                                                onerror="this.style.display='none'"
                                            >

                                            <div class="flex-grow-1">

                                                <div class="nama-produk">
                                                    <?= htmlspecialchars($produk['nama_produk']); ?>
                                                </div>

                                                <div class="text-muted">
                                                    Jumlah: <?= (int) $produk['jumlah']; ?>
                                                </div>

                                                <?php if (!empty($produk['jenis_bunga'])): ?>

                                                    <div class="mt-2 small">

                                                        <div>
                                                            <strong>Jenis Bunga:</strong>
                                                            <?= htmlspecialchars($produk['jenis_bunga']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Jumlah Bunga:</strong>
                                                            <?= (int) $produk['jumlah_bunga']; ?> tangkai
                                                        </div>

                                                        <div>
                                                            <strong>Jenis Kertas:</strong>
                                                            <?= htmlspecialchars($produk['jenis_kertas']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Ukuran:</strong>
                                                            <?= htmlspecialchars($produk['ukuran']); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Dekorasi:</strong>
                                                            <?= htmlspecialchars($produk['dekorasi_tambahan'] ?: 'Tidak ada'); ?>
                                                        </div>

                                                        <div>
                                                            <strong>Catatan Custom:</strong>
                                                            <?= htmlspecialchars($produk['catatan_custom'] ?: '-'); ?>
                                                        </div>
                                                        <?php if (!empty($produk['foto_referensi'])): ?>
                                                            <div class="mt-2">
                                                                <strong>Foto Referensi:</strong><br>
                                                                <a href="uploads/referensi/<?= rawurlencode($produk['foto_referensi']); ?>" target="_blank">
                                                                    Lihat foto referensi
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>

                                                    </div>

                                                <?php endif; ?>

                                                <div class="harga-produk">
                                                    Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                                </div>

                                            </div>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            </div>


                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-geo-alt"></i>
                                    Alamat Pengiriman
                                </div>

                                <div class="card-body">

                                    <p class="text-muted small">
                                        Pilih alamat tujuan pengiriman pesanan kamu.
                                    </p>

                                    <?php foreach ($data_alamat as $alamat): ?>

                                        <label class="alamat-option">

                                            <input
                                                type="radio"
                                                name="id_alamat"
                                                value="<?= (int) $alamat['id_alamat']; ?>"
                                                <?= ((int) $alamat['id_alamat'] == $id_alamat) ? 'checked' : ''; ?>
                                                required
                                            >

                                            <strong>
                                                <?= htmlspecialchars($alamat['nama_penerima']); ?>
                                            </strong>

                                            <?php if ((int) $alamat['alamat_utama'] == 1): ?>

                                                <span class="alamat-utama">
                                                    Alamat Utama
                                                </span>

                                            <?php endif; ?>

                                            <div class="text-muted small mt-2">

                                                <?= htmlspecialchars($alamat['no_hp']); ?><br>

                                                <?= htmlspecialchars($alamat['detail_alamat']); ?>,
                                                <?= htmlspecialchars($alamat['kecamatan']); ?>,
                                                <?= htmlspecialchars($alamat['kota']); ?>,
                                                <?= htmlspecialchars($alamat['provinsi']); ?>,
                                                <?= htmlspecialchars($alamat['kode_pos']); ?>

                                            </div>

                                        </label>

                                    <?php endforeach; ?>


                                    <a href="tambah_alamat.php" class="btn-tambah-alamat mt-2">

                                        <i class="bi bi-plus-circle"></i>
                                        Tambah Alamat

                                    </a>

                                </div>

                            </div>


                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-chat-left-text"></i>
                                    Catatan Pesanan
                                </div>

                                <div class="card-body">

                                    <textarea
                                        name="catatan"
                                        class="form-control"
                                        rows="3"
                                        placeholder="Catatan tambahan untuk pesanan (opsional)..."
                                    ><?= htmlspecialchars($_POST['catatan'] ?? ''); ?></textarea>

                                </div>

                            </div>

                        </div>


                        <div class="col-lg-5">

                            <div class="card card-checkout">

                                <div class="card-header">
                                    <i class="bi bi-receipt"></i>
                                    Ringkasan Pesanan
                                </div>

                                <div class="card-body">

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>Jumlah produk</span>

                                        <strong>
                                            <?= count($data_produk); ?> produk
                                        </strong>

                                    </div>

                                    <div class="d-flex justify-content-between mb-3">

                                        <span>Metode pembayaran</span>

                                        <strong>QRIS</strong>

                                    </div>

<div class="mt-3 text-center">

    <p class="fw-semibold mb-2">
        Scan QRIS untuk Melakukan Pembayaran
    </p>

    <img src="../assets/image/qris.png"
        alt="QRIS Mellune"
        style="width: 250px; max-width: 100%; border-radius: 12px; border: 1px solid #eee; padding: 10px;">

    <p class="text-muted mt-2">
        Silakan scan QRIS menggunakan aplikasi pembayaran.
    </p>

</div>

                                    <hr>

                                    <div class="d-flex justify-content-between align-items-center mb-4">

                                        <strong>Total Pembayaran</strong>

                                        <span class="total-harga">
                                            Rp <?= number_format($total_harga, 0, ',', '.'); ?>
                                        </span>

                                    </div>

                                    <button
                                        type="submit"
                                        name="buat_pesanan"
                                        value="1"
                                        class="btn-pesan"
                                    >

                                        Buat Pesanan
                                        <i class="bi bi-arrow-right"></i>

                                    </button>

                                </div>

                            </div>

                            <div class="text-muted small">

                                <i class="bi bi-info-circle"></i>

                                Pastikan produk dan alamat pengiriman sudah benar sebelum membuat pesanan.

                            </div>

                        </div>

                    </div>

                </form>


            <?php else: ?>

                <div class="card card-checkout">

                    <div class="card-body text-center py-5">

                        <i class="bi bi-cart-x" style="font-size: 45px; color: #b78acb;"></i>

                        <h5 class="mt-3">Tidak Ada Produk untuk Checkout</h5>

                        <p class="text-muted">
                            Silakan pilih produk terlebih dahulu.
                        </p>

                        <a href="index.php" class="btn-kembali">
                            Kembali ke Beranda
                        </a>

                    </div>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</body>

</html>
