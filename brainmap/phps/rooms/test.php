<?php
header("Content-Type: application/json");

$postData = file_get_contents("php://input");

echo json_encode([
    "method" => $_SERVER["REQUEST_METHOD"],
    "content_type" => $_SERVER["CONTENT_TYPE"] ?? null,
    "raw" => $postData,
    "post" => $_POST
]);