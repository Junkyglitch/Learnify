<?php
require 'config.php';
require 'video.php';

function get_quiz_for_video($videoDetails) {
$data = [
    "model" => "gpt-4",
    "messages" => [
        ["role" => "system", "content" => "You are a quiz generator."],
        ["role" => "user", "content" => "Provide a quiz containing multiple questions related to the video of details $videoDetails with four options including one correct and finally return the data in a json format."]
    ],
    "temperature" => 0.7
];

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',   
    'Authorization: Bearer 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'
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
$response = curl_exec($ch);
curl_close($ch);
$result = json_decode($response, true);
// Get the assistant's reply
$content = $result['choices'][0]['message']['content'];

// Decode the JSON quiz returned by the model
$quiz = json_decode($content, true);

// Now you can access questions, options, and answers
$questions = $quiz['questions']; // assuming your prompt makes the model return this structure
$quiz_options = [];
$correct_answers = [];

foreach ($questions as $q) {
    $quiz_options[] = $q['options'];
    $correct_answers[] = $q['correct_answer'];
}


return [$questions, $quiz_options, $correct_answers];
}
?>
