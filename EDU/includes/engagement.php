<?php
function unread_count(string $uid): int { return (int)scalar('SELECT COUNT(*) FROM notices WHERE user_id=? AND is_read=0',[$uid]); }
function unread_badge(int $count): string {return '<span class="unread-count" data-unread-count '.($count?'':'hidden').' aria-label="'.$count.' thông báo chưa đọc">'.$count.'</span>';}
function issue_student_coupon(string $uid,string $kind): void {
    $user=one("SELECT id,created_at FROM users WHERE id=? AND role='student' AND status='active'",[$uid]);
    if(!$user||email_needs_verification($uid))return;
    if($kind==='loyalty' && strtotime($user['created_at'])>time()-90*86400)return;
    if(!in_array($kind,['welcome','loyalty'],true))return;
    if(scalar('SELECT 1 FROM student_coupons WHERE user_id=? AND kind=?',[$uid,$kind]))return;
    $percent=$kind==='welcome'?10:15; $days=$kind==='welcome'?7:14;
    $code=($kind==='welcome'?'WELCOME-':'LOYAL-').strtoupper(bin2hex(random_bytes(6)));
    $expiry=date('Y-m-d H:i:s',time()+$days*86400);
    db()->beginTransaction();
    try {
        if(q('INSERT IGNORE INTO student_coupons (id,user_id,code,kind,percent_off,created_at,expires_at) VALUES (?,?,?,?,?,?,?)',[id_new('cp'),$uid,$code,$kind,$percent,now_sql(),$expiry])->rowCount())notice($uid,$kind==='welcome'?'Quà chào mừng học viên mới':'Quà tri ân học viên thân thiết','Mã '.$code.' giảm '.$percent.'% cho một khóa học trả phí. Hạn sử dụng: '.date('d/m/Y H:i',strtotime($expiry)).'. Chọn mã tại trang thanh toán.','course');
        db()->commit();
    }catch(Throwable $e){db()->rollBack();throw $e;}
}
function announce_new_course(string $id): void {
    // Called inside the same transaction as course publication.
    $course=one("SELECT id,title FROM courses WHERE id=? AND status='approved'",[$id]);
    if(!$course||!q('INSERT IGNORE INTO course_announcements (course_id,announced_at) VALUES (?,?)',[$id,now_sql()])->rowCount())return;
    foreach(all("SELECT id FROM users WHERE role='student' AND status='active'") as $student){
        notice($student['id'],'Khóa học mới: '.$course['title'],'EduFlow vừa ra mắt khóa học '.$course['title'].'. Khám phá tại mục Khám phá khóa học.','course');
    }
}
function available_coupons(string $uid): array {return all('SELECT * FROM student_coupons WHERE user_id=? AND order_id IS NULL AND expires_at>? ORDER BY expires_at',[$uid,now_sql()]);}
