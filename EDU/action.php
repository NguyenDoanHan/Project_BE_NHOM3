<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Phương thức không được hỗ trợ.'); }
verify_csrf();
$action = (string)($_POST['action'] ?? '');
$u = current_user();
$referer = (string)($_SERVER['HTTP_REFERER'] ?? '/index.php'); $refParts = parse_url($referer); $refPath = ($refParts['path'] ?? '/index.php') . (isset($refParts['query']) ? '?' . $refParts['query'] : '');
$return = safe_return_url($_POST['return'] ?? $refPath);
$val = static fn(string $key, int $max=5000): string => function_exists('mb_substr') ? trim(mb_substr((string)($_POST[$key] ?? ''),0,$max,'UTF-8')) : trim(substr((string)($_POST[$key] ?? ''),0,$max));
$len = static fn(string $s): int => function_exists('mb_strlen') ? mb_strlen($s,'UTF-8') : strlen($s);
$must = static function(bool $ok,string $message): void { if(!$ok) throw new RuntimeException($message); };
$go = static function(string $url): never { redirect($url); };
try {
    switch ($action) {
        case 'register': {
            $name=$val('name',80); $email=strtolower($val('email',200)); $password=(string)($_POST['password']??''); $role=$val('role',20);
            $must($len($name)>=2,'Họ tên phải có ít nhất 2 ký tự.'); $must((bool)filter_var($email,FILTER_VALIDATE_EMAIL),'Email không hợp lệ.');
            $must(strlen($password)>=10 && strlen($password)<=200,'Mật khẩu cần từ 10 đến 200 ký tự.'); $must(in_array($role,['student','instructor'],true),'Vai trò đăng ký không hợp lệ.');
            $must(!scalar('SELECT 1 FROM users WHERE email=?',[$email]),'Email đã được đăng ký.');
            if(email_ready())$must(email_rate('register_ip',$_SERVER['REMOTE_ADDR']??'unknown',5),'Vui lòng thử đăng ký lại sau 10 phút.');
            if(email_ready()&&!empty(email_config()['verify']))$must(smtp_address($email),'Cần địa chỉ email có thể nhận thư.');
            $id=id_new('u'); $status=$role==='instructor'?'pending':'active';
            q('INSERT INTO users (id,name,email,password_hash,salt,role,status,created_at) VALUES (?,?,?,?,?,?,?,?)',[$id,$name,$email,password_hash($password,PASSWORD_DEFAULT),bin2hex(random_bytes(16)),$role,$status,now_sql()]);
            audit(null,'register',$id);
            $mail=email_config();
            if(email_ready()&&!empty($mail['verify'])){
                $must(smtp_address($email),'Cần địa chỉ email có thể nhận thư.');
                q('INSERT INTO email_verifications (user_id) VALUES (?)',[$id]);
                session_regenerate_id(true);$_SESSION['verify_uid']=$id;unset($_SESSION['user_id']);
                $sent=email_code_issue(['id'=>$id,'email'=>$email],'verify');
                flash($sent?'success':'error',$sent?'Đã gửi mã xác minh email.':'Chưa gửi được mã. Hãy thử gửi lại.');$go('/auth.php?mode=verify');
            }
            notice($id,'Chào mừng đến với EduFlow','Tài khoản của bạn đã được tạo thành công.'); if($role==='student')issue_student_coupon($id,'welcome');
            if($role==='instructor'){flash('success','Đã gửi yêu cầu đăng ký giảng viên. Vui lòng chờ Admin duyệt.');$go('/auth.php');}
            session_regenerate_id(true); $_SESSION['user_id']=$id; $_SESSION['password_stamp']=hash('sha256',(string)scalar('SELECT password_hash FROM users WHERE id=?',[$id])); flash('success','Tạo tài khoản thành công. Chào mừng bạn đến với EduFlow!'); $go(safe_return_url($_POST['next']??'/index.php'));
        }
        case 'login': {
            $email=strtolower($val('email',200)); $password=(string)($_POST['password']??'');
            $ip=substr((string)($_SERVER['REMOTE_ADDR']??'unknown'),0,45); $cut=time()-600;
            q('DELETE FROM login_attempts WHERE attempted_at<?',[$cut]); $attempts=(int)scalar("SELECT COUNT(*) FROM login_attempts WHERE ip=? AND action='login' AND attempted_at>=?",[$ip,$cut]);
            if($attempts>=15) throw new RuntimeException('Bạn đã thử đăng nhập quá nhiều lần. Hãy thử lại sau 10 phút.');
            q('INSERT INTO login_attempts (ip,action,attempted_at) VALUES (?,?,?)',[$ip,'login',time()]);
            $row=one('SELECT * FROM users WHERE email=?',[$email]);
            if(!$row || !password_verify($password,$row['password_hash'])) throw new RuntimeException('Email hoặc mật khẩu không chính xác.');
            if($row['status']!=='locked'&&email_needs_verification($row['id'])){session_regenerate_id(true);$_SESSION['verify_uid']=$row['id'];unset($_SESSION['user_id']);$go('/auth.php?mode=verify');}
            if($row['status']!=='active') throw new RuntimeException($row['status']==='pending'?'Tài khoản đang chờ Admin duyệt.':'Tài khoản đã bị khóa.');
            q("DELETE FROM login_attempts WHERE ip=? AND action='login'",[$ip]); session_regenerate_id(true); $_SESSION['user_id']=$row['id']; $_SESSION['password_stamp']=hash('sha256',$row['password_hash']); audit($row,'login',$email); flash('success','Đăng nhập thành công.');
            $fallback=$row['role']==='admin'?'/admin/admin_dashboard.php':($row['role']==='instructor'?'/instructor/instructor_dashboard.php':'/index.php');
            $go(safe_return_url($_POST['next']??$fallback,$fallback));
        }
        case 'email_settings': {
            $u=require_role(['admin']);$must(password_verify((string)($_POST['admin_password']??''),(string)scalar('SELECT password_hash FROM users WHERE id=?',[$u['id']])),'Mật khẩu Admin không đúng.');
            $old=email_config();$email=strtolower($val('smtp_email',200));$port=(int)($_POST['smtp_port']??465);$enabled=isset($_POST['smtp_enabled']);$verify=isset($_POST['smtp_verify']);
            $password=preg_replace('/\s+/','',(string)($_POST['smtp_password']??''));if($password===''&&$email===$old['email'])$password=$old['password'];
            $must(in_array($port,[465,587],true),'Cổng SMTP không hợp lệ.');
            if($enabled||$email!=='')$must(smtp_address($email),'Email gửi không hợp lệ.');
            if($enabled||$password!=='')$must((bool)preg_match('/^[a-zA-Z0-9]{16}$/D',$password),'Cần mật khẩu ứng dụng Google gồm 16 ký tự.');
            $must(!$verify||$enabled,'Bật SMTP trước khi yêu cầu xác minh email.');
            if(!$enabled&&scalar('SELECT 1 FROM email_verifications WHERE verified_at IS NULL LIMIT 1'))throw new RuntimeException('Còn tài khoản đang chờ xác minh. Hãy hoàn tất xác minh trước khi tắt SMTP.');
            email_save_config(['enabled'=>$enabled,'email'=>$email,'password'=>$password,'port'=>$port,'verify'=>$verify]);audit($u,'email.settings');flash('success','Đã lưu cấu hình Gmail SMTP.');$go('/admin/admin_settings.php#email');
        }
        case 'email_test': {
            $u=require_role(['admin']);$must(email_ready(),'Hãy bật và lưu SMTP trước.');$must(email_rate('email_test',$u['id'],5),'Quá nhiều lần gửi thử.');$cfg=email_config();$to=$cfg['email'];$status='sent';$error='';
            try{smtp_send($cfg,$to,'Kiểm tra kết nối EduFlow','Kết nối Gmail SMTP của EduFlow đã hoạt động.');}catch(Throwable $ex){$status='failed';$error=$ex instanceof RuntimeException?$ex->getMessage():'Lỗi gửi thử.';}
            q('INSERT INTO email_outbox (user_id,recipient,subject,body,kind,status,attempts,error,created_at,updated_at) VALUES (?,?,?,?,?,?,1,?,?,?)',[$u['id'],$to,'Kiểm tra kết nối EduFlow','','test',$status,$error,now_sql(),now_sql()]);flash($status==='sent'?'success':'error',$status==='sent'?'Gmail SMTP đã chấp nhận thư kiểm tra.':$error);$go('/admin/admin_settings.php#email');
        }
        case 'email_run_queue': {
            $u=require_role(['admin']);$must(email_ready(),'SMTP chưa bật.');$id=(int)($_POST['email_id']??0);$r=email_process($id);flash($r==='sent'?'success':'error',$r==='sent'?'Máy chủ đã chấp nhận email.':'Kết quả: '.$r);$go('/admin/admin_settings.php#email');
        }
        case 'email_retry': {
            $u=require_role(['admin']);$id=(int)($_POST['email_id']??0);$must(email_ready(),'SMTP chưa bật.');q("UPDATE email_outbox SET status='pending',updated_at=? WHERE id=? AND status='failed' AND kind IN ('notice','course')",[now_sql(),$id]);$r=email_process($id);flash($r==='sent'?'success':'error',$r==='sent'?'Đã gửi lại email.':'Kết quả: '.$r);$go('/admin/admin_settings.php#email');
        }
        case 'verify_resend': {
            $uid=(string)($_SESSION['verify_uid']??'');$row=one("SELECT id,email FROM users WHERE id=? AND status IN ('active','pending')",[$uid]);$must($row&&email_needs_verification($uid),'Hãy đăng nhập lại.');$must(email_rate('verify_ip',$_SERVER['REMOTE_ADDR']??'unknown',10),'Vui lòng thử lại sau 10 phút.');$sent=email_code_issue($row,'verify');flash($sent?'success':'error',$sent?'Đã gửi mã mới.':'Không gửi được mã hoặc đã vượt giới hạn.');$go('/auth.php?mode=verify');
        }
        case 'verify_email': {
            $uid=(string)($_SESSION['verify_uid']??'');$row=one("SELECT id,status FROM users WHERE id=? AND status IN ('active','pending')",[$uid]);$must($row&&email_needs_verification($uid),'Hãy đăng nhập lại.');
            $must(email_code_consume($uid,'verify',trim((string)($_POST['code']??'')),static function()use($uid){q('UPDATE email_verifications SET verified_at=? WHERE user_id=?',[now_sql(),$uid]);}),'Mã sai, hết hạn hoặc đã vượt số lần thử.');unset($_SESSION['verify_uid']);notice($uid,'Chào mừng đến với EduFlow','Email của bạn đã được xác minh thành công.');issue_student_coupon($uid,'welcome');flash('success',$row['status']==='pending'?'Đã xác minh email. Vui lòng chờ Admin duyệt.':'Đã xác minh email. Hãy đăng nhập.');$go('/auth.php');
        }
        case 'forgot_password': {
            $must(email_ready(),'Khôi phục qua email chưa được bật.');$email=strtolower($val('email',200));
            if(email_rate('reset_ip',$_SERVER['REMOTE_ADDR']??'unknown',10)&&email_rate('reset_address',$email,3)){
                $row=one("SELECT id,email FROM users WHERE email=? AND status='active'",[$email]);if($row)email_code_issue($row,'reset');
            }
            flash('success','Nếu địa chỉ hợp lệ và tài khoản đang hoạt động, bạn sẽ nhận được mã đặt lại mật khẩu.');$go('/auth.php?mode=reset');
        }
        case 'reset_password': {
            $must(email_ready(),'Khôi phục qua email chưa được bật.');$must(email_rate('reset_attempt',$_SERVER['REMOTE_ADDR']??'unknown',20),'Vui lòng thử lại sau 10 phút.');$email=strtolower($val('email',200));$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');$must(strlen($new)>=10&&strlen($new)<=72&&hash_equals($new,$confirm),'Mật khẩu từ 10 đến 72 byte và xác nhận phải khớp.');
            $row=one("SELECT id FROM users WHERE email=? AND status='active'",[$email]);$must($row&&email_code_consume($row['id'],'reset',trim((string)($_POST['code']??'')),static function()use($row,$new){q("UPDATE users SET password_hash=? WHERE id=? AND status='active'",[password_hash($new,PASSWORD_DEFAULT),$row['id']]);}),'Mã sai, hết hạn hoặc đã vượt số lần thử.');
            notice($row['id'],'Mật khẩu đã thay đổi','Mật khẩu EduFlow của bạn vừa được đặt lại. Nếu không phải bạn, hãy liên hệ quản trị viên.');unset($_SESSION['user_id'],$_SESSION['password_stamp']);session_regenerate_id(true);flash('success','Đã đặt lại mật khẩu. Vui lòng đăng nhập.');$go('/auth.php');
        }
        case 'logout': {
            if($u) audit($u,'logout',$u['email']); $_SESSION=[]; if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',(time()-42000),$p['path'],$p['domain'],$p['secure'],$p['httponly']);} session_destroy(); $go('/portal.php');
        }
        case 'enroll':
        case 'create_order': {
            $u=require_login(); $courseId=$val('course_id',40); $course=course_row($courseId,true); $must((bool)$course,'Khóa học không tồn tại hoặc chưa được công khai.');
            if(is_enrolled($u['id'],$courseId)) { flash('success','Bạn đã đăng ký khóa học này.'); $go('/my_courses.php'); }
            if((int)$course['price']===0){if(q('INSERT IGNORE INTO enrollments (user_id,course_id,joined_at) VALUES (?,?,?)',[$u['id'],$courseId,now_sql()])->rowCount())notice($u['id'],'Đăng ký thành công','Bạn có thể bắt đầu học '.$course['title']);flash('success','Đăng ký khóa học thành công.');$go('/my_courses.php');}
            db()->beginTransaction();
            try {
                // Lock the student's row to serialize order creation and coupon reservations.
                one('SELECT id FROM users WHERE id=? FOR UPDATE',[$u['id']]);
                $existing=one("SELECT id,transfer_code FROM orders WHERE user_id=? AND course_id=? AND status='pending' ORDER BY created_at DESC LIMIT 1",[$u['id'],$courseId]);
                if($existing){$orderId=$existing['id'];if(empty($existing['transfer_code']))q('UPDATE orders SET transfer_code=? WHERE id=?',[new_transfer_code(),$orderId]);}
                else {
                    $orderId=id_new('o');$code=new_transfer_code();$price=(int)$course['price'];$discount=0;$couponCode=strtoupper($val('coupon_code',32));
                    if($couponCode!==''){
                        $coupon=one('SELECT * FROM student_coupons WHERE code=? AND user_id=? AND order_id IS NULL AND expires_at>? FOR UPDATE',[$couponCode,$u['id'],now_sql()]);
                        $must((bool)$coupon,'Mã ưu đãi không hợp lệ, đã dùng hoặc hết hạn.');
                        $discount=min($price-1,intdiv($price*(int)$coupon['percent_off'],100));
                        $must($discount>0,'Học phí quá thấp để áp dụng mã này.');
                        q('UPDATE student_coupons SET order_id=? WHERE id=?',[$orderId,$coupon['id']]);
                    }
                    q('INSERT INTO orders (id,user_id,course_id,amount,status,note,admin_note,created_at,transfer_code,coupon_code,discount_amount) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$orderId,$u['id'],$courseId,$price-$discount,'pending',$val('note',200),'',now_sql(),$code,$couponCode?:null,$discount]);
                }
                db()->commit();
            }catch(Throwable $ex){db()->rollBack();throw $ex;}
            flash('success','Đã tạo đơn hàng. Hãy chuyển khoản đúng mã đơn và gửi biên lai để Admin đối soát.'); $go('/checkout.php?order='.rawurlencode($orderId));
        }
        case 'complete_lesson': {
            $u=require_login(); $courseId=$val('course_id',40); $lessonId=$val('lesson_id',40); $lesson=one('SELECT l.id,ch.course_id FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE l.id=? AND ch.course_id=?',[$lessonId,$courseId]);
            $must((bool)$lesson,'Bài học không tồn tại.'); $must(is_enrolled($u['id'],$courseId),'Bạn chưa đăng ký khóa học.');
            q('INSERT IGNORE INTO progress (user_id,lesson_id,finished_at) VALUES (?,?,?)',[$u['id'],$lessonId,now_sql()]); issue_certificate($u['id'],$courseId); flash('success','Đã lưu tiến độ học tập.'); $go('/lecture.php?course='.rawurlencode($courseId).'&lesson='.rawurlencode($lessonId));
        }
        case 'submit_quiz': {
            $u=require_login(); $courseId=$val('course_id',40); $must(is_enrolled($u['id'],$courseId),'Bạn chưa đăng ký khóa học.');
            $chapterId=$val('chapter_id',40); $must($chapterId==='' || (bool)scalar('SELECT 1 FROM chapters WHERE id=? AND course_id=?',[$chapterId,$courseId]),'Chương không hợp lệ.'); $questions=all('SELECT id,correct_idx FROM questions WHERE course_id=? AND '.($chapterId!==''?'chapter_id=?':'chapter_id IS NULL').' ORDER BY position,id',$chapterId!==''?[$courseId,$chapterId]:[$courseId]); $must(count($questions)>0,'Khóa học chưa có câu hỏi kiểm tra.'); $answers=$_POST['answers']??[]; $correct=0;
            foreach($questions as $question){$answer=(string)($answers[$question['id']]??'');$must($answer!=='' && ctype_digit($answer),'Vui lòng trả lời tất cả câu hỏi.');if((int)$answer===(int)$question['correct_idx'])$correct++;}
            $score=(int)round($correct/count($questions)*100);$passed=$score>=60;
            q('INSERT INTO attempts (id,user_id,course_id,chapter_id,score,passed,created_at) VALUES (?,?,?,?,?,?,?)',[id_new('a'),$u['id'],$courseId,$chapterId?:null,$score,$passed?1:0,now_sql()]); if($passed)issue_certificate($u['id'],$courseId);
            flash($passed?'success':'error',"Kết quả: {$score}% ({$correct}/".count($questions)." câu). ".($passed?'Bạn đã đạt yêu cầu.':'Bạn cần đạt tối thiểu 60%. Hãy ôn tập và thử lại.'));
            $go('/quiz.php?course='.rawurlencode($courseId).'&chapter='.rawurlencode($chapterId));
        }
        case 'create_review': {
            $u=require_login(); $courseId=$val('course_id',40); $rating=(int)($_POST['rating']??0); $body=$val('body',2000);
            $must(is_enrolled($u['id'],$courseId),'Chỉ học viên đã đăng ký mới được đánh giá.'); $must($rating>=1&&$rating<=5,'Điểm đánh giá không hợp lệ.'); $must($len($body)>=10,'Đánh giá cần ít nhất 10 ký tự.');
            $must(!scalar('SELECT 1 FROM reviews WHERE user_id=? AND course_id=?',[$u['id'],$courseId]),'Bạn đã đánh giá khóa học này.');
            q('INSERT INTO reviews (id,user_id,course_id,rating,body,hidden,created_at) VALUES (?,?,?,?,?,0,?)',[id_new('r'),$u['id'],$courseId,$rating,$body,now_sql()]); flash('success','Đã gửi đánh giá.'); $go('/review.php');
        }
        case 'delete_review': {
            $u=require_login(); $reviewId=$val('review_id',40); q('DELETE FROM reviews WHERE id=? AND user_id=?',[$reviewId,$u['id']]); flash('success','Đã xóa đánh giá của bạn.'); $go('/review.php');
        }
        case 'update_profile': {
            $u=require_login(); $name=$val('name',80); $phone=$val('phone',30); $bio=$val('bio',2000); $birth=$val('birth_date',10); $gender=$val('gender',20); $address=$val('address',255); $notifyEmail=isset($_POST['notify_email'])?1:0; $notifyCourses=isset($_POST['notify_courses'])?1:0; $must($len($name)>=2,'Họ tên quá ngắn.');
            $birthValue=array_key_exists('birth_date',$_POST)?($birth!==''?$birth:null):($u['birth_date']??null); if($birthValue!==null)$must((bool)preg_match('/^\d{4}-\d{2}-\d{2}$/',$birthValue),'Ngày sinh không hợp lệ.'); if(!array_key_exists('gender',$_POST))$gender=$u['gender']??''; if(!array_key_exists('address',$_POST))$address=$u['address']??''; if(!array_key_exists('notify_email',$_POST))$notifyEmail=(int)($u['notify_email']??1); else $notifyEmail=(int)$_POST['notify_email']; if(!array_key_exists('notify_courses',$_POST))$notifyCourses=(int)($u['notify_courses']??1); else $notifyCourses=(int)$_POST['notify_courses'];
            $avatar=$u['avatar']??''; if(!empty($_FILES['avatar']['name'])){$file=$_FILES['avatar'];$must($file['error']===UPLOAD_ERR_OK,'Không thể tải ảnh đại diện.');$must($file['size']<=1500000,'Ảnh đại diện tối đa 1.5 MB.');$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';$must($ext!=='','Chỉ nhận ảnh JPG, PNG hoặc WEBP.');$nameFile=bin2hex(random_bytes(16)).'.'.$ext;$must(move_uploaded_file($file['tmp_name'],__DIR__.'/uploads/'.$nameFile),'Không lưu được ảnh đại diện.');$avatar='/uploads/'.$nameFile;}
            q('UPDATE users SET name=?,phone=?,bio=?,birth_date=?,gender=?,address=?,avatar=?,notify_email=?,notify_courses=? WHERE id=?',[$name,$phone,$bio,$birthValue,$gender,$address,$avatar,$notifyEmail,$notifyCourses,$u['id']]); flash('success','Đã cập nhật hồ sơ.'); $go('/profile.php');
        }
        case 'change_password': {
            $u=require_login(); $old=(string)($_POST['old_password']??''); $new=(string)($_POST['new_password']??''); $confirm=(string)($_POST['confirm_password']??''); $row=one('SELECT password_hash FROM users WHERE id=?',[$u['id']]);
            $must($row&&password_verify($old,$row['password_hash']),'Mật khẩu hiện tại không chính xác.'); $must(strlen($new)>=10&&strlen($new)<=200,'Mật khẩu mới phải có ít nhất 10 ký tự.'); $must(hash_equals($new,$confirm),'Mật khẩu xác nhận không khớp.');
            db()->beginTransaction();try{q("DELETE FROM email_codes WHERE user_id=? AND purpose='reset'",[$u['id']]);q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$u['id']]);db()->commit();}catch(Throwable $ex){db()->rollBack();throw $ex;} session_regenerate_id(true); unset($_SESSION['user_id']); flash('success','Đổi mật khẩu thành công. Vui lòng đăng nhập lại.'); $go('/auth.php');
        }
        case 'create_ticket': {
            $u=require_login(); $subject=$val('subject',120); $message=$val('message',3000); $must($len($subject)>=5&&$len($message)>=10,'Chủ đề hoặc nội dung quá ngắn.');
            q('INSERT INTO tickets (id,user_id,subject,message,reply,status,created_at) VALUES (?,?,?,?,?,\'open\',?)',[id_new('t'),$u['id'],$subject,$message,'',now_sql()]); flash('success','Đã gửi yêu cầu hỗ trợ.'); $go('/support.php');
        }
        case 'toggle_favorite': {
            $u=require_login(); $courseId=$val('course_id',40); $must((bool)course_row($courseId,false),'Không tìm thấy khóa học.');
            if(scalar('SELECT 1 FROM favorites WHERE user_id=? AND course_id=?',[$u['id'],$courseId])) q('DELETE FROM favorites WHERE user_id=? AND course_id=?',[$u['id'],$courseId]); else q('INSERT IGNORE INTO favorites (user_id,course_id) VALUES (?,?)',[$u['id'],$courseId]);
            flash('success','Đã cập nhật danh sách yêu thích.'); $go('/favorites.php');
        }
        case 'save_lesson_note': {
            $u=require_login(); $lessonId=$val('lesson_id',40); $courseId=$val('course_id',40); $must(is_enrolled($u['id'],$courseId),'Bạn chưa đăng ký khóa học.'); $must((bool)scalar('SELECT 1 FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE l.id=? AND ch.course_id=?',[$lessonId,$courseId]),'Bài học không hợp lệ.'); $note=$val('note',5000); q('INSERT INTO lesson_notes (user_id,lesson_id,body,updated_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE body=VALUES(body),updated_at=VALUES(updated_at)',[$u['id'],$lessonId,$note,now_sql()]); flash('success','Đã lưu ghi chú cá nhân.'); $go('/lecture.php?course='.rawurlencode($courseId).'&lesson='.rawurlencode($lessonId));
        }
        case 'toggle_lesson_bookmark': {
            $u=require_login(); $lessonId=$val('lesson_id',40); $courseId=$val('course_id',40); $must(is_enrolled($u['id'],$courseId),'Bạn chưa đăng ký khóa học.'); $must((bool)scalar('SELECT 1 FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE l.id=? AND ch.course_id=?',[$lessonId,$courseId]),'Bài học không hợp lệ.'); if(scalar('SELECT 1 FROM lesson_bookmarks WHERE user_id=? AND lesson_id=?',[$u['id'],$lessonId])) q('DELETE FROM lesson_bookmarks WHERE user_id=? AND lesson_id=?',[$u['id'],$lessonId]); else q('INSERT IGNORE INTO lesson_bookmarks (user_id,lesson_id,created_at) VALUES (?,?,?)',[$u['id'],$lessonId,now_sql()]); flash('success','Đã cập nhật bài học đã lưu.'); $go('/lecture.php?course='.rawurlencode($courseId).'&lesson='.rawurlencode($lessonId));
        }
        case 'ask_instructor': {
            $u=require_login(); $courseId=$val('course_id',40); $lessonId=$val('lesson_id',40); $question=$val('question',2000); $course=course_row($courseId,false); $must($course&&is_enrolled($u['id'],$courseId),'Bạn chưa đăng ký khóa học.'); $must($len($question)>=10,'Câu hỏi cần ít nhất 10 ký tự.'); $lesson=one('SELECT title FROM lessons WHERE id=?',[$lessonId]); $must((bool)$lesson,'Bài học không hợp lệ.'); q('INSERT INTO tickets (id,user_id,subject,message,reply,status,created_at) VALUES (?,?,?,?,?,\'open\',?)',[id_new('t'),$u['id'],'Câu hỏi bài học: '.$lesson['title'],'Khóa học: '.$course['title'].'\n'.$question,'',now_sql()]); flash('success','Đã gửi câu hỏi đến khu vực hỗ trợ.'); $go('/support.php');
        }
        case 'mark_all_notifications': {
            $u=require_login(); q('UPDATE notices SET is_read=1 WHERE user_id=?',[$u['id']]); flash('success','Đã đánh dấu tất cả thông báo đã đọc.'); $go('/notifications.php');
        }
        case 'delete_notification': {
            $u=require_login(); q('DELETE FROM notices WHERE id=? AND user_id=?',[$val('notice_id',40),$u['id']]); flash('success','Đã xóa thông báo.'); $go('/notifications.php');
        }
        case 'read_notice': {
            $u=require_login(); q('UPDATE notices SET is_read=1 WHERE id=? AND user_id=?',[$val('notice_id',40),$u['id']]); flash('success','Đã đánh dấu thông báo đã đọc.'); $go('/notifications.php');
        }
        case 'save_course': {
            $u=require_role(['instructor']); $id=$val('course_id',40); $title=$val('title',150); $description=$val('description',5000); $category=$val('category',60)?:'Khác'; $level=$val('level',30)?:'Cơ bản'; $price=(int)($_POST['price']??0);
            $must($len($title)>=5,'Tên khóa học cần ít nhất 5 ký tự.'); $must($price>=0&&$price<=100000000,'Học phí không hợp lệ.'); $cover='';
            if(!empty($_FILES['cover']['name'])){$file=$_FILES['cover'];$must($file['error']===UPLOAD_ERR_OK,'Không thể tải ảnh lên.');$must($file['size']<=1500000,'Ảnh bìa tối đa 1.5 MB.');$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';$must($ext!=='','Chỉ nhận ảnh JPG, PNG hoặc WEBP.');$name=bin2hex(random_bytes(16)).'.'.$ext;$must(move_uploaded_file($file['tmp_name'],__DIR__.'/uploads/'.$name),'Không lưu được ảnh.');$cover='/uploads/'.$name;}
            db()->beginTransaction();try{
            if($id!==''){$course=course_row($id,false);$must($course&&can_manage_course($u,$course),'Bạn không có quyền sửa khóa học này.');$cover=$cover?:$course['cover'];$status=$u['role']==='admin'?'approved':'pending';q('UPDATE courses SET instructor_name=?,title=?,description=?,category=?,level=?,price=?,original_price=?,cover=?,status=?,updated_at=? WHERE id=?',[$u['name'],$title,$description,$category,$level,$price,$price,$cover,$status,now_sql(),$id]);audit($u,'course.update',$id);}else{$id=id_new('c');$status=$u['role']==='admin'?'approved':'pending';q('INSERT INTO courses (id,instructor_id,instructor_name,title,description,category,level,price,original_price,cover,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',[$id,$u['id'],$u['name'],$title,$description,$category,$level,$price,$price,$cover?:'assets/covers/ai.svg',$status,now_sql(),now_sql()]);audit($u,'course.create',$id);}
            if($status==='approved')announce_new_course($id);db()->commit();}catch(Throwable $ex){db()->rollBack();throw $ex;}
            flash('success',$status==='pending'?'Đã lưu. Khóa học đang chờ Admin duyệt.':'Đã lưu khóa học.');$go('/instructor/lecture_manage.php?course='.rawurlencode($id));
        }
        case 'add_chapter': {
            $u=require_role(['instructor']);$courseId=$val('course_id',40);$course=course_row($courseId,false);$must($course&&can_manage_course($u,$course),'Không có quyền quản lý khóa học.');$title=$val('title',150);$must($len($title)>=3,'Tên chương quá ngắn.');$pos=(int)scalar('SELECT COALESCE(MAX(position),-1)+1 FROM chapters WHERE course_id=?',[$courseId]);q('INSERT INTO chapters (id,course_id,title,position) VALUES (?,?,?,?)',[id_new('ch'),$courseId,$title,$pos]);email_course_update($course,'Chương học mới',$title);flash('success','Đã thêm chương học.');$go('/instructor/lecture_manage.php?course='.rawurlencode($courseId));
        }
        case 'add_lesson': {
            $u=require_role(['instructor']);$courseId=$val('course_id',40);$chapterId=$val('chapter_id',40);$course=course_row($courseId,false);$must($course&&can_manage_course($u,$course),'Không có quyền quản lý khóa học.');$must((bool)scalar('SELECT 1 FROM chapters WHERE id=? AND course_id=?',[$chapterId,$courseId]),'Chương không thuộc khóa học.');$title=$val('title',180);$kind=$val('kind',20);$video=$val('video_url',500);$minutes=(int)($_POST['minutes']??10);$must($len($title)>=3,'Tên bài học quá ngắn.');$must(in_array($kind,['reading','video'],true),'Loại bài học không hợp lệ.');$must($video===''||preg_match('~^https://(www\.)?(youtube\.com/watch\?v=|youtu\.be/)[a-zA-Z0-9_-]{6,}~',$video),'Video chỉ hỗ trợ link YouTube HTTPS.');$must($minutes>=1&&$minutes<=600,'Thời lượng không hợp lệ.');$pos=(int)scalar('SELECT COALESCE(MAX(position),-1)+1 FROM lessons WHERE chapter_id=?',[$chapterId]);q('INSERT INTO lessons (id,chapter_id,title,kind,body,video_url,minutes,position) VALUES (?,?,?,?,?,?,?,?)',[id_new('l'),$chapterId,$title,$kind,$val('body',12000),$video,$minutes,$pos]);email_course_update($course,'Bài giảng mới',$title);flash('success','Đã thêm bài học.');$go('/instructor/lecture_manage.php?course='.rawurlencode($courseId));
        }
        case 'add_question': {
            $u=require_role(['instructor']);$courseId=$val('course_id',40);$course=course_row($courseId,false);$must($course&&can_manage_course($u,$course),'Không có quyền quản lý khóa học.');$title=$val('title',500);$opts=$_POST['options']??[];$opts=array_map(static fn($x)=>trim((string)$x),is_array($opts)?$opts:[]);$must($len($title)>=5&&count($opts)>=2,'Cần câu hỏi và ít nhất hai đáp án.');foreach($opts as $o)$must($o!=='','Không để trống đáp án.');$correct=(int)($_POST['correct_idx']??0);$must(isset($opts[$correct]),'Đáp án đúng không hợp lệ.');$pos=(int)scalar('SELECT COALESCE(MAX(position),-1)+1 FROM questions WHERE course_id=?',[$courseId]);$chapterId=$val('chapter_id',40);$must($chapterId===''||(bool)scalar('SELECT 1 FROM chapters WHERE id=? AND course_id=?',[$chapterId,$courseId]),'Chương không hợp lệ.');q('INSERT INTO questions (id,course_id,chapter_id,title,options_json,correct_idx,position) VALUES (?,?,?,?,?,?,?)',[id_new('q'),$courseId,$chapterId?:null,$title,json_encode($opts,JSON_UNESCAPED_UNICODE),$correct,$pos]);email_course_update($course,'Câu hỏi kiểm tra mới','Giảng viên vừa bổ sung câu hỏi kiểm tra.');flash('success','Đã thêm câu hỏi kiểm tra.');$go('/instructor/lecture_manage.php?course='.rawurlencode($courseId));
        }
        case 'delete_lesson': {
            $u=require_role(['instructor']);$lessonId=$val('lesson_id',40);$row=one('SELECT l.id,ch.course_id,c.instructor_id FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id JOIN courses c ON c.id=ch.course_id WHERE l.id=?',[$lessonId]);$must($row&&($u['role']==='admin'||$row['instructor_id']===$u['id']),'Không có quyền xóa bài học.');q('DELETE FROM lessons WHERE id=?',[$lessonId]);flash('success','Đã xóa bài học.');$go('/instructor/lecture_manage.php?course='.rawurlencode($row['course_id']));
        }
        case 'course_status': {
            $u=require_role(['instructor']);$courseId=$val('course_id',40);$course=course_row($courseId,false);$must($course&&can_manage_course($u,$course),'Không có quyền cập nhật khóa học.');$status=$val('status',20);$must(in_array($status,['pending','hidden'],true),'Trạng thái không hợp lệ.');q('UPDATE courses SET status=?,updated_at=? WHERE id=?',[$status,now_sql(),$courseId]);flash('success','Đã cập nhật trạng thái khóa học.');$go('/instructor/course_manage.php');
        }
        case 'admin_course_status': {
            $u=require_role(['admin']);$courseId=$val('course_id',40);$status=$val('status',20);$must(in_array($status,['pending','approved','hidden','rejected'],true),'Trạng thái không hợp lệ.');$course=course_row($courseId,false);$must((bool)$course,'Không tìm thấy khóa học.');db()->beginTransaction();try{q('UPDATE courses SET status=?,updated_at=? WHERE id=?',[$status,now_sql(),$courseId]);if($status==='approved'){announce_new_course($courseId);if($course['status']!=='approved'&&$course['instructor_id'])notice($course['instructor_id'],'Khóa học đã được duyệt',$course['title']);}audit($u,'course.status.'.$status,$courseId);db()->commit();}catch(Throwable $ex){db()->rollBack();throw $ex;}flash('success','Đã cập nhật trạng thái khóa học.');$go('/admin/admin_courses.php');
        }
        case 'upload_payment_proof': {
            $u=require_role(['student']); $orderId=$val('order_id',40); $order=one("SELECT * FROM orders WHERE id=? AND user_id=? AND status='pending'",[$orderId,$u['id']]);
            $must((bool)$order,'Đơn thanh toán không tồn tại hoặc đã được xử lý.');
            $payer=$val('payer_name',120); $bankRef=$val('bank_transaction_id',120); $paidAtRaw=$val('paid_at',30);
            $must($len($payer)>=2,'Vui lòng nhập tên người chuyển khoản.'); $must($bankRef!=='','Vui lòng nhập mã giao dịch trên biên lai.');
            $file=$_FILES['payment_proof']??null; $must($file && $file['error']===UPLOAD_ERR_OK,'Vui lòng tải biên lai chuyển khoản.'); $must((int)$file['size']<=5000000,'Biên lai tối đa 5 MB.');
            $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'][$mime]??''; $must($ext!=='','Biên lai chỉ nhận JPG, PNG, WEBP hoặc PDF.');
            $paidAt=null; if($paidAtRaw!==''){$ts=strtotime($paidAtRaw);$must($ts!==false,'Thời gian chuyển khoản không hợp lệ.');$paidAt=date('Y-m-d H:i:s',$ts);}
            $dir=__DIR__.'/storage/payment_proofs'; if(!is_dir($dir))$must(mkdir($dir,0750,true),'Không tạo được thư mục lưu biên lai.');
            $filename=bin2hex(random_bytes(20)).'.'.$ext; $must(move_uploaded_file($file['tmp_name'],$dir.'/'.$filename),'Không lưu được biên lai.');
            q('UPDATE orders SET payer_name=?,bank_transaction_id=?,paid_at=?,payment_proof_path=?,proof_uploaded_at=? WHERE id=? AND user_id=?',[$payer,$bankRef,$paidAt,$filename,now_sql(),$orderId,$u['id']]);
            foreach(all("SELECT id FROM users WHERE role='admin' AND status='active'") as $admin) notice($admin['id'],'Có minh chứng thanh toán mới','Đơn '.$order['transfer_code'].' vừa được học viên gửi biên lai. Vui lòng đối chiếu sao kê.');
            audit($u,'payment.proof.upload',$orderId); flash('success','Đã gửi biên lai. Đơn đang chờ Admin đối chiếu với tài khoản ngân hàng.'); $go('/checkout.php?order='.rawurlencode($orderId));
        }
        case 'admin_order_decision': {
            $u=require_role(['admin']);$orderId=$val('order_id',40);$status=$val('status',20);$note=$val('admin_note',500);$verifiedRef=$val('verified_transaction_id',120);$must(in_array($status,['approved','rejected'],true),'Trạng thái không hợp lệ.');$order=one('SELECT * FROM orders WHERE id=?',[$orderId]);$must($order&&$order['status']==='pending','Đơn không tồn tại hoặc đã được xử lý.');
            if($status==='approved'){$must(!empty($order['payment_proof_path'])&&!empty($order['bank_transaction_id']),'Chưa có biên lai và mã giao dịch do học viên cung cấp. Không thể xác nhận.');$must($verifiedRef!=='','Bạn phải nhập mã giao dịch thực tế đã kiểm tra trên sao kê ngân hàng.');$duplicate=scalar("SELECT 1 FROM orders WHERE verified_transaction_id=? AND id<>? AND status='approved' LIMIT 1",[$verifiedRef,$orderId]);$must(!$duplicate,'Mã giao dịch này đã được dùng để xác nhận một đơn hàng khác.');}
            else {$must($note!=='' ,'Vui lòng ghi rõ lý do từ chối để học viên biết cách xử lý.');}
            db()->beginTransaction();try{$locked=one('SELECT status FROM orders WHERE id=? FOR UPDATE',[$orderId]);$must($locked&&$locked['status']==='pending','Đơn đã được xử lý.');q('UPDATE orders SET status=?,admin_note=?,verified_transaction_id=?,verified_by=?,verified_at=?,decided_at=? WHERE id=?',[$status,$note,$status==='approved'?$verifiedRef:null,$status==='approved'?$u['id']:null,$status==='approved'?now_sql():null,now_sql(),$orderId]);if($status==='approved'){q('INSERT IGNORE INTO enrollments (user_id,course_id,joined_at) VALUES (?,?,?)',[$order['user_id'],$order['course_id'],now_sql()]);notice($order['user_id'],'Thanh toán đã xác nhận','EduFlow đã đối chiếu tiền thực nhận. Khóa học đã được mở, chúc bạn học tốt!');}else{q('UPDATE student_coupons SET order_id=NULL WHERE order_id=?',[$orderId]);notice($order['user_id'],'Đơn đăng ký bị từ chối',$note);}audit($u,'order.'.$status,$orderId);db()->commit();}catch(Throwable $ex){db()->rollBack();throw $ex;}flash('success',$status==='approved'?'Đã xác nhận tiền thực nhận và mở khóa học.':'Đã từ chối đơn thanh toán.');$go('/admin/admin_orders.php');
        }
        case 'admin_user_create': {
            $u=require_role(['admin']); $name=$val('name',80); $email=strtolower($val('email',200)); $password=(string)($_POST['password']??''); $role=$val('role',20); $status=$val('status',20)?:'active'; $must($len($name)>=2&&filter_var($email,FILTER_VALIDATE_EMAIL),'Tên hoặc email không hợp lệ.'); $must(strlen($password)>=10&&strlen($password)<=200,'Mật khẩu cần ít nhất 10 ký tự.'); $must(in_array($role,['student','instructor','admin'],true)&&in_array($status,['pending','active','locked'],true),'Vai trò hoặc trạng thái không hợp lệ.'); $must(!scalar('SELECT 1 FROM users WHERE email=?',[$email]),'Email đã tồn tại.'); $id=id_new('u'); q('INSERT INTO users (id,name,email,password_hash,salt,role,status,created_at) VALUES (?,?,?,?,?,?,?,?)',[$id,$name,$email,password_hash($password,PASSWORD_DEFAULT),bin2hex(random_bytes(16)),$role,$status,now_sql()]); if($role==='student'&&$status==='active')issue_student_coupon($id,'welcome');audit($u,'user.create',$email); flash('success','Đã tạo tài khoản mới.'); $go('/admin/admin_users.php');
        }
        case 'admin_user_delete': {
            $u=require_role(['admin']); $id=$val('user_id',40); $target=one('SELECT * FROM users WHERE id=?',[$id]); $must($target&&$target['role']!=='admin'&&$id!==$u['id'],'Không thể xóa tài khoản Admin hoặc tài khoản hiện tại.'); q('DELETE FROM users WHERE id=?',[$id]); audit($u,'user.delete',$target['email']); flash('success','Đã xóa tài khoản.'); $go('/admin/admin_users.php');
        }
        case 'admin_user_update': {
            $u=require_role(['admin']);$id=$val('user_id',40);$target=one('SELECT * FROM users WHERE id=?',[$id]);$must((bool)$target,'Không tìm thấy tài khoản.');$role=$val('role',20)?:$target['role'];$status=$val('status',20)?:$target['status'];$must(in_array($role,['student','instructor','admin'],true)&&in_array($status,['pending','active','locked'],true),'Vai trò hoặc trạng thái không hợp lệ.');$must($id!==$u['id']||($role==='admin'&&$status==='active'),'Không thể tự khóa hoặc hạ quyền Admin.');q('UPDATE users SET role=?,status=? WHERE id=?',[$role,$status,$id]);if($target['status']!=='active'&&$status==='active')notice($id,'Tài khoản đã được kích hoạt','Bạn có thể đăng nhập vào EduFlow.');audit($u,'user.update',$target['email']);flash('success','Đã cập nhật tài khoản.');$go('/admin/admin_users.php');
        }
        case 'admin_course_delete': {
            $u=require_role(['admin']); $id=$val('course_id',40); $course=course_row($id,false); $must((bool)$course,'Không tìm thấy khóa học.'); $enrolled=(int)scalar('SELECT COUNT(*) FROM enrollments WHERE course_id=?',[$id]); $must($enrolled===0,'Khóa học đã có học viên đăng ký. Hãy ẩn khóa học thay vì xóa để bảo toàn lịch sử.'); q('DELETE FROM courses WHERE id=?',[$id]); audit($u,'course.delete',$id); flash('success','Đã xóa khóa học.'); $go('/admin/admin_courses.php');
        }
        case 'admin_review_toggle': {
            $u=require_role(['admin']);$id=$val('review_id',40);$hidden=(int)($_POST['hidden']??0);$must(in_array($hidden,[0,1],true),'Trạng thái không hợp lệ.');q('UPDATE reviews SET hidden=? WHERE id=?',[$hidden,$id]);audit($u,'review.moderate',$id);flash('success','Đã cập nhật đánh giá.');$go('/admin/admin_reviews.php');
        }
        case 'admin_ticket_reply': {
            $u=require_role(['admin']);$id=$val('ticket_id',40);$reply=$val('reply',2000);$status=$val('status',20);$must(in_array($status,['open','closed'],true),'Trạng thái không hợp lệ.');$ticket=one('SELECT * FROM tickets WHERE id=?',[$id]);$must((bool)$ticket,'Không tìm thấy phiếu hỗ trợ.');q('UPDATE tickets SET reply=?,status=? WHERE id=?',[$reply,$status,$id]);if($reply!=='')notice($ticket['user_id'],'Yêu cầu hỗ trợ đã được phản hồi',$reply);audit($u,'ticket.reply',$id);flash('success','Đã lưu phản hồi.');$go('/admin/admin_support.php');
        }
        case 'admin_restore': {
            $u=require_role(['admin']); $file=$_FILES['backup']??null; $must($file && $file['error']===UPLOAD_ERR_OK,'Vui lòng chọn tệp sao lưu JSON.'); $must($file['size']<=25000000,'Tệp sao lưu tối đa 25 MB.'); $raw=file_get_contents($file['tmp_name']); $backup=json_decode((string)$raw,true); $must(is_array($backup)&&($backup['format']??'')==='EduFlowLMS-Backup'&&is_array($backup['tables']??null),'Tệp sao lưu không đúng định dạng EduFlow.');
            $tables=['users','community_topics','community_replies','community_reports','sessions','courses','chapters','lessons','enrollments','orders','progress','lesson_notes','lesson_bookmarks','questions','attempts','certificates','reviews','tickets','notices','favorites','settings','audit_logs','login_attempts','email_verifications'];
            foreach($tables as $table) { if (!isset($backup['tables'][$table])) $backup['tables'][$table]=[]; $must(is_array($backup['tables'][$table]),'Dữ liệu bảng không hợp lệ: '.$table); }
            db()->beginTransaction(); try { db()->exec('SET FOREIGN_KEY_CHECKS=0'); foreach(['email_outbox','email_codes'] as $mailTable)db()->exec('DELETE FROM `'.$mailTable.'`'); foreach(array_reverse($tables) as $table) db()->exec('DELETE FROM `'.$table.'`'); foreach($tables as $table){$cols=array_column(all('SHOW COLUMNS FROM `'.$table.'`'),'Field'); foreach($backup['tables'][$table] as $row){$must(is_array($row),'Dữ liệu bảng không hợp lệ.');$row=array_intersect_key($row,array_flip($cols));if(!$row)continue;$names=array_keys($row);$quoted=array_map(static fn($x)=>'`'.$x.'`',$names);$marks=array_fill(0,count($names),'?');$sql='INSERT INTO `'.$table.'` ('.implode(',',$quoted).') VALUES ('.implode(',',$marks).')';q($sql,array_values($row));}} db()->exec('SET FOREIGN_KEY_CHECKS=1'); db()->commit(); } catch(Throwable $ex){db()->rollBack();db()->exec('SET FOREIGN_KEY_CHECKS=1');throw $ex;} if(scalar('SELECT 1 FROM users WHERE id=?',[$u['id']])) audit($u,'backup.restore','JSON backup'); flash('success','Đã phục hồi dữ liệu. Hãy đăng nhập lại nếu tài khoản hiện tại không còn trong bản sao lưu.'); $go('/admin/admin_settings.php');
        }
        case 'admin_settings': {
            $u=require_role(['admin']); foreach(['siteName'=>70,'description'=>400,'paymentInstructions'=>800,'categories'=>1000] as $key=>$max){$value=$val($key,$max);$must($value!=='','Không để trống cài đặt.');q('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)',[$key,$value]);}
            $bankCode=strtoupper($val('paymentBankCode',20));$accountNo=preg_replace('/\s+/','',$val('paymentAccountNo',40));$accountName=strtoupper($val('paymentAccountName',120));
            $bankConfigured=($bankCode!==''||$accountNo!==''||$accountName!=='');$must(!$bankConfigured||($bankCode!==''&&preg_match('/^[A-Z0-9]{2,20}$/',$bankCode)&&$accountNo!==''&&preg_match('/^[0-9]{6,25}$/',$accountNo)&&$accountName!==''),'Nếu cấu hình nhận chuyển khoản, phải nhập đủ mã ngân hàng, số tài khoản (6–25 chữ số) và tên chủ tài khoản.');
            foreach(['paymentBankCode'=>$bankCode,'paymentAccountNo'=>$accountNo,'paymentAccountName'=>$accountName] as $key=>$value)q('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)',[$key,$value]);
            if(!empty($_FILES['logo']['name'])){$file=$_FILES['logo'];$must($file['error']===UPLOAD_ERR_OK,'Không thể tải logo.');$must($file['size']<=500000,'Logo tối đa 500 KB.');$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';$must($ext!=='','Logo chỉ nhận JPG, PNG hoặc WEBP.');$filename=bin2hex(random_bytes(16)).'.'.$ext;$must(move_uploaded_file($file['tmp_name'],__DIR__.'/uploads/'.$filename),'Không lưu được logo.');q('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', ['siteLogo','/uploads/'.$filename]);}
            audit($u,'settings.update');flash('success','Đã lưu cài đặt hệ thống.');$go('/admin/admin_settings.php');
        }

        case 'community_create_topic': {
            $u=require_login(); $space=$val('space',20);
            $expected=$u['role']==='student'?'students':($u['role']==='instructor'?'instructors':'');
            $must($expected!=='' && $space===$expected,'Bạn không có quyền đăng bài trong khu vực này.');
            $title=$val('title',180); $body=$val('body',8000); $category=$val('category',60);
            $categories=$space==='students'?['Hỏi đáp học tập','Chia sẻ tài liệu','Kinh nghiệm học tập','Tìm nhóm học','Trao đổi chung']:['Phương pháp giảng dạy','Chia sẻ học liệu','Công nghệ giáo dục','Kinh nghiệm nghề nghiệp','Trao đổi chung'];
            $must($len($title)>=8,'Tiêu đề cần ít nhất 8 ký tự.');
            $must($len($body)>=20,'Nội dung cần ít nhất 20 ký tự.');
            $must(in_array($category,$categories,true),'Danh mục không hợp lệ.');
            $id=id_new('topic'); $now=now_sql();
            q('INSERT INTO community_topics (id,space,author_id,category,title,body,status,is_pinned,created_at,updated_at,last_activity_at) VALUES (?,?,?,?,?,?,\'active\',0,?,?,?)',[$id,$space,$u['id'],$category,$title,$body,$now,$now,$now]);
            audit($u,'community.topic.create',$id); flash('success','Đã đăng chủ đề mới.');
            $go('/community.php?space='.$space.'&topic='.rawurlencode($id));
        }
        case 'community_reply': {
            $u=require_login(); $space=$val('space',20); $topicId=$val('topic_id',40); $body=$val('body',6000);
            $expected=$u['role']==='student'?'students':($u['role']==='instructor'?'instructors':'');
            $must($expected!=='' && $space===$expected,'Bạn không có quyền tham gia khu vực này.');
            $must($len($body)>=2,'Nội dung phản hồi quá ngắn.');
            $topic=one("SELECT * FROM community_topics WHERE id=? AND space=? AND status='active'",[$topicId,$space]);
            $must((bool)$topic,'Chủ đề không tồn tại hoặc đã bị ẩn.');
            $now=now_sql(); $replyId=id_new('reply');
            q('INSERT INTO community_replies (id,topic_id,author_id,body,status,created_at,updated_at) VALUES (?,?,?, ?,\'active\',?,?)',[$replyId,$topicId,$u['id'],$body,$now,$now]);
            q('UPDATE community_topics SET last_activity_at=? WHERE id=?',[$now,$topicId]);
            if($topic['author_id']!==$u['id']) notice($topic['author_id'],'Có phản hồi mới trong hội đàm',$u['name'].' đã phản hồi chủ đề: '.$topic['title']);
            flash('success','Đã gửi phản hồi.');
            $go('/community.php?space='.$space.'&topic='.rawurlencode($topicId).'#reply-'.$replyId);
        }
        case 'community_hide_topic': {
            $u=require_login(); $topicId=$val('topic_id',40); $topic=one('SELECT * FROM community_topics WHERE id=?',[$topicId]);
            $must($topic && $topic['author_id']===$u['id'],'Bạn chỉ có thể ẩn chủ đề do mình tạo.');
            q("UPDATE community_topics SET status='hidden',updated_at=? WHERE id=?", [now_sql(),$topicId]);
            flash('success','Đã ẩn chủ đề của bạn. Nội dung được giữ lại để bảo toàn trao đổi.');
            $go('/community.php?space='.$topic['space']);
        }
        case 'community_hide_reply': {
            $u=require_login(); $replyId=$val('reply_id',40);
            $reply=one('SELECT r.*,t.space FROM community_replies r JOIN community_topics t ON t.id=r.topic_id WHERE r.id=?',[$replyId]);
            $must($reply && $reply['author_id']===$u['id'],'Bạn chỉ có thể ẩn phản hồi do mình tạo.');
            q("UPDATE community_replies SET status='hidden',updated_at=? WHERE id=?", [now_sql(),$replyId]);
            flash('success','Đã ẩn phản hồi của bạn.');
            $go('/community.php?space='.$reply['space'].'&topic='.rawurlencode($reply['topic_id']));
        }
        case 'community_report': {
            $u=require_login(); $space=$val('space',20); $type=$val('target_type',20); $targetId=$val('target_id',40); $reason=$val('reason',500);
            $expected=$u['role']==='student'?'students':($u['role']==='instructor'?'instructors':'');
            $must($expected!=='' && $space===$expected,'Bạn không có quyền báo cáo nội dung tại đây.');
            $must(in_array($type,['topic','reply'],true),'Loại nội dung không hợp lệ.');
            $must($len($reason)>=10,'Vui lòng mô tả lý do báo cáo (ít nhất 10 ký tự).');
            if($type==='topic') $target=one("SELECT id,space,status FROM community_topics WHERE id=?",[$targetId]);
            else $target=one("SELECT r.id,t.space,r.status FROM community_replies r JOIN community_topics t ON t.id=r.topic_id WHERE r.id=?",[$targetId]);
            $must($target && $target['space']===$space && $target['status']==='active','Nội dung không tồn tại hoặc đã được ẩn.');
            $reportId=id_new('report');
            q('INSERT IGNORE INTO community_reports (id,space,target_type,target_id,reporter_id,reason,status,admin_note,created_at) VALUES (?,?,?,?,?,?,\'open\',\'\',?)',[$reportId,$space,$type,$targetId,$u['id'],$reason,now_sql()]);
            flash('success','Đã gửi báo cáo đến quản trị viên. Cảm ơn bạn đã góp phần giữ cộng đồng an toàn.');
            $go('/community.php?space='.$space.($type==='topic'?'&topic='.rawurlencode($targetId):''));
        }
        case 'admin_community_moderate': {
            $u=require_role(['admin']); $type=$val('target_type',20); $id=$val('target_id',40); $mode=$val('mode',20);
            $must(in_array($type,['topic','reply'],true),'Loại nội dung không hợp lệ.');
            if($type==='topic') {
                $target=one('SELECT * FROM community_topics WHERE id=?',[$id]); $must((bool)$target,'Không tìm thấy chủ đề.');
                if($mode==='hide'||$mode==='show') q('UPDATE community_topics SET status=?,updated_at=? WHERE id=?',[$mode==='hide'?'hidden':'active',now_sql(),$id]);
                elseif($mode==='pin'||$mode==='unpin') q('UPDATE community_topics SET is_pinned=? WHERE id=?',[$mode==='pin'?1:0,$id]);
                else $must(false,'Thao tác kiểm duyệt không hợp lệ.');
                audit($u,'community.topic.'.$mode,$id); flash('success','Đã cập nhật chủ đề.');
                $go('/admin/admin_community.php?space='.$target['space']);
            } else {
                $target=one('SELECT r.*,t.space FROM community_replies r JOIN community_topics t ON t.id=r.topic_id WHERE r.id=?',[$id]); $must((bool)$target,'Không tìm thấy phản hồi.');
                $must(in_array($mode,['hide','show'],true),'Thao tác kiểm duyệt không hợp lệ.');
                q('UPDATE community_replies SET status=?,updated_at=? WHERE id=?',[$mode==='hide'?'hidden':'active',now_sql(),$id]);
                audit($u,'community.reply.'.$mode,$id); flash('success','Đã cập nhật phản hồi.');
                $go('/admin/admin_community.php?space='.$target['space']);
            }
        }
        case 'admin_community_resolve_report': {
            $u=require_role(['admin']); $id=$val('report_id',40); $note=$val('admin_note',500);
            $report=one("SELECT * FROM community_reports WHERE id=? AND status='open'",[$id]); $must((bool)$report,'Báo cáo không tồn tại hoặc đã được xử lý.');
            q("UPDATE community_reports SET status='resolved',admin_note=?,resolved_at=? WHERE id=?",[$note,now_sql(),$id]);
            audit($u,'community.report.resolve',$id); flash('success','Đã đánh dấu báo cáo là đã xử lý.');
            $go('/admin/admin_community.php?space='.$report['space']);
        }

        default: throw new RuntimeException('Chức năng không tồn tại.');
    }
} catch (Throwable $ex) {
    flash('error',$ex instanceof PDOException ? 'Không thể lưu dữ liệu. Vui lòng kiểm tra thông tin và thử lại.' : $ex->getMessage());
    $go($return);
}
