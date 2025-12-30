<?php
require 'youtube_api.php';
require 'config.php';
require 'quiz_result.php';
require 'index.php';
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
session_start();
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Video Page</title>
        <link rel="stylesheet" href="video.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <?php
        if (isset($_SESSION['videoId'])) {
            $videoId = $_SESSION['videoId'];
            $videoDetails = get_youtube_video_details($videoId);
            if ($videoDetails){
        ?>
        <div class="video-container">
            <h2><?php echo htmlspecialchars($videoDetails['title']); ?></h2>
            <iframe width="75%" height="25%" src="https://www.youtube.com/embed/<?php echo htmlspecialchars($videoId); ?>" frameborder="0" class="video-player" allowfullscreen></iframe>
            <p><?php echo htmlspecialchars($videoDetails['description']); ?></p>
            <?php foreach($videoDetails['tags'] as $tag): ?>
                <div class="videotag"><?php echo $tag; ?></div>
            <?php endforeach; ?>
        </div>
        <button name="back" class="back-btn" onclick="window.location.href='index.php'">Back</button>
        <button name="take-quiz" class="take-quiz-btn" onclick="window.location.href='quiz.php?videoId=<?php echo htmlspecialchars($videoId); ?>'">Take Quiz</button>
        <?php
            }else {
            echo "<p>Video not found.</p>";
            }
        } else {
            echo "<p>No video ID provided.</p>";
        }
        ?>
    </body>
</html>