<?php
session_start();
header("Content-Type: application/json");

ini_set('log_errors', 'On');
ini_set('error_log', __DIR__ . '/error_log.txt');
error_reporting(E_ALL);

if (!isset($_SESSION['director_data']["school"])) {
	http_response_code(400);
	echo json_encode(["error" => "Missing school_id"]);
	exit;
}

$school_id = intval($_SESSION['director_data']["school"]);

$json = file_get_contents("php://input");
$dataArray = json_decode($json, true);

if (!is_array($dataArray)) {
	http_response_code(400);
	echo json_encode(["error" => "Invalid JSON data"]);
	exit;
}

require_once('./db.php');

$conn -> query("DELETE FROM users WHERE iin IN (SELECT iin FROM teachers WHERE school = $school_id);");
$conn -> query("DELETE FROM teachers WHERE school = $school_id;");

// --- 4. Добавляем новых учителей и пользователей ---
$insertTeacher = $conn->prepare("
    INSERT INTO teachers (fio, iin, date, subject, school, data, password)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$insertUser = $conn->prepare("
    INSERT INTO users (iin, fio, photo, nickname, status, user_status, password)
    VALUES (?, ?, 0, ?, 'teacher', 'active', ?)
");

foreach ($dataArray as $row) {
	// поддержка разных ключей
	$fio = $row["fio"] ??  '';
	$iin = $row["iin"] ?? '';
	$date = $row["date"] ?? '';
	$data = isset($row["data"]) ? json_encode($row["data"]) : '{}';
	$subject = $row["subject"] ?? '';
	$nickname = $iin;
	$password = md5(substr($iin, 0, 6));

	if (empty($iin)) continue; // пропускаем пустые строки

	// teachers
	$insertTeacher->bind_param("ssssiss", $fio, $iin, $date, $subject, $school_id, $data, $password);
	$insertTeacher->execute();

	// users
	$insertUser->bind_param("ssss", $iin, $fio, $nickname, $password);
	$insertUser->execute();

}

$insertTeacher->close();
$insertUser->close();
$conn->close();

echo json_encode(["status" => "success", "message" => "Teachers and users updated"]);
?>
