<?php
$api_key = "AIzaSyB2dZciUDKOWz_jn0W2yh6Gg7pUHF_uOXg";
function get_youtube_categories() {
    $categories = ["Education", "Technology", "Science", "Programming", "Mathematics"];
    return $categories;
}

function get_youtube_suggestions($categories) {
    global $api_key;
    $suggestions = [];
    foreach ($categories as $category) {
        $url = "https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=5&q=" . urlencode($category) . "&key=" . $api_key;
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        foreach ($data['items'] as $item) {
            $suggestions[] = [
                'title' => $item['snippet']['title'],
                'videoId' => $item['id']['videoId'],
                'thumbnail' => $item['snippet']['thumbnails']['default']['url']
            ];
        }
    }
    return $suggestions;
}

function get_youtube_video_details($videoId) {
    global $api_key;
    $url = "https://www.googleapis.com/youtube/v3/videos?part=snippet&id=" . urlencode($videoId) . "&key=" . $api_key;
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    if (!empty($data['items'])) {
        $item = $data['items'][0];
        return [
            'title' => $item['snippet']['title'],
            'description' => $item['snippet']['description']
        ];
    }
    return null;
}

?>