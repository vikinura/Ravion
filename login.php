<?php
session_start();
require 'db_connect.php';

if (isset($_POST['login'])) {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $result = mysqli_query($conn, 
        "SELECT * FROM users2 WHERE username='$username' OR email='$username'");

    if (mysqli_num_rows($result) === 1) {

        $row = mysqli_fetch_assoc($result);

        if (password_verify($password, $row['password'])) {

            // simpan sesi
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role2'] = $row['role2'];

            // Arahkan berdasarkan role
            if ($row['role2'] == 'admin') {
                header("Location: ADMIN/adminpage.php");
                exit;
            } else {
                header("Location: homeuser.php");
                exit;
            }

        } else {
            echo "<script>alert('Password salah!');</script>";
        }

    } else {
        echo "<script>alert('Akun tidak ditemukan!');</script>";
    }
}
?>
<?php
require 'db_connect.php';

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
    <title>Login</title>
    <style>
    body {
      font-family: Arial;
      background: #f5f5f5;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .card {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      width: 300px;
      text-align: center;
    }
    input {
      width: 90%;
      padding: 10px;
      margin: 8px 0;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    button {
      width: 95%;
      padding: 10px;
      border: none;
      background: #333;
      color: white;
      border-radius: 5px;
      cursor: pointer;
    }
  </style>
</head>
<body>
<div class="card">
      <h2>Login</h2>
     <form action="login.php" method="POST">
    <input type="text" name="username" placeholder="Username atau Email" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="login">Masuk</button>
     </form>
<p style="text-align:center; margin-top:10px;">
    Belum punya akun?
    <a href="index.html">Buat akun baru</a>
</p>

</div>
</body>
</html>
