<?php
require 'config.php';
require 'index.php';
session_start();
if(isset($_COOKIE['logged']) && $_COOKIE['logged'] === 'true'){
    header("Location: index.php");
    exit();
}
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors[] = "Invalid email format";
    }
    if(strlen($password) < 6){
        $errors[] = "Password must be at least 6 characters long";
    }
    if(empty($errors)){
        $check = $connect->prepare("select * from user where email = ?");
        $user = $check->execute([$email]);
        if($user->rowCount() > 0){
            $errors[] = "Email already taken";
        }
        else{
            $file = fopen("users.txt", "r");
            while(($line = fgets($file)) !== false){
                list($user, $information) = explode(":", trim($line));
                    list($verify_email, $verify_password) = explode(",", trim($information));
                    if(($verify_email === $email) && ($verify_password === $password)){
                        $_SESSION['email'] = $email;
                        $_SESSION['password'] = $password;
                        $_SESSION['username'] = $user;
                        setcookie('logged', 'true',  time() + (30 * 24 * 60 * 60), "/");
                        header("Location: index.php");
                        exit();
                    }
                
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login Page</title>
        <link rel="stylesheet" href="login.css">
    </head>
    <body class="<?php echo $theme === "dark" ? "dark-mode" : ""; ?>">
        <div class="login-container">
            <h2>Login</h2>
            <form action="index.php" method="POST">
                <div class="form-group">
                    <label for="email">email:</label>
                    <input type="text" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password">
                </div>
                <button id="submit-btn" type="submit">Login</button>
                <button id="register-btn" type="button" onclick="window.location.href='register.php'">Register</button>
            </form>
            <?php if (!empty($errors)): ?>
                <div class="eror-messages">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </body>
</html>