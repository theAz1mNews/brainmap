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

// Helper
function clean($v) { return trim(htmlspecialchars($v)); }

// ================= HANDLE FORM SUBMISSIONS =================

// --- ADD / UPDATE SCHOOL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_school') {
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
			$message = "✅ School added successfully!";
			$messageClass = "success";
			$stmt->close();
		}
		$check->close();
	}
}

// --- ADD / UPDATE DIRECTOR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_director') {
	$fio = clean($_POST['fio'] ?? '');
	$iin = clean($_POST['iin'] ?? '');
	$oblast_d = clean($_POST['oblast_d'] ?? '');
	$rayon_d  = clean($_POST['rayon_d'] ?? '');
	$school_d = clean($_POST['school_d'] ?? '');

	if ($fio && $iin) {
		$password = substr($iin, 0, 6);
		// find or create school
		$school_id = $school_d ?: null;
		if (!$school_id && $oblast_d && $rayon_d) {
			$stmt = $conn->prepare("INSERT INTO school (oblast, rayon, name) VALUES (?, ?, 'Unnamed school')");
			$stmt->bind_param("ss", $oblast_d, $rayon_d);
			$stmt->execute();
			$school_id = $stmt->insert_id;
			$stmt->close();
		}

		// check duplicate
		$check = $conn->prepare("SELECT id FROM directors WHERE iin=? LIMIT 1");
		$check->bind_param("s", $iin);
		$check->execute();
		$check->store_result();
		if ($check->num_rows > 0) {
			$message = "⚠️ Director with this IIN already exists!";
			$messageClass = "error";
		} else if ($school_id) {
			$stmt = $conn->prepare("INSERT INTO directors (fio, iin, school, password) VALUES (?, ?, ?, ?)");
			$stmt->bind_param("ssis", $fio, $iin, $school_id, $password);
			$stmt->execute();
			$stmt->close();
			$message = "✅ Director added successfully!";
			$messageClass = "success";
		}
		$check->close();
	}
}

// --- EDIT SCHOOL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit_school') {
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

// --- EDIT DIRECTOR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'edit_director') {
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

// ================= FETCH DATA =================
$oblasts = $conn->query("SELECT DISTINCT oblast FROM school WHERE oblast IS NOT NULL AND oblast!='' ORDER BY oblast");
$rayons = $conn->query("SELECT oblast, rayon FROM school WHERE rayon!='' ORDER BY oblast, rayon");
$schools = $conn->query("SELECT * FROM school ORDER BY oblast, rayon, name");
$directors = $conn->query("SELECT d.*, s.name AS school_name, s.oblast, s.rayon FROM directors d LEFT JOIN school s ON d.school = s.id ORDER BY s.oblast, s.rayon, s.name");

$rayonData = [];
while ($r = $rayons->fetch_assoc()) {
	$rayonData[$r['oblast']][] = $r['rayon'];
}
$schoolData = [];
$schoolsForDir = [];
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
		<style>
			body { font-family: Arial; background: #f4f4f4; margin: 30px; }
			form, table { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 800px; margin-bottom: 40px; }
			h2 { color: #333; margin-top: 40px; }
			label { display: block; margin-top: 10px; }
			select, input { width: 100%; padding: 6px; margin-top: 5px; border: 1px solid #ccc; border-radius: 5px; }
			button { padding: 6px 14px; margin-top: 10px; border: none; border-radius: 5px; cursor: pointer; background: #2a7ae2; color: white; }
			button:hover { background: #1f5fb8; }
			.hidden { display: none; }
			.message { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; text-align: center; }
			.message.success { background: #e0f6e9; color: #097a29; border: 1px solid #0bb341; }
			.message.error { background: #ffe7e7; color: #b40b0b; border: 1px solid #e00; }
			table { border-collapse: collapse; width: 100%; }
			th, td { border-bottom: 1px solid #ddd; padding: 8px; text-align: left; }
			th { background: #eee; }
		</style>
	</head>
	<body>

		<?php if ($message): ?>
		<div class="message <?= $messageClass ?>"><?= $message ?></div>
		<?php endif; ?>

		<h2>Add School</h2>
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

		<h2>Add Director</h2>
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

		<h2>Edit Schools</h2>
		<table>
			<tr><th>ID</th><th>Oblast</th><th>Rayon</th><th>Name</th><th>Action</th></tr>
			<?php
			$schoolsRes = $conn->query("SELECT * FROM school ORDER BY oblast, rayon, name");
			while ($s = $schoolsRes->fetch_assoc()): ?>
			<tr>
				<form method="POST">
					<input type="hidden" name="action" value="edit_school">
					<input type="hidden" name="id" value="<?= $s['id'] ?>">
					<td><?= $s['id'] ?></td>
					<td><input type="text" name="oblast" value="<?= htmlspecialchars($s['oblast']) ?>"></td>
					<td><input type="text" name="rayon" value="<?= htmlspecialchars($s['rayon']) ?>"></td>
					<td><input type="text" name="name" value="<?= htmlspecialchars($s['name']) ?>"></td>
					<td><button type="submit">💾 Save</button></td>
				</form>
			</tr>
			<?php endwhile; ?>
		</table>

		<h2>Edit Directors</h2>
		<table>
			<tr><th>ID</th><th>FIO</th><th>IIN</th><th>School</th><th>Action</th></tr>
			<?php while ($d = $directors->fetch_assoc()): ?>
			<tr>
				<form method="POST">
					<input type="hidden" name="action" value="edit_director">
					<input type="hidden" name="id" value="<?= $d['id'] ?>">
					<td><?= $d['id'] ?></td>
					<td><input type="text" name="fio" value="<?= htmlspecialchars($d['fio']) ?>"></td>
					<td><input type="text" name="iin" value="<?= htmlspecialchars($d['iin']) ?>"></td>
					<td>
						<select name="school">
							<?php foreach ($schoolsForDir as $s): ?>
							<option value="<?= $s['id'] ?>" <?= $s['id']==$d['school']?'selected':'' ?>>
								<?= htmlspecialchars($s['oblast'].'/'.$s['rayon'].'/'.$s['name']) ?>
							</option>
							<?php endforeach; ?>
						</select>
					</td>
					<td><button type="submit">💾 Save</button></td>
				</form>
			</tr>
			<?php endwhile; ?>
		</table>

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
				if(ob&&rayonData[ob]) rayonData[ob].forEach(r=>rsel.innerHTML+=`<option value="${r}">${r}</option>`);
			}
			function updateSchoolsDir(){
				const ob=document.getElementById('oblast_d').value, r=document.getElementById('rayon_d').value, ssel=document.getElementById('school_d');
				ssel.innerHTML='<option value="">-- Select school --</option>';
				if(schoolData[ob]&&schoolData[ob][r]) schoolData[ob][r].forEach(s=>ssel.innerHTML+=`<option value="${s.id}">${s.name}</option>`);
			}
		</script>
	</body>
</html>
