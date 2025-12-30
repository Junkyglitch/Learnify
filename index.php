<?php
require 'youtube_api.php';
require 'login.php';
require 'register.php';
require 'config.php';
session_start();
$connect = connect();
$theme = $_COOKIE['theme'] ?? 'light';
if(isset($_POST['them-btn'])){
    if($theme === 'dark'){
        $theme = 'light';
        $_COOKIE['theme'] = 'light';
    }
    elseif($theme === 'light'){
        $theme = 'dark';
        $_COOKIE['theme'] = 'dark';
    }
}
$all_videos = get_all_videos();
$categories = get_youtube_categories();
$visit_cookie_name = "visit_count";
$paid_courses_count_cookie = "paid_courses_count";
$user_id = $connect->prepare("select userid from user where email = ? and password = ?");
$user_id->execute([$_SESSION['email'], $_SESSION['password']]);
$user_id = $user_id->fetchColumn();
$_SESSION['user_id'] = $user_id;
$img = $connect->prepare("select profile_picture from user where id = ?");
$img->execute([$_SESSION['user_id']]);
$user_img = $img->fetchColumn();

// Today's date (only the day, not time)
$today = date("Y-m-d");

// Check if cookies exist
if (isset($_COOKIE['last_visit']) && isset($_COOKIE['streak'])) {
    $lastVisit = $_COOKIE['last_visit'];
    $streak = (int)$_COOKIE['streak'];

    if ($lastVisit === date("Y-m-d", strtotime("-1 day"))) {
        // User came back the next day → increase streak
        $streak++;
    } elseif ($lastVisit !== $today) {
        // User skipped days → reset streak
        $streak = 1;
    }
} else {
    // First visit → start streak
    $streak = 1;
}

// Update cookies (expire in 30 days)
setcookie("last_visit", $today, time() + (30 * 24 * 60 * 60), "/");
setcookie("streak", $streak, time() + (30 * 24 * 60 * 60), "/");



if(isset($_COOKIE[$visit_cookie_name])){
    $visit_count = $_COOKIE[$visit_cookie_name] + 1;
} else {
    $visit_count = 1;
}
if(isset($_POST['category'])){
    $_SESSION['category'] = $_POST['categoryname'];
}
if(isset($_POST['resume-course'])){
    $_SESSION['videoId'] = $_POST['course_id'];
    header("Location: video.php");
    exit();
}
if(isset($_POST['enroll-paid-course'])){
    $user_type = $connect->prepare("select usertype from user where id = ?");
    $user_type->execute([$_SESSION['user_id']]);
    $user_type = $user_type->fetchColumn();
    $paid_courses_count = $connect->prepare("select paid_courses_count from user where userid = ?");
    $paid_courses_count->execute([$_SESSION['user_id']]);
    $paid_courses_count = $paid_courses_count->fetchColumn();
    if($user_type === 'VIP' && $paid_courses_count < 5){
        $update_count = $connect->prepare("update user set paid_courses_count = paid_courses_count + 1 where userid = ?");
        $update_count->execute([$_SESSION['user_id']]);
        $video_id = $_POST['videoId'];
        $video_details = get_youtube_video_details($video_id);
        // Insert course
        $insert_course = $connect->prepare("INSERT INTO course (courseid, title, description, thumbnail, tags, is_paid) VALUES (?, ?, ?, ?, ?, 1)");
        $insert_course->execute([$_POST['videoId'], $video_details['title'], $video_details['description'],$video_details['thumbnail'], $video_details['tags']]);
        // Link to user
        $link_user = $connect->prepare("INSERT INTO enrolled_paid_courses (user_userid, course_courseid ) VALUES (?, ?)");
        $link_user->execute([$_SESSION['user_id'], $_POST['videoId']]);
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
    $insert_course = $connect->prepare("INSERT INTO course (courseid, title, description,thumbnail, tags, is_paid) VALUES (?, ?, ?, ?, ?, 0)");
    $insert_course->execute([$_POST['videoId'], $video_details['title'], $video_details['description'],$video_details['thumbnail'], $video_details['tags']]);
    // Link to user
    $link_user = $connect->prepare("INSERT INTO enrolled_free_courses (user_userid, course_courseid) VALUES (?, ?)");
    $link_user->execute([$_SESSION['user_id'], $_POST['videoId']]);
    $_SESSION['videoId'] = $_POST['videoId'];
    $tags = $_POST['videotags'];
    foreach($tags as $tag){
        $categories[] = $tag;
    }
    header("Location: video.php");
    exit();
}
if(isset($_POST['logout-btn'])){
    session_unset();
    session_destroy();
    $_COOKIE['logged'] = 'false';
    header("Location: login.php");
    exit();
}
setcookie($visit_cookie_name, $visit_count, time() + (86400 * 30), "/");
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
        <title>Home Page</title>
        <link rel="stylesheet" href="home.css">
    </head>
    <body class="<?php echo $Theme === 'dark' ? 'dark-mode' : '';?>">
       <header>
        <div class="header-info">
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="header-info-left">
                    <button class="profile-settings-image" onclick="window.location.href='profile_settings.php'">
                        <img src="data:image/jpeg;base64,<?php echo htmlspecialchars($user_img); ?>" alt="Profile Picture" class="profile-picture">
                    </button>
                    <div class="streak">
                        <img class="streak-image" src="images/OIP.webp" alt="streak-image">
                        <?php echo $_COOKIE['streak']; ?>
                    </div>
                </div>
                <div class="header-info-right">
                    <a href="logout.php" name="logout-btn" class="logout-button">Logout</a>
                    <button id="theme-btn" class="dark" name="theme-btn"><img src="images/<?php echo $theme == 'dark' ? 'dark theme icon.webp' : 'light theme mode icon.jpg'?>" class = "theme-image" alt=""></button>
                </div>
            <?php else: ?>
                <div class="header-info-left">
                    <button class="profile-settings-image" onclick="window.location.href='profile_settings.php'">
                        <img src="images/empty-profile.png" alt="Profile Picture" class="profile-picture">
                    </button>
                 <div class="streak">
                        <img class="streak-image" src="images/OIP.webp" alt="">
                        <?php echo $_COOKIE['streak']; ?>
                    </div>
                </div>
                <div class="header-info-right">
                    <a href="logout.php" name="logout-btn" class="logout-button">Logout</a>
                    <button id="theme-btn" class="dark" name="theme-btn"><img src="images/<?php echo $theme == 'dark' ? 'dark theme icon.webp' : 'light theme mode icon.jpg'?>" class = "theme-image" alt=""></button>
                </div>
            <?php endif; ?>
        </div>
        <div class="welcome-container">
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php if($visit_count == 1): ?>
                    <div class="welcome-message">
                        <h2>Welcome <?php echo htmlspecialchars($_SESSION['username']); ?>! This is your first visit.</h2>
                        <p>Find your personalized courses and recommendations below</p>
                    </div>
                    <img src="images/learnify home page.png" alt="home page image" class="home-page-image">
                <?php else: ?>
                    <div class="welcome-message">
                        <h2>Welcome back <?php echo htmlspecialchars($_SESSION['first_name']); ?>! You have visited us <?php echo $visit_count; ?> times.</h2>
                        <p>Find your personalized courses and recommendations below</p>
                    </div>
                    <img src="images/learnify home page.png" alt="home page image" class="home-page-image">
                <?php endif; ?>
            <?php endif; ?>
        </div>
       </header>
       <main>
        <div class="enrolled-courses">
             <div class="container-info">
                <h1>Enrolled Courses:</h1>
                <a class="view-all-btn" href="videos_container.php?videos=<?php echo $enrolled_courses; ?>">View all</a>
            </div>
            <div class="videos-container">
                <?php if(empty($enrolled_courses)): ?>
                <p>You are not enrolled in any courses yet.</p>
            <?php else: ?>
                <?php foreach($enrolled_courses as $course): 
                    $course_id = $course['courseid'];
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
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
        </div>
        <div class="completed-courses">
            <div class="container-info">
                <h1>Completed Courses:</h1>
                <a class="view-all-btn" href="videos_container.php?videos=<?php echo $completed_courses; ?>">View all</a>
            </div>
            <div class="videos-container">
                <?php foreach($completed_courses as $course):
                $course_id = $course['courseid'];
                $video_details = get_youtube_video_details($video_id);
                ?>
                <div class="video-item">
                        <img src="<?php echo htmlspecialchars($course_details['thumbnail']); ?>" class="video-thumbnail" alt="Video Thumbnail">
                        <h1><?php echo $video_details['title']; ?></h1>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <div class="suggestion-categories">
            <h2>Suggested Categories: </h2>
                <?php foreach($categories as $category): ?>
                    <form method="POST">
                        <input type="hidden" name="categoryname" value="<?php echo htmlspecialchars($category); ?>">
                        <button name="category" class="category-btn"><?php echo htmlspecialchars($category); ?></button>
                    </form>
                <?php endforeach; ?>
        </div>
        <div class="explore-videos">
            <div class="container-info">
                <h1>Explore:</h1>
                <a class="view-all-btn" href="videos_container.php?videos=<?php
                $selectedCategory = $_POST['category'] ?? null;
                $suggestions = $selectedCategory ? get_youtube_suggestions($selectedCategory) : [];
                echo $suggestions. "&category=" .$selectedCategory; ?>">View all</a>
            </div>
            <div class="videos-container">
                <?php 
                foreach($suggestions as $video):
                $paid= rand(0, 1);
                if($paid === 1): ?>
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
                <?php elseif($paid === 0): ?>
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
                <?php endforeach; ?>        
            </div>
        </div>
       </main>
       <nav>
        <a href="index.php"><img class="nav-image" src="images/home icon.jpg" alt=""></a>
        <?php if($usertype === "Author"): ?>
            <a href="create_course.php"><img class="nav-image" src="images/plus icon.jpg" alt=""></a>
        <?php endif; ?>
        <a href="feed.php"><img class="nav-image" src="images/trend icon.webp" alt=""></a>
        <a href="ai_chat.php"><img class="nav-image" src="images/OIP.jfif" alt=""></a>
       </nav>
       <script src="index.js"></script>
    </body>
</html>