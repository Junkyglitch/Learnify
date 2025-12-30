<?php
require 'video.php';
require 'config.php';
require 'quiz.php';
require 'index.php';
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
session_start();
$user_id = $_SESSION['user_id'];
$username = $connect->prepare("select username from user where userid = ?");
$username->execute([$user_id]);
$username = $username->fetchColumn();
$videoId = $_SESSION['videoId'] ?? null;
$videoDetails = get_youtube_video_details($videoId);
$videotitle = $videoDetails['title'];
$score = $_SESSION['score'];

if($score > (count($questions) / 2)){
    $connect = connect();
    $stmt = $connect->prepare("INSERT INTO certificate (certificate_image) VALUES (?) where Certificateid = (select certificate_Certificateid from user)");
    $stmt->execute([$certificateImage]);
    $insert_course = $connect->prepare("INSERT INTO course (courseid, title, description, thumbnail, tags, is_completed) VALUES (?, ?, ?, ?, ?, 1)");
    $insert_course->execute([$_SESSION['videoId'], $video_details['title'], $video_details['description'],$video_details['thumbnail'], $video_details['tags']]);
    // Link to user
    $link_user = $connect->prepare("INSERT INTO completed_courses (user_userid, course_courseid ) VALUES (?, ?)");
    $link_user->execute([$_SESSION['user_id'], $_SESSION['videoId']]);
}

?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Certificate Page</title>
        <link rel="stylesheet" href="certificate.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <?php if($score >= (count($questions) / 2)): ?>
        <div class="certificate-container">
            <h2>Certificate of Completion</h2>
            <div class="content">
               <canvas id="certificateCanvas" width="800" height="600"></canvas>
            </div>
        </div>
        <?php else: ?>
            <div class="failure-message">
                <h2>Unfortunately, you did not pass the quiz.</h2>
                <p>Your score: <?php echo $score; ?>. You need at least <?php echo (count($questions) / 2); ?> to earn a certificate.</p>
                <button class="retry-btn" onclick="window.location.href='quiz.php'">Retry Quiz</button>
            </div>
        <?php endif; ?>
        <canvas id="certificateCanvas" width="800" height="600"></canvas>
<script>
function generateCertificate(userDetails, imageUrl) {
    const canvas = document.getElementById("certificateCanvas");
    const ctx = canvas.getContext("2d");

    // Load background image
    const img = new Image();
    img.src = imageUrl;

    img.onload = function() {
        // Draw background
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        // Text styling
        ctx.fillStyle = "#000"; // black text
        ctx.font = "30px Arial";
        ctx.textAlign = "center";

        // Add user details
        ctx.fillText("Certificate of Completion", canvas.width / 2, 100);
        ctx.fillText("This certifies that", canvas.width / 2, 200);

        ctx.font = "40px Arial bold";
        ctx.fillText(userDetails.name, canvas.width / 2, 260);

        ctx.font = "28px Arial";
        ctx.fillText("has successfully completed", canvas.width / 2, 320);
        ctx.fillText(userDetails.course, canvas.width / 2, 370);

    };
}

// Example usage:
generateCertificate(
    { name: <?php echo $username; ?>, course: <?php echo $videotitle; ?>},
    "images/certificate image.jpg" // path to your certificate background image
);
</script>
    </body>
</html>