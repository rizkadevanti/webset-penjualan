
<?php
session_start();

include 'config.php';

$database = new Database();
$conn = $database->getConnection();

if (isset($_POST['register'])) {

    $nama_lengkap = $_POST['nama_lengkap'];
    $email = $_POST['email'];
    $no_hp = $_POST['no_hp'];
    $gender = $_POST['gender'];
    $password = md5($_POST['password']);
    $konfirmasi_password = md5($_POST['konfirmasi_password']);

    if ($password == $konfirmasi_password) {

        $query = $conn->prepare("INSERT INTO users (nama_lengkap, gender, email, no_hp, password, role) VALUES (:nama_lengkap, :gender, :email, :no_hp, :password, 'pelanggan')");

$query->execute([
    'nama_lengkap' => $nama_lengkap,
    'gender' => $gender,
    'email' => $email,
    'no_hp' => $no_hp,
    'password' => $password
]);

        header("Location: login.php");
        exit;

    } else {

        $pesan = "Konfirmasi password tidak sesuai.";

    }

}
?>

<!DOCTYPE html>
<html lang="id">

<!--begin::Head-->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mellune</title>

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <!--end::Required Plugin(AdminLTE)-->

    <style>
        body {
            background: linear-gradient(135deg, 
                #d8c2ed 0%,
                #ffffff 50%,
                #f0cadd 100%);
            min-height: 100vh;
        }

        .card {
            background-color: #fbfcf6;
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(120, 80, 150, 0.15);
        }
    </style>
</head>
<!--end::Head-->

<!--begin::Body-->
<body>

    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">

            <div class="col-md-5">

                <!--begin::Card-->
                <div class="card">

                    <div class="card-body" style="padding: 35px;">

                        <!--begin::Logo-->
                        <div class="text-center mb-3">
                            <img src="assets/image/logo.jpeg" alt="Logo Mellune" width="100" height="100" style="border-radius: 50%; object-fit: cover;">
                        </div>
                        <!--end::Logo-->

                        <h3 class="text-center">Buat Akun Mellune</h3>
                        <p class="text-center">Silakan lengkapi data untuk membuat akun.</p>

                        <?php if (isset($pesan)) { ?>
                            <div class="alert alert-danger">
                                <?php echo $pesan; ?>
                            </div>
                        <?php } ?>

                        <!--begin::Form-->
                        <!--begin::Form-->
<form method="POST">

    <div class="form-group mb-3">
        <label>Nama Lengkap</label>
        <input type="text" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
    </div>

    <div class="form-group mb-3">
        <label>Gender (Opsional)</label>
        <select name="gender" class="form-control">
            <option value="">Pilih gender</option>
            <option value="Laki-laki">Laki-laki</option>
            <option value="Perempuan">Perempuan</option>
        </select>
    </div>

    <div class="form-group mb-3">
        <label>Email</label>
        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
    </div>

    <div class="form-group mb-3">
        <label>Nomor HP</label>
        <input type="text" name="no_hp" class="form-control" placeholder="Masukkan nomor HP" required>
    </div>

    <div class="form-group mb-3">
        <label>Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
    </div>

    <div class="form-group mb-3">
        <label>Konfirmasi Password</label>
        <input type="password" name="konfirmasi_password" class="form-control" placeholder="Masukkan ulang password" required>
    </div>

    <button type="submit" name="register" class="btn btn-primary btn-block mt-3">
        Daftar
    </button>

</form>
<!--end::Form-->
                        <!--end::Form-->

                    </div>

                </div>
                <!--end::Card-->

            </div>

        </div>
    </div>

</body>
<!--end::Body-->

</html>
