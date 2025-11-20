<?php
require_once('./db.php');
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'];

function jsonResponse($status, $message, $extra=[]) {
    echo json_encode(array_merge(['status'=>$status,'message'=>$message], $extra));
    exit;
}

switch($action){

// -------- Get oblasts ----------
case 'get_oblasts':
    $res = $conn->query("SELECT DISTINCT oblast FROM schools");
    $arr = [];
    while($r=$res->fetch_assoc()) $arr[]=$r['oblast'];
    echo json_encode($arr);
    break;

// -------- Get rayons ----------
case 'get_rayons':
    $o = $conn->real_escape_string($data['oblast']);
    $res = $conn->query("SELECT DISTINCT rayon FROM schools WHERE oblast='$o'");
    $arr = [];
    while($r=$res->fetch_assoc()) $arr[]=$r['rayon'];
    echo json_encode($arr);
    break;

// -------- Get schools ----------
case 'get_schools':
    $r = $conn->real_escape_string($data['rayon']);
    $res = $conn->query("SELECT id,name FROM schools WHERE rayon='$r'");
    $arr = [];
    while($r=$res->fetch_assoc()) $arr[]=$r;
    echo json_encode($arr);
    break;

// -------- Add school ----------
case 'add_school':
    $o=$conn->real_escape_string($data['oblast']);
    $r=$conn->real_escape_string($data['rayon']);
    $n=$conn->real_escape_string($data['name']);
    $check=$conn->query("SELECT id FROM schools WHERE oblast='$o' AND rayon='$r' AND name='$n'");
    if($check->num_rows>0) jsonResponse(false,"Бұл мектеп базаға енгізілген");
    $conn->query("INSERT INTO schools (oblast,rayon,name) VALUES('$o','$r','$n')");
    jsonResponse(true,"Мектеп сәтті қосылды");
    break;

// -------- Update school ----------
case 'update_school':
    $id=(int)$data['id'];
    $n=$conn->real_escape_string($data['name']);
    $conn->query("UPDATE schools SET name='$n' WHERE id=$id");
    jsonResponse(true,"Мектеп жаңартылды");
    break;

// -------- Delete school ----------
case 'delete_school':
    $id=(int)$data['id'];
    $conn->query("DELETE FROM schools WHERE id=$id");
    jsonResponse(true,"Мектеп жойылды");
    break;

// -------- Add director ----------
case 'add_director':
    $fio=$conn->real_escape_string($data['fio']);
    $iin=$conn->real_escape_string($data['iin']);
    $school_id=(int)$data['school_id'];
    $pass=substr($iin,0,6);
    $check=$conn->query("SELECT id FROM directors WHERE iin='$iin'");
    if($check->num_rows>0) jsonResponse(false,"Бұл директор бұрын енгізілген");
    $conn->query("INSERT INTO directors (fio, iin, password, school_id) VALUES('$fio','$iin','$pass',$school_id)");
    jsonResponse(true,"Директор сәтті қосылды");
    break;

// -------- Get director by school ----------
case 'get_director_by_school':
    $id=(int)$data['school_id'];
    $res=$conn->query("SELECT * FROM directors WHERE school_id=$id LIMIT 1");
    echo json_encode($res->fetch_assoc() ?: []);
    break;

// -------- Update director ----------
case 'update_director':
    $id=(int)$data['id'];
    $fio=$conn->real_escape_string($data['fio']);
    $iin=$conn->real_escape_string($data['iin']);
    $conn->query("UPDATE directors SET fio='$fio', iin='$iin', password=LEFT('$iin',6) WHERE id=$id");
    jsonResponse(true,"Директор жаңартылды");
    break;

// -------- Delete director ----------
case 'delete_director':
    $school_id=(int)$data['school_id'];
    $conn->query("DELETE FROM directors WHERE school_id=$school_id");
    jsonResponse(true,"Директор жойылды");
    break;
}
?>
