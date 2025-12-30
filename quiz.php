<?php
require 'youtube_api.php';
require 'config.php';
require 'quiz_result.php';
require 'index.php';
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
session_start();
$progress_counter = "quiz_progress";
$correct_answers = "correct_answers";
$videoId = $_SESSION['videoId'] ?? null;
$videoDetails = get_youtube_video_details($videoId);
list($questions, $quiz_options, $correct_answers) = get_quiz_for_video($videoDetails);


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['answer'])) {
        if(isset($_COOKIE[$progress_counter])){
            $progress = $_COOKIE[$progress_counter] + 1;
        } else {
            $progress = 1;
        }
        setcookie($progress_counter, $progress, time() + (86400 * 30), "/");
        $chosen_answer = $_POST['answer'];
        if($chosen_answer === $correct_answers[$progress - 1]){
            if(isset($_COOKIE[$correct_answers])){
                $correct_count = $_COOKIE[$correct_answers] + 1;
            } else {
                $correct_count = $_COOKIE[$correct_answers];
            }
            setcookie($correct_answers, $correct_count, time() + (86400 * 30), "/");
        }
        if($_COOKIE[$progress_counter] === count($questions) && $_COOKIE[$correct_answers] >= (count($questions) / 2)){
            header("location: certificate.php");
            exit();
        }
        
    }
    else if(isset($_POST['back'])){
        header("Location: video.php");
        exit();
    }
}
$score = isset($_COOKIE[$correct_answers]) ? $_COOKIE[$correct_answers] : 0;
$_SESSION['score'] = $score;
$current = isset($_COOKIE[$progress_counter]) ? $_COOKIE[$progress_counter] : 0;
?>


<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Quiz Page</title>
        <link rel="stylesheet" href="quiz.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <div class="quiz-container">
            <h2>Quiz</h2>
            <div class="progress-bar">
                <div class="progress" style="width: 0%;"></div>
            </div>
            <form action="quiz.php" method="POST">
                <?php foreach($questions as $question):?>
                <h3><?php echo $question; ?></h3>
                <?php foreach ($quiz_options as $option): ?>
                <input type="radio" name="answer" value="A">
                <label for="A"><?php echo $option[0]?></label><br>
                <input type="radio" name="answer" value="B">
                <label for="B"><?php echo $option[1]?></label><br>
                <input type="radio" name="answer" value="C">
                <label for="C"><?php echo $option[2]?></label><br>
                <input type="radio" name="answer" value="D">
                <label for="D"><?php echo $option[3]?></label><br>  
                <?php endforeach; ?>
                <button class="submit-btn" type="submit">Next</button>
                <button class="back-btn" onclick="window.location.href='video.php'">Back to Course</button>
                <?php endforeach; ?>
            </form>
        </div>
        <script scr="quiz.js"></script>
    </body>
</html>