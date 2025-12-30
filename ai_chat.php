<?php
require 'index.php';
require 'AI_prompt_api.php';
session_start();
$user_id = $_SESSION['user_id'];
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
$username = $connect->prepare("select username from user where userid = ?");
$username->execute([$user_id]);
$username = $username->fetchColumn();
$file_name = $username. "_ai_chat.txt";
$file = fopen($file_name, "r");
$chat = array();
while(($line = fgets($file)) !== false){
    list($prompt, $response) =  explode(":", trim($line));
    $chat[$prompt] = $response;
}
fclose($file);
if(isset($_POST['submit'])){
    $response = get_response($_POST['prompt']);
    $chat[$_POST['prompt']] = $response;
    $file = fopen($file_name, "a");
    fwrite($file, $_POST['prompt']. ":" .$response);
    fclose($file);
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>AI Chat Page</title>
        <link rel="stylesheet" href="ai_chat.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <?php if(file_exists($file) && filesize($file) === 0): ?>
            <div class="welcome-message">
                Welcome How can I help you today with your courses?
            </div>
        <?php else: ?>
        <div class="chat-container">
            <?php foreach($chat as $prompt => $response): ?>
                <div class="prompt"><?php echo $prompt?></div>
                <div class="response"><?php echo $response?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <form action="POST">
            <input name="prompt" type="text" placeholder="Type a prompt...">
            <button type="submit" name="submit">submit</button>
        </form>
        <nav>
        <a href="index.php"><img class="nav-image" src="images/home icon.jpg" alt=""></a>
        <?php if($usertype === "Author"): ?>
            <a href="create_course.php"><img class="nav-image" src="images/plus icon.jpg" alt=""></a>
        <?php endif; ?>
        <a href="feed.php"><img class="nav-image" src="images/trend icon.webp" alt=""></a>
        <a href="ai_chat.php"><img class="nav-image" src="images/OIP.jfif" alt=""></a>
       </nav>
    </body>
</html>