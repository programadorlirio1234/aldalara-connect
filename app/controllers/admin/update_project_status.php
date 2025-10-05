<?php

// Inclui config.php para definir BASE_DIR
require_once __DIR__ . '/../../config/config.php';

// Inclui arquivos da lib usando BASE_DIR
require_once BASE_DIR . 'lib/auth.php';
require_once BASE_DIR . 'lib/db.php';


Auth::initSession();
if (!Auth::check() || Auth::user()['role']!=='professor') die(json_encode(['status'=>'error','message'=>'Acesso negado']));

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? null;
$status = $data['status'] ?? null;

if(!$id || !in_array($status,['approved','rejected'])) die(json_encode(['status'=>'error','message'=>'Dados inválidos']));

DB::run("UPDATE projects SET status=? WHERE id=?", [$status, $id]);
echo json_encode(['status'=>'ok']);
