<?php
include '../config/db.php';

// START SESSION SAFELY
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// IF ALREADY LOGGED IN
if(isset($_SESSION['user'])){
    header("Location: ../pages/dashboard.php");
    exit;
}

// LOGIN LOGIC
if(isset($_POST['login'])){

    $u = $_POST['username'] ?? '';
    $p = md5($_POST['password'] ?? '');

    $res = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");

    if($res && $res->num_rows > 0){

        $row = $res->fetch_assoc();

        $_SESSION['user'] = $row['username'];
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role'] = $row['role'];

        header("Location: ../pages/dashboard.php");
        exit;

    } else {
        $error = "Invalid Username or Password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>

<style>
body {
    font-family: system-ui;
    background: #f3f4f6;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.card {
    background:white;
    padding:30px;
    border-radius:12px;
    width:350px;
    box-shadow:0 10px 25px rgba(0,0,0,0.05);
}

input {
    width:100%;
    padding:10px;
    margin-bottom:15px;
}

button {
    width:100%;
    padding:10px;
    background:#4f46e5;
    color:white;
    border:none;
}

.error {
    background:#fee2e2;
    color:red;
    padding:10px;
    margin-bottom:10px;
}
</style>

</head>

<body>

<div class="card">

<h2>Welcome Back</h2>

<?php if(isset($error)){ ?>
<div class="error"><?php echo $error; ?></div>
<?php } ?>

<form method="POST">

<input type="text" name="username" placeholder="Username" required>

<input type="password" name="password" placeholder="Password" required>

<button type="submit" name="login">Sign In</button>

</form>

</div>

</body>
</html>