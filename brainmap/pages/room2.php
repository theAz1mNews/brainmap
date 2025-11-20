<?php 
session_start();

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Uncomment for debugging if needed
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

if (!isset($res)) {
    // Redirect if no answers
    if (!isset($_SESSION['student_data']['answers'])) {
        header("Location: /");
        exit();
    }

    $score_sum = 0;
    $max_sum = 0;
    $uc_cls = [];
    $student = &$_SESSION["student_data"];

    foreach ($student["answers"] as $cel => $arr) {
        $score = 0;
        $max = 0;

        // Test questions
        if (isset($arr["test"])) {
            $test_answers = $arr["test"];
            for ($i = 1; $i <= count($test_answers); $i++) {
                $max++;
                $input = $_POST["test_{$cel}_{$i}"] ?? null;
                if ($input !== null && ($input == $test_answers[$i - 1] || $student["user_status"] > 1)) {
                    $score++;
                }
            }
        }

        // Multi questions
        if (isset($arr["multi"])) {
            $multi_answers = $arr["multi"];
            for ($i = 1; $i <= count($multi_answers); $i++) {
                $max += strlen($multi_answers[$i - 1]);
                $input = $_POST["multi_{$cel}_{$i}"] ?? [];
                if (!is_array($input)) $input = [$input];
                $tA = $multi_answers[$i - 1];
                $set1 = array_unique(str_split(implode("", $input)));

                $count = count(array_filter(str_split($tA), fn($item) => in_array($item, $set1)));
                if ($student["user_status"] > 1) {
                    $score += count($input);
                } else {
                    $score += $count;
                    $score -= count($input) - $count;
                }
            }
        }

        // Plus questions
        if (isset($arr["plus"])) {
            $plus_answers = $arr["plus"];
            $user_plus = $_POST["plus_{$cel}"] ?? [];
            foreach ($user_plus as $index => $plus) {
                $pc = $plus_answers[$index] ?? null;
                $max++;
                if ($plus == $pc || $student["user_status"] > 1) {
                    $score++;
                }
            }
        }

        // Prob questions
        if (isset($arr["prob"])) {
            $prob_answers = $arr["prob"];
            $user_prob = $_POST["prob_{$cel}"] ?? [];
            foreach ($user_prob as $index => $prob) {
                $pc = $prob_answers[$index] ?? null;
                $max++;
                if ($prob == $pc || $student["user_status"] > 1) {
                    $score++;
                }
            }
        }

        $uc_cls[strval($cel)] = [
            "title" => $arr["title"],
            "max" => $max,
            "score" => $score
        ];

        $max_sum += $max;
        $score_sum += $score;
    }

    $uc_cls["max"] = $max_sum;
    $uc_cls["score"] = $score_sum;

    $room_data = $student["room1"];

    require_once('../phps/db.php'); // $conn is used below

    // Get teacher info
    $creator_id = $room_data['creator'];
    $teacher_query = $conn->prepare("SELECT fio, subject FROM teachers WHERE id = ?");
    $teacher_query->bind_param("i", $creator_id);
    $teacher_query->execute();
    $teacher_result = $teacher_query->get_result()->fetch_assoc();

    $teacher_name = $teacher_result['fio'] ?? 'Неизвестный преподаватель';
    $teacher_subject = $teacher_result['subject'] ?? 'Неизвестный предмет';

    $student["room1"]["fio"] = $teacher_name;
    $student["room1"]["subject"] = $teacher_subject;
    $student["res_list"] = $uc_cls;

    $start_time = new DateTime($student["room_start"]);
    date_default_timezone_set('Asia/Almaty');
    $pass_time = (new DateTime())->diff($start_time);
    $elapsed_minutes = ($pass_time->h * 60) + $pass_time->i;
	
	echo $elapsed_minutes;
	echo "<br>";
	echo $room_data["timee"];

    if ($elapsed_minutes > ($room_data["timee"] + 1) && $student["user_status"] < 1) {
        unset($student["room"], $student["answers"], $student["room_start"], $student["finish_time"], $student["room_uc_cel"], $student["questions"]);
        echo "Тапсыру уақыты өтіп кетті.<br><a href='/phps/left_room.php'>Бөлмеден шығу</a>";
        exit();
    }

    $student["pass_time"] = $elapsed_minutes . " минут";
    preg_match("/\p{L}/u", $student["clas"], $match);
    $student_lit = $match[0] ?? '-';

    $start_time_string = $start_time->format('Y-m-d H:i:s');

    // Check if record exists
    $check_stmt = $conn->prepare("SELECT 1 FROM passed_room WHERE r_id = ? AND s_id = ?");
    $check_stmt->bind_param("ii", $room_data["id"], $student["student_id"]);
    $check_stmt->execute();
    $check_stmt->store_result();

    if ($check_stmt->num_rows === 0) {
    // Данные для сохранения
    $json_data = json_encode($uc_cls, JSON_UNESCAPED_UNICODE);
    $json_post = json_encode($_POST, JSON_UNESCAPED_UNICODE);
    $res_data = json_encode([
        "json_post"    => $json_post,
        "json_answers" => $student
    ], JSON_UNESCAPED_UNICODE);

    $formatted_time = $start_time_string . " {$elapsed_minutes} минут";

    // Вставка результата
    $insert_stmt = $conn->prepare("
        INSERT INTO passed_room 
        (r_id, s_id, lit, subject, datee, timee, m_b, s_b, data, res_data) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $insert_stmt->bind_param(
        "iissssiiss",
        $room_data["id"],
        $student["student_id"],
        $student_lit,
        $teacher_subject,
        date("Y-m-d"),
        $formatted_time,
        $uc_cls["max"],
        $uc_cls["score"],
        $json_data,
        $res_data
    );

    $insert_stmt->execute();

    if ($insert_stmt->affected_rows > 0) {
        $conn->query("UPDATE exam_rooms SET passed = passed + 1 WHERE id = " . intval($room_data["id"]));
    }
}

    // Clear session data
    unset($student["room"], $student["answers"], $student["room_start"], $student["finish_time"], $student["room_uc_cel"], $student["questions"]);

    // Clean up room status
    $reset_stmt = $conn->prepare("UPDATE students SET room = 0, timee = '' WHERE id = ?");
    $reset_stmt->bind_param("i", $student["student_id"]);
    $reset_stmt->execute();

    $conn->close();
    header("Location: /");
    exit();
} else {
    // If $res is set, use stored values
    $student = &$_SESSION["student_data"];
    $uc_cls = $student["res_list"];
    $teacher_name = $student["room1"]["fio"];
    $teacher_subject = $student["room1"]["subject"];
    $room_data = $student["room1"];
    $current_date = date('d-m-Y');
    $pass_time = $student["pass_time"];
}
?>

<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>CODE-X</title>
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
			.plus_questions_field {
				background: var(--surface-secondary);
				padding: 1.5rem;
				border-radius: 0.75rem;
				margin: 1rem 0;
			}

			.test_questions_field p,
			.multi_questions_field p {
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
				text-align: center;
				border-bottom: 1px solid var(--border);
			}

			th {
				background: var(--surface-secondary);
				font-weight: 600;
				color: var(--text-primary);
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
				.plus_questions_field {
					padding: 1rem;
				}

				label {
					padding: 0.5rem;
				}
			}

			@media (max-width: 480px) {
				.room_time_settings h1 {
					font-size: 1rem;
				}

				#timer {
					font-size: 1rem;
					padding: 0.5rem 0.75rem;
				}

				button[type="submit"] {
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


			/* New styles for exam results display */
			.container {
				max-width: 1200px;
				margin: 2rem auto;
				padding: 1rem;
			}

			.container h1, .container h2 {
				color: var(--text-primary);
				margin: 1.5rem 0;
				font-weight: 600;
			}

			.container h1 {
				font-size: 2rem;
				text-align: center;
			}

			.container h2 {
				font-size: 1.5rem;
				position: relative;
				padding-left: 1rem;
			}

			.container h2::before {
				content: '';
				position: absolute;
				left: 0;
				top: 0;
				bottom: 0;
				width: 4px;
				background: var(--accent-primary);
				border-radius: 2px;
			}

			.tablecontainer {
				background: var(--surface-primary);
				border-radius: 1rem;
				padding: 1rem;
				margin: 1rem 0;
				box-shadow: var(--shadow-md);
				overflow-x: auto;
				transition: all 0.3s ease;
			}

			.tablecontainer:hover {
				box-shadow: var(--shadow-lg);
			}

			.table {
				width: 100%;
				border-collapse: separate;
				border-spacing: 0;
				margin: 0;
			}

			.table th,
			.table td {
				padding: 1rem;
				text-align: left;
				border-bottom: 1px solid var(--border);
			}

			.table th {
				background: var(--surface-secondary);
				font-weight: 600;
				color: var(--text-primary);
				white-space: nowrap;
			}

			.table td {
				color: var(--text-primary);
			}

			.table tr:last-child td {
				border-bottom: none;
			}

			.table .large {
				min-width: 200px;
			}

			.info {
				background: var(--surface-primary);
				padding: 1rem 1.5rem;
				border-radius: 0.75rem;
				margin: 1rem 0;
				color: var(--text-primary);
				display: flex;
				align-items: center;
				gap: 0.5rem;
				box-shadow: var(--shadow-sm);
			}

			.info::before {
				content: '🕒';
				font-size: 1.2em;
			}

			.container a {
				display: inline-block;
				background: var(--accent-primary);
				color: white;
				text-decoration: none;
				padding: 0.75rem 1.5rem;
				border-radius: 0.75rem;
				margin-top: 1.5rem;
				transition: all 0.3s ease;
				box-shadow: var(--shadow-sm);
			}

			.container a:hover {
				background: var(--accent-secondary);
				transform: translateY(-2px);
				box-shadow: var(--shadow-md);
			}

			@media (max-width: 768px) {
				.container {
					margin: 1rem;
					padding: 0;
				}

				.container h1 {
					font-size: 1.5rem;
				}

				.container h2 {
					font-size: 1.25rem;
				}

				.tablecontainer {
					padding: 0.75rem;
					border-radius: 0.75rem;
				}

				.table th,
				.table td {
					padding: 0.75rem;
					font-size: 0.9rem;
				}

				.info {
					padding: 0.75rem 1rem;
				}
			}

			@media (max-width: 480px) {
				.container h1 {
					font-size: 1.25rem;
				}

				.container h2 {
					font-size: 1.1rem;
				}

				.table th,
				.table td {
					padding: 0.5rem;
					font-size: 0.85rem;
				}

				.info {
					font-size: 0.9rem;
				}
			}
		</style>
	</head>
	<body>
		<?= $_SESSION["passedddd"] ?>
		
		<div class="container">
			<h1>Мәліметтер</h1>

			<h2>Бөлме мәліметтері</h2>
			<div class="tablecontainer">
				<table class="table">
					<tr>
						<th style="text-align: center;">Бөлме коды</th>
						<th style="min-width: 300px; text-align: center;">Мұғалім</th>
						<th style="text-align: center;">Пән</th>
						<th style="text-align: center;">Типі</th>
						<th style="text-align: center;">Тақырып</th>
						<th style="text-align: center;">Уақыт (минут)</th>
						<th style="text-align: center;">Күндер аралығы</th>
						<th style="text-align: center;">Құпия сөз</th>
					</tr>
					<tr>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['id']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($teacher_name) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($teacher_subject) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['type']) ?></td>
						<td class="large 1" style="text-align: center;"><?= htmlspecialchars($room_data['title']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['timee']) ?>м</td>
						<td class="large 2" style="text-align: center;"><?= htmlspecialchars($room_data['fromm']) ?><br><?= htmlspecialchars($room_data['till']) ?></td>
						<td style="text-align: center;"><?= htmlspecialchars($room_data['room_password']) ?></td>
					</tr>
				</table>
			</div>

			<h2>Тестілеу мәліметтері</h2>
			<div class="tablecontainer">
				<table class="table">
					<thead>
						<tr>
							<th class="large 1" style="text-align: center;">Оқу мақсаты</th>
							<th>Максимал балл</th>
							<th>Жиналған балл</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($uc_cls as $key => $data): ?>
						<?php if ($key !== "max" && $key !== "score"): ?>
						<tr>
							<td class="large 1"><?= htmlspecialchars($data['title']) ?></td>
							<td style="text-align: center;"><?= htmlspecialchars($data['max']) ?></td>
							<td style="text-align: center;"><?= htmlspecialchars($data['score']) ?></td>
						</tr>
						<?php endif; ?>
						<?php endforeach; ?>
						<tr>
							<th style="text-align: center;">Тестілеу нәтижесі</th>
							<th style="text-align: center;"><?= htmlspecialchars($uc_cls['max']) ?> </th>
							<th style="text-align: center;"><?= htmlspecialchars($uc_cls['score']) ?></th>
						</tr>
					</tbody>
				</table>
			</div>
			<div class="info">
				Тапсыру уақыты: <?= $pass_time ?>
			</div>

			<div class="info">
				Тапсыру күні: <?= htmlspecialchars($current_date) ?>
			</div>
			<a href="/phps/left_room.php">
				Бөлмеден шығу
			</a>
		</div>
	</body>
</html>