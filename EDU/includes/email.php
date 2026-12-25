<?php
declare(strict_types=1);
require_once __DIR__.'/smtp.php';
function email_config(): array {
 $defaults=['enabled'=>false,'email'=>'','password'=>'','port'=>465,'verify'=>false];
 $path=__DIR__.'/../storage/email_config.php';
 return is_file($path)?array_replace($defaults,(array)require $path):$defaults;
}
function email_ready(): bool { $c=email_config();return !empty($c['enabled'])&&smtp_address($c['email'])&&$c['password']!==''; }
function email_save_config(array $c): void {
 $dir=__DIR__.'/../storage';$tmp=tempnam($dir,'mailcfg');if($tmp===false)throw new RuntimeException('Không tạo được cấu hình email.');
 try{chmod($tmp,0600);if(file_put_contents($tmp,"<?php\nreturn ".var_export($c,true).";\n",LOCK_EX)===false||!rename($tmp,$dir.'/email_config.php'))throw new RuntimeException('Không lưu được cấu hình SMTP.');}finally{if(is_file($tmp))unlink($tmp);}
}
function email_queue(string $userId,string $title,string $body,string $kind='notice'): void {
 if(!email_ready())return;
 $u=one('SELECT email,notify_email,notify_courses,status FROM users WHERE id=?',[$userId]);
 if(!$u||!in_array($u['status'],['active','pending'],true)||!$u['notify_email']||($kind==='course'&&!$u['notify_courses'])||!smtp_address($u['email']))return;
 q('INSERT INTO email_outbox (user_id,recipient,subject,body,kind,created_at,updated_at) VALUES (?,?,?,?,?,?,?)',[$userId,$u['email'],$title,$body."\n\n— EduFlow",$kind,now_sql(),now_sql()]);
 $GLOBALS['email_new_ids'][]=(int)db()->lastInsertId();
}
function email_process(int $id): string {
 if(!email_ready())return 'disabled';
 if(!q("UPDATE email_outbox SET status='sending',attempts=attempts+1,updated_at=? WHERE id=? AND status='pending'",[now_sql(),$id])->rowCount())return 'skipped';
 $m=one('SELECT * FROM email_outbox WHERE id=?',[$id]);if(!$m)return 'skipped';
 try {
  $u=one('SELECT email,notify_email,notify_courses,status FROM users WHERE id=?',[$m['user_id']]);
  if(!$u||$u['email']!==$m['recipient']||!in_array($u['status'],['active','pending'],true)||!$u['notify_email']||($m['kind']==='course'&&!$u['notify_courses'])){$status='cancelled';$error='Người dùng đã đổi tùy chọn hoặc tài khoản.';}
  else{smtp_send(email_config(),$m['recipient'],$m['subject'],$m['body']);$status='sent';$error='';}
 }catch(Throwable $e){$status='failed';$error=$e instanceof RuntimeException?$e->getMessage():'Lỗi gửi email.';}
 q('UPDATE email_outbox SET status=?,error=?,updated_at=? WHERE id=?',[$status,$error,now_sql(),$id]);return $status;
}
function email_course_update(array $course,string $title,string $body): void {
 if($course['status']!=='approved')return;
 foreach(all("SELECT u.id FROM enrollments e JOIN users u ON u.id=e.user_id WHERE e.course_id=? AND u.status='active' AND u.notify_courses=1",[$course['id']]) as $u)notice($u['id'],$title,$course['title'].': '.$body,'course');
}
function email_rate(string $action,string $key,int $limit): bool {
 $key=substr(hash('sha256',$key),0,45);$cut=time()-600;
 q('DELETE FROM login_attempts WHERE attempted_at<?',[$cut]);
 if((int)scalar('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND action=? AND attempted_at>=?',[$key,$action,$cut]) >= $limit)return false;
 q('INSERT INTO login_attempts (ip,action,attempted_at) VALUES (?,?,?)',[$key,$action,time()]);return true;
}
function email_code_issue(array $u,string $purpose): bool {
 if(!email_ready()||!smtp_address($u['email']))return false;
 if(!email_rate('email_send',$u['id'].':'.$purpose,3))return false;
 $code=(string)random_int(10000000,99999999);$now=time();$hash=password_hash($code,PASSWORD_DEFAULT);
 q('INSERT INTO email_codes (user_id,purpose,code_hash,expires_at,sent_at,failures) VALUES (?,?,?,?,?,0) ON DUPLICATE KEY UPDATE code_hash=VALUES(code_hash),expires_at=VALUES(expires_at),sent_at=VALUES(sent_at),failures=0',[$u['id'],$purpose,$hash,$now+600,$now]);
 $title=$purpose==='reset'?'Mã đặt lại mật khẩu EduFlow':'Mã xác minh email EduFlow';
 try{smtp_send(email_config(),$u['email'],$title,"Mã xác thực của bạn: {$code}\nMã có hiệu lực 10 phút, chỉ dùng một lần. Không chia sẻ mã này.\nNếu bạn không yêu cầu, hãy bỏ qua email.\n— EduFlow");$status='sent';$error='';}catch(Throwable $e){$status='failed';$error=$e instanceof RuntimeException?$e->getMessage():'Lỗi gửi mã.';}
 if($status==='failed')q('DELETE FROM email_codes WHERE user_id=? AND purpose=? AND code_hash=?',[$u['id'],$purpose,$hash]);
 // Do not store OTP content in logs or backups.
 q('INSERT INTO email_outbox (user_id,recipient,subject,body,kind,status,attempts,error,created_at,updated_at) VALUES (?,?,?,?,?,?,1,?,?,?)',[$u['id'],$u['email'],$title,'','security',$status,$error,now_sql(),now_sql()]);return $status==='sent';
}
function email_code_consume(string $uid,string $purpose,string $code,callable $apply): bool {
 if(!preg_match('/^\d{8}$/D',$code))return false;
 db()->beginTransaction();try{
 $r=one('SELECT * FROM email_codes WHERE user_id=? AND purpose=? FOR UPDATE',[$uid,$purpose]);
 if(!$r||$r['expires_at']<time()||$r['failures']>=5){db()->commit();return false;}
 if(!password_verify($code,$r['code_hash'])){q('UPDATE email_codes SET failures=failures+1 WHERE user_id=? AND purpose=?',[$uid,$purpose]);db()->commit();return false;}
 $apply();q('DELETE FROM email_codes WHERE user_id=? AND purpose=?',[$uid,$purpose]);db()->commit();return true;
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
function email_needs_verification(string $uid): bool {return (bool)scalar('SELECT 1 FROM email_verifications WHERE user_id=? AND verified_at IS NULL',[$uid]);}
