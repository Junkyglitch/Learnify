<?php 
require 'index.php';
require 'config.php';
if(isset($_COOKIE['theme'])){
    $theme = $_COOKIE['theme'];
}
if(isset($_POST['submit'])){
    $query1 = $connect->prepare("INSERT INTO course (courseid, title, description,tags) VALUES (?, ?, ?, ?) ");
    $query1->execute([$_POST['videoFile'],$_POST['videotitle'] ,$_POST['videodescription'] ,$_POST['videotags']]);
    $videoId = $_POST['videoFile'];
    $tags = explode("", $_POST['videotags']);
     $new_video = [
                'title' => $_POST['videotitle'],
                'videoId' => $videoId,
                'thumbnail' => "https://img.youtube.com/vi/" . $videoId . "/hqdefault.jpg",
                'tags' => $tags
            ];
    $all_videos[] = $new_video;
}

?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Create Course Page</title>
        <link rel="stylesheet" href="create_course.css">
    </head>
    <body class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
        <div class="form-container">
            <h1>Post Course</h1>
            <form action="index.php">
                <div class="form-group">
                    <label for="videoFile">Video: </label>
                    <input type="file" name="videoFile" accept="video/*" required>
                </div>
                <div class="form-group">
                    <label for="videotitle">Video title: </label>
                    <input type="text" name="videotitle" required>
                </div>
                <div class="form-group">
                    <label for="videodescription">Video description: </label>
                    <textarea name="videodescription" id="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="videotags">Video tags: </label>
                    <input type="text" name="videotags" required>
                </div>
                 <button type="submit" name="submit" id="submit-btn">Submit</button>
            </form>
        </div>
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
