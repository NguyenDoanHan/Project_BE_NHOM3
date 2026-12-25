<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$config=require __DIR__.'/config.php';
try {
 $pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$config['db_host'],$config['db_port'],$config['db_name']),$config['db_user'],$config['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 require __DIR__.'/includes/engagement_schema.php';upgrade_engagement_schema($pdo);echo "CAP NHAT THANH CONG.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
