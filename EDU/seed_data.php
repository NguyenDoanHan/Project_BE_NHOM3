<?php
declare(strict_types=1);
// Local classroom/demo data only. No real bank transactions or personal data.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__.'/curriculum/build.php';
function seed_data(PDO $pdo, bool $resetPasswords=false): void {
    $run = static function(string $sql, array $p=[]) use ($pdo): PDOStatement { $s=$pdo->prepare($sql); $s->execute($p); return $s; };
    $rows = static fn(string $sql,array $p=[]) => $run($sql,$p)->fetchAll(PDO::FETCH_ASSOC);
    $one = static fn(string $sql,array $p=[]) => $run($sql,$p)->fetchColumn();
    $now=time(); $dt=static fn(int $t):string=>date('Y-m-d H:i:s',$t);
    $id=static fn(string $type,string ...$parts):string=>'demo_'.$type.'_'.substr(hash('sha256',implode('|',$parts)),0,20);
    $password='EduFlow!'.bin2hex(random_bytes(6));
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $marker='eduflow_demo_v1';
    $pdo->beginTransaction();
    try {
        // Marker and all demo records commit together; normal installer is not modified to create demo users.
        $existing=$one('SELECT `value` FROM settings WHERE `key`=? FOR UPDATE',[$marker]);
        if ($existing!==false) {
            // Normalize previously imported labels without changing IDs or relationships.
            $run("UPDATE users SET email=REPLACE(email,'@demo.eduflow.test','@eduflow.test') WHERE LEFT(id,10)='demo_user_' AND RIGHT(email,18)='@demo.eduflow.test'");
            $fields=[
                'users'=>['name'], 'courses'=>['title'], 'orders'=>['note','admin_note'],
                'notices'=>['title'], 'tickets'=>['subject'],
                'community_topics'=>['title'], 'community_replies'=>['body'], 'community_reports'=>['reason']
            ];
            foreach($fields as $table=>$columns) foreach($columns as $col) {
                $run("UPDATE `$table` SET `$col`=SUBSTRING(`$col`,8) WHERE LEFT(id,5)='demo_' AND LEFT(`$col`,7)='[DEMO] '");
            }
            $run("UPDATE reviews SET body=CONCAT('Đánh giá mẫu: ',SUBSTRING(body,8)) WHERE LEFT(id,5)='demo_' AND LEFT(body,7)='[DEMO] '");
            $run("UPDATE courses SET instructor_name=SUBSTRING(instructor_name,8) WHERE LEFT(instructor_id,10)='demo_user_' AND LEFT(instructor_name,7)='[DEMO] '");
            $run("UPDATE users SET bio=REPLACE(bio,'dữ liệu demo','dữ liệu mẫu') WHERE LEFT(id,10)='demo_user_'");
            $run("UPDATE lesson_notes SET body=SUBSTRING(body,8) WHERE LEFT(user_id,10)='demo_user_' AND LEFT(body,7)='[DEMO] '");
            $run("UPDATE audit_logs SET action=REPLACE(action,'demo.','sample.'),target=CASE WHEN LEFT(target,7)='[DEMO] ' THEN SUBSTRING(target,8) ELSE target END WHERE LEFT(actor_id,10)='demo_user_' AND action IN ('demo.seed','demo.enrollment')");
            if ($resetPasswords) {
                $run("UPDATE users SET password_hash=? WHERE LEFT(id,10)='demo_user_' AND email LIKE '%@eduflow.test'",[$hash]);
                $run("DELETE FROM sessions WHERE user_id IN (SELECT id FROM users WHERE LEFT(id,10)='demo_user_' AND email LIKE '%@eduflow.test')");
            }
            $pdo->commit();
            echo "Sample data already loaded; no duplicates created.\n";
            sample_login_info($resetPasswords?$password:null); return;
        }
        $add=static function(string $table,array $data) use($run):void {
            $cols=implode(',',array_map(static fn($x)=>'`'.$x.'`',array_keys($data)));
            $run('INSERT INTO `'.$table.'` ('.$cols.') VALUES ('.implode(',',array_fill(0,count($data),'?')).')',array_values($data));
        };
        $user=static function(string $alias,string $name,string $role,string $status,int $at,string $bio='') use($add,$id,$hash,$dt):string {
            $uid=$id('user',$alias);
            $add('users',['id'=>$uid,'name'=>$name,'email'=>$alias.'@eduflow.test','password_hash'=>$hash,'salt'=>bin2hex(random_bytes(16)),'role'=>$role,'status'=>$status,'bio'=>$bio,'created_at'=>$dt($at),'notify_email'=>0]);
            return $uid;
        };
        $admin=$user('admin','Quản trị EduFlow','admin','active',$now-365*86400,'Tài khoản quản trị dành riêng cho trình diễn.');
        $catalog=json_decode(file_get_contents(__DIR__.'/seed_courses.json'),true,512,JSON_THROW_ON_ERROR);
        $teachers=[]; $courseIds=[]; $teacherNum=0;
        foreach($catalog as $entry) {
            $cid=$entry[0]; $name=$entry[4];
            if(!isset($teachers[$name])) $teachers[$name]=$user('gv'.sprintf('%02d',++$teacherNum),$name,'instructor','active',$now-360*86400,'Giảng viên minh họa chuyên ngành '.$entry[2].'. Phụ trách bài giảng, bài tập thực hành và hỗ trợ học viên.');
            $run('UPDATE courses SET instructor_id=?, instructor_name=? WHERE id=? AND instructor_id IS NULL',[$teachers[$name],$name,$cid]);
            $courseIds[]=$cid;
        }
        $team=$user('gv'.sprintf('%02d',++$teacherNum),'Đội ngũ EduFlow','instructor','active',$now-360*86400,'Hướng dẫn học tập và lập trình cơ bản.');
        foreach(['welcome','html','python'] as $cid) {
            $matches=$rows('SELECT id FROM courses WHERE id=? OR title=? ORDER BY CASE WHEN id=? THEN 0 ELSE 1 END LIMIT 1',[$cid,match($cid){'html'=>'HTML cho người mới bắt đầu','python'=>'Python',default=>'Bắt đầu cùng EduFlow'},$cid]);
            if(!$matches) continue; $cid=$matches[0]['id']; $courseIds[]=$cid;
            $run('UPDATE courses SET instructor_id=?,instructor_name=? WHERE id=? AND instructor_id IS NULL',[$team,'Đội ngũ EduFlow',$cid]);
        }
        $user('gvcho','Lâm Gia Huy','instructor','pending',$now-2*86400,'Hồ sơ giảng viên chờ duyệt, dữ liệu mẫu.');
        $user('hvkhoa','Tài khoản tạm khóa','student','locked',$now-4*86400);
        $courses=[];
        foreach(array_unique($courseIds) as $cid) {
            $c=$rows("SELECT * FROM courses WHERE id=? AND status='approved'",[$cid]);
            if(!$c) continue;
            $c=$c[0]; if((strtotime($c['created_at'])?:0)>$now) continue;
            $c['lessons']=$rows('SELECT l.id,l.title,l.chapter_id FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE ch.course_id=? ORDER BY ch.position,ch.id,l.position,l.id',[$cid]);
            $c['groups']=$rows('SELECT DISTINCT chapter_id FROM questions WHERE course_id=? ORDER BY chapter_id',[$cid]);
            if($c['lessons']) $courses[$cid]=$c;
        }
        if(count($courses)<3) throw new RuntimeException('Cần ít nhất 3 khóa học đã duyệt, có bài giảng. Chạy install.php trước.');
        // Separate moderation examples, never modify existing course status.
        $template=reset($courses);
        foreach(['pending'=>'Lớp thực hành đang chờ duyệt','hidden'=>'Lớp thực hành tạm ẩn','rejected'=>'Lớp thực hành cần chỉnh sửa'] as $status=>$title){
            $cid=$id('course',$status); $at=$dt($now-86400*(1+strlen($status)%4));
            $add('courses',['id'=>$cid,'instructor_id'=>reset($teachers),'instructor_name'=>'Giảng viên EduFlow','title'=>$template['title'].' - '.$title,'description'=>'Bản nháp minh họa quy trình kiểm duyệt khóa học. Nội dung thực hành lấy từ khóa gốc.','category'=>$template['category'],'level'=>$template['level'],'price'=>$template['price'],'original_price'=>$template['original_price'],'cover'=>$template['cover'],'status'=>$status,'created_at'=>$at,'updated_at'=>$at]);
            $chmap=[];
            foreach($rows('SELECT * FROM chapters WHERE course_id=?',[$template['id']]) as $ch){$old=$ch['id'];$ch['id']=$id('ch',$cid,$old);$ch['course_id']=$cid;$chmap[$old]=$ch['id'];$add('chapters',$ch);}
            foreach($chmap as $old=>$new) foreach($rows('SELECT * FROM lessons WHERE chapter_id=?',[$old]) as $lesson){$lesson['id']=$id('lesson',$cid,$lesson['id']);$lesson['chapter_id']=$new;$add('lessons',$lesson);}
            foreach($rows('SELECT * FROM questions WHERE course_id=?',[$template['id']]) as $question){$question['id']=$id('q',$cid,$question['id']);$question['course_id']=$cid;$question['chapter_id']=$question['chapter_id']===null?null:($chmap[$question['chapter_id']]??null);$add('questions',$question);}
        }
        $surnames=['Nguyễn','Trần','Lê','Phạm','Hoàng','Vũ','Đặng','Bùi'];
        $given=['Minh Anh','Gia Huy','Thảo Linh','Quang Minh','Khánh Vy','Tuấn Kiệt','Bảo Ngọc','Đức Anh','Thanh Tâm','Hải Nam','Mai Phương','An Nhiên'];
        $feedback=['Bài giảng có ví dụ dễ áp dụng.','Phần thực hành giúp mình hiểu rõ hơn kiến thức.','Bố cục chương hợp lý, mong có thêm bài tập.','Nội dung hữu ích, cần xem lại phần nâng cao.','Mình thích cách chia nhỏ mục tiêu học tập.'];
        $subjects=['Không thấy tiến độ cập nhật','Hỏi về bài kiểm tra cuối chương','Cần hướng dẫn xem video','Hỏi về điều kiện nhận chứng chỉ'];
        $keys=array_keys($courses);$n=count($keys);$students=[];$stats=['enrollments'=>0,'orders'=>0,'progress'=>0,'attempts'=>0,'certificates'=>0,'reviews'=>0];
        for($i=0;$i<96;$i++){
            $alias='hv'.sprintf('%03d',$i+1);
            $age=$i===0?45*86400:($i<8?($i%4)*3600:((int)floor(($i-8)/8)*30+1+($i%8)*3)*86400);
            $created=$now-$age; $name=$surnames[$i%8].$given[intdiv($i,8)];
            $uid=$user($alias,$name,'student','active',$created,'Học viên minh họa, đang phát triển kỹ năng nghề nghiệp.');$students[]=$uid;
            // First learner has a complete paid course, one in progress, one not started and a free course if available.
            $selected=$i===0?array_values(array_unique(array_merge(array_values(array_intersect(['c1','c7','c12','welcome'],$keys)),array_slice($keys,0,3)))):[$keys[$i%$n],$keys[($i+5)%$n],$keys[($i+9)%$n]];
            $selected=array_values(array_unique($selected));
            foreach($selected as $j=>$cid){
                $c=$courses[$cid];$joined=max($created,strtotime($c['created_at'])?:$created,$now-($i===0?max(0,30-$j*5):(($i*7+$j*11)%75))*86400);
                $joined=min($joined,$now);$status=($i===0||($i+$j)%9>1||!(int)$c['price'])?'approved':(($i+$j)%9===0?'pending':'rejected');
                if((int)$c['price']>0){
                    $oid=$id('order',$uid,$cid);$approved=$status==='approved';$resolved=$status!=='pending';
                    $add('orders',['id'=>$oid,'user_id'=>$uid,'course_id'=>$cid,'amount'=>(int)$c['price'],'status'=>$status,'note'=>'Giao dịch giả lập, không chuyển tiền.','admin_note'=>$approved?'Đơn mô phỏng đã duyệt; không phải tiền thực nhận.':($resolved?'Từ chối đơn mẫu.':''),'created_at'=>$dt($joined),'decided_at'=>$resolved?$dt($joined):null,'transfer_code'=>'EF'.strtoupper(substr(hash('sha256',$oid),0,18)),'verified_at'=>$approved?$dt($joined):null,'verified_by'=>$approved?$admin:null]);$stats['orders']++;
                }
                if($status!=='approved')continue;
                $add('enrollments',['user_id'=>$uid,'course_id'=>$cid,'joined_at'=>$dt($joined)]);$stats['enrollments']++;
                $total=count($c['lessons']);$mode=$i===0?($j===0?0:($j===1?2:($j===2?4:1))):(($i+$j*2)%6);
                $done=match($mode){0=>$total,1=>max(1,(int)floor($total*.8)),2=>max(1,(int)floor($total*.5)),3=>max(1,(int)floor($total*.2)),default=>0};
                $completed=[];
                for($k=0;$k<$done;$k++){
                    $l=$c['lessons'][$k];$finished=$joined+(int)floor(($now-$joined)*($k+1)/max(1,$done));
                    $add('progress',['user_id'=>$uid,'lesson_id'=>$l['id'],'finished_at'=>$dt($finished)]);$stats['progress']++;$completed[$l['id']]=true;
                }
                $allPassed=true;
                foreach($c['groups'] as $g){$chapter=$g['chapter_id'];$required=array_filter($c['lessons'],static fn($l)=>$chapter===null||$l['chapter_id']===$chapter);$ready=count($required)>0&&count(array_filter($required,static fn($l)=>isset($completed[$l['id']])))===count($required);
                    if(!$ready){$allPassed=false;continue;}
                    $score=$done===$total?80+($i%5)*5:60+($i%5)*10;
                    if($i%7===0){$add('attempts',['id'=>$id('try0',$uid,$cid,(string)$chapter),'user_id'=>$uid,'course_id'=>$cid,'chapter_id'=>$chapter,'score'=>40,'passed'=>0,'created_at'=>$dt($now)]);$stats['attempts']++;}
                    $add('attempts',['id'=>$id('try',$uid,$cid,(string)$chapter),'user_id'=>$uid,'course_id'=>$cid,'chapter_id'=>$chapter,'score'=>$score,'passed'=>1,'created_at'=>$dt($now)]);$stats['attempts']++;
                }
                if($done===$total&&$allPassed){$add('certificates',['id'=>$id('cert',$uid,$cid),'user_id'=>$uid,'course_id'=>$cid,'issued_at'=>$dt($now)]);$stats['certificates']++;}
                if($done>0&&($i+$j)%2===0){$add('reviews',['id'=>$id('review',$uid,$cid),'user_id'=>$uid,'course_id'=>$cid,'rating'=>3+($i+$j)%3,'body'=>'Đánh giá mẫu: '.$feedback[($i+$j)%count($feedback)],'hidden'=>($i%19===0&&$i>0)?1:0,'created_at'=>$dt($now)]);$stats['reviews']++;}
                if($done>0&&($i===0||$i%4===0)){$lesson=$c['lessons'][0]['id'];$add('lesson_notes',['user_id'=>$uid,'lesson_id'=>$lesson,'body'=>'Ghi chú: ôn lại ví dụ và tự thực hành trước bài kiểm tra.','updated_at'=>$dt($now)]);$add('lesson_bookmarks',['user_id'=>$uid,'lesson_id'=>$lesson,'created_at'=>$dt($now)]);}
            }
            if($i===0){$extra=array_values(array_filter(array_diff($keys,$selected),static fn($cid)=>(int)$courses[$cid]['price']>0));
                foreach(array_slice($extra,0,2) as $j=>$cid){$oid=$id('order',$uid,$cid);$rejected=$j===1;$add('orders',['id'=>$oid,'user_id'=>$uid,'course_id'=>$cid,'amount'=>(int)$courses[$cid]['price'],'status'=>$rejected?'rejected':'pending','note'=>'Giao dịch mô phỏng, không chuyển tiền.','admin_note'=>$rejected?'Từ chối đơn mẫu.':'','created_at'=>$dt($now),'decided_at'=>$rejected?$dt($now):null,'transfer_code'=>'EF'.strtoupper(substr(hash('sha256',$oid),0,18))]);$stats['orders']++;}
            }
            foreach(array_slice(array_values(array_diff($keys,$selected)),0,2) as $fav)$add('favorites',['user_id'=>$uid,'course_id'=>$fav]);
            foreach(['Chào mừng đến EduFlow','Nhắc nhở học tập'] as $k=>$title)$add('notices',['id'=>$id('notice',$uid,(string)$k),'user_id'=>$uid,'title'=>$title,'body'=>$k?'Hãy tiếp tục bài học và kiểm tra tiến độ.':'Khám phá khóa học và xây dựng lộ trình của bạn.','is_read'=>$k===0?1:0,'created_at'=>$dt($now)]);
            if($i%4===0){$closed=$i%8===0;$add('tickets',['id'=>$id('ticket',$uid),'user_id'=>$uid,'subject'=>$subjects[intdiv($i,4)%count($subjects)],'message'=>'Mình cần hướng dẫn sử dụng tính năng này trong khóa học.','reply'=>$closed?'Bạn hãy mở khóa học của tôi và kiểm tra hướng dẫn tại mục hỗ trợ.':'','status'=>$closed?'closed':'open','created_at'=>$dt($now)]);}
        }
        $teacherIds=array_values($teachers);$teacherIds[]=$team;
        foreach($teacherIds as $i=>$uid)$add('notices',['id'=>$id('notice',$uid),'user_id'=>$uid,'title'=>'Thông báo giảng viên','body'=>'Kiểm tra danh sách học viên và cập nhật nội dung bài giảng.','is_read'=>0,'created_at'=>$dt($now)]);
        foreach(['students'=>$students,'instructors'=>$teacherIds] as $space=>$members){
            $titles=$space==='students'?['Cách lập kế hoạch tự học mỗi tuần','Chia sẻ ghi chú và bài tập thực hành','Hỏi đáp về bài kiểm tra theo chương','Kinh nghiệm hoàn thành khóa học']:['Thiết kế bài tập theo mục tiêu học tập','Chia sẻ kinh nghiệm biên soạn bài giảng','Cách hỗ trợ học viên gặp khó khăn','Trao đổi phương pháp kiểm tra đánh giá'];
            foreach($titles as $i=>$title){$topic=$id('topic',$space,(string)$i);$at=$dt($now);$add('community_topics',['id'=>$topic,'space'=>$space,'author_id'=>$members[$i%count($members)],'category'=>'Trao đổi chung','title'=>$title,'body'=>'Mời các bạn chia sẻ kinh nghiệm, ví dụ và góp ý để cải thiện chất lượng học tập. Đây là chủ đề minh họa.','status'=>'active','is_pinned'=>$i===0?1:0,'created_at'=>$at,'updated_at'=>$at,'last_activity_at'=>$at]);
                for($j=1;$j<=3;$j++)$add('community_replies',['id'=>$id('reply',$topic,(string)$j),'topic_id'=>$topic,'author_id'=>$members[($i+$j)%count($members)],'body'=>'Cảm ơn bạn đã chia sẻ. Mình sẽ áp dụng vào buổi học tiếp theo.','status'=>'active','created_at'=>$at,'updated_at'=>$at]);
                if($i===3)$add('community_reports',['id'=>$id('report',$topic),'space'=>$space,'target_type'=>'topic','target_id'=>$topic,'reporter_id'=>$members[0],'reason'=>'Báo cáo thử để kiểm tra quy trình quản trị.','status'=>'open','created_at'=>$at]);
            }
        }
        foreach(array_slice($students,0,16) as $i=>$uid)$add('audit_logs',['actor_id'=>$uid,'action'=>'sample.enrollment','target'=>'Hoạt động học tập mẫu','created_at'=>$dt($now-$i*600)]);
        $add('audit_logs',['actor_id'=>$admin,'action'=>'sample.seed','target'=>'Nạp bộ dữ liệu trình diễn','created_at'=>$dt($now)]);
        $add('settings',['key'=>$marker,'value'=>$dt($now)]);
        $pdo->commit();
        echo "Sample data loaded: 96 learners + 1 locked learner, ".count($teacherIds)." active teachers + 1 pending teacher, 1 admin, 3 moderation courses.\n";
        foreach($stats as $k=>$v)echo "$k: $v\n";
        sample_login_info($password);
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function sample_login_info(?string $password):void {
    echo "\nEDUFLOW SAMPLE ACCOUNTS (localhost only):\nAdmin: admin@eduflow.test\nTeacher: gv01@eduflow.test\nStudent: hv001@eduflow.test\n";
    echo $password===null?"Use the previous password. To reset sample passwords only: php seed_data.php --reset-passwords\n":"Password for all sample accounts: $password\nSave it privately. Do not use these accounts on a public server.\n";
}
if (realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {
    try {
        $config=require __DIR__.'/config.php';
        $pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$config['db_host'],$config['db_port'],$config['db_name']),$config['db_user'],$config['db_pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        upgrade_curriculum_schema($pdo);
        seed_data($pdo,in_array('--reset-passwords',$argv,true));
    } catch(Throwable $e){fwrite(STDERR,"Data import failed: ".$e->getMessage()."\n");exit(1);}
}
