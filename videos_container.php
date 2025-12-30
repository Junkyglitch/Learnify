<?php
require 'config.php';
require 'index.php';
require 'youtube_api.php';
session_start();
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
$videos = $_GET['videos'];
if(isset($_GET['category'])){
    $Category = $_GET['category'];
    $suggestions = get_youtube_suggestions($category);
}

if(isset($_POST['resume-course'])){
    $_SESSION['videoId'] = $_POST['course_id'];
    header("Location: video.php");
    exit();
}
if(isset($_POST['enroll-paid-course'])){
    $user_type = $connect->prepare("select user_type from user where id = ?");
    $user_type->execute([$_SESSION['user_id']]);
    $user_type = $user_type->fetchColumn();
    if($user_type === 'VIP' && $paid_courses_count < 5){
        $paid_courses_count = isset($_COOKIE[$paid_courses_count_cookie]) ? $_COOKIE[$paid_courses_count_cookie] + 1 : 1;
        setcookie($paid_courses_count_cookie, $paid_courses_count, time() + (86400 * 30), "/");
        $video_id = $_POST['videoId'];
        $video_details = get_youtube_video_details($video_id);
        // Insert course
        $insert_course = $connect->prepare("INSERT INTO course (courseid, title, description, thumbnail, tags, is_paid) VALUES (?, ?, ?, ?, ?, 1)");
        $insert_course->execute([$video_id, $video_details['title'], $video_details['description'],$video_details['thumbnail'], $video_details['tags']]);
        $courseId = $insert_course->lastInsertId();
        // Link to user
        $link_user = $connect->prepare("INSERT INTO enrolled_paid_courses (user_userid, course_courseid ) VALUES (?, ?)");
        $link_user->execute([$_SESSION['user_id'], $video_id]);
        $_SESSION['videoId'] = $_POST['videoId'];
        $tags = $_POST['videotags'];
        foreach($tags as $tag){
            $categories[] = $tag;
        }
        header("Location: video.php");
        exit();
    }
    else{
        header("Location: membership.php");
        exit();
    }

}
if(isset($_POST['enroll-free-course'])){
    $video_id = $_POST['videoId'];
    $video_details = get_youtube_video_details($video_id);
     // Insert course
    $insert_course = $connect->prepare("INSERT INTO course (courseid, url, title, description,thumbnail, tags, is_paid) VALUES (?, ?, ?, ?, ?, 0)");
    $insert_course->execute([$video_id, $video_details['title'], $video_details['description'],$video_details['thumbnail'], $video_details['tags']]);
    // Link to user
    $link_user = $connect->prepare("INSERT INTO enrolled_free_courses (user_userid, course_courseid) VALUES (?, ?)");
    $link_user->execute([$_SESSION['user_id'], $video_id]);
    $_SESSION['videoId'] = $_POST['videoId'];
    $tags = $_POST['videotags'];
    foreach($tags as $tag){
        $categories[] = $tag;
    }
    header("Location: video.php");
    exit();
}

if(isset($_POST['back'])){
    header("Location: index.php");
    exit();
}
$enrolled_free_courses = $connect->prepare(" SELECT c.*
FROM course c
JOIN enrolled_free_courses cu ON c.id = cu.course_courseid
WHERE cu.user_userid = ?;

");
$enrolled_free_courses->execute([$_SESSION['user_id']]);
$enrolled_free_courses = $enrolled_courses->fetchAll(PDO::FETCH_COLUMN);
$enrolled_paid_courses = $connect->prepare(" SELECT c.*
FROM course c
JOIN enrolled_paid_courses cu ON c.id = cu.course_courseid
WHERE cu.user_userid = ?;

");
$enrolled_paid_courses->execute([$_SESSION['user_id']]);
$enrolled_paid_courses = $enrolled_paid_courses->fetchAll(PDO::FETCH_COLUMN);
$enrolled_courses = array_merge($enrolled_free_courses, $enrolled_paid_courses);
$completed_courses = $connect->prepare(" SELECT c.*
FROM course c
JOIN completed_courses cu ON c.id = cu.course_courseid
WHERE cu.user_userid = ?;

");
$completed_courses->execute([$_SESSION['user_id']]);
$completed_courses = $completed_courses->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Videos View Page</title>
        <link rel="stylesheet" href="videos_container.css">
    </head>
    <body class="<?php echo $theme === "dark" ? "dark-mode" : ""; ?>">
        <button name="back" class="back-btn"> Back</button>
        <div class="videos-container">
            <?php foreach($videos as $video): 
            if($videos === $enrolled_courses):
            $course_id = $video['courseid'];
            $course_details = get_youtube_video_details($course_id);
               ?>
                <div class="video-item">
                        <img src="<?php echo htmlspecialchars($course_details['thumbnail']); ?>" class="video-thumbnail" alt="Video Thumbnail">
                            <div class="enroll-button-container">
                                <h4><?php echo htmlspecialchars($course_details['title']); ?></h4>
                                <form action="video.php" method="POST" target="_blank">
                                    <input type="hidden" name="videoId" value="<?php echo htmlspecialchars($course_id); ?>">
                                    <button type="submit" name="resume-course" class="enroll-btn">RESUME</button>
                                </form>
                            </div>
                    </div>
            <?php elseif($videos === $completed_courses):
                $course_id = $video['courseid'];
                $video_details = get_youtube_video_details($video_id);
                ?>
                <div class="video-item">
                        <img src="<?php echo htmlspecialchars($course_details['thumbnail']); ?>" class="video-thumbnail" alt="Video Thumbnail">
                        <h1><?php echo $video_details['title']; ?></h1>
                </div>
            <?php elseif($videos === $suggestions):
            $paid= rand(0, 1);
                if($paid == 1): ?>
                    <div class="video-item">
                        <img src="<?php echo htmlspecialchars($video['thumbnail']); ?>" class="video-thumbnail" alt="Video Thumbnail">
                        <div class="enroll-button-container">
                            <h4><?php echo htmlspecialchars($video['title']); ?></h4>
                            <form action="video.php" method="POST" target="_blank">
                                    <input type="hidden" name="videoId" value="<?php echo htmlspecialchars($video['videoId']); ?>">
                                    <input type="hidden" name="videotags" value="<?php echo htmlspecialchars($video['tags']); ?>">
                                    <button type="submit" name="enroll-paid-course" class="enroll-btn">ENROLL</button>
                            </form>
                        </div>
                    </div>
                <?php elseif($paid == 0): ?>
                    <div class="video-item">
                        <img src="<?php echo htmlspecialchars($video['thumbnail']); ?>" class="video-thumbnail" alt="Video Thumbnail">
                        <div class="enroll-button-container">
                            <h4><?php echo htmlspecialchars($video['title']); ?></h4>
                            <form action="video.php" method="POST" target="_blank">
                                    <input type="hidden" name="videoId" value="<?php echo htmlspecialchars($video['videoId']); ?>">
                                    <input type="hidden" name="videotags" value="<?php echo htmlspecialchars($video['tags']); ?>">
                                    <button type="submit" name="enroll-free-course" class="enroll-btn">ENROLL</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </body>
</html>