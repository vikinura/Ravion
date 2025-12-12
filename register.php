<?php
require 'config/db.php';

if (isset($_POST['register'])) {

    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $email    = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek email sudah terdaftar?
    $check = mysqli_query($conn, "SELECT * FROM users2 WHERE email='$email' OR username='$username'");
    if (mysqli_num_rows($check) > 0) {
        echo "<script>alert('Email atau Username sudah digunakan!');</script>";
    } else {
        $query = mysqli_query($conn, 
"INSERT INTO users2 (fullname, username, email, password, role2)
VALUES('$fullname', '$username', '$email', '$password', 'user')");


        if ($query) {
            echo "<script>alert('Registrasi berhasil!'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('Gagal mendaftar!');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<h2>Registrasi Akun</h2>

<form action="register.php" method="POST">
    <input type="text" name="fullname" placeholder="Nama Lengkap" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="register">Daftar</button>
</form>

</body>
</html>
