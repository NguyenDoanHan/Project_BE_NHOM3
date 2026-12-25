<?php
// CLI installer helper. All lesson material is original educational content.
function upgrade_curriculum_schema(PDO $pdo): void {
    foreach (['questions','attempts'] as $table) {
        $cols = array_column($pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        if (!in_array('chapter_id',$cols,true)) $pdo->exec("ALTER TABLE `$table` ADD COLUMN chapter_id VARCHAR(40) NULL");
        $indexes = array_column($pdo->query("SHOW INDEX FROM `$table`")->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
        if (!in_array('idx_chapter',$indexes,true)) $pdo->exec("CREATE INDEX idx_chapter ON `$table` (chapter_id)");
    }
}
function upgrade_curriculum(PDO $pdo): void {
    upgrade_curriculum_schema($pdo);
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT id FROM courses WHERE id=?');
        $restore=$pdo->prepare('INSERT IGNORE INTO courses (id,instructor_id,instructor_name,title,description,category,level,price,original_price,cover,status,created_at,updated_at) VALUES (?,NULL,?,?,?,?,?,?,?,?,?,?,?)');
        foreach(json_decode(file_get_contents(__DIR__.'/../seed_courses.json'),true) as $row) {
            [$id,$title,$category,$level,$teacher,$price,$original,$rating,$students,$minutes,$created,$cover,$tags,$description]=$row;
            $createdAt=date('Y-m-d H:i:s',strtotime($created));
            $restore->execute([$id,$teacher,$title,$description,$category,$level,$price,$original,'assets/covers/'.$cover.'.svg','approved',$createdAt,$createdAt]);
        }
        $now=date('Y-m-d H:i:s');
        $restore->execute(['welcome','Đội ngũ EduFlow','Bắt đầu cùng EduFlow','Khóa hướng dẫn miễn phí: khám phá khóa học, đăng ký và theo dõi tiến độ.','Kỹ năng học tập','Cơ bản',0,0,'assets/covers/ai.svg','approved',$now,$now]);
        $byTitle = $pdo->prepare('SELECT id FROM courses WHERE LOWER(TRIM(title))=LOWER(?) ORDER BY created_at LIMIT 1');
        $catalog = [];
        foreach (file(__DIR__.'/topics.txt',FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with($line,'# ')) { [$key,$subject,$videos]=explode('|',substr($line,2)); $catalog[$key]=['subject'=>$subject,'videos'=>explode(',',$videos),'chapters'=>[]]; }
            elseif (str_starts_with($line,'@ ')) { $catalog[$key]['chapters'][]=['title'=>substr($line,2),'topics'=>[]]; $ci=count($catalog[$key]['chapters'])-1; }
            else { $parts=explode('|',$line); if(count($parts)!==3) throw new RuntimeException('Invalid topic: '.$line); $catalog[$key]['chapters'][$ci]['topics'][]=$parts; }
        }
        $addCourse=$pdo->prepare("INSERT INTO courses(id,instructor_name,title,description,category,level,price,original_price,cover,status,created_at,updated_at) VALUES(?, 'Đội ngũ EduFlow', ?, ?, 'Lập trình','Cơ bản',0,0,?,'approved',?,?)");
        $chapter=$pdo->prepare('INSERT INTO chapters(id,course_id,title,position) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE title=IF(title IN (\'Nền tảng và môi trường phát triển\',\'Cấu trúc dữ liệu và thực hành\',\'Dự án ứng dụng thực tế\',\'Tư duy thiết kế và nghiên cứu\',\'Công cụ và nguyên tắc thiết kế\',\'Prototype và dự án cuối khóa\',\'Tổng quan và khách hàng mục tiêu\',\'Xây dựng nội dung và chiến dịch\',\'Đo lường và tối ưu kết quả\',\'Làm quen với dữ liệu\',\'Xử lý và phân tích dữ liệu\',\'Báo cáo và dự án thực hành\',\'Nền tảng giao tiếp\',\'Tình huống công việc\',\'Thực hành và phản hồi\',\'Tư duy và mô hình nền tảng\',\'Công cụ và tình huống\',\'Ứng dụng vào dự án\',\'Giới thiệu công nghệ AI\',\'Kỹ thuật làm việc với AI\',\'Dự án ứng dụng\',\'Làm quen với nền tảng\'),VALUES(title),title)');
        $lesson=$pdo->prepare('INSERT INTO lessons(id,chapter_id,title,kind,body,video_url,minutes,position) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=IF((body LIKE \'Nội dung minh họa thuộc khóa học mẫu%\' OR (id=\'welcome_l1\' AND body LIKE \'Tại trang Khám phá, tìm kiếm theo tên,%\') OR (id=\'welcome_l2\' AND body LIKE \'Với khóa miễn phí, bạn có thể đăng ký ngay.%\') OR (id=\'welcome_l3\' AND body LIKE \'Sau mỗi bài học, nhấn Đánh dấu hoàn thành.%\')),VALUES(title),title),kind=IF((body LIKE \'Nội dung minh họa thuộc khóa học mẫu%\' OR (id=\'welcome_l1\' AND body LIKE \'Tại trang Khám phá, tìm kiếm theo tên,%\') OR (id=\'welcome_l2\' AND body LIKE \'Với khóa miễn phí, bạn có thể đăng ký ngay.%\') OR (id=\'welcome_l3\' AND body LIKE \'Sau mỗi bài học, nhấn Đánh dấu hoàn thành.%\')),VALUES(kind),kind),video_url=IF((body LIKE \'Nội dung minh họa thuộc khóa học mẫu%\' OR (id=\'welcome_l1\' AND body LIKE \'Tại trang Khám phá, tìm kiếm theo tên,%\') OR (id=\'welcome_l2\' AND body LIKE \'Với khóa miễn phí, bạn có thể đăng ký ngay.%\') OR (id=\'welcome_l3\' AND body LIKE \'Sau mỗi bài học, nhấn Đánh dấu hoàn thành.%\')),VALUES(video_url),video_url),minutes=IF((body LIKE \'Nội dung minh họa thuộc khóa học mẫu%\' OR (id=\'welcome_l1\' AND body LIKE \'Tại trang Khám phá, tìm kiếm theo tên,%\') OR (id=\'welcome_l2\' AND body LIKE \'Với khóa miễn phí, bạn có thể đăng ký ngay.%\') OR (id=\'welcome_l3\' AND body LIKE \'Sau mỗi bài học, nhấn Đánh dấu hoàn thành.%\')),VALUES(minutes),minutes),body=IF((body LIKE \'Nội dung minh họa thuộc khóa học mẫu%\' OR (id=\'welcome_l1\' AND body LIKE \'Tại trang Khám phá, tìm kiếm theo tên,%\') OR (id=\'welcome_l2\' AND body LIKE \'Với khóa miễn phí, bạn có thể đăng ký ngay.%\') OR (id=\'welcome_l3\' AND body LIKE \'Sau mỗi bài học, nhấn Đánh dấu hoàn thành.%\')),VALUES(body),body)');
        $question=$pdo->prepare('INSERT IGNORE INTO questions(id,course_id,chapter_id,title,options_json,correct_idx,position) VALUES(?,?,?,?,?,?,?)');
        $description=$pdo->prepare('UPDATE courses SET description=CONCAT(description,?) WHERE id=? AND description NOT LIKE ?');
        $deleteOld=$pdo->prepare('DELETE FROM questions WHERE course_id=? AND id=? AND title=?');
        $oldTitles=['Mục tiêu quan trọng của khóa học là gì?','Khi bắt đầu một bài thực hành, bạn nên làm gì?','Cách nào giúp đánh giá kết quả học tập tốt hơn?','Khi gặp một vấn đề chưa hiểu, lựa chọn phù hợp là gì?','Hoàn thành bài thực hành giúp ích điều gì?'];
        $stats=[0,0,0];
        foreach($catalog as $key=>$data) {
            $id=$key; $find->execute([$id]); $exists=$find->fetchColumn();
            if(!$exists && in_array($key,['html','python'],true)) {
                $title=$key==='html'?'HTML cho người mới bắt đầu':'Python'; $byTitle->execute([$title]); $existing=$byTitle->fetchColumn();
                if($existing) $id=$existing; else { $now=date('Y-m-d H:i:s'); $addCourse->execute([$id,$title,'Học từ nền tảng đến dự án thực hành.','assets/covers/'.($key==='html'?'javascript':'python').'.svg',$now,$now]); }
                $exists=true;
            }
            if(!$exists) continue;
            $stats[0]++;
            $prefix=$id===$key?$key:'edu_'.substr(hash('sha256',$id),0,12);
            $outline=[];
            foreach($data['chapters'] as $ci=>$ch) {
                $chapterId=$prefix.'_ch'.($ci+1); $chapter->execute([$chapterId,$id,$ch['title'],$ci]); $stats[1]++;
                $outline[]='- '.$ch['title'].': '.implode(', ',array_column($ch['topics'],0));
                $video=$data['videos'][$ci]??$data['videos'][0];
                $url=$video!==''?'https://www.youtube.com/watch?v='.$video:'';
                // Reuse legacy lesson IDs to retain progress; add two new lessons per chapter.
                foreach($ch['topics'] as $li=>$topic) {
                    [$name,$definition,$exercise]=$topic;
                    $lid=$key==='welcome'?'welcome_l'.($li+1):$prefix.'_l'.($ci+1).'_'.($li+1);
                    $body="MỤC TIÊU\nHiểu và vận dụng: $name.\n\nKIẾN THỨC CỐT LÕI\n$definition.\n\nVÍ DỤ VÀ THỰC HÀNH\n$exercise.\n\nTỰ KIỂM TRA\nGiải thích $name bằng lời của bạn, thực hiện ví dụ trên và ghi lại kết quả. So sánh với định nghĩa trước khi đánh dấu hoàn thành.";
                    if($url) $body.="\n\nVIDEO THAM KHẢO\nVideo bên ngoài là tài liệu tổng hợp; chọn phần liên quan đến chương học. Thời lượng hiển thị là thời gian học gợi ý, không phải độ dài video.";
                    $lesson->execute([$lid,$chapterId,$name,($li===0&&$url)?'video':'reading',$body,$url,20,$li]);
                    $stats[2]++;
                    // Three distinct retrieval/application questions per topic, with related distractors.
                    $other=array_values(array_filter($ch['topics'],fn($t)=>$t[0]!==$name));
                    $questions=[
                        ["Khái niệm nào phù hợp với mô tả: $definition?",$name,array_column($other,0)],
                        ["Phát biểu nào mô tả đúng $name?",$definition,array_column($other,1)],
                        ["Tình huống thực hành: $exercise. Kiến thức trọng tâm là gì?",$name,array_column($other,0)],
                    ];
                    foreach($questions as $qi=>[$prompt,$correct,$wrong]) {
                        $opts=array_merge([$correct],array_slice($wrong,0,3));
                        $offset=($ci+$li+$qi)%4; $opts=array_merge(array_slice($opts,$offset),array_slice($opts,0,$offset));
                        $qid=$prefix.'_cq'.($ci+1).'_'.($li*3+$qi+1);
                        $question->execute([$qid,$id,$chapterId,$prompt,json_encode($opts,JSON_UNESCAPED_UNICODE),array_search($correct,$opts,true),$li*3+$qi]);
                    }
                }
            }
            foreach($oldTitles as $i=>$title) $deleteOld->execute([$id,$id.'_q'.($i+1),$title]);
            $description->execute(["\n\nLỘ TRÌNH HỌC TẬP EDUFLOW\n".implode("\n",$outline)."\nMỗi chương gồm bài đọc, ví dụ thực hành và 15 câu hỏi tự kiểm tra. Học liệu video bên ngoài được sử dụng làm tài liệu tham khảo.",$id,'%LỘ TRÌNH HỌC TẬP EDUFLOW%']);
        }
        $pdo->commit(); echo "Curriculum: {$stats[0]} courses, {$stats[1]} chapters, {$stats[2]} lessons, ".($stats[2]*3)." questions (seed totals).\n";
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}
