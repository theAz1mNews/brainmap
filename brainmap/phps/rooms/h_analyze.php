<?php
session_start();

$response = [];

try {
    if (!isset($_SESSION["teacher_data"])) {
        throw new Exception("Сіз жүйеде емессіз!");
    }

    // Get JSON input
    $postData = file_get_contents('php://input');
    $data = json_decode($postData, true);

    if (isset($_SESSION["teacher_data"]["h_analyze_class"])) {
        $h_analyze_uc_cels = [];

        foreach ($data["ids"] as $item) {
            if ($item == intval($item)) {
                $h_analyze_uc_cels[] = $item;
            }
        }

        $_SESSION["teacher_data"]["h_analyze_uc_cels"] = $h_analyze_uc_cels;

        $response = [
            "success" => true,
            "message" => "Ақпараттар сәтті енгізілді"
        ];
    } else {
        $response = [
            "success" => false,
            "message" => "Ақпараттар табылмады!"
        ];
    }
    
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
