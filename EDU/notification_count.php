<?php
require __DIR__.'/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
$u=current_user();if(!$u){http_response_code(401);echo '{"error":"login_required"}';exit;}
echo json_encode(['count'=>unread_count($u['id'])]);
