<?php
session_start();

ini_set('display_errors', 0);

if (isset($_SESSION["teacher_data"])) {
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    require_once('../db.php');

    // Sanitize the uc_cel_id value to prevent SQL injection
    $uc_cel_id = mysqli_real_escape_string($conn, $data['uc_cel_id']);

    // Check if the uc_cel exists
    $check_sql = "SELECT creator FROM uc_cels WHERE id = '$uc_cel_id'";
    $check_res = mysqli_query($conn, $check_sql);
	
	// Split the title (assuming the title is stored in a single string)
	$uc_cel = mysqli_real_escape_string($conn, $data["title"]);
	$parts = explode(" ", $uc_cel);
	$code = $parts[0];  // Assuming the first part is the code
	$clas = explode(".", $code)[0];
	$chorak = explode(".", $code)[1];
	$title = implode(" ", array_slice($parts, 1)); // The rest is the title

    if ($clas > 12 || $clas < 0) {
		// If the record exists, return a message
		$response = [
			"success" => false,
			"message" => "Оқу мақсатының сыныбы қате енгізілді!"
		];
	} elseif ($chorak > 4 || $chorak < 0) {
		// If the record exists, return a message
		$response = [
			"success" => false,
			"message" => "Оқу мақсатының тоқсандыгы қате енгізілді!"
		];
	} elseif ($check_res && mysqli_num_rows($check_res) > 0) {
        $creator = mysqli_fetch_assoc($check_res)["creator"];

        // Check if the logged-in teacher is the creator of the uc_cel
        if ($creator == $_SESSION["teacher_data"]["teacher_id"]) {
            // Prepare the SQL query to update the uc_cel
            $append_ball_sql = "UPDATE uc_cels SET code = ?, class = ?, title = ? WHERE id = '$uc_cel_id'";

            if ($stmt = $conn->prepare($append_ball_sql)) {
                // Bind parameters to the prepared statement
                $stmt->bind_param("sis", $code, $clas, $title); // 'ss' means two strings (code, title)

                // Execute the query
                if ($stmt->execute()) {
                    $response = [
                        "success" => true,
                        "message" => "Оқу мақсаты өзгертірілді!"
                    ];
                } else {
                    $response = [
                        "success" => false,
                        "message" => "Оқу мақсатын өзгертуде қате кетті!"// . mysqli_error($conn)
                    ];
                }

                // Close the prepared statement
                $stmt->close();
            } else {
                $response = [
                    "success" => false,
                    "message" => "Оқу мақсатын өзгертуде қате кетті!"// . mysqli_error($conn)
                ];
            }
        } else {
            $response = [
                "success" => false,
                "message" => "Бұл сіздің оқу мақсатыңыз емес!"
            ];
        }
    } else {
        $response = [
            "success" => false,
            "message" => "Оқу мақсаты табылмады!"
        ];
    }
    $conn->close();
} else {
    $response = [
        "success" => false,
        "message" => "Сіз жүйеде емессіз!"
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
?>