<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/includes/bootstrap.php';
if(!email_ready()){echo "SMTP chua bat.\n";exit(1);}
$limit=max(1,min(50,(int)($argv[1]??20)));$rows=all("SELECT id FROM email_outbox WHERE status='pending' ORDER BY id LIMIT ".$limit);
foreach($rows as $r){echo $r['id'].' '.email_process((int)$r['id']).PHP_EOL;}
echo 'Da xu ly '.count($rows)." thu trong hang doi.\n";
