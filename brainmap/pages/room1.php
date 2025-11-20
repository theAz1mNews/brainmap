<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["student_data"]["room"])) {
	header('Location: /');
	exit();
}

require_once("./phps/db.php");

if (!isset($_SESSION["student_data"]["room_start"])) {
	$roomId = intval($_SESSION["student_data"]["room"]); // Sanitize input
	$room_sql = "SELECT * FROM exam_rooms WHERE id = ?";
	$stmt = $conn->prepare($room_sql);
	$stmt->bind_param("i", $roomId);
	$stmt->execute();
	$room_res = $stmt->get_result();

	if ($room_res->num_rows > 0) {
		$room_data = $room_res->fetch_assoc();
	} else {
		$conn->close();
		echo "Бөлме табылмады.<br><a href='/phps/left_room.php'>Шығу</a>";
		exit();
	}

	$stmt->close();

	$_SESSION["student_data"]["room1"] = $room_data;

	date_default_timezone_set('Asia/Almaty');
	$start_time = date('H:i:s');

	if (!isset($_SESSION["student_data"]["already_time"])) {
		$_SESSION["student_data"]["room_start"] = $start_time;
	} else {
		$start_time = $_SESSION["student_data"]["already_time"];		
		$_SESSION["student_data"]["room_start"] = $_SESSION["student_data"]["already_time"];
	}

} else {
	$start_time = $_SESSION["student_data"]["room_start"];
	$room_data = $_SESSION["student_data"]["room1"];
}

$exam_time = $room_data["timee"];

/*echo $start_time;
echo "<br>";
echo $exam_time;
echo "<br>";*/

$dateStart = new DateTime($start_time);
$dateStart->modify("+$exam_time minutes");
$dateFinishTime = $dateStart->format('H:i:s');

/*echo $dateFinishTime;

echo "<br>";
echo date("H:i:s");
echo "<br>";
echo $dateFinishTime;
echo "<br>";*/

if (date("H:i:s") > $dateFinishTime) {
	$conn->close();
	echo "Уақыт өтіп кетті.<br><a href='/phps/left_room.php'>Бөлмеден шығу</a>";
	exit();
}

$php_date = date("Y-m-d");
$start_date = new DateTime($room_data["fromm"]);
$end_date = new DateTime($room_data["till"]);
$check_date = new DateTime($php_date);

if (!($check_date >= $start_date && $check_date <= $end_date)) {
	$conn->close();
	echo "Бүгінгі күн бөлме күніне дұрыс келмейді.<br><a href='/phps/left_room.php'>Бөлмеден шығу</a>";
	exit();
}

// Process room UC cells
$uc_cels_id = trim($room_data["room_uc_cels"], "[]");
if (empty($uc_cels_id)) {
	$conn->close();
	echo "Бөлмеге оқу мақсаттар кірітілмеген.<br><a href='/phps/left_room.php'>Бөлмеден шығу</a>";
	exit();
}

// Fetch UC cells
if (!isset($_SESSION["student_data"]["room_uc_cels"])) {
	$uc_cels_sql = "SELECT * FROM uc_cels WHERE id IN ($uc_cels_id)";
	$uc_cels_result = $conn->query($uc_cels_sql);
	if (!$uc_cels_result) {
		$conn->close();
		echo "Бөлмеге оқу мақсаттар кірітілмеген.<br><a href='/phps/left_room.php'>Бөлмеден шығу</a>";
		//echo "Failed to fetch UC cells.";
		exit();
	}
	$uc_cels_datas = $uc_cels_result->fetch_all(MYSQLI_ASSOC);
	$_SESSION["student_data"]["room_uc_cels"] = $uc_cels_datas;
} else {
	$uc_cels_datas = $_SESSION["student_data"]["room_uc_cels"];
}
// Fetch questions for tests, multi, plus, and probs
function fetchQuestions($conn, $uc_cels_id, $table) {
	$sql = "SELECT * FROM $table WHERE uc_cel_id IN ($uc_cels_id)";
	$result = $conn->query($sql);
	return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

if (!isset($_SESSION["student_data"]["questions"])) {
	$tests_questions = fetchQuestions($conn, $uc_cels_id, "tests");
	$multis_questions = fetchQuestions($conn, $uc_cels_id, "multi");
	$pluss_questions = fetchQuestions($conn, $uc_cels_id, "plus");
	$probs_questions = fetchQuestions($conn, $uc_cels_id, "missing_words_questions");
	$_SESSION["student_data"]["questions"] = [$tests_questions, $multis_questions, $pluss_questions, $probs_questions];
	unset($_SESSION["student_data"]["questions"]);
} else {
	$tests_questions = $_SESSION["student_data"]["questions"][0];
	$multis_questions = $_SESSION["student_data"]["questions"][1];
	$pluss_questions = $_SESSION["student_data"]["questions"][2];
	$probs_questions = $_SESSION["student_data"]["questions"][3];
}

$conn->close();

$room = [];

$tests_length = 0;
$multis_length = 0;

?>
<!--<<textarea style="width: 100%;height:100vh;">-->
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>GetLearn</title>
		<style>
			:root {
				color-scheme: light dark;
				--surface-primary: #ffffff;
				--surface-secondary: #f8fafc;
				--text-primary: #1e293b;
				--text-secondary: #64748b;
				--accent-primary: #2563eb;
				--accent-secondary: #1d4ed8;
				--danger: #dc2626;
				--border: #e2e8f0;
				--shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
				--shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
				--shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
				--overlay: rgba(0, 0, 0, 0.5);
			}

			@media (prefers-color-scheme: dark) {
				:root {
					--surface-primary: #1e1e1e;
					--surface-secondary: #2d2d2d;
					--text-primary: #e5e7eb;
					--text-secondary: #9ca3af;
					--accent-primary: #3b82f6;
					--accent-secondary: #60a5fa;
					--border: #374151;
					--shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.3);
					--shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
					--shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
					--overlay: rgba(0, 0, 0, 0.7);
				}
			}

			* {
				box-sizing: border-box;
				margin: 0;
				padding: 0;
				transition: background-color 0.3s ease, color 0.3s ease;
			}

			body {
				font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
				background: var(--surface-secondary);
				color: var(--text-primary);
				line-height: 1.6;
				min-height: 100vh;
			}

			header {
				background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
				padding: 1rem 2rem;
				display: flex;
				align-items: center;
				justify-content: space-between;
				box-shadow: var(--shadow-md);
				height: 64px;
				position: fixed;
				top: 0;
				left: 0;
				right: 0;
				z-index: 50;
				backdrop-filter: blur(8px);
			}

			.logo {
				color: white;
				font-size: 1.5rem;
				font-weight: bold;
				text-decoration: none;
				transition: transform 0.3s ease;
				display: flex;
				align-items: center;
				gap: 0.5rem;
			}

			.logo:hover {
				transform: scale(1.05);
			}

			.header-menu {
				display: flex;
				gap: 2rem;
			}

			.header-menu a {
				color: white;
				text-decoration: none;
				display: flex;
				align-items: center;
				gap: 0.5rem;
				font-weight: 500;
				padding: 0.5rem 1rem;
				border-radius: 0.5rem;
				transition: all 0.3s ease;
				cursor: pointer;
				backdrop-filter: blur(4px);
			}

			.header-menu a:hover {
				background: rgba(255, 255, 255, 0.1);
				transform: translateY(-2px);
			}

			.menu-btn {
				background: transparent;
				border: none;
				color: white;
				cursor: pointer;
				display: none;
				padding: 0.75rem;
				border-radius: 0.5rem;
				transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			}

			.menu-btn svg {
				width: 24px;
				height: 24px;
				stroke: currentColor;
				stroke-width: 2;
				stroke-linecap: round;
				stroke-linejoin: round;
				fill: none;
				transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			}

			.menu-btn:hover {
				background: rgba(255, 255, 255, 0.1);
			}

			.menu-btn:hover svg {
				transform: scale(1.1);
			}

			.sidemenuOverlay {
				position: fixed;
				top: 0;
				left: -100%;
				width: 100%;
				height: 100vh;
				background: var(--overlay);
				transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
				backdrop-filter: blur(4px);
				z-index: 100;
			}

			.side-menu {
				width: min(300px, 90vw);
				height: 100%;
				background: var(--surface-primary);
				padding: 2rem;
				box-shadow: var(--shadow-lg);
				transform: translateX(-100%);
				transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			}

			.sidemenuOverlay[style*="left: 0px"] .side-menu {
				transform: translateX(0);
			}

			.menu-profile {
				padding: 1.5rem;
				border-radius: 1rem;
				background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
				margin-bottom: 2rem;
				transition: all 0.3s ease;
				cursor: pointer;
				box-shadow: var(--shadow-md);
			}

			.menu-profile:hover {
				transform: translateY(-2px);
				box-shadow: var(--shadow-lg);
			}

			.menu-profile h3 {
				color: white;
				font-size: 1rem;
				margin-bottom: 0.5rem;
			}

			.menu-profile p {
				color: rgba(255, 255, 255, 0.9);
				font-size: 0.9rem;
			}

			.side-menu a {
				color: var(--text-primary);
				text-decoration: none;
				padding: 1rem;
				display: flex;
				align-items: center;
				gap: 1rem;
				border-radius: 0.5rem;
				transition: all 0.3s ease;
				margin: 0.5rem 0;
			}

			.side-menu a:hover {
				background: var(--surface-secondary);
				transform: translateX(5px);
				color: var(--accent-primary);
			}

			.modal {
				position: fixed;
				top: 0;
				left: 0;
				width: 100%;
				height: 100vh;
				background: var(--overlay);
				display: none;
				justify-content: center;
				align-items: center;
				backdrop-filter: blur(4px);
				z-index: 200;
				padding: 1rem;
			}

			.modal-content {
				background: var(--surface-primary);
				padding: 2rem;
				border-radius: 1rem;
				width: min(500px, 100%);
				position: relative;
				box-shadow: var(--shadow-lg);
				animation: modalSlideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
				border: 1px solid var(--border);
				max-height: 90vh;
				overflow-y: auto;
			}

			@keyframes modalSlideUp {
				from {
					transform: translateY(30px) scale(0.95);
					opacity: 0;
				}
				to {
					transform: translateY(0) scale(1);
					opacity: 1;
				}
			}

			.close-modal-btn {
				position: absolute;
				top: 1rem;
				right: 1rem;
				background: var(--danger);
				color: white;
				border: none;
				width: 32px;
				height: 32px;
				border-radius: 50%;
				cursor: pointer;
				display: flex;
				align-items: center;
				justify-content: center;
				transition: all 0.3s ease;
				font-size: 1.2rem;
				box-shadow: var(--shadow-sm);
				padding: 0;
				z-index: 10;
			}

			.close-modal-btn:hover {
				background: var(--danger-hover);
				transform: rotate(90deg);
			}

			.room-start {
				display: flex;
				flex-direction: column;
				gap: 1rem;
			}

			.room-start input {
				width: 100%;
				padding: 1rem;
				border: 2px solid var(--border);
				border-radius: 0.5rem;
				font-size: 1rem;
				transition: all 0.3s ease;
				background: var(--surface-secondary);
				color: var(--text-primary);
			}

			.room-start input:focus {
				outline: none;
				border-color: var(--accent-primary);
				box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
			}

			.room-start input::placeholder {
				color: var(--text-secondary);
			}

			.profile-div {
				color: var(--text-primary);
			}

			.profile-div h1 {
				text-align: center;
				margin-bottom: 2rem;
				font-weight: 600;
			}

			.data-item {
				padding: 1.25rem;
				border: 1px solid var(--border);
				display: flex;
				justify-content: space-between;
				align-items: center;
				transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
				border-radius: 0.75rem;
				margin: 0.75rem 0;
				background: var(--surface-secondary);
			}

			.data-item:hover {
				transform: translateX(4px);
				box-shadow: var(--shadow-md);
				border-color: var(--accent-primary);
			}

			.data-item .label {
				font-weight: 600;
				color: var(--text-secondary);
				font-size: 0.95rem;
			}

			.data-item .value {
				color: var(--text-primary);
				font-weight: 500;
			}

			.gradesTable {
				background: var(--surface-primary);
				border-radius: 1rem;
				overflow: hidden;
				box-shadow: var(--shadow-md);
				transition: all 0.3s ease;
				margin: 1rem 0;
			}

			.gradesTable:hover {
				box-shadow: var(--shadow-lg);
			}

			.table-wrapper {
				position: relative;
				margin: -1rem;
				padding: 1rem;
				overflow-x: auto;
				-webkit-overflow-scrolling: touch;
			}

			.gradesTable table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0;
				min-width: 600px;
			}

			.gradesTable th,
			.gradesTable td {
				padding: 1.25rem 1rem;
				text-align: left;
				border-bottom: 1px solid var(--border);
				white-space: nowrap;
			}

			.gradesTable th {
				background: var(--surface-secondary);
				font-weight: 600;
				color: var(--text-primary);
				font-size: 0.95rem;
				letter-spacing: 0.025em;
				text-transform: uppercase;
				position: sticky;
				top: 0;
				z-index: 10;
			}

			.gradesTable td {
				transition: background-color 0.2s ease;
			}

			.gradesTable tbody tr:hover td {
				background: var(--surface-secondary);
			}

			button {
				background: var(--accent-primary);
				color: white;
				border: none;
				padding: 0.8rem 1.5rem;
				border-radius: 0.5rem;
				cursor: pointer;
				font-size: 1rem;
				transition: all 0.3s ease;
				box-shadow: var(--shadow-sm);
				display: flex;
				align-items: center;
				justify-content: center;
				gap: 0.5rem;
			}

			button:hover:not(:disabled) {
				background: var(--accent-secondary);
				transform: translateY(-2px);
				box-shadow: var(--shadow-md);
			}

			button:disabled {
				opacity: 0.7;
				cursor: not-allowed;
			}

			.loading {
				width: 1.5rem;
				height: 1.5rem;
				border: 3px solid rgba(255, 255, 255, 0.3);
				border-top: 3px solid white;
				border-radius: 50%;
				animation: loadingDiv 1s infinite linear;
			}

			@keyframes loadingDiv {
				0% {
					transform: rotate(0deg);
				}
				100% {
					transform: rotate(360deg);
				}
			}

			.messagesWindowWrapper {
				position: fixed;
				top: 5rem;
				right: 1rem;
				z-index: 400;
				pointer-events: none;
			}

			.messageElement {
				padding: 1rem 1.5rem;
				border-radius: 0.75rem;
				color: white;
				margin-bottom: 0.75rem;
				box-shadow: var(--shadow-md);
				animation: slideInRight 0.4s cubic-bezier(0.4, 0, 0.2, 1);
				max-width: min(300px, 90vw);
				font-weight: 500;
				display: flex;
				align-items: center;
				gap: 0.75rem;
				pointer-events: all;
			}

			@keyframes slideInRight {
				from {
					transform: translateX(100%) scale(0.95);
					opacity: 0;
				}
				to {
					transform: translateX(0) scale(1);
					opacity: 1;
				}
			}

			.main-content {
				margin-top: 80px;
				padding: 2rem;
				max-width: 1200px;
				margin-left: auto;
				margin-right: auto;
			}

			.table-scroll-indicator {
				position: absolute;
				right: 1rem;
				bottom: 1rem;
				background: var(--accent-primary);
				color: white;
				padding: 0.5rem 1rem;
				border-radius: 2rem;
				font-size: 0.875rem;
				opacity: 0;
				transform: translateY(1rem);
				transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
				pointer-events: none;
				box-shadow: var(--shadow-md);
			}

			.table-wrapper:hover .table-scroll-indicator {
				opacity: 1;
				transform: translateY(0);
			}

			.icon {
				width: 1.25em;
				height: 1.25em;
				stroke: currentColor;
				stroke-width: 2;
				stroke-linecap: round;
				stroke-linejoin: round;
				fill: none;
			}

			.gradesTable button .icon {
				width: 1em;
				height: 1em;
			}

			@media (max-width: 768px) {
				.header-menu {
					display: none;
				}

				.menu-btn {
					display: block;
				}

				header {
					padding: 1rem;
				}

				.data-item {
					flex-direction: column;
					align-items: flex-start;
					gap: 0.5rem;
				}

				.modal {
					align-items: flex-end;
				}

				.modal-content {
					padding: 1.5rem;
					border-bottom-left-radius: 0;
					border-bottom-right-radius: 0;
					padding-bottom: calc(env(safe-area-inset-bottom) + 1rem);
				}

				.close-modal-btn {
					top: 0.5rem;
					right: 0.5rem;
				}

				.profile-div h1 {
					font-size: 1.5rem;
				}

				.main-content {
					padding: 1rem;
				}

				.table-wrapper {
					margin: -0.5rem;
					padding: 0.5rem;
				}

				.table-scroll-indicator {
					display: none;
				}
			}

			@media (max-width: 480px) {
				.logo {
					font-size: 1.25rem;
				}

				.data-item {
					padding: 1rem;
				}

				.messageElement {
					margin: 0.5rem;
					padding: 0.75rem 1rem;
				}

				.main-content {
					padding: 0.75rem;
				}

				.modal-content {
					padding: 1.25rem;
				}

				.close-modal-btn {
					top: 0.75rem;
					right: 0.75rem;
				}
			}

			@media (prefers-reduced-motion: reduce) {
				*,
				*::before,
				*::after {
					animation-duration: 0.01ms !important;
					animation-iteration-count: 1 !important;
					transition-duration: 0.01ms !important;
					scroll-behavior: auto !important;
				}
			}

			.room_time_settings {
				background: var(--surface-primary);
				padding: 2rem;
				border-radius: 1rem;
				box-shadow: var(--shadow-md);
				margin: 1rem auto;
				max-width: 800px;
				text-align: center;
			}

			.room_time_settings h1 {
				color: var(--text-primary);
				font-size: 1.5rem;
				margin: 0.5rem 0;
			}

			#timer {
				position: fixed;
				top: 1rem;
				right: 1rem;
				background: var(--accent-primary);
				color: white;
				padding: 0.75rem 1.25rem;
				border-radius: 1rem;
				font-size: 1.5rem;
				font-weight: 600;
				box-shadow: var(--shadow-md);
				z-index: 1000;
				transition: transform 0.3s ease;
				backdrop-filter: blur(8px);
			}

			#timer.warning {
				background: var(--danger);
				animation: pulse 2s infinite;
			}

			@keyframes pulse {
				0%, 100% {
					transform: scale(1);
				}
				50% {
					transform: scale(1.05);
				}
			}

			form {
				max-width: 1200px;
				margin: 2rem auto;
				padding: 0 1rem;
			}

			.uc_cel {
				background: var(--surface-primary);
				border-radius: 1rem;
				padding: 2rem;
				margin: 2rem 0;
				box-shadow: var(--shadow-md);
			}

			.uc_cel h2 {
				color: var(--text-primary);
				margin-bottom: 1.5rem;
				font-size: 1.25rem;
			}

			.test_questions_field,
			.multi_questions_field,
			.plus_questions_field,
			.prob_questions_field {
				background: var(--surface-secondary);
				padding: 1.5rem;
				border-radius: 0.75rem;
				margin: 1rem 0;
				overflow-x: auto;
			}

			.test_questions_field p,
			.multi_questions_field p,
			.prob_questions_field p {
				color: var(--text-primary);
				font-size: 1.1rem;
				margin-bottom: 1rem;
			}

			label {
				display: flex;
				align-items: center;
				gap: 0.5rem;
				padding: 0.75rem;
				margin: 0.5rem 0;
				border-radius: 0.5rem;
				cursor: pointer;
				transition: background-color 0.2s ease;
			}

			label:hover {
				background: var(--surface-primary);
			}

			input[type="radio"],
			input[type="checkbox"] {
				width: 1.25rem;
				height: 1.25rem;
				border: 2px solid var(--border);
				border-radius: 50%;
				appearance: none;
				transition: all 0.2s ease;
				cursor: pointer;
				position: relative;
			}

			input[type="checkbox"] {
				border-radius: 0.25rem;
			}

			input[type="radio"]:checked,
			input[type="checkbox"]:checked {
				background: var(--accent-primary);
				border-color: var(--accent-primary);
			}

			input[type="radio"]:checked::after,
			input[type="checkbox"]:checked::after {
				content: "";
				position: absolute;
				top: 50%;
				left: 50%;
				transform: translate(-50%, -50%);
				width: 0.5rem;
				height: 0.5rem;
				background: white;
				border-radius: 50%;
			}

			input[type="checkbox"]:checked::after {
				width: 0.75rem;
				height: 0.75rem;
				background: transparent;
				border: 2px solid white;
				border-top: 0;
				border-right: 0;
				transform: translate(-50%, -70%) rotate(-45deg);
			}

			table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0;
				margin: 1rem 0;
			}

			th,
			td {
				padding: 1rem;
				text-align: left;
				border-bottom: 1px solid var(--border);
			}

			th {
				background: var(--surface-secondary);
				font-weight: 600;
				color: var(--text-primary);
				width: 90vw;
			}

			select {
				padding: 0.5rem;
				border: 2px solid var(--border);
				border-radius: 0.5rem;
				background: var(--surface-secondary);
				color: var(--text-primary);
				font-size: 1rem;
				cursor: pointer;
				transition: all 0.2s ease;
			}

			select:focus {
				outline: none;
				border-color: var(--accent-primary);
				box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
			}

			button[type="submit"] {
				background: var(--accent-primary);
				color: white;
				border: none;
				padding: 1rem 2rem;
				border-radius: 0.75rem;
				font-size: 1.1rem;
				font-weight: 500;
				cursor: pointer;
				transition: all 0.3s ease;
				display: block;
				margin: 2rem auto;
				min-width: 200px;
			}

			button[type="submit"]:hover {
				background: var(--accent-secondary);
				transform: translateY(-2px);
				box-shadow: var(--shadow-md);
			}

			@media (max-width: 768px) {
				.room_time_settings {
					margin: 1rem;
					padding: 1.5rem;
				}

				.room_time_settings h1 {
					font-size: 1.25rem;
				}

				#timer {
					font-size: 1.25rem;
					padding: 0.5rem 1rem;
				}

				.uc_cel {
					padding: 1.5rem;
					margin: 1.5rem 0;
				}

				.test_questions_field,
				.multi_questions_field,
				.plus_questions_field,
				.prob_questions_field {
					padding: 1rem;
				}

				label {
					padding: 0.5rem;
				}
			}

			input[type="text"] {
				padding: .3rem;
				margin: .3rem;
			}

			@media (max-width: 480px) {
				.room_time_settings h1 {
					font-size: 1rem;
				}

				#timer {
					font-size: 1rem;
					padding: 0.5rem 0.75rem;
				}

				button[type="submit"], input[type="text"] {
					width: 100%;
				}
			}

			@media (prefers-reduced-motion: reduce) {
				* {
					animation-duration: 0.01ms !important;
					animation-iteration-count: 1 !important;
					transition-duration: 0.01ms !important;
					scroll-behavior: auto !important;
				}
			}
		</style>
	</head>
	<body>
		<div class="room_time_settings">
			<h1>Басталуы: <?= $start_time ?></h1>
			<?php
	$current_time = new DateTime($start_time);
				$current_time->modify("+$exam_time minutes");
				$finish_time = $current_time->format('H:i:s');
				$_SESSION["student_data"]["finish_time"] = $finish_time;
			?>
			<h1>Аяқталуы: <?= $finish_time ?></h1>
		</div>

		<div id="timer"></div>

		<form action="./pages/room2.php" method="post" id="myForm">
			<?php foreach ($uc_cels_datas as $uc_cel) : ?>
			<div class="uc_cel">
				<h2><?= $uc_cel["code"]." ".$uc_cel['title'] ?></h2>
				<?php $room[$uc_cel['id']]["title"] = $uc_cel["code"]." ".$uc_cel['title'] ?>

				<!-- Tests -->
				<?php foreach ($tests_questions as $index => $test) : ?>
				<?php if ($test['uc_cel_id'] == $uc_cel['id']) : ?>
				<?php $room[$uc_cel['id']]["test"][] = $test["answer"]; $tests_length++; ?>
				<div class="test_questions_field">
					<p><?= str_replace("\\n", "<br>", $test['question']) ?></p>
					<?php for ($i = 1; $i <= 4; $i++) : ?>
					<label>
						<input type="radio" name="test_<?= $uc_cel["id"] ?>_<?= $tests_length ?>" value="<?= $i ?>">
						<?= $test["answer$i"] ?>
					</label>
					<?php endfor; ?>
				</div>
				<?php endif; ?>
				<?php endforeach; ?>
				<?php $tests_length = 0; ?>

				<!-- Multi -->
				<?php foreach ($multis_questions as $multi) : ?>
				<?php if ($multi['uc_cel_id'] == $uc_cel['id']) : ?>
				<div class="multi_questions_field">
					<p><?= htmlspecialchars($multi['question']) ?></p>
					<?php $room[$uc_cel['id']]["multi"][] = $multi["answers"]; ?>
					<?php $multis_length++; ?>
					<?php for ($i = 1; $i <= 6; $i++) : ?>
					<label>
						<input type="checkbox" name="multi_<?= $uc_cel["id"] ?>_<?= $multis_length ?>[]" value="<?= $i ?>">
						<?= htmlspecialchars($multi["answer$i"]) ?>
					</label>
					<?php endfor; ?>
				</div>
				<?php endif; ?>
				<?php endforeach; ?>
				<?php $multis_length = 0; ?>

				<!-- Plus -->
				<?php foreach ($pluss_questions as $pluss) : ?>
				<?php if ($pluss['uc_cel_id'] == $uc_cel['id']) : ?>
				<div class="plus_questions_field">
					<?php
					$plus = [
						$pluss["answer1"],
						$pluss["answer2"],
						$pluss["answer3"],
						$pluss["answer4"]
					];

					$room[$uc_cel['id']]["plus"][] = $pluss["answer1"];
					$room[$uc_cel['id']]["plus"][] = $pluss["answer2"];
					$room[$uc_cel['id']]["plus"][] = $pluss["answer3"];
					$room[$uc_cel['id']]["plus"][] = $pluss["answer4"];

					shuffle($plus);
					?>
					<table>
						<tr>
							<th colspan="2">Question</th>
							<th colspan="2">Answer</th>
						</tr>
						<tr>
							<td colspan="2">1) <?= $pluss['question1'] ?></td>
							<td colspan="2">A) <?= $plus[0] ?></td>
						</tr>
						<tr>
							<td colspan="2">2) <?= $pluss['question2'] ?></td>
							<td colspan="2">B) <?= $plus[1] ?></td>
						</tr>
						<tr>
							<td colspan="2">3) <?= $pluss['question3'] ?></td>
							<td colspan="2">C) <?= $plus[2] ?></td>
						</tr>
						<tr>
							<td colspan="2">4) <?= $pluss['question4'] ?></td>
							<td colspan="2">D) <?= $plus[3] ?></td>
						</tr>
						<tr>
							<th>
								1)
								<select name="plus_<?= $uc_cel["id"] ?>[]">
									<option value="">Жауап таңда</option>
									<option value="<?= $plus[0] ?>">A</option>
									<option value="<?= $plus[1] ?>">B</option>
									<option value="<?= $plus[2] ?>">C</option>
									<option value="<?= $plus[3] ?>">D</option>
								</select>
							</th>
							<th>
								2)
								<select name="plus_<?= $uc_cel["id"] ?>[]">
									<option value="">Жауап таңда</option>
									<option value="<?= $plus[0] ?>">A</option>
									<option value="<?= $plus[1] ?>">B</option>
									<option value="<?= $plus[2] ?>">C</option>
									<option value="<?= $plus[3] ?>">D</option>
								</select>
							</th>
							<th>
								3)
								<select name="plus_<?= $uc_cel["id"] ?>[]">
									<option value="">Жауап таңда</option>
									<option value="<?= $plus[0] ?>">A</option>
									<option value="<?= $plus[1] ?>">B</option>
									<option value="<?= $plus[2] ?>">C</option>
									<option value="<?= $plus[3] ?>">D</option>
								</select>
							</th>
							<th>
								4)
								<select name="plus_<?= $uc_cel["id"] ?>[]">
									<option value="">Жауап таңда</option>
									<option value="<?= $plus[0] ?>">A</option>
									<option value="<?= $plus[1] ?>">B</option>
									<option value="<?= $plus[2] ?>">C</option>
									<option value="<?= $plus[3] ?>">D</option>
								</select>
							</th>
						</tr>
					</table>
				</div>
				<?php endif; ?>
				<?php endforeach; ?>

				<?php foreach ($probs_questions as $prob) : ?>
				<?php if ($prob['uc_cel_id'] == $uc_cel['id']) : ?>
				<div class="prob_questions_field">
					<?php $data = json_decode($prob['data'], true); ?>
					<p><?=  str_replace("\\n", "<br>", $data['question']) ?></p>
					<?php if ($prob['type'] == 0) : ?>

					<?php foreach ($data['word'] as $index => $word) : ?>
					<?php $room[$uc_cel['id']]["prob"][] = $word ?>
					<input type="text" name="prob_<?= $uc_cel["id"] ?>[]" placeholder="Жауап енгізіңіз ..."><br>
					<?php endforeach; ?>

					<?php elseif ($prob['type'] == 1): ?>

					<?php
					$words = array_merge($data['word'], $data["extra-word"]);
					shuffle($words);
					?>
					<?php foreach ($data["word"] as $index => $val) : ?>
					<?php $room[$uc_cel['id']]["prob"][] = $val ?>
					<select name="prob_<?= $uc_cel["id"] ?>[]">
						<option value="">Жауап таңда</option>
						<?php foreach ($words as $index => $word) : ?>
						<option value="<?= htmlspecialchars($word) ?>"><?= htmlspecialchars($word) ?></option>
						<?php endforeach; ?>
					</select>
					<?php endforeach; ?>

					<?php endif; ?>
				</div>
				<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<?php endforeach; ?>
			<button type="submit">Аяқтау</button>
		</form>

		<?php $_SESSION["student_data"]["answers"] = $room; ?>

		<script>
			const till = "<?php echo $finish_time; ?>";
			const timer = document.getElementById("timer");

			function updateTimer() {
				const now = new Date();
				const [hours, minutes, seconds] = till.split(":").map(Number);
				const targetTime = new Date();
				targetTime.setHours(hours, minutes, seconds, 0);
				const diff = targetTime - now;

				if (diff <= 0) {
					timer.innerText = "Time's up!";
					clearInterval(timerInterval);
					document.getElementById("myForm").submit();
					return;
				}

				const remainingMinutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
				const remainingSeconds = Math.floor((diff % (1000 * 60)) / 1000);

				if (remainingMinutes <= 5) {
					timer.classList.add('warning');
				}

				timer.innerText = `${remainingMinutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`;
			}

			const timerInterval = setInterval(updateTimer, 1000);
			updateTimer();
		</script>
	</body>
</html>
<!--</textarea>-->