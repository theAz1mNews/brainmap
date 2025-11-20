<?php
error_reporting(E_ALL);
ini_set('display_errors', 'On');
ini_set('log_errors', 'On');
ini_set('error_log', '/php-error.log');

header('Content-Type: application/json; charset=utf-8');  // Ensure correct content type

session_start();  // Start the session

$data = [];

if (isset($_SESSION["director_data"])) {
    require_once('./db.php');
	
	$school = $_SESSION["director_data"]["school"];

    $filter = isset($_GET['filter']) ? mysqli_real_escape_string($conn, $_GET['filter']) : '';
    $search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

    $query = "SELECT fio, iin, clas FROM students";
    if ($filter && $search) {
        $query .= " WHERE $filter LIKE '%$search%'";
    }
    $query .= " AND school_id = $school ORDER BY fio ASC";

    $result = $conn->query($query);

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $a = str_split($row["iin"]);
			
			$row["password"] = substr($row["iin"], 0, 6);

            // Format IIN
            $row["iin"] = $a[0] . $a[1] . " - " . $a[2] . $a[3] . " - " . $a[4] . $a[5] . " - " . $a[6] . $a[7] . $a[8] . " - " . $a[9] . $a[10] . $a[11];

            $data[] = $row;
        }
    }
    $conn->close();
} else {
    $data = [
        "message" => "Сіз жүйеде емессіз!"
    ];
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
?>