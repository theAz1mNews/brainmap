<?php
session_start();
require_once "../db.php"; // $conn expected to be created here

header("Content-Type: application/json; charset=utf-8");

function json_response($msg, $success = false, $extra = []) {
    echo json_encode(array_merge(["message" => $msg, "success" => $success], $extra));
    exit;
}

// POST validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response("Тек POST сұраулар қабылданады.", false);
}

if (!isset($_POST['title'])) {
    json_response("Тақырып көрсетілмеген.", false);
}

$title_raw = trim($_POST['title']);
if ($title_raw === '') {
    json_response("Тақырып бос болмауы керек!", false);
}

// Basic length limit
$max_len = 255;
if (mb_strlen($title_raw) > $max_len) {
    json_response("Тақырып тым ұзын (макс {$max_len} таңба).", false);
}

// Remove HTML tags to reduce risk and store clean title
$title_clean = strip_tags($title_raw);

// Remove non-printable/control characters
$title_clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $title_clean);

// Session checks
$school = $_SESSION["director_data"]["school"] ?? null;
$creator = $_SESSION["director_data"]["fio"] ?? null;

if (!$school || !$creator) {
    json_response("Сессия деректері табылмады!", false);
}
$suspicious_patterns = [
    '/\bUNION\b/i',
    '/\bSELECT\b/i',
    '/\bINSERT\b/i',
    '/\bUPDATE\b/i',
    '/\bDELETE\b/i',
    '/\bDROP\b/i',
    '/;--|--|;|\/\*|\*\/|#/' // common SQL comment/terminator characters
];

foreach ($suspicious_patterns as $pat) {
    if (preg_match($pat, $title_raw)) {
        json_response("Кірген мәтінде рұқсат етілмеген символдар немесе өрнектер бар.", false);
    }
}

// At this point: use prepared statement to insert (prevents SQL injection).
$stmt = $conn->prepare("INSERT INTO `t_test_rooms` (`school`, `title`, `creator`, `passed`) VALUES (?, ?, ?, 0)");
if (!$stmt) {
    json_response("Дерекқорға қосылу қатесі (prepare): " . $conn->error, false);
}

$stmt->bind_param("sss", $school, $title_clean, $creator);

if ($stmt->execute()) {
    $insert_id = $stmt->insert_id;
    $stmt->close();
    $conn->close();

    json_response("Сәтті қосылды!", true, [
        "id" => $insert_id,
        "creator" => $creator
    ]);
} else {
    $err = $stmt->error ?: $conn->error;
    $stmt->close();
    $conn->close();

    json_response("Дерекқор қатесі: " . $err, false);
}
