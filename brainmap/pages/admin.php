<?php
session_start();

if (!isset($_SESSION["admin_data"])) {
	echo "Сен өте ақылдысың ба?";
	header("Location: /");
	exit();
}


require_once('./phps/db.php');

$message = "";
$messageClass = "";

if (isset($_SESSION['admin_message'])) {
	$message = $_SESSION['admin_message'];
	$messageClass = $_SESSION['admin_message_class'];
}

function clean($v) { return trim(htmlspecialchars($v)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_school') {
	$oblast = $_POST['oblast'] === 'new' ? clean($_POST['new_oblast'] ?? '') : clean($_POST['oblast'] ?? '');
	$rayon  = $_POST['rayon'] === 'new' ? clean($_POST['new_rayon'] ?? '') : clean($_POST['rayon'] ?? '');
	$name   = clean($_POST['school_name'] ?? '');

	if ($oblast && $rayon && $name) {
		$check = $conn->prepare("SELECT id FROM school WHERE oblast=? AND rayon=? AND name=? LIMIT 1");
		$check->bind_param("sss", $oblast, $rayon, $name);
		$check->execute();
		$check->store_result();
		if ($check->num_rows > 0) {
			$message = "⚠️ School already exists!";
			$messageClass = "error";
		} else {
			$stmt = $conn->prepare("INSERT INTO school (oblast, rayon, name) VALUES (?, ?, ?)");
			$stmt->bind_param("sss", $oblast, $rayon, $name);
			$stmt->execute();
			$stmt->close();
			$message = "✅ School added successfully!";
			$messageClass = "success";
		}
		$check->close();
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_school') {
	$id = intval($_POST['id']);
	$oblast = clean($_POST['oblast']);
	$rayon = clean($_POST['rayon']);
	$name = clean($_POST['name']);
	$stmt = $conn->prepare("UPDATE school SET oblast=?, rayon=?, name=? WHERE id=?");
	$stmt->bind_param("sssi", $oblast, $rayon, $name, $id);
	$stmt->execute();
	$stmt->close();
	$message = "✅ School updated!";
	$messageClass = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_school') {
	$id = intval($_POST['id']);
	$stmt = $conn->prepare("DELETE FROM school WHERE id=?");
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$stmt->close();
	$message = "🗑️ School deleted successfully!";
	$messageClass = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_director') {
    $fio = clean($_POST['fio'] ?? '');
    $iin = clean($_POST['iin'] ?? '');
    $oblast_d = clean($_POST['oblast_d'] ?? '');
    $rayon_d  = clean($_POST['rayon_d'] ?? '');
    $school_d = clean($_POST['school_d'] ?? '');

    if ($fio && $iin) {
        $password = substr($iin, 0, 6);
        $school_id = $school_d ?: null;

        // If no school selected, create new one
        if (!$school_id && $oblast_d && $rayon_d) {
            $stmt = $conn->prepare("INSERT INTO school (oblast, rayon, name) VALUES (?, ?, 'Unnamed school')");
            $stmt->bind_param("ss", $oblast_d, $rayon_d);
            $stmt->execute();
            $school_id = $stmt->insert_id;
            $stmt->close();
        }

        // Check if director already exists
        $check = $conn->prepare("SELECT id FROM directors WHERE iin=? LIMIT 1");
        $check->bind_param("s", $iin);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "⚠️ Director with this IIN already exists!";
            $messageClass = "error";
        } else if ($school_id) {
            // Insert into directors
            $stmt = $conn->prepare("INSERT INTO directors (fio, iin, school, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssis", $fio, $iin, $school_id, $password);
            $stmt->execute();
            $stmt->close();

            // Also insert into users table
            $nickname = 'nickk';
            $status = 'director';
            $user_status = 0;
            $photo = '';
            $hashed_password = md5($password);

            $user_stmt = $conn->prepare("
                INSERT INTO users (iin, fio, photo, nickname, status, user_status, password)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $user_stmt->bind_param("sssssis", $iin, $fio, $photo, $nickname, $status, $user_status, $hashed_password);
            $user_stmt->execute();
            $user_stmt->close();

            $message = "✅ Director added successfully!";
            $messageClass = "success";
        }

        $check->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_director') {
	$id = intval($_POST['id']);
	$fio = clean($_POST['fio']);
	$iin = clean($_POST['iin']);
	$school_id = intval($_POST['school']);
	$stmt = $conn->prepare("UPDATE directors SET fio=?, iin=?, school=? WHERE id=?");
	$stmt->bind_param("ssii", $fio, $iin, $school_id, $id);
	$stmt->execute();
	$stmt->close();
	$message = "✅ Director updated!";
	$messageClass = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_director') {
	$id = intval($_POST['id']);
	$stmt = $conn->prepare("DELETE FROM directors WHERE id=?");
	$stmt->bind_param("i", $id);
	$stmt->execute();
	$stmt->close();
	$message = "🗑️ Director deleted successfully!";
	$messageClass = "success";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
	$action = $_POST['action'];
	$_SESSION['admin_message'] = $message;
	$_SESSION['admin_message_class'] = $messageClass;
	header("Location: /");
	//header("Location: #$action");
	exit();
}

$oblasts = $conn->query("SELECT DISTINCT oblast FROM school WHERE oblast!='' ORDER BY oblast");
$rayons = $conn->query("SELECT oblast, rayon FROM school WHERE rayon!='' ORDER BY oblast, rayon");
$schools = $conn->query("SELECT * FROM school ORDER BY oblast, rayon, name");
$directors = $conn->query("SELECT d.*, s.name AS school_name, s.oblast, s.rayon FROM directors d LEFT JOIN school s ON d.school = s.id ORDER BY s.oblast, s.rayon, s.name");

$rayonData = [];
while ($r = $rayons->fetch_assoc()) {
	$rayonData[$r['oblast']][] = $r['rayon'];
}
$schoolData = [];
$schoolsForDir = [];
mysqli_data_seek($schools, 0);
while ($srow = $schools->fetch_assoc()) {
	$schoolData[$srow['oblast']][$srow['rayon']][] = ['id' => $srow['id'], 'name' => $srow['name']];
	$schoolsForDir[] = $srow;
}

?>



<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<title>Admin Panel</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<style>

			* {
				margin: 0;
				padding: 0;
				box-sizing: border-box;
			}

			html, body {
				height: 100%;
				width: 100%;
				font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
				background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
				color: #333;
			}

			body {
				padding: 2rem;
				overflow-y: auto;
			}

			h2 {
				color: #fff;
				margin: 2rem 0 1rem 0;
				font-size: 1.5rem;
				font-weight: 600;
				padding-bottom: 0.5rem;
				border-bottom: 3px solid #667eea;
				display: inline-block;
			}

			.message {
				padding: 1rem;
				border-radius: 8px;
				margin-bottom: 1.5rem;
				font-weight: 500;
				animation: slideIn 0.3s ease-out;
			}

			.message.success {
				background-color: #d4edda;
				color: #155724;
				border-left: 4px solid #28a745;
			}

			.message.error {
				background-color: #f8d7da;
				color: #721c24;
				border-left: 4px solid #dc3545;
			}

			form {
				background: white;
				padding: 1.5rem;
				border-radius: 12px;
				margin-bottom: 2rem;
				box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
				transition: transform 0.2s, box-shadow 0.2s;
			}

			form:hover {
				transform: translateY(-2px);
				box-shadow: 0 8px 12px rgba(0, 0, 0, 0.15);
			}

			label {
				display: block;
				margin-top: 1rem;
				margin-bottom: 0.5rem;
				font-weight: 600;
				color: #4a5568;
				font-size: 0.9rem;
			}

			input[type="text"],
			select {
				width: 100%;
				padding: 0.75rem;
				border: 2px solid #e2e8f0;
				border-radius: 8px;
				font-size: 1rem;
				transition: border-color 0.2s, box-shadow 0.2s;
				background-color: #f7fafc;
			}

			input[type="text"]:focus,
			select:focus {
				outline: none;
				border-color: #667eea;
				box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
				background-color: white;
			}

			button {
				background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
				color: white;
				padding: 0.75rem 1.5rem;
				border: none;
				border-radius: 8px;
				font-size: 1rem;
				font-weight: 600;
				cursor: pointer;
				transition: transform 0.2s, box-shadow 0.2s;
				margin-top: 1rem;
				display: inline-flex;
				align-items: center;
				gap: 0.5rem;
			}

			button:hover {
				transform: translateY(-2px);
				box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
			}

			button:active {
				transform: translateY(0);
			}

			button[type="button"] {
				background: linear-gradient(135deg, #f56565 0%, #c53030 100%);
			}

			button[type="button"]:hover {
				box-shadow: 0 4px 12px rgba(245, 101, 101, 0.4);
			}

			.block {
				background: white;
				padding: 1.5rem;
				border-radius: 12px;
				margin-bottom: 1.5rem;
				box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
			}

			.hidden {
				display: none;
			}

			#new_oblast,
			#new_rayon {
				margin-top: 0.5rem;
			}

			#school_edit_form {
				animation: fadeIn 0.3s ease-out;
			}

			.svg-icon {
				width: 18px;
				height: 18px;
				display: inline-block;
				vertical-align: middle;
			}

			@keyframes slideIn {
				from {
					opacity: 0;
					transform: translateY(-10px);
				}
				to {
					opacity: 1;
					transform: translateY(0);
				}
			}

			@keyframes fadeIn {
				from {
					opacity: 0;
				}
				to {
					opacity: 1;
				}
			}

			/* Table styles */
			.table-container {
				overflow-x: auto;
			}

			.directors-table {
				width: 100%;
				border-collapse: collapse;
				margin-top: 1rem;
			}

			.directors-table thead {
				background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
				color: white;
			}

			.directors-table th,
			.directors-table td {
				padding: 1rem;
				text-align: left;
				border-bottom: 1px solid #e2e8f0;
			}

			.directors-table th {
				font-weight: 600;
				text-transform: uppercase;
				font-size: 0.85rem;
				letter-spacing: 0.5px;
			}

			.directors-table tbody tr {
				transition: background-color 0.2s;
			}

			.directors-table tbody tr:hover {
				background-color: #f7fafc;
			}

			.directors-table td {
				color: #4a5568;
			}

			.btn-edit,
			.btn-delete {
				padding: 0.5rem 1rem;
				font-size: 0.875rem;
				margin-right: 0.5rem;
			}

			.btn-edit {
				background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			}

			.btn-delete {
				background: linear-gradient(135deg, #f56565 0%, #c53030 100%);
			}

			/* Responsive design */
			@media (max-width: 768px) {
				body {
					padding: 1rem;
				}

				form, .block {
					padding: 1rem;
				}

				h2 {
					font-size: 1.25rem;
				}

				.directors-table th,
				.directors-table td {
					padding: 0.75rem 0.5rem;
					font-size: 0.875rem;
				}

				.btn-edit,
				.btn-delete {
					padding: 0.4rem 0.8rem;
					font-size: 0.75rem;
				}
			}

		</style>
	</head>
	<body>

		<?php if ($message): ?>
		<div class="message <?= $messageClass ?>"><?= $message ?></div>
		<?php endif; ?>
		
		<button onclick="window.location = '/phps/log-out.php'">Log out</button>
		
		<br>

		<h2 id="add_school">Add School</h2>
		<form method="POST">
			<input type="hidden" name="action" value="add_school">
			<label>Oblast:</label>
			<select name="oblast" id="oblast" onchange="toggleNew(this, 'new_oblast'); updateRayons();">
				<option value="">-- Select oblast --</option>
				<?php mysqli_data_seek($oblasts, 0);
				while ($row = $oblasts->fetch_assoc()): ?>
				<option value="<?= htmlspecialchars($row['oblast']) ?>"><?= htmlspecialchars($row['oblast']) ?></option>
				<?php endwhile; ?>
				<option value="new">Insert new...</option>
			</select>
			<input type="text" id="new_oblast" name="new_oblast" class="hidden" placeholder="Enter new oblast">

			<label>Rayon:</label>
			<select name="rayon" id="rayon" onchange="toggleNew(this, 'new_rayon');">
				<option value="">-- Select rayon --</option>
				<option value="new">Insert new...</option>
			</select>
			<input type="text" id="new_rayon" name="new_rayon" class="hidden" placeholder="Enter new rayon">

			<label>School Name:</label>
			<input type="text" name="school_name" placeholder="Enter school name">

			<button type="submit">Add School</button>
		</form>

		<h2 id="add_director">Add Director</h2>
		<form method="POST">
			<input type="hidden" name="action" value="add_director">
			<label>FIO:</label>
			<input type="text" name="fio" required>
			<label>IIN:</label>
			<input type="text" name="iin" maxlength="12" required>
			<label>Oblast:</label>
			<select name="oblast_d" id="oblast_d" onchange="updateRayonsDir();">
				<option value="">-- Select oblast --</option>
				<?php foreach (array_keys($rayonData) as $o): ?>
				<option value="<?= htmlspecialchars($o) ?>"><?= htmlspecialchars($o) ?></option>
				<?php endforeach; ?>
			</select>
			<label>Rayon:</label>
			<select name="rayon_d" id="rayon_d" onchange="updateSchoolsDir();">
				<option value="">-- Select rayon --</option>
			</select>
			<label>School:</label>
			<select name="school_d" id="school_d">
				<option value="">-- Select school --</option>
			</select>
			<button type="submit">Add Director</button>
		</form>

		<div style="opacity: 0; display: flex; justify-content: center;">
			<i id="edit_school"></i>
			<i id="delete_school"></i>
		</div>
		<h2>Edit or Delete School</h2>
		<div class="block">
			<label>Oblast:</label>
			<select id="search_oblast" onchange="updateRayonSearch();">
				<option value="">-- Select oblast --</option>
				<?php foreach (array_keys($rayonData) as $obl): ?>
				<option value="<?= htmlspecialchars($obl) ?>"><?= htmlspecialchars($obl) ?></option>
				<?php endforeach; ?>
			</select>

			<label>Rayon:</label>
			<select id="search_rayon" onchange="updateSchoolSearch();">
				<option value="">-- Select rayon --</option>
			</select>

			<label>School:</label>
			<select id="search_school" onchange="showSchoolEdit();">
				<option value="">-- Select school --</option>
			</select>
		</div>

		<div id="school_edit_form" class="hidden block">
			<form method="POST" id="school_edit_real_form">
				<input type="hidden" name="action" value="edit_school">
				<input type="hidden" name="id" id="edit_id">
				<label>Oblast:</label><input type="text" name="oblast" id="edit_oblast">
				<label>Rayon:</label><input type="text" name="rayon" id="edit_rayon">
				<label>Name:</label><input type="text" name="name" id="edit_name">
				<div style="display:flex;gap:10px;margin-top:10px;">
					<button type="submit">
						<svg class="svg-icon" fill="currentColor" viewBox="0 0 20 20">
							<path d="M17.414 2.586a2 2 0 00-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 000-2.828z"/>
							<path fill-rule="evenodd" d="M2 6a2 2 0 012-2h4a1 1 0 010 2H4v10h10v-4a1 1 0 112 0v4a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" clip-rule="evenodd"/>
						</svg>
						Save
					</button>
					<button type="button" style="background:#d63031;" onclick="deleteSchool();">
						<svg class="svg-icon" fill="currentColor" viewBox="0 0 20 20">
							<path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
						</svg>
						Delete
					</button>
				</div>
			</form>
		</div>

		<form method="POST" id="delete_school_form" class="hidden">
			<input type="hidden" name="action" value="delete_school">
			<input type="hidden" name="id" id="delete_id">
		</form>

		<h2>Edit or Delete Directors</h2>
		<div class="block">
			<div class="table-container">
				<table class="directors-table">
					<thead>
						<tr>
							<th>FIO</th>
							<th>IIN</th>
							<th>School</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php while ($d = $directors->fetch_assoc()): ?>
						<tr>
							<td><?= htmlspecialchars($d['fio']) ?></td>
							<td><?= htmlspecialchars($d['iin']) ?></td>
							<td>
								<?php 
	foreach ($schoolsForDir as $s) {
		if ($s['id'] == $d['school']) {
			echo htmlspecialchars($s['oblast'].'/'.$s['rayon'].'/'.$s['name']);
			break;
		}
	}
								?>
							</td>
							<td>
								<button type="button" class="btn-edit" onclick="editDirector(<?= $d['id'] ?>, '<?= htmlspecialchars($d['fio']) ?>', '<?= htmlspecialchars($d['iin']) ?>', <?= $d['school'] ?>)">
									<svg class="svg-icon" fill="currentColor" viewBox="0 0 20 20">
										<path d="M17.414 2.586a2 2 0 00-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 000-2.828z"/>
										<path fill-rule="evenodd" d="M2 6a2 2 0 012-2h4a1 1 0 010 2H4v10h10v-4a1 1 0 112 0v4a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" clip-rule="evenodd"/>
									</svg>
									Edit
								</button>
								<button type="button" class="btn-delete" onclick="deleteDirector(<?= $d['id'] ?>)">
									<svg class="svg-icon" fill="currentColor" viewBox="0 0 20 20">
										<path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
									</svg>
									Delete
								</button>
							</td>
						</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div id="director_edit_form" class="hidden block">
			<h3>Edit Director</h3>
			<form method="POST">
				<input type="hidden" name="action" value="edit_director">
				<input type="hidden" name="id" id="director_edit_id">
				<label>FIO:</label><input type="text" name="fio" id="director_edit_fio">
				<label>IIN:</label><input type="text" name="iin" id="director_edit_iin">
				<label>School:</label>
				<select name="school" id="director_edit_school">
					<?php foreach ($schoolsForDir as $s): ?>
					<option value="<?= $s['id'] ?>">
						<?= htmlspecialchars($s['oblast'].'/'.$s['rayon'].'/'.$s['name']) ?>
					</option>
					<?php endforeach; ?>
				</select>
				<div style="display:flex;gap:10px;margin-top:10px;">
					<button type="submit">
						<svg class="svg-icon" fill="currentColor" viewBox="0 0 20 20">
							<path d="M17.414 2.586a2 2 0 00-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 000-2.828z"/>
							<path fill-rule="evenodd" d="M2 6a2 2 0 012-2h4a1 1 0 010 2H4v10h10v-4a1 1 0 112 0v4a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" clip-rule="evenodd"/>
						</svg>
						Save
					</button>
					<button type="button" onclick="document.getElementById('director_edit_form').classList.add('hidden')">Cancel</button>
				</div>
			</form>
		</div>

		<form method="POST" class="hidden" id="delete_director_form">
			<input type="hidden" name="action" value="delete_director">
			<input type="hidden" name="id" id="delete_director_id">
		</form>

		<script>
			const rayonData = <?= json_encode($rayonData) ?>;
			const schoolData = <?= json_encode($schoolData) ?>;

			function toggleNew(sel,id){document.getElementById(id).classList.toggle('hidden',sel.value!=='new');}
			function updateRayons(){
				const ob=document.getElementById('oblast').value, rsel=document.getElementById('rayon');
				rsel.innerHTML='<option value="">-- Select rayon --</option>';
				if(ob&&rayonData[ob]) rayonData[ob].forEach(r=>rsel.innerHTML+=`<option value="${r}">${r}</option>`);
				rsel.innerHTML+='<option value="new">Insert new...</option>';
			}

			function updateRayonsDir(){
				const ob=document.getElementById('oblast_d').value, rsel=document.getElementById('rayon_d'), ssel=document.getElementById('school_d');
				rsel.innerHTML='<option value="">-- Select rayon --</option>'; ssel.innerHTML='<option value="">-- Select school --</option>';
				if(ob&&rayonData[ob]) {
					rayonData[ob].forEach(r=>rsel.innerHTML+=`<option value="${r}">${r}</option>`);
					if (rayonData[ob].length > 0) { rsel.value = rayonData[ob][0]; updateSchoolsDir(); }
				}
			}
			function updateSchoolsDir(){
				const ob=document.getElementById('oblast_d').value, r=document.getElementById('rayon_d').value, ssel=document.getElementById('school_d');
				ssel.innerHTML='<option value="">-- Select school --</option>';
				if(schoolData[ob]&&schoolData[ob][r]) schoolData[ob][r].forEach(s=>ssel.innerHTML+=`<option value="${s.id}">${s.name}</option>`);
			}

			// Search for schools
			function updateRayonSearch(){
				const ob=document.getElementById('search_oblast').value;
				const rsel=document.getElementById('search_rayon');
				const ssel=document.getElementById('search_school');
				rsel.innerHTML='<option value="">-- Select rayon --</option>';
				ssel.innerHTML='<option value="">-- Select school --</option>';
				if(ob&&rayonData[ob]) {
					rayonData[ob].forEach(r=>rsel.innerHTML+=`<option value="${r}">${r}</option>`);
					if (rayonData[ob].length > 0) { rsel.value = rayonData[ob][0]; updateSchoolSearch(); }
				}
			}
			function updateSchoolSearch(){
				const ob=document.getElementById('search_oblast').value;
				const r=document.getElementById('search_rayon').value;
				const ssel=document.getElementById('search_school');
				ssel.innerHTML='<option value="">-- Select school --</option>';
				if(schoolData[ob]&&schoolData[ob][r]) schoolData[ob][r].forEach(s=>ssel.innerHTML+=`<option value="${s.id}">${s.name}</option>`);
			}
			function showSchoolEdit(){
				const ob=document.getElementById('search_oblast').value;
				const r=document.getElementById('search_rayon').value;
				const sid=document.getElementById('search_school').value;
				const form=document.getElementById('school_edit_form');
				if(!sid){form.classList.add('hidden');return;}
				let target=null;
				if(schoolData[ob]&&schoolData[ob][r]) schoolData[ob][r].forEach(s=>{if(s.id==sid) target=s;});
				if(target){
					document.getElementById('edit_id').value=target.id;
					document.getElementById('edit_oblast').value=ob;
					document.getElementById('edit_rayon').value=r;
					document.getElementById('edit_name').value=target.name;
					form.classList.remove('hidden');
				}
			}
			function deleteSchool(){
				const id=document.getElementById('edit_id').value;
				if(confirm('Delete this school?')){
					document.getElementById('delete_id').value=id;
					document.getElementById('delete_school_form').submit();
				}
			}

			// Director functions
			function editDirector(id, fio, iin, school){
				document.getElementById('director_edit_id').value = id;
				document.getElementById('director_edit_fio').value = fio;
				document.getElementById('director_edit_iin').value = iin;
				document.getElementById('director_edit_school').value = school;
				document.getElementById('director_edit_form').classList.remove('hidden');
			}

			function deleteDirector(id){
				if(confirm('Delete this director?')){
					document.getElementById('delete_director_id').value = id;
					document.getElementById('delete_director_form').submit();
				}
			}
		</script>
	</body>
</html>
