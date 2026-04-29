<?php include 'config/db.php'; ?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Login</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
<div class="card p-4 mx-auto" style="max-width:400px;">

<h3 class="text-center">Login</h3>

<form method="POST">
    <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
    <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
    <button name="login" class="btn btn-dark w-100">Login</button>
</form>

<?php
if (isset($_POST['login'])) {
    $u = $_POST['username'];
    $p = md5($_POST['password']); // match DB

    $res = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");

    if ($res->num_rows > 0) {
        $_SESSION['user'] = $u;
        header("Location: pages/dashboard.php");
    } else {
        echo "<div class='alert alert-danger mt-3'>Invalid login!</div>";
    }
}
?>

</div>
</div>

</body>
</html>