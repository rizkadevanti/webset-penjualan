
<?php
    // Koneksi database
    include '../config.php';

    session_start();

    // Memeriksa login pelanggan
    if (!isset($_SESSION['id_user'])) {
        header("Location: ../login.php");
        exit;
    }

    $db = new Database();
    $conn = $db->getConnection();

    // Mengambil data pelanggan yang login
    $id_user = $_SESSION['id_user'];

    $query_user = $conn->prepare("
        SELECT *
        FROM users
        WHERE id_user = ?
    ");

    $query_user->execute([$id_user]);
    $data_user = $query_user->fetch(PDO::FETCH_ASSOC);

    // Mengambil data profil pelanggan
    $nama_pelanggan = $data_user['nama_lengkap'];
    $foto_profil = $data_user['foto_profil'] ?? '';


    $pesan_error = '';

    // Mengubah data alamat pelanggan
    if (isset($_POST['ubah_alamat'])) {

        $id_alamat = $_POST['id_alamat'];
        $nama_penerima = $_POST['nama_penerima'];
        $no_hp = $_POST['no_hp'];
        $provinsi = $_POST['provinsi'];
        $kota = $_POST['kota'];
        $kecamatan = $_POST['kecamatan'];
        $kode_pos = $_POST['kode_pos'];
        $detail_alamat = $_POST['detail_alamat'];

        // Memperbarui data alamat
        $query_ubah = $conn->prepare("
            UPDATE alamat
            SET nama_penerima = ?,
                no_hp = ?,
                provinsi = ?,
                kota = ?,
                kecamatan = ?,
                kode_pos = ?,
                detail_alamat = ?
            WHERE id_alamat = ? AND id_user = ?
        ");

        $query_ubah->execute([
            $nama_penerima,
            $no_hp,
            $provinsi,
            $kota,
            $kecamatan,
            $kode_pos,
            $detail_alamat,
            $id_alamat,
            $id_user
        ]);

        header("Location: alamat.php");
        exit;
    }

    // Mengambil data alamat pelanggan
    $query_alamat = $conn->prepare("
        SELECT *
        FROM alamat
        WHERE id_user = ?
        ORDER BY alamat_utama DESC, id_alamat DESC
    ");

    $query_alamat->execute([$id_user]);
    $data_alamat = $query_alamat->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alamat Saya | Mellune</title>

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .top-header {
            background-color: #b69acb;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 38px;
            z-index: 1050;
            box-sizing: border-box;
        }

        .main-header {
            background: linear-gradient(to right, #b69acb, #c9a4df, #f3b6d8);
            padding: 15px 20px;
            position: fixed;
            top: 38px;
            left: 0;
            width: 100%;
            height: 90px;
            z-index: 1049;
            box-sizing: border-box;
        }

        .logo-toko {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
        }

        .app-header {
            position: relative;
            display: block;
            width: 100%;
            height: 128px;
            padding: 0;
            background-color: white;
        }

        .app-sidebar {
            position: fixed !important;
            top: 128px !important;
            bottom: 0;
            height: calc(100vh - 128px) !important;
            background-color: #f0e8f5;
        }

        .sidebar-brand {
            height: auto;
            padding: 20px 10px;
            white-space: normal;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .foto-profil {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background-color: #d9c6e8;
            color: #9270b0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin-bottom: 10px;
        }

        .foto-profil img {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            object-fit: cover;
        }

        .nama-pelanggan {
            color: #9270b0;
            font-weight: 600;
            text-align: center;
        }

        .app-main {
            margin-top: 0 !important;
            margin-left: 250px !important;
            width: calc(100% - 250px);
        }

        .judul-halaman {
            color: #9270b0;
        }

        .card {
            border: none;
            border-radius: 10px;
        }

        .card-header {
            background-color: #ffffff;
        }

        .btn-mellune {
            background-color: #b69acb;
            color: #ffffff;
        }

        .btn-mellune:hover {
            background-color: #9270b0;
            color: #ffffff;
        }

        .kartu-alamat {
            border: 1px solid #eee5f3;
            border-radius: 10px;
            padding: 20px;
            background-color: #ffffff;
            margin-bottom: 15px;
        }

        .label-alamat {
            color: #9270b0;
            font-weight: 600;
        }

        .badge-alamat {
            background-color: #e9dff0;
            color: #9270b0;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .alamat-kosong {
            padding: 50px 20px;
            text-align: center;
            color: #9270b0;
        }

        /* Popup Edit Alamat */
        .modal-dialog {
            width: 450px;
            max-width: 90%;
            margin: 1.75rem auto;
        }

        .modal-content {
            height: 600px;
            max-height: 85vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .modal-header {
            flex-shrink: 0;
        }

        .modal-content form {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
        }

        .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }

        .modal-footer {
            flex-shrink: 0;
            background-color: #ffffff;
            border-top: 1px solid #eee5f3;
        }
                /* Mengatur posisi menu sidebar */
        .app-sidebar {
            display: flex;
            flex-direction: column;
        }

        .app-sidebar .sidebar-wrapper {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow-y: auto;
        }

        .app-sidebar .sidebar-wrapper nav {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 100%;
        }

        .menu-utama {
            flex: 1;
        }

        .menu-keluar {
            margin-top: auto;
            flex-shrink: 0;
        }
    </style>
</head>

<body class="layout-fixed bg-body-tertiary">

<div class="app-wrapper">

    <!-- HEADER -->
    <header class="app-header">

        <!-- HEADER ATAS -->
        <div class="top-header">
            <div class="container-fluid d-flex justify-content-between">
                <div>
                    Alamat Toko &nbsp; | &nbsp; Nomor Telepon
                </div>

                <div>
                    Bahasa: Indonesia &nbsp; | &nbsp; Media Sosial Resmi
                </div>
            </div>
        </div>

        <!-- HEADER UTAMA -->
        <div class="main-header">
            <div class="container-fluid d-flex align-items-center justify-content-between">

                <div class="d-flex align-items-center">
                    <img src="../assets/image/logo.jpeg"
                         alt="Logo Toko"
                         class="logo-toko">

                    <div class="ms-2">
                        <h4 class="mb-0">Mellune</h4>
                        <small>Bouquet & Accessories</small>
                    </div>
                </div>

                <div class="w-50">
                    <input type="text"
                           class="form-control"
                           placeholder="Cari buket, aksesori, atau lainnya...">
                </div>

                <div>
                    <a href="kranjang.php" class="text-secondary text-decoration-none">
                        <i class="bi bi-cart-fill"></i>
                        Kranjang
                    </a>

                    &nbsp;&nbsp;

<a href="index.php" class="text-secondary text-decoration-none">

                        Kembali
                    </a>
                </div>


            </div>
        </div>

    </header>

    <!-- SIDEBAR -->
    <aside class="app-sidebar shadow" data-bs-theme="light">

        <div class="sidebar-brand">

            <div class="foto-profil">
                <?php if (!empty($foto_profil) && file_exists('uploads/profil/' . $foto_profil)) { ?>
                    <img src="uploads/profil/<?= htmlspecialchars($foto_profil); ?>"
                         alt="Foto Profil">
                <?php } else { ?>
                    <i class="bi bi-person-fill"></i>
                <?php } ?>
            </div>

            <div class="nama-pelanggan">
                <?= htmlspecialchars($nama_pelanggan); ?>
            </div>

            <small class="text-secondary">
                Pelanggan Mellune
            </small>

        </div>

        <div class="sidebar-wrapper">

            <nav class="mt-2">

                <ul class="nav sidebar-menu flex-column menu-utama"
                    data-lte-toggle="treeview"
                    role="menu"
                    data-accordion="false">

                    <!-- MENU AKUN -->
                    <li class="nav-item menu-open">
                        <a href="#" class="nav-link active">
                            <i class="nav-icon bi bi-person-circle"></i>
                            <p>
                                Akun
                                <i class="nav-arrow bi bi-chevron-right"></i>
                            </p>
                        </a>

                        <ul class="nav nav-treeview">

                            <li class="nav-item">
                                <a href="profil.php" class="nav-link">
                                    <i class="nav-icon bi bi-person"></i>
                                    <p>Profil</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="alamat.php" class="nav-link active">
                                    <i class="nav-icon bi bi-geo-alt"></i>
                                    <p>Alamat</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="password.php" class="nav-link">
                                    <i class="nav-icon bi bi-lock"></i>
                                    <p>Ubah Password</p>
                                </a>
                            </li>

                        </ul>
                    </li>

                    <!-- MENU PESANAN -->
                    <li class="nav-item">
                        <a href="pesanan.php" class="nav-link">
                            <i class="nav-icon bi bi-bag"></i>
                            <p>Pesanan</p>
                        </a>
                    </li>

                    <!-- MENU FAVORIT -->
                    <li class="nav-item">
                        <a href="favorit.php" class="nav-link">
                            <i class="nav-icon bi bi-heart"></i>
                            <p>Favorit</p>
                        </a>
                    </li>

                </ul>

                <!-- MENU KELUAR -->
                <div class="menu-keluar">

                    <ul class="nav sidebar-menu flex-column">

                        <li class="nav-item">
                            <a href="../logout.php" class="nav-link">
                                <i class="nav-icon bi bi-box-arrow-right"></i>
                                <p>Keluar</p>
                            </a>
                        </li>

                    </ul>

                </div>

            </nav>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="app-main">

        <div class="app-content-header">

            <div class="container-fluid">

                <!-- JUDUL DAN TOMBOL TAMBAH ALAMAT -->
                <div class="d-flex justify-content-between align-items-center">

                    <h3 class="judul-halaman mb-0">
                        Alamat Saya
                    </h3>

                    <a href="tambah_alamat.php" class="btn btn-mellune">
                        <i class="bi bi-plus-circle"></i>
                        Tambah Alamat
                    </a>

                </div>

                <p class="text-secondary mt-2">
                    Kelola alamat pengiriman akun pelanggan Mellune.
                </p>

            </div>

        </div>

        <div class="app-content">

            <div class="container-fluid">

                <div class="card">

                    <div class="card-header">
                        <h5 class="judul-halaman mb-0">
                            Daftar Alamat Pengiriman
                        </h5>
                    </div>

                    <div class="card-body">

                        <?php if (count($data_alamat) > 0) { ?>

                            <?php foreach ($data_alamat as $alamat) { ?>

                                <div class="kartu-alamat">

                                    <div class="d-flex justify-content-between align-items-start">

                                        <div>
                                            <h5 class="label-alamat mb-2">
                                                <?= htmlspecialchars($alamat['nama_penerima']); ?>
                                            </h5>

                                            <p class="mb-2">
                                                <i class="bi bi-telephone"></i>
                                                <?= htmlspecialchars($alamat['no_hp']); ?>
                                            </p>
                                        </div>

                                        <?php if ($alamat['alamat_utama'] == 1) { ?>
                                            <span class="badge-alamat">
                                                <i class="bi bi-check-circle-fill"></i>
                                                Alamat Utama
                                            </span>
                                        <?php } ?>

                                    </div>

                                    <hr>

                                    <p class="mb-1">
                                        <?= htmlspecialchars($alamat['detail_alamat']); ?>
                                    </p>

                                    <p class="text-secondary mb-3">
                                        <?= htmlspecialchars($alamat['kecamatan']); ?>,
                                        <?= htmlspecialchars($alamat['kota']); ?>,
                                        <?= htmlspecialchars($alamat['provinsi']); ?>,
                                        <?= htmlspecialchars($alamat['kode_pos']); ?>
                                    </p>

                                    <div class="text-end">

                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditAlamat<?= $alamat['id_alamat']; ?>">
                                            <i class="bi bi-pencil-square"></i>
                                            Edit
                                        </button>

                                        <?php if ($alamat['alamat_utama'] != 1) { ?>
                                            <a href="utama_alamat.php?id=<?= $alamat['id_alamat']; ?>"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-star"></i>
                                                Jadikan Utama
                                            </a>
                                        <?php } ?>

                                        <a href="hapus_alamat.php?id=<?= $alamat['id_alamat']; ?>"
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Apakah kamu yakin ingin menghapus alamat ini?')">
                                            <i class="bi bi-trash"></i>
                                            Hapus
                                        </a>

                                    </div>

                                </div>

                            <?php } ?>

                        <?php } else { ?>

                            <div class="alamat-kosong">

                                <i class="bi bi-geo-alt" style="font-size: 55px;"></i>

                                <h5 class="mt-3">
                                    Belum Ada Alamat
                                </h5>

                                <p class="text-secondary">
                                    Kamu belum memiliki alamat pengiriman.
                                    Silakan tambahkan alamat terlebih dahulu.
                                </p>

                            </div>

                        <?php } ?>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<!-- MODAL EDIT ALAMAT -->
<?php foreach ($data_alamat as $alamat) { ?>

    <div class="modal fade"
         id="modalEditAlamat<?= $alamat['id_alamat']; ?>"
         tabindex="-1"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title judul-halaman">
                        Edit Alamat
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <form method="POST">

                    <div class="modal-body">

                        <input type="hidden" name="id_alamat"
                               value="<?= $alamat['id_alamat']; ?>">

                        <div class="mb-3">
                            <label class="form-label">Nama Penerima</label>
                            <input type="text" name="nama_penerima"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['nama_penerima']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor HP</label>
                            <input type="text" name="no_hp"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['no_hp']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Provinsi</label>
                            <input type="text" name="provinsi"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['provinsi']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kota</label>
                            <input type="text" name="kota"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['kota']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kecamatan</label>
                            <input type="text" name="kecamatan"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['kecamatan']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kode Pos</label>
                            <input type="text" name="kode_pos"
                                   class="form-control"
                                   value="<?= htmlspecialchars($alamat['kode_pos']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Detail Alamat</label>
                            <textarea name="detail_alamat"
                                      class="form-control"
                                      rows="3"
                                      required><?= htmlspecialchars($alamat['detail_alamat']); ?></textarea>
                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit"
                                name="ubah_alamat"
                                class="btn btn-mellune">
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php } ?>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- AdminLTE JS -->
<script src="../assets/js/adminlte.min.js"></script>

</body>
</html>
