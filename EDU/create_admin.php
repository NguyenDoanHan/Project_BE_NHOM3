<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Chỉ chạy lệnh này trong Terminal.\n");}
date_default_timezone_set('Asia/Ho_Chi_Minh');
$config=require __DIR__.'/config.php';
try{
 if(!extension_loaded('pdo_mysql'))throw new RuntimeException('Thiếu PDO MySQL.');
 $pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$config['db_host'],$config['db_port'],$config['db_name']),$config['db_user'],$config['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $name=trim((string)readline('Tên Admin: '));$email=strtolower(trim((string)readline('Email Admin: ')));$password=(string)readline('Mật khẩu (ít nhất 10 ký tự): ');
 if((function_exists('mb_strlen') ? mb_strlen($name,'UTF-8') : strlen($name))<2||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10)throw new RuntimeException('Thông tin không hợp lệ.');
 $id='u'.bin2hex(random_bytes(10));$st=$pdo->prepare('INSERT INTO users (id,name,email,password_hash,salt,role,status,created_at) VALUES (?,?,?,?,?,?,?,?)');$st->execute([$id,$name,$email,password_hash($password,PASSWORD_DEFAULT),bin2hex(random_bytes(16)),'admin','active',date('Y-m-d H:i:s')]);echo "Đã tạo Admin: {$email}\n";
}catch(Throwable $e){fwrite(STDERR,'Không tạo được Admin: '.$e->getMessage()."\n");exit(1);}
