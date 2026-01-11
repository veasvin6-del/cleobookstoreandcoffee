<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include "db.php";

$error = "";

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if($email && $password){
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 1){
            $row = $result->fetch_assoc();

            // TEMPORARY LOGIN: allow all users to log in with password '123456'
            if($password === '123456'){
                $_SESSION['user'] = [
                    'id' => $row['id'],
                    'name' => $row['name'],
                    'role' => $row['role'],
                    'branch_id' => $row['branch_id']
                ];

                // Redirect based on role
                if(strtolower($row['role']) === 'admin'){
                    header("Location: dashboard_steps.php");
                } else {
                    header("Location: dashboard_steps.php");
                }
                exit;
            }
        }

        $error = "Invalid email or password";
    } else {
        $error = "Please enter both email and password";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login</title>
<style>
body {font-family: Arial, sans-serif; background:#ffff; display:flex; justify-content:center; align-items:center; height:100vh; overflow:hidden;}
.login-card {background:#222; padding:30px; border-radius:20px; width:320px; box-shadow:0 0 30px rgba(0,255,255,0.4); position:relative;}
.login-card h2 {text-align:center; margin-bottom:25px; color:#0ff;}
.login-card input {width:100%; padding:10px; margin-bottom:15px; border:1px solid #0ff; border-radius:5px; background:#111; color:#0ff;}
.login-card input::placeholder {color:#0aa;}
.submit-btn {width:100%; padding:10px; background:#0ff; border:none; border-radius:5px; color:#111; font-weight:bold; cursor:pointer;}
.error {color:#f33; text-align:center; margin-bottom:10px;}
</style>
</head>
<body>

<div class="login-card">
    <h2>Login</h2>
    <?php if(!empty($error)) echo "<p class='error'>{$error}</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login" class="submit-btn">Login</button>
    </form>
</div>

</body>
</html>
