<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION["student_data"])) {
	echo "ты типа пиздец умный?";
	exit();
}

$student_data = $_SESSION["student_data"];

require_once("./phps/db.php");

$get_student_sql = "SELECT * FROM students WHERE iin = ".$student_data["iin"];
$full_student_data = $conn -> query($get_student_sql) -> fetch_assoc();

$get_school_sql = "SELECT name FROM school WHERE id = ".$full_student_data["school_id"];
$get_school_res = $conn -> query($get_school_sql) -> fetch_assoc();

$student_data["school"] = $get_school_res["name"];
$_SESSION["student_data"]["fio"] = $full_student_data["fio"];
$_SESSION["student_data"]["clas"] = $full_student_data["clas"];
$_SESSION["student_data"]["student_id"] = $full_student_data["id"];

if ($full_student_data["room"]!=0) {
	$_SESSION["student_data"]["room"] = $full_student_data["room"];
	$_SESSION["student_data"]["already_time"] = $full_student_data["timee"];
	$conn -> close();
	header("Location: /");
	exit();
	//echo $full_student_data["timee"];
}

$grades_sql = "SELECT * FROM passed_room WHERE s_id = ".$full_student_data["id"];
$grades_data = $conn -> query($grades_sql);
$grades_result = $grades_data->fetch_all(MYSQLI_ASSOC);

date_default_timezone_set('Asia/Almaty');
$current_day = date('l');

$query = "SELECT schedule, time, start FROM schedule WHERE class = ? AND day_of_week = ? AND school = ?";

$stmt = $conn->prepare($query);

//echo $full_student_data["school_id"];
$stmt->bind_param("ssi", $full_student_data["clas"], $current_day, $full_student_data["school_id"]);

$stmt->execute();

$scheduce_result = $stmt->get_result();

$stmt -> close();
$conn -> close();
//print_r($full_student_data);
//echo $get_school_sql;



?>

<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>BrainMap</title>
		<style>
			<?php require_once("./elements/logo/logo.css"); ?>
			<?php require_once("./styles/student.css"); ?>
		</style>
	</head>
	<body>
		<header style="display: none;">
			<div class="logo"><h1>BrainMap</h1></div>
			<button class="menu-btn" onclick="toggleMenu(1)">
				<svg viewBox="0 0 24 24">
					<line x1="3" y1="12" x2="21" y2="12"></line>
					<line x1="3" y1="6" x2="21" y2="6"></line>
					<line x1="3" y1="18" x2="21" y2="18"></line>
				</svg>
			</button>
		</header>

		<main class="main-content">
			<section class="main-section" id="home-page">
				<header>
					<?php require("./elements/logo/logo.html"); ?>
					<div id="headerMenu">
						<nav class="header-menu">
							<a href="#" onclick="openWindow('home')">
								<svg class='icon small' viewBox="0 0 789 756">
									<g transform="translate(0,756) scale(0.1,-0.1)"><path stroke-width="300" d="M3784 7532c-33-10-88-34-122-53-68-38-3409-2925-3506-3030-60-65-116-171-136-257-17-72-14-215 5-286 37-141 134-270 239-320 91-43 231-54 359-29l27 6 0-1605c0-1550 1-1607 19-1660 38-110 119-201 226-254l60-29 1090-2 1090-3 39 23c23 13 48 38 60 62 21 40 21 42 24 1423l2 1382 685 0 685 0 0-1378 0-1378 23-44c12-24 35-53 50-64 28-21 34-21 1125-21l1097 0 65 31c81 39 145 96 187 165 67 112 63 8 63 1762l0 1589 23-5c60-15 161-18 228-8 103 16 186 59 247 127 182 204 188 530 15 750-55 69-3426 2987-3508 3036-103 62-165 80-290 84-85 3-124 0-171-14zm242-327c19-8 61-34 92-58 70-53 3267-2820 3339-2890 72-69 97-130 90-220-3-55-10-77-34-110-16-23-41-46-56-51-39-14-168 7-278 45-102 35-140 35-195-3-19-13-43-41-54-64-20-40-20-65-20-1746l0-1706-26-31-26-31-949 0-949 0 0 1378 0 1379-23 43c-16 30-37 51-67 67l-43 23-881 0-882 0-44-22c-52-27-78-60-90-114-6-22-10-618-10-1396l0-1358-944 0c-914 0-945 1-967 19l-24 19-5 1724c-5 1616-6 1725-22 1755-24 44-76 81-123 88-30 5-61 0-127-23-103-36-223-57-272-48-27 5-43 17-61 44-31 47-48 125-39 177 17 105-61 33 1754 1606 1092 946 1718 1482 1748 1496 55 27 136 30 188 8z"/></g>
								</svg>
								<span>Басты бет</span>
							</a>
							<a href="#" onclick="openModal(1)">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
								</svg>
								<span>Бөлме</span>
							</a>
							<a href="#" onclick="openWindow('grades')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M18 20V10M12 20V4M6 20v-6"></path>
								</svg>
								<span>Бағалар</span>
							</a>
							<a onclick="openWindow('profile')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
									<circle cx="12" cy="7" r="4"></circle>
								</svg>
								<span>Профиль</span>
							</a>
						</nav>
					</div>
				</header>

				<?php if ($scheduce_result): ?>
				<div class="schedule">
					<?php
					$schedule = $scheduce_result->fetch_assoc();
					if ($schedule) {
						echo "<div class='schedule-cont'><h1>Сабақ кестесі</h1><div class='schedule'>";

						$start_time = strtotime($schedule["start"]);
						$current_time = strtotime(date("H:i"));

						foreach (json_decode(str_replace("\\", "", $schedule["schedule"]), true) as $index => $lesson) {
							$scheduleArray = json_decode(stripslashes($schedule["schedule"]), true); // Proper JSON decoding

							if ($index + 1 != count($scheduleArray)) {
								$end_time = strtotime("+" . $schedule["time"] . " minutes", $start_time);
							} else {
								$end_time = strtotime("+" . ($schedule["time"] - 5) . " minutes", $start_time);
							}

							$border_style = ($current_time >= $start_time && $current_time <= $end_time) ? "border: 2px solid lime;" : "";

							$formatted_end_time = date("H:i", $end_time);

							echo "
	<div class='lessons' style='{$border_style}' onclick='toggleModal($index);'>
                <h3 style='long-height: 0;'>".ucfirst($lesson["subject"])."</h3>
                <!---<p style='font-style: italic;'>{$lesson["teacher"]}</p>--->
                <p><span style='color: red; filter: brightness(.7)'>" . date("H:i", $start_time) . "</span> - <span style='color: lime; filter: brightness(.9);'>{$formatted_end_time}</span></p>
              </div>";

							echo "<!---<div id='modall$index' class='modall'>
			<div class='modall-content'>
				<div class='subject-container'>
                <p style='font-style: italic;'>{$lesson["teacher"]}</p>
				</div>
			</div>
		</div>--->";

							$per_time = $index == 2 ? '10' : '5';
							$start_time = strtotime("+$per_time minutes", $end_time);
						}

						echo "</div>";
						echo "</div>";
					} else {
						
						//echo "<div class='schedule'><p>Бүгін демалыс күні.</p><p>Демалыс сәтті өтсін!</p></div>";
					}
					?>
				</div>
				<?php endif; ?>
			</section>
			<section class="main-section hiddenn" id="grades-page">
				<header>
					<?php require("./elements/logo/logo.html"); ?>
					<div id="headerMenu">
						<nav class="header-menu">
							<a href="#" onclick="openWindow('home')">
								<svg class='icon small' viewBox="0 0 789 756">
									<g transform="translate(0,756) scale(0.1,-0.1)"><path stroke-width="300" d="M3784 7532c-33-10-88-34-122-53-68-38-3409-2925-3506-3030-60-65-116-171-136-257-17-72-14-215 5-286 37-141 134-270 239-320 91-43 231-54 359-29l27 6 0-1605c0-1550 1-1607 19-1660 38-110 119-201 226-254l60-29 1090-2 1090-3 39 23c23 13 48 38 60 62 21 40 21 42 24 1423l2 1382 685 0 685 0 0-1378 0-1378 23-44c12-24 35-53 50-64 28-21 34-21 1125-21l1097 0 65 31c81 39 145 96 187 165 67 112 63 8 63 1762l0 1589 23-5c60-15 161-18 228-8 103 16 186 59 247 127 182 204 188 530 15 750-55 69-3426 2987-3508 3036-103 62-165 80-290 84-85 3-124 0-171-14zm242-327c19-8 61-34 92-58 70-53 3267-2820 3339-2890 72-69 97-130 90-220-3-55-10-77-34-110-16-23-41-46-56-51-39-14-168 7-278 45-102 35-140 35-195-3-19-13-43-41-54-64-20-40-20-65-20-1746l0-1706-26-31-26-31-949 0-949 0 0 1378 0 1379-23 43c-16 30-37 51-67 67l-43 23-881 0-882 0-44-22c-52-27-78-60-90-114-6-22-10-618-10-1396l0-1358-944 0c-914 0-945 1-967 19l-24 19-5 1724c-5 1616-6 1725-22 1755-24 44-76 81-123 88-30 5-61 0-127-23-103-36-223-57-272-48-27 5-43 17-61 44-31 47-48 125-39 177 17 105-61 33 1754 1606 1092 946 1718 1482 1748 1496 55 27 136 30 188 8z"/></g>
								</svg>
								<span>Басты бет</span>
							</a>
							<a href="#" onclick="openModal(1)">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
								</svg>
								<span>Бөлме</span>
							</a>
							<a href="#" onclick="openWindow('grades')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M18 20V10M12 20V4M6 20v-6"></path>
								</svg>
								<span>Бағалар</span>
							</a>
							<a onclick="openWindow('profile')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
									<circle cx="12" cy="7" r="4"></circle>
								</svg>
								<span>Профиль</span>
							</a>
						</nav>
					</div>
				</header>

				<?php if ($grades_result): ?>
				<div class="table-wrapper" id="grades-table">
					<table>
						<thead>
							<tr>
								<th>Пән</th>
								<th>Күн</th>
								<th>Жалпы балл</th>
								<th>Толығрақ</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($grades_result as $index => $grade_data): ?>
							<tr>
								<td><?= $grade_data["subject"] ?></td>
								<td><?= $grade_data["datee"] ?></td>
								<td><?= $grade_data["s_b"] ?> / <?= $grade_data["m_b"] ?></td>
								<td>
									<button onclick="openGrade(<?= $index ?>)">
										<svg class="icon" viewBox="0 0 24 24">
											<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
											<circle cx="12" cy="12" r="3"></circle>
										</svg>
										Толығрақ
									</button>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php endif; ?>
			</section>
			<section class="main-section hiddenn" id="profile-page">
				<header>
					<?php require("./elements/logo/logo.html"); ?>
					<div id="headerMenu">
						<nav class="header-menu">
							<a href="#" onclick="openWindow('home')">
								<svg class='icon small' viewBox="0 0 789 756">
									<g transform="translate(0,756) scale(0.1,-0.1)"><path stroke-width="300" d="M3784 7532c-33-10-88-34-122-53-68-38-3409-2925-3506-3030-60-65-116-171-136-257-17-72-14-215 5-286 37-141 134-270 239-320 91-43 231-54 359-29l27 6 0-1605c0-1550 1-1607 19-1660 38-110 119-201 226-254l60-29 1090-2 1090-3 39 23c23 13 48 38 60 62 21 40 21 42 24 1423l2 1382 685 0 685 0 0-1378 0-1378 23-44c12-24 35-53 50-64 28-21 34-21 1125-21l1097 0 65 31c81 39 145 96 187 165 67 112 63 8 63 1762l0 1589 23-5c60-15 161-18 228-8 103 16 186 59 247 127 182 204 188 530 15 750-55 69-3426 2987-3508 3036-103 62-165 80-290 84-85 3-124 0-171-14zm242-327c19-8 61-34 92-58 70-53 3267-2820 3339-2890 72-69 97-130 90-220-3-55-10-77-34-110-16-23-41-46-56-51-39-14-168 7-278 45-102 35-140 35-195-3-19-13-43-41-54-64-20-40-20-65-20-1746l0-1706-26-31-26-31-949 0-949 0 0 1378 0 1379-23 43c-16 30-37 51-67 67l-43 23-881 0-882 0-44-22c-52-27-78-60-90-114-6-22-10-618-10-1396l0-1358-944 0c-914 0-945 1-967 19l-24 19-5 1724c-5 1616-6 1725-22 1755-24 44-76 81-123 88-30 5-61 0-127-23-103-36-223-57-272-48-27 5-43 17-61 44-31 47-48 125-39 177 17 105-61 33 1754 1606 1092 946 1718 1482 1748 1496 55 27 136 30 188 8z"/></g>
								</svg>
								<span>Басты бет</span>
							</a>
							<a href="#" onclick="openModal(1)">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
								</svg>
								<span>Бөлме</span>
							</a>
							<a href="#" onclick="openWindow('grades')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M18 20V10M12 20V4M6 20v-6"></path>
								</svg>
								<span>Бағалар</span>
							</a>
							<a onclick="openWindow('profile')">
								<svg class="icon" viewBox="0 0 24 24">
									<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
									<circle cx="12" cy="7" r="4"></circle>
								</svg>
								<span>Профиль</span>
							</a>
						</nav>
					</div>
				</header>
				<div class="profile-header">


					<div>
						<img onclick="openProfileImg()" src="./imgs/profiles/<?= $student_data["photo"] != '' ? $student_data["photo"] : '0' ?>.jpg">
					</div>
					<div>
						<p><?= explode(" ", $full_student_data["fio"])[0] . " " . explode(" ", $full_student_data["fio"])[1] ?></p>
						<p><?= $student_data["iin"] ?></p>
					</div>
				</div>
				<div class="profile-body">
					<a>
						<svg class='icon big' viewBox="15 30 241 226">
							<path fill="#fff" stroke="none" d="M144,80a8.00008,8.00008,0,0,1,8-8h96a8,8,0,0,1,0,16H152A8.00008,8.00008,0,0,1,144,80Zm104,40H152a8,8,0,0,0,0,16h96a8,8,0,0,0,0-16Zm0,48H176a8,8,0,0,0,0,16h72a8,8,0,0,0,0-16Zm-98.26855,22.00586a8.00008,8.00008,0,1,1-15.49512,3.98828,56.02076,56.02076,0,0,0-108.47266,0,8.00008,8.00008,0,0,1-15.49512-3.98828A71.90442,71.90442,0,0,1,50.89,142.13013a48,48,0,1,1,58.22,0A71.90442,71.90442,0,0,1,149.73145,190.00586ZM80,136a32,32,0,1,0-32-32A32.03635,32.03635,0,0,0,80,136Z"/>
						</svg>
						<span>Оқушы мәліметтері</span>
					</a>
					<a>
						<svg class='icon big' viewBox="15 30 241 226">
							<path fill="#fff" stroke="none" d="M144,80a8.00008,8.00008,0,0,1,8-8h96a8,8,0,0,1,0,16H152A8.00008,8.00008,0,0,1,144,80Zm104,40H152a8,8,0,0,0,0,16h96a8,8,0,0,0,0-16Zm0,48H176a8,8,0,0,0,0,16h72a8,8,0,0,0,0-16Zm-98.26855,22.00586a8.00008,8.00008,0,1,1-15.49512,3.98828,56.02076,56.02076,0,0,0-108.47266,0,8.00008,8.00008,0,0,1-15.49512-3.98828A71.90442,71.90442,0,0,1,50.89,142.13013a48,48,0,1,1,58.22,0A71.90442,71.90442,0,0,1,149.73145,190.00586ZM80,136a32,32,0,1,0-32-32A32.03635,32.03635,0,0,0,80,136Z"/>
						</svg>
						<span>Профиль мәліметтері</span>
					</a>
					<a>
						<svg class='icon big' viewBox="0 0 24 24">
							<circle stroke="#fff" stroke-width="ә" cx="12" cy="12" r="3" stroke="none"/>
							<path stroke="#fff"  d="M13.7654 2.15224C13.3978 2 12.9319 2 12 2C11.0681 2 10.6022 2 10.2346 2.15224C9.74457 2.35523 9.35522 2.74458 9.15223 3.23463C9.05957 3.45834 9.0233 3.7185 9.00911 4.09799C8.98826 4.65568 8.70226 5.17189 8.21894 5.45093C7.73564 5.72996 7.14559 5.71954 6.65219 5.45876C6.31645 5.2813 6.07301 5.18262 5.83294 5.15102C5.30704 5.08178 4.77518 5.22429 4.35436 5.5472C4.03874 5.78938 3.80577 6.1929 3.33983 6.99993C2.87389 7.80697 2.64092 8.21048 2.58899 8.60491C2.51976 9.1308 2.66227 9.66266 2.98518 10.0835C3.13256 10.2756 3.3397 10.437 3.66119 10.639C4.1338 10.936 4.43789 11.4419 4.43786 12C4.43783 12.5581 4.13375 13.0639 3.66118 13.3608C3.33965 13.5629 3.13248 13.7244 2.98508 13.9165C2.66217 14.3373 2.51966 14.8691 2.5889 15.395C2.64082 15.7894 2.87379 16.193 3.33973 17C3.80568 17.807 4.03865 18.2106 4.35426 18.4527C4.77508 18.7756 5.30694 18.9181 5.83284 18.8489C6.07289 18.8173 6.31632 18.7186 6.65204 18.5412C7.14547 18.2804 7.73556 18.27 8.2189 18.549C8.70224 18.8281 8.98826 19.3443 9.00911 19.9021C9.02331 20.2815 9.05957 20.5417 9.15223 20.7654C9.35522 21.2554 9.74457 21.6448 10.2346 21.8478C10.6022 22 11.0681 22 12 22C12.9319 22 13.3978 22 13.7654 21.8478C14.2554 21.6448 14.6448 21.2554 14.8477 20.7654C14.9404 20.5417 14.9767 20.2815 14.9909 19.902C15.0117 19.3443 15.2977 18.8281 15.781 18.549C16.2643 18.2699 16.8544 18.2804 17.3479 18.5412C17.6836 18.7186 17.927 18.8172 18.167 18.8488C18.6929 18.9181 19.2248 18.7756 19.6456 18.4527C19.9612 18.2105 20.1942 17.807 20.6601 16.9999C21.1261 16.1929 21.3591 15.7894 21.411 15.395C21.4802 14.8691 21.3377 14.3372 21.0148 13.9164C20.8674 13.7243 20.6602 13.5628 20.3387 13.3608C19.8662 13.0639 19.5621 12.558 19.5621 11.9999C19.5621 11.4418 19.8662 10.9361 20.3387 10.6392C20.6603 10.4371 20.8675 10.2757 21.0149 10.0835C21.3378 9.66273 21.4803 9.13087 21.4111 8.60497C21.3592 8.21055 21.1262 7.80703 20.6602 7C20.1943 6.19297 19.9613 5.78945 19.6457 5.54727C19.2249 5.224369 5.08185 18.1671 5.15109C17.9271 5.18269 17.6837 5.28136 17.3479 5.4588C16.8545 5.71959 16.2644 5.73002 15.7811 5.45096C15.2977 5.17191 15.0117 4.65566 14.9909 4.09794C14.9767 3.71848 14.9404 3.45833 14.8477 3.23463C14.6448 2.74458 14.2554 2.35523 13.7654 2.15224Z" stroke="#1C274C" stroke-width="1.5"/>
						</svg>
						<span>Қосымша параметрлері</span>
					</a>
					<a>
						<svg class='icon big' viewBox="-20 0 547.653 522.643">
							<g>
								<path stroke="#fff" stroke-width="25" fill="none" d="M251.256,237.591c37.166,0,67.042-30.048,67.042-66.977c0.043-37.037-29.876-66.999-67.042-66.999 c-36.908,0-66.869,29.962-66.869,66.999C184.387,207.587,214.349,237.591,251.256,237.591z"/>
								<path stroke="#fff" stroke-width="25" fill="none" d="M305.032,248.506H197.653c-19.198,0-34.923,17.602-34.923,39.194v107.854c0,1.186,0.604,2.243,0.669,3.473h175.823 c0.129-1.229,0.626-2.286,0.626-3.473V287.7C339.912,266.108,324.187,248.506,305.032,248.506z"/>
								<path stroke="#fff" stroke-width="25" fill="none" d="M431.588,269.559c29.832,0,53.754-24.008,53.754-53.668s-23.922-53.711-53.754-53.711 c-29.617,0-53.582,24.051-53.582,53.711C377.942,245.53,401.972,269.559,431.588,269.559z"/>
								<path stroke="#fff" stroke-width="25" fill="none" d="M474.708,278.317h-86.046c-15.445,0-28.064,14.107-28.064,31.472v86.413c0,0.928,0.453,1.812,0.518,2.826h141.03 c0.065-1.014,0.496-1.898,0.496-2.826v-86.413C502.707,292.424,490.11,278.317,474.708,278.317z"/>
								<path stroke="#fff" stroke-width="25" fill="none" d="M71.011,269.559c29.789,0,53.733-24.008,53.733-53.668S100.8,162.18,71.011,162.18c-29.638,0-53.603,24.051-53.603,53.711 S41.373,269.559,71.011,269.559L71.011,269.559z"/>
								<path stroke="#fff" stroke-width="25" fill="none" d="M114.109,278.317H27.977C12.576,278.317,0,292.424,0,309.789v86.413c0,0.928,0.453,1.812,0.539,2.826h141.03 c0.065-1.014,0.475-1.898,0.475-2.826v-86.413C142.087,292.424,129.489,278.317,114.109,278.317z"/>
							</g>
						</svg>


						<span>Біз туралы</span>
					</a>
					<a>
						<svg class='icon big' viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path fill-rule="evenodd" clip-rule="evenodd" stroke="none" stroke-width="0" d="M17.3545 22.2323C15.3344 21.7262 11.1989 20.2993 7.44976 16.5502C3.70065 12.8011 2.2738 8.66559 1.76767 6.6455C1.47681 5.48459 2.00058 4.36434 2.88869 3.72997L5.21694 2.06693C6.57922 1.09388 8.47432 1.42407 9.42724 2.80051L10.893 4.91776C11.5152 5.8165 11.3006 7.0483 10.4111 7.68365L9.24234 8.51849C9.41923 9.1951 9.96939 10.5846 11.6924 12.3076C13.4154 14.0306 14.8049 14.5807 15.4815 14.7576L16.3163 13.5888C16.9517 12.6994 18.1835 12.4847 19.0822 13.1069L21.1995 14.5727C22.5759 15.5257 22.9061 17.4207 21.933 18.783L20.27 21.1113C19.6356 21.9994 18.5154 22.5232 17.3545 22.2323ZM8.86397 15.136C12.2734 18.5454 16.0358 19.8401 17.8405 20.2923C18.1043 20.3583 18.4232 20.2558 18.6425 19.9488L20.3056 17.6205C20.6299 17.1665 20.5199 16.5348 20.061 16.2171L17.9438 14.7513L17.0479 16.0056C16.6818 16.5182 16.0047 16.9202 15.2163 16.7501C14.2323 16.5378 12.4133 15.8569 10.2782 13.7218C8.1431 11.5867 7.46219 9.7677 7.24987 8.7837C7.07977 7.9953 7.48181 7.31821 7.99439 6.95208L9.24864 6.05618L7.78285 3.93893C7.46521 3.48011 6.83351 3.37005 6.37942 3.6944L4.05117 5.35744C3.74413 5.57675 3.64162 5.89565 3.70771 6.15943C4.15989 7.96418 5.45459 11.7266 8.86397 15.136Z" fill="#fff"/>
						</svg>
						<span>Бізбен байланыс</span>
					</a>
					<a href="phps/log-out.php">
						<svg class="icon big" viewBox="0 0 24 24">
							<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
							<polyline points="16 17 21 12 16 7"></polyline>
							<line x1="21" y1="12" x2="9" y2="12"></line>
						</svg>
						<span>Шығу</span>
					</a>
				</div>
			</section>
		</main>

		<div onclick="closeProfileImg()" class="profile-img-view">
			<img
				 onclick="closeProfileImg()" 
				 src="./imgs/profiles/<?= $student_data["photo"] != '' ? $student_data["photo"] : '0' ?>.jpg">
		</div>

		<div id="modal1" class="modal hiddenn">
			<div class="modal-content">
				<div class="modal-header">
					<h1>Бөлмеге кіру</h1>
					<button class="close-modal-btn" onclick="closeModal(1)">×</button>
				</div>
				<div class="room-start">
					<input type="number" id="start-room-id" placeholder="Бөлме коды" autocomplete="off">
					<input type="password" id="start-room-password" placeholder="Құпия сөз" <?php if ($student_data["user_status"] > 0) {echo "value='auto' style='display: none'";} ?>>
					<button id="start-room-btn" onclick="startRoom()">Бастау</button>
				</div>
			</div>
		</div>

		<?php if ($grades_result): ?>
		<?php foreach ($grades_result as $index => $grade_data): ?>
		<div id="gradeModal<?= $index ?>" class="gradesModal hiddenn">
			<div class="modal-content">
				<div class="modal-header">
					<h1>Толығрақ ақпарат</h1>
					<button class="close-modal-btn" onclick="closeGrade(<?= $index ?>)">×</button>
				</div>
				<div class="table-wrapper">
					<table>
						<tr>
							<th>Оқу мақсаты</th>
							<th>Жалпы бал</th>
						</tr>
						<?php
	$grade_data["data"] = mb_convert_encoding($grade_data["data"], 'UTF-8', 'auto');
			 $grades = json_decode($grade_data["data"], true);
			 if (is_array($grades)):
			 foreach ($grades as $key => $extra_grade): 
			 if (isset($extra_grade['title'])): 
						?>
						<tr>
							<td style="max-width: 90vw; word-wrap: break-word; white-space: normal;">
								<?= htmlspecialchars($extra_grade["title"], ENT_QUOTES, "UTF-8") ?>
							</td>
							<td><?= htmlspecialchars($extra_grade["score"]) ?> / <?= htmlspecialchars($extra_grade["max"]) ?></td>
						</tr>
						<?php endif; endforeach;  endif; ?>
					</table>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
		<?php endif; ?>

		<div id="modal3" class="modal hiddenn">
			<div class="modal-content">
				<div class="modal-header">
					<h1>Профиль</h1>
					<button class="close-modal-btn" onclick="closeModal(3)">×</button>
				</div>
				<div class="profile-div">
					<div class="data-item">
						<span class="label">ФИО:</span>
						<span class="value"><?php echo $full_student_data["fio"] ?></span>
					</div>
					<div class="data-item">
						<span class="label">ИИН:</span>
						<span class="value"><?php echo $student_data["iin"] ?></span>
					</div>
					<div class="data-item">
						<span class="label">Сынып:</span>
						<span class="value"><?php echo $full_student_data["clas"] ?></span>
					</div>
					<div class="data-item">
						<span class="label">Мектеп:</span>
						<span class="value"><?php echo $student_data["school"] ?></span>
					</div>
					<?php if ($student_data["user_status"] > -1): ?>
					<div class="data-item">
						<span class="label">Уровень:</span>
						<span class="value"><?= $student_data["user_status"] + 1 ?></span>
					</div>
					<?php endif; ?>
					<div class="data-item" onclick="openModal(4)">
						<span class="label">Құпия сөз:</span>
						<span class="value"><?php echo str_repeat("*", strlen($student_data["password"])); ?></span>
					</div>
					<div class="data-item" onclick="openModal(4)">
						<a href="phps/log-out.php">
							<svg class="icon" viewBox="0 0 24 24">
								<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
								<polyline points="16 17 21 12 16 7"></polyline>
								<line x1="21" y1="12" x2="9" y2="12"></line>
							</svg>
							<span>Шығу</span>
						</a>
					</div>
				</div>
			</div>
		</div>

		<div id="modal4" class="modal hiddenn">
			<div class="modal-content">
				<div class="modal-header">
					<h1>Құпия сөзді өзгерту</h1>
					<button class="close-modal-btn" onclick="closeModal(4)">×</button>
				</div>
				<div class="change-password">
					<input type="password" id="old-password" placeholder="Қазіргі құпия сөзді енгізіңіз">
					<input type="password" id="new-password" placeholder="Жаңа құпия сөз енгізіңіз">
					<input type="password" id="new-password-repeat" placeholder="Құпия сөзді қайта енгізіңіз">
					<button onclick="changePassword(this)">Растау</button>
				</div>
			</div>
		</div>

		<div id="bottomMenu" class="bottommenuOverlay">
			<div class="bottom-menu">
				<a onclick="openWindow('home')">
					<svg class='icon small' viewBox="0 0 789 756">
						<g transform="translate(0,756) scale(0.1,-0.1)"><path stroke-width="300" d="M3784 7532c-33-10-88-34-122-53-68-38-3409-2925-3506-3030-60-65-116-171-136-257-17-72-14-215 5-286 37-141 134-270 239-320 91-43 231-54 359-29l27 6 0-1605c0-1550 1-1607 19-1660 38-110 119-201 226-254l60-29 1090-2 1090-3 39 23c23 13 48 38 60 62 21 40 21 42 24 1423l2 1382 685 0 685 0 0-1378 0-1378 23-44c12-24 35-53 50-64 28-21 34-21 1125-21l1097 0 65 31c81 39 145 96 187 165 67 112 63 8 63 1762l0 1589 23-5c60-15 161-18 228-8 103 16 186 59 247 127 182 204 188 530 15 750-55 69-3426 2987-3508 3036-103 62-165 80-290 84-85 3-124 0-171-14zm242-327c19-8 61-34 92-58 70-53 3267-2820 3339-2890 72-69 97-130 90-220-3-55-10-77-34-110-16-23-41-46-56-51-39-14-168 7-278 45-102 35-140 35-195-3-19-13-43-41-54-64-20-40-20-65-20-1746l0-1706-26-31-26-31-949 0-949 0 0 1378 0 1379-23 43c-16 30-37 51-67 67l-43 23-881 0-882 0-44-22c-52-27-78-60-90-114-6-22-10-618-10-1396l0-1358-944 0c-914 0-945 1-967 19l-24 19-5 1724c-5 1616-6 1725-22 1755-24 44-76 81-123 88-30 5-61 0-127-23-103-36-223-57-272-48-27 5-43 17-61 44-31 47-48 125-39 177 17 105-61 33 1754 1606 1092 946 1718 1482 1748 1496 55 27 136 30 188 8z"/></g>
					</svg>

					<span>Басты бет</span>
				</a>
				<a onclick="openModal(1)">
					<svg class="icon" viewBox="0 0 24 24">
						<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
					</svg>
					<span>Бөлме</span>
				</a>
				<a onclick="openWindow('grades')">
					<svg class="icon" viewBox="0 0 24 24">
						<path d="M18 20V10M12 20V4M6 20v-6"></path>
					</svg>
					<span>Бағалар</span>
				</a>
				<a onclick="openWindow('profile')">
					<svg class="icon" viewBox="0 0 24 24">
						<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
						<circle cx="12" cy="7" r="4"></circle>
					</svg>
					<span>Профиль</span>
				</a>
			</div>
		</div>

		<div class="message-container"></div>

		<script>
			<?php require_once("./scripts/student.js") ?>
		</script>
	</body>
</html>