<?php
session_start();
header("Content-Type: application/json");

// Show PHP errors while debugging (disable in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    if (!isset($_SESSION['director_data']["school"])) {
        throw new Exception("Missing school_id", 400);
    }

    $school_id = intval($_SESSION['director_data']["school"]);

    $json = file_get_contents("php://input");
    $dataArray = json_decode($json, true);

    if (!is_array($dataArray)) {
        throw new Exception("Invalid JSON data", 400);
    }

    require_once('./db.php');
	
	$conn -> query("DELETE FROM users WHERE iin IN (SELECT iin FROM students WHERE school_id = $school_id);");
	$conn -> query("DELETE FROM students WHERE school_id = $school_id;");

    /**
     * Step 1: Update class for old students

    $result = $conn->query("SELECT id, clas FROM students WHERE school_id = " . intval($school_id));
    if (!$result) {
        throw new Exception("Database error: " . $conn->error, 500);
    }
	
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        $clas = $row['clas'];

        if (preg_match('/^(\d+)(.+)$/u', $clas, $matches)) {
            $num = intval($matches[1]);
            $letter = $matches[2];
            $newClas = ($num + 1) . $letter;

            $upd = $conn->prepare("UPDATE students SET clas = ? WHERE id = ?");
            if (!$upd) {
                throw new Exception("Prepare failed: " . $conn->error, 500);
            }
            $upd->bind_param("si", $newClas, $id);
            $upd->execute();
            $upd->close();
        }
    }
    $result->close();
	*/
    /**
     * Step 2: Prepare insert statements
     */
    $insertStudent = $conn->prepare("INSERT INTO students 
        (school_id, fio, iin, datee, clas, nickname, profilePhoto, subers, subed, public, settings, room, timee, password, data)
        VALUES (?, ?, ?, ?, ?, ?, 0, '[]', '[]', '[]', '', 0, '', ?, ?)");
    if (!$insertStudent) {
        throw new Exception("Prepare failed: " . $conn->error, 500);
    }

    // 8 params → i s s s s s s s
    // (school_id, fio, iin, datee, clas, nickname, password, data)
    $insertUser = $conn->prepare("INSERT INTO users 
        (iin, fio, photo, nickname, status, user_status, password)
        VALUES (?, ?, 0, ?, 'student', 'active', ?)");
    if (!$insertUser) {
        throw new Exception("Prepare failed: " . $conn->error, 500);
    }
	
	$conn->query("DELETE FROM users WHERE iin IN (SELECT iin FROM students)");
	$conn->query("TRUNCATE TABLE students");
	
    // 4 params → s s s s
    // (iin, fio, nickname, password)

    /**
     * Step 3: Insert new students
     */
    foreach ($dataArray as $row) {
        $fio = $row["fio"] ?? '';
        $iin = $row["iin"] ?? '';
        $date = $row["date_of_birth"] ?? '';
        $parallel = $row["parallel"] ?? '';
        $litter = $row["litter"] ?? '';
        $clas = $parallel . $litter;
        $nickname = $iin;
        $password = md5(substr($iin, 0, 6));
        $extraData = isset($row["data"]) ? json_encode($row["data"], JSON_UNESCAPED_UNICODE) : '{}';

        $check = $conn->prepare("SELECT id FROM students WHERE iin = ? AND school_id = ?");
        if (!$check) {
            throw new Exception("Prepare failed: " . $conn->error, 500);
        }
        $check->bind_param("si", $iin, $school_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows == 0) {
            // Insert student
            $insertStudent->bind_param(
                "isssssss",
                $school_id, $fio, $iin, $date, $clas, $nickname, $password, $extraData
            );
            $insertStudent->execute();

            // Insert user
            $insertUser->bind_param(
                "ssss",
                $iin, $fio, $nickname, $password
            );
            $insertUser->execute();
        }

        $check->close();
    }

    $insertStudent->close();
    $insertUser->close();
    $conn->close();

    echo json_encode(["status" => "success", "message" => "Students updated successfully"]);

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
