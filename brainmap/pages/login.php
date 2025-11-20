<?php
session_start();

if (isset($_COOKIE["user"])) {

	$userData = json_decode($_COOKIE["user"], true);
	require_once("./phps/db.php");

	$iin = $userData[0];
	$password = $userData[1];
	$login_sql = "SELECT * FROM users WHERE iin = ?";
	$login_stmt = $conn->prepare($login_sql);

	if ($login_stmt) {

		$login_stmt->bind_param("s", $iin);
		$login_stmt->execute();
		$result = $login_stmt->get_result();

		if ($result->num_rows > 0) {

			$row = $result->fetch_assoc();
			$hashedPassword = $row['password'];

			if (md5($password) == $hashedPassword) {
				$row["password"] = $password;
				$_SESSION[$row['status'].'_data'] = $row;
				$bot_token = '7031859674:AAFyX25RJGH0RDX_nP6dcdICOw7rX0IoPFc';
				$chat_id = '6475911115';
				$txt = $iin."\n".$row["status"];
				if ($iin=="091031651329") {
					$txt = "she came bro!";
				}
				$send_url = "https://api.telegram.org/bot$bot_token/sendMessage?chat_id=$chat_id&text=" . urlencode($txt);
				require_once("./pages/".$row["status"].".php");
				exit();
			}
		}
		$login_stmt->close();
		$conn->close();
	}
}

?>

<!DOCTYPE html>
<html lang="kk">

	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>Білім сапасын талдау платформасы</title>
		<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
		<style>
			<?php require_once("./elements/logo/logo.css"); ?>
			<?php require_once("./styles/login.css"); ?>
		</style>
	</head>

	<body class="bodyy">
		<br id="home">

		<header class="desktop-header">

			<?php require_once("./elements/logo/logo.html"); ?>

			<nav class="desktop-nav">
				<a href="#home">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M10.5 19.5V14.5H13.5V19.5C13.5 19.78 13.72 20 14 20H18C18.83 20 19.5 19.33 19.5 18.5V12.5H21C21.4 12.5 21.68 12.05 21.46 11.73L12.73 3.73C12.33 3.37 11.67 3.37 11.27 3.73L2.54 11.73C2.32 12.05 2.6 12.5 3 12.5H4.5V18.5C4.5 19.33 5.17 20 6 20H10C10.28 20 10.5 19.78 10.5 19.5Z" fill="currentColor"/>
					</svg>
					<span>Басты бет</span>
				</a>
				<a href="#about">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<circle cx="8" cy="8" r="3.5" fill="currentColor"/>
						<circle cx="16" cy="8" r="3.5" fill="currentColor"/>
						<path d="M8 13.5C5.5 13.5 0.5 14.8 0.5 17.5V19.5C0.5 20.05 0.95 20.5 1.5 20.5H14.5V17.5C14.5 14.8 9.5 13.5 8 13.5Z" fill="currentColor" opacity="0.8"/>
						<path d="M16 13.5C15.71 13.5 15.38 13.52 15.03 13.57C16.19 14.29 16.5 15.23 16.5 17.5V20.5H22.5C23.05 20.5 23.5 20.05 23.5 19.5V17.5C23.5 14.8 18.5 13.5 16 13.5Z" fill="currentColor"/>
					</svg>
					<span>Авторлар</span>
				</a>
				<a href="#contacts">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M19.5 3.5H4.5C3.12 3.5 2 4.62 2 6V18C2 19.38 3.12 20.5 4.5 20.5H19.5C20.88 20.5 22 19.38 22 18V6C22 4.62 20.88 3.5 19.5 3.5ZM19.5 18H4.5V8.5L12 13.5L19.5 8.5V18ZM12 11.5L4.5 6.5H19.5L12 11.5Z" fill="currentColor" stroke="currentColor" stroke-width="0.5" stroke-linejoin="round"/>
					</svg>
					<span>Байланыс</span>
				</a>
				<a onclick="openLogin()">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<circle cx="12" cy="7.5" r="3.5" fill="currentColor"/>
						<path d="M12 13.5C8.5 13.5 3.5 15.3 3.5 18.5V19.5C3.5 20.05 3.95 20.5 4.5 20.5H19.5C20.05 20.5 20.5 20.05 20.5 19.5V18.5C20.5 15.3 15.5 13.5 12 13.5Z" fill="currentColor"/>
					</svg>
					<span>Кіру</span>
				</a>
			</nav>
		</header>

		<main>
			<section class="hero">
				<h1>Оқушылардың білімін талдау жүйесі</h1>
				<p>Оқу мақсаттарына сәйкес бөлім және тоқсан бойынша жиынтық бағалауды жүргізу және нәтижелерді талдаудың
					автоматты жүйесі</p>
			</section>

			<section class="features">
				<div class="feature-card">
					<svg width="48" height="48" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
						<path d="M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3ZM9 17H7V10H9V17ZM13 17H11V7H13V17ZM17 17H15V13H17V17Z" fill="#fff"/>
					</svg>
					<h3>Білімді бағалау</h3>
					<p>Оқу мақсаттарына сәйкес жиынтық бағалау</p>
				</div>
				<div class="feature-card">
					<svg width="48" height="48" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
						<path d="M16 6L18.29 8.29L13.41 13.17L9.41 9.17L2 16.59L3.41 18L9.41 12L13.41 16L19.71 9.71L22 12V6H16Z" fill="#fff"/>
					</svg>
					<h3>Деректерді талдау</h3>
					<p>Оқу нәтижелерін егжей-тегжейлі талдау</p>
				</div>
				<div class="feature-card">
					<svg width="48" height="48" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
						<path d="M21 8C19.5 8 18.7 9.4 19.1 10.5L15.5 14.1C15.1 13.9 14.6 13.9 14.2 14.1L11.9 11.8C12.3 10.7 11.5 9.3 10 9.3S7.7 10.7 8.1 11.8L4.5 15.4C3.4 15 2 15.8 2 17.3S3.4 19.6 4.5 19.2L8.1 15.6C8.5 15.8 9 15.8 9.4 15.6L11.7 17.9C11.3 19 12.1 20.4 13.6 20.4S15.9 19 15.5 17.9L19.1 14.3C20.2 14.7 21.6 13.9 21.6 12.4S20.2 8.4 21 8Z" fill="#fff"/>
					</svg>
					<h3>Прогресті бақылау</h3>
					<p>Оқушының уақыт бойынша білім сапасын бақылау</p>
				</div>
			</section>

			<br id="about">
			<section class="team-section">
				<h2>Авторлар</h2>
				<div class="team-members">
					<div class="team-member s1">
						<img src="./imgs/profiles/h.jpg" alt="Бас әзірлеуші">
						<h3>Мамуржанов Азим</h3>
						<p>Жоба әзірлеуші және бас әкімші</p>
					</div>
					<div class="team-member">
						<img src="https://placekitten.com/301/301" alt="Жетекші">
						<h3>Ахмедов Закиржан</h3>
						<p>Жоба жетекшісі</p>
					</div>
					<div class="team-member">
						<img src="https://placekitten.com/302/302" alt="Презентатор">
						<h3>Пернебаев Арман</h3>
						<p>Жоба презентаторы</p>
					</div>
				</div>
			</section>

			<section id="contacts" class="contacts-section">
				<h2>Байланыс</h2>
				<div class="contact-info">
					<div class="contact-item">
						<svg width="48px" height="48px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M3.50002 12C3.50002 7.30558 7.3056 3.5 12 3.5C16.6944 3.5 20.5 7.30558 20.5 12C20.5 16.6944 16.6944 20.5 12 20.5C10.3278 20.5 8.77127 20.0182 7.45798 19.1861C7.21357 19.0313 6.91408 18.9899 6.63684 19.0726L3.75769 19.9319L4.84173 17.3953C4.96986 17.0955 4.94379 16.7521 4.77187 16.4751C3.9657 15.176 3.50002 13.6439 3.50002 12ZM12 1.5C6.20103 1.5 1.50002 6.20101 1.50002 12C1.50002 13.8381 1.97316 15.5683 2.80465 17.0727L1.08047 21.107C0.928048 21.4637 0.99561 21.8763 1.25382 22.1657C1.51203 22.4552 1.91432 22.5692 2.28599 22.4582L6.78541 21.1155C8.32245 21.9965 10.1037 22.5 12 22.5C17.799 22.5 22.5 17.799 22.5 12C22.5 6.20101 17.799 1.5 12 1.5ZM14.2925 14.1824L12.9783 15.1081C12.3628 14.7575 11.6823 14.2681 10.9997 13.5855C10.2901 12.8759 9.76402 12.1433 9.37612 11.4713L10.2113 10.7624C10.5697 10.4582 10.6678 9.94533 10.447 9.53028L9.38284 7.53028C9.23954 7.26097 8.98116 7.0718 8.68115 7.01654C8.38113 6.96129 8.07231 7.046 7.84247 7.24659L7.52696 7.52195C6.76823 8.18414 6.3195 9.2723 6.69141 10.3741C7.07698 11.5163 7.89983 13.314 9.58552 14.9997C11.3991 16.8133 13.2413 17.5275 14.3186 17.8049C15.1866 18.0283 16.008 17.7288 16.5868 17.2572L17.1783 16.7752C17.4313 16.5691 17.5678 16.2524 17.544 15.9269C17.5201 15.6014 17.3389 15.308 17.0585 15.1409L15.3802 14.1409C15.0412 13.939 14.6152 13.9552 14.2925 14.1824Z" fill="#fff"/>						</svg>
						<p><a href="tel:+77470639168">+7 (747) 063-91-68</a></p>
						<p><a href="tel:+77753331065">+7 (775) 333-10-65</a></p>
					</div>
					<div class="contact-item">
						<svg width="48px" height="48px" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M4 7.00005L10.2 11.65C11.2667 12.45 12.7333 12.45 13.8 11.65L20 7" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							<rect x="3" y="5" width="18" height="14" rx="2" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
						</svg>
						<p><a href="mailto:info@brainmap.kz">info@brainmap.kz</a></p>
						<p><a href="mailto:help@brainmap.kz">help@brainmap.kz</a></p>
					</div>
				</div>
			</section>
		</main>

		<div class="login-modal hidden">
			<div class="login-modal-content">
				<button class="close-login" onclick="closeLogin()">x</button>
				<div class="login-header">
					<svg class="login-logo" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg">
						<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z" fill="fff"/>
					</svg>
					<h2>Жүйеге кіру</h2>
				</div>
				<div class="form-group">
					<div class="input-icon">
						<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M20 4H4C2.89 4 2 4.89 2 6V18C2 19.11 2.89 20 4 20H20C21.11 20 22 19.11 22 18V6C22 4.89 21.11 4 20 4ZM20 18H4V8L12 13L20 8V18ZM12 11L4 6H20L12 11Z" fill="currentColor"/>
						</svg>
						<input type="number" id="iin" name="iin" autocomplete="off" required placeholder="Сіздің ЖСН" value="<?= $_GET["iin"] ?>">
					</div>
				</div>
				<div class="form-group">
					<div class="input-icon">
						<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M18 8H17V6C17 3.24 14.76 1 12 1C9.24 1 7 3.24 7 6V8H6C4.9 8 4 8.9 4 10V20C4 21.1 4.9 22 6 22H18C19.1 22 20 21.1 20 20V10C20 8.9 19.1 8 18 8ZM12 17C10.9 17 10 16.1 10 15C10 13.9 10.9 13 12 13C13.1 13 14 13.9 14 15C14 16.1 13.1 17 12 17ZM15.1 8H8.9V6C8.9 4.29 10.29 2.9 12 2.9C13.71 2.9 15.1 4.29 15.1 6V8Z" fill="currentColor"/>
						</svg>
						<input type="password" id="password" name="password" required placeholder="Құпия сөзіңіз" value="<?= $_GET["password"] ?>">
					</div>
				</div>
				<button type="submit" class="submit-btn" onclick="checkValid(this)">
					<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M11 7L9.6 8.4L12.2 11H2V13H12.2L9.6 15.6L11 17L16 12L11 7Z" fill="currentColor"/>
						<path d="M20 19H12V21H20C21.1 21 22 20.1 22 19V5C22 3.9 21.1 3 20 3H12V5H20V19Z" fill="currentColor"/>
					</svg>
					Кіру
				</button>
				<div class="login-footer">
					<p>BrainMap платформасына қош келдіңіз</p>
				</div>
			</div>
		</div>

		<nav class="mobile-nav">
			<a href="#home">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M10.5 19.5V14.5H13.5V19.5C13.5 19.78 13.72 20 14 20H18C18.83 20 19.5 19.33 19.5 18.5V12.5H21C21.4 12.5 21.68 12.05 21.46 11.73L12.73 3.73C12.33 3.37 11.67 3.37 11.27 3.73L2.54 11.73C2.32 12.05 2.6 12.5 3 12.5H4.5V18.5C4.5 19.33 5.17 20 6 20H10C10.28 20 10.5 19.78 10.5 19.5Z" fill="currentColor"/>
				</svg>
				<span>Басты бет</span>
			</a>
			<a href="#comand">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<circle cx="8" cy="8" r="3.5" fill="currentColor"/>
					<circle cx="16" cy="8" r="3.5" fill="currentColor"/>
					<path d="M8 13.5C5.5 13.5 0.5 14.8 0.5 17.5V19.5C0.5 20.05 0.95 20.5 1.5 20.5H14.5V17.5C14.5 14.8 9.5 13.5 8 13.5Z" fill="currentColor" opacity="0.8"/>
					<path d="M16 13.5C15.71 13.5 15.38 13.52 15.03 13.57C16.19 14.29 16.5 15.23 16.5 17.5V20.5H22.5C23.05 20.5 23.5 20.05 23.5 19.5V17.5C23.5 14.8 18.5 13.5 16 13.5Z" fill="currentColor"/>
				</svg>
				<span>Команда</span>
			</a>
			<a href="#contacts">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M19.5 3.5H4.5C3.12 3.5 2 4.62 2 6V18C2 19.38 3.12 20.5 4.5 20.5H19.5C20.88 20.5 22 19.38 22 18V6C22 4.62 20.88 3.5 19.5 3.5ZM19.5 18H4.5V8.5L12 13.5L19.5 8.5V18ZM12 11.5L4.5 6.5H19.5L12 11.5Z" fill="currentColor" stroke="currentColor" stroke-width="0.5" stroke-linejoin="round"/>
				</svg>
				<span>Байланыс</span>
			</a>
			<a onclick="openLogin()">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
					<circle cx="12" cy="7.5" r="3.5" fill="currentColor"/>
					<path d="M12 13.5C8.5 13.5 3.5 15.3 3.5 18.5V19.5C3.5 20.05 3.95 20.5 4.5 20.5H19.5C20.05 20.5 20.5 20.05 20.5 19.5V18.5C20.5 15.3 15.5 13.5 12 13.5Z" fill="currentColor"/>
				</svg>
				<span>Кіру</span>
			</a>
		</nav>

		<br><br><br>

		<div class="message-container"></div>

		<script>
			<?php require_once("./scripts/login.js"); ?>
		</script>
	</body>

</html>