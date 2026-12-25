<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_role(['admin']);
$tables = ['users','community_topics','community_replies','community_reports','sessions','courses','chapters','lessons','enrollments','orders','progress','lesson_notes','lesson_bookmarks','questions','attempts','certificates','reviews','tickets','notices','favorites','settings','audit_logs','login_attempts','email_verifications'];
$payload = ['format'=>'EduFlowLMS-Backup','version'=>1,'created_at'=>date(DATE_ATOM),'tables'=>[]];
foreach ($tables as $table) $payload['tables'][$table] = all('SELECT * FROM `'.$table.'`');
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="eduflow-backup-'.date('Ymd-His').'.json"');
header('Cache-Control: no-store, private');
echo json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);
