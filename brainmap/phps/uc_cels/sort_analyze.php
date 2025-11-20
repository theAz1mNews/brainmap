<?php
session_start();

$response = [];

try {
    if (!isset($_SESSION["teacher_data"])) {
        throw new Exception("Сіз жүйеде емессіз!");
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Тек POST сұранысы рұқсат етілген!");
    }

    // Get JSON input
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    require_once("../db.php");

    if (!$conn) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    $subject = $_SESSION["teacher_data"]["teacher_subject"] ?? null;
    $school = $_SESSION["teacher_data"]["teacher_school"] ?? null;

    if (!$subject || !$school) {
        throw new Exception("Session data is missing!");
    }

    // Sanitize input
    $int = mysqli_real_escape_string($conn, $data["int"]);
    $lit = mysqli_real_escape_string($conn, $data["lit"]);

    $class = $int . $lit . "%";
    $_SESSION["teacher_data"]["h_analyze_class"] = $class;

    // Use prepared statement to prevent SQL injection
    $query = "SELECT id, code, title FROM uc_cels WHERE subject = ? AND school = ? AND class = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sii", $subject, $school, $int);
    $stmt->execute();
    $result = $stmt->get_result();
	
	$queryy = "SELECT id, code, title FROM uc_cels WHERE subject = '$subject' AND school = $school AND class = $int";

    if (!$result) {
        throw new Exception("SQL Error: " . $conn->error);
    }
    
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    if ($data) {
        $response = [
            "success" => true,
            "message" => "Ақпараттар табылды!",
            "data" => $data
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Ақпараттар табылмады!",
        ];
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    // Log the error to error.log
    error_log("[" . date("Y-m-d H:i:s") . "] Error: " . $e->getMessage() . "\n", 3, __DIR__ . '/error.log');

    $response = [
        "success" => false,
        "message" => $e->getMessage()
    ];
}

// Send JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
