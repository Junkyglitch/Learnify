<?php
require 'config.php';
require 'login.php';
require 'index.php';
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
session_start();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $firstname = $_POST['first_name'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    if(empty($firstname)){
        $errors[] = "First Name is empty";
    }
    if(empty($lastname)){
        $errors[] = "Last Name is empty";
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors[] = "Invalid email format";
    }
    if(strlen($password) < 6){
        $errors[] = "Password must be at least 6 characters long";
    }
    if(empty($errors)){
        $check = $pdo->prepare("select * from user where email = ?");
        $check->execute([$email]);
        $user = check->fetchColumn();
        if($user->rowCount() > 0){
            $errors[] = "Email already taken";
        }
        else{
            $pdo = connect();
            $stmt = $pdo->prepare("insert into user (email, password, username) values (?, ?, ?)");
            $hashed_password = password_hash($password, PASSWORD_DEFFAULT);
            $username = array($firstname, $lastname);
            $username = implode(" ", $username);
            $stmt->execute([$email, $hashed_password, $username]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            $file = fopen("users.txt", "a");
            fwrite($file, $username. ":" .$email. "," .$password);
            fclose($file);
            header("Location: index.php");
            exit();
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Register Page</title>
        <link rel="stylesheet" href="register.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <div class="register-container">
            <h2>Register</h2>
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="text" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="password">Pasword:</label>
                    <input type="password" id="password" name="password">
                </div>
                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name">
                </div>
                <button id="submit-btn" type="submit">Register</button>
                <button id="back-btn" type="button" onclick="window.location.href='login.php'">Back</button>
            </form>
        </div>

         <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
        <?php endif;?>

    </body>
</html>