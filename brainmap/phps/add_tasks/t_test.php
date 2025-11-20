<?php
require_once "../db.php";
header("Content-Type: application/json; charset=utf-8");

$room = intval($_POST["room"] ?? 0);
$question = trim($_POST["question"] ?? "");
$t_answers = $_POST["t_answers"] ?? 0;

if ($room <= 0 || $question === "") {
    echo json_encode(["success" => false, "message" => "Сұрақ немесе бөлме көрсетілмеген."]);
    exit;
}

$answers = [];
for ($i = 1; $i <= 6; $i++) {
    $answers["answer$i"] = trim($_POST["answer$i"] ?? "");
}

$stmt = $conn->prepare("
  INSERT INTO t_tests (room, question, answer1, answer2, answer3, answer4, answer5, answer6, t_answers)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
  "issssssss",
  $room,
  $question,
  $answers['answer1'],
  $answers['answer2'],
  $answers['answer3'],
  $answers['answer4'],
  $answers['answer5'],
  $answers['answer6'],
  $t_answers
);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Сұрақ сәтті қосылды!"]);
} else {
    echo json_encode(["success" => false, "message" => "Қате: " . $stmt->error]);
}
$stmt->close();
$conn->close();
