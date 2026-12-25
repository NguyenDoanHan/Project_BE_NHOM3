<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Installer chỉ chạy bằng Terminal.\n"); }
date_default_timezone_set('Asia/Ho_Chi_Minh');
$config = require __DIR__ . '/config.php';
$dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$config['db_name']);
try {
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('PHP chưa bật extension pdo_mysql. Hãy bật trong php.ini của XAMPP.');
    $pdo = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['db_host'], $config['db_port']), $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
    $sql = file_get_contents(__DIR__ . '/database.sql');
    if ($sql === false) throw new RuntimeException('Không đọc được database.sql');
    $sql = preg_replace('/^CREATE DATABASE.*?;\s*/is', '', $sql, 1);
    $sql = preg_replace('/^USE\s+[^;]+;\s*/i', '', $sql, 1);
    foreach (explode(';', $sql) as $statement) { $statement = trim($statement); if ($statement !== '') $pdo->exec($statement); }

    foreach (explode(';', file_get_contents(__DIR__.'/email_schema.sql')) as $statement) if (trim($statement)!=='') $pdo->exec($statement);
    require_once __DIR__.'/curriculum/build.php';
    upgrade_curriculum_schema($pdo);
    echo "Da cap nhat cau truc questions va attempts.\n";

    // Nâng cấp bảng orders an toàn cho database đã được cài từ phiên bản trước.
    $orderColumns = array_column($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $newOrderColumns = [
        'transfer_code' => 'VARCHAR(32) NULL',
        'payer_name' => 'VARCHAR(120) NULL',
        'bank_transaction_id' => 'VARCHAR(120) NULL',
        'verified_transaction_id' => 'VARCHAR(120) NULL',
        'payment_proof_path' => 'VARCHAR(255) NULL',
        'proof_uploaded_at' => 'VARCHAR(35) NULL',
        'paid_at' => 'VARCHAR(35) NULL',
        'verified_at' => 'VARCHAR(35) NULL',
        'verified_by' => 'VARCHAR(40) NULL',
    ];
    foreach ($newOrderColumns as $column => $definition) {
        if (!in_array($column, $orderColumns, true)) $pdo->exec("ALTER TABLE orders ADD COLUMN `{$column}` {$definition}");
    }
    $orderIndexes = array_column($pdo->query('SHOW INDEX FROM orders')->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
    if (!in_array('uq_orders_transfer_code', $orderIndexes, true)) $pdo->exec('CREATE UNIQUE INDEX uq_orders_transfer_code ON orders (transfer_code)');
    if (!in_array('uq_orders_verified_transaction', $orderIndexes, true)) $pdo->exec('CREATE UNIQUE INDEX uq_orders_verified_transaction ON orders (verified_transaction_id)');

    $count = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
    if ($count === 0) {
        $catalogRaw = file_get_contents(__DIR__ . '/seed_courses.json');
        $catalog = json_decode((string)$catalogRaw, true);
        if (!is_array($catalog) || count($catalog) === 0) throw new RuntimeException('Không đọc được danh mục khóa học mẫu.');
        $syllabus = [
            'Lập trình'=>['Nền tảng và môi trường phát triển','Cấu trúc dữ liệu và thực hành','Dự án ứng dụng thực tế'],
            'Thiết kế'=>['Tư duy thiết kế và nghiên cứu','Công cụ và nguyên tắc thiết kế','Prototype và dự án cuối khóa'],
            'Marketing'=>['Tổng quan và khách hàng mục tiêu','Xây dựng nội dung và chiến dịch','Đo lường và tối ưu kết quả'],
            'Dữ liệu'=>['Làm quen với dữ liệu','Xử lý và phân tích dữ liệu','Báo cáo và dự án thực hành'],
            'Ngoại ngữ'=>['Nền tảng giao tiếp','Tình huống công việc','Thực hành và phản hồi'],
            'Kinh doanh'=>['Tư duy và mô hình nền tảng','Công cụ và tình huống','Ứng dụng vào dự án'],
            'Công nghệ AI'=>['Giới thiệu công nghệ AI','Kỹ thuật làm việc với AI','Dự án ứng dụng'],
        ];
        $courseStmt = $pdo->prepare('INSERT INTO courses (id,instructor_id,instructor_name,title,description,category,level,price,original_price,cover,status,created_at,updated_at) VALUES (?,NULL,?,?,?,?,?,?,?,?,?,?,?)');
        $chapterStmt = $pdo->prepare('INSERT INTO chapters (id,course_id,title,position) VALUES (?,?,?,?)');
        $lessonStmt = $pdo->prepare('INSERT INTO lessons (id,chapter_id,title,kind,body,video_url,minutes,position) VALUES (?,?,?,?,?,?,?,?)');
        $questionStmt = $pdo->prepare('INSERT INTO questions (id,course_id,title,options_json,correct_idx,position) VALUES (?,?,?,?,?,?)');
        $sampleQuestions = [
            ['Mục tiêu quan trọng của khóa học là gì?', ['Học thuộc tên công cụ','Hiểu và vận dụng kiến thức vào thực tế','Chỉ xem tiêu đề bài học','Bỏ qua phần thực hành'], 1],
            ['Khi bắt đầu một bài thực hành, bạn nên làm gì?', ['Đọc yêu cầu và xác định mục tiêu','Nộp bài ngay','Bỏ qua tài liệu','Sao chép kết quả mà không kiểm tra'], 0],
            ['Cách nào giúp đánh giá kết quả học tập tốt hơn?', ['Chỉ dựa vào thời gian đăng nhập','Kết hợp tiến độ, bài thực hành và kiểm tra','Chỉ nhìn số lượng video','Chỉ dựa vào giá khóa học'], 1],
            ['Khi gặp một vấn đề chưa hiểu, lựa chọn phù hợp là gì?', ['Bỏ qua hoàn toàn','Xem lại tài liệu và gửi câu hỏi cho giảng viên','Xóa tài khoản','Dừng toàn bộ khóa học'], 1],
            ['Hoàn thành bài thực hành giúp ích điều gì?', ['Không có tác dụng','Giúp vận dụng kiến thức vào tình huống thực tế','Chỉ làm tăng số lần nhấp','Thay thế toàn bộ bài học'], 1],
        ];
        foreach ($catalog as $row) {
            [$id,$title,$category,$level,$teacher,$price,$original,$rating,$students,$minutes,$created,$cover,$tags,$description] = $row;
            $createdAt = date('Y-m-d H:i:s', strtotime($created) ?: time());
            $courseStmt->execute([$id,$teacher,$title,$description,$category,$level,(int)$price,(int)$original,'assets/covers/'.$cover.'.svg','approved',$createdAt,$createdAt]);
            $chapters = $syllabus[$category] ?? $syllabus['Kinh doanh'];
            foreach ($chapters as $ci=>$chapterTitle) {
                $chapterId = $id.'_ch'.($ci+1);
                $chapterStmt->execute([$chapterId,$id,$chapterTitle,$ci]);
                $lessonTitles = ['Giới thiệu và mục tiêu học tập', ['Khái niệm cốt lõi và ví dụ','Phân tích tình huống thực tế','Vận dụng kiến thức vào dự án'][$ci], 'Tài liệu và bài tập ứng dụng'];
                foreach ($lessonTitles as $li=>$lessonTitle) {
                    $kind = $li < 2 ? 'video' : 'reading';
                    $body = 'Nội dung minh họa thuộc khóa học mẫu "'.$title.'". Giảng viên cần thay thế phần này bằng bài giảng, ví dụ và tài liệu thực tế trước khi triển khai khóa học cho học viên chính thức.';
                    $lessonStmt->execute([$id.'_l'.($ci+1).'_'.($li+1),$chapterId,$lessonTitle,$kind,$body,'',$li===0?12:($li===1?18:14),$li]);
                }
            }
            foreach ($sampleQuestions as $qi=>$question) $questionStmt->execute([$id.'_q'.($qi+1),$id,$question[0],json_encode($question[1],JSON_UNESCAPED_UNICODE),$question[2],$qi]);
        }
        // Một khóa học làm quen miễn phí để kiểm tra nhanh quy trình đăng ký và học tập.
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO courses (id,instructor_id,instructor_name,title,description,category,level,price,original_price,cover,status,created_at,updated_at) VALUES (?,NULL,?,?,?,?,?,?,?,?,?,?,?)')->execute(['welcome','Đội ngũ EduFlow','Bắt đầu cùng EduFlow','Khóa hướng dẫn miễn phí: khám phá khóa học, đăng ký và theo dõi tiến độ.','Kỹ năng học tập','Cơ bản',0,0,'assets/covers/ai.svg','approved',$now,$now]);
        $pdo->prepare('INSERT INTO chapters (id,course_id,title,position) VALUES (?,?,?,?)')->execute(['welcome_ch1','welcome','Làm quen với nền tảng',0]);
        $welcomeLessons = [
            ['welcome_l1','Khám phá khóa học','Tại trang Khám phá, tìm kiếm theo tên, danh mục, trình độ và giá. Chọn một khóa để xem nội dung trước khi đăng ký.'],
            ['welcome_l2','Đăng ký và học tập','Với khóa miễn phí, bạn có thể đăng ký ngay. Khóa trả phí cần đơn thanh toán được quản trị viên xác nhận.'],
            ['welcome_l3','Theo dõi tiến độ','Sau mỗi bài học, nhấn Đánh dấu hoàn thành. Khi hoàn thành toàn bộ bài học và đạt bài kiểm tra (nếu có), chứng chỉ sẽ được cấp tự động.'],
        ];
        $welcomeStmt = $pdo->prepare("INSERT INTO lessons (id,chapter_id,title,kind,body,video_url,minutes,position) VALUES (?,?,?,'reading',?,?,5,?)");
        foreach ($welcomeLessons as $i=>$lesson) $welcomeStmt->execute([$lesson[0],'welcome_ch1',$lesson[1],$lesson[2],'',$i]);
    }
    upgrade_curriculum($pdo);
    echo "Cài đặt EduFlow LMS thành công. Database: {$dbName}\nĐã cập nhật dữ liệu khóa học và bài kiểm tra theo chương.\nTiếp theo chạy: php create_admin.php\n";
    require_once __DIR__.'/includes/engagement_schema.php';
    upgrade_engagement_schema($pdo);
} catch (Throwable $e) {
    fwrite(STDERR, "Cài đặt thất bại: {$e->getMessage()}\n"); exit(1);
}
