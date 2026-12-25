<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
try {
 $c=require __DIR__.'/config.php';
 $pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$c['db_host'],$c['db_port'],$c['db_name']),$c['db_user'],$c['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 foreach(explode(';',file_get_contents(__DIR__.'/email_schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
 echo "CAP NHAT EMAIL THANH CONG. Khong nap lai du lieu khoa hoc.\n";
} catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
