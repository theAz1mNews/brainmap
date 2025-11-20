<?php
require_once "../db.php";
header("Content-Type: application/json; charset=utf-8");

$room = intval($_GET["room"] ?? 0);
if ($room <= 0) {
    echo json_encode(["success" => false, "message" => "Room ID дұрыс емес."]);
    exit;
}

$q = $conn->prepare("SELECT id, question, answer1, answer2, answer3, answer4, answer5, answer6, t_answers FROM t_tests WHERE room = ?");
$q->bind_param("i", $room);
$q->execute();
$res = $q->get_result();

$tests = [];
while ($row = $res->fetch_assoc()) {
    $tests[] = $row;
}

echo json_encode(["success" => true, "tests" => $tests]);
$conn->close();
