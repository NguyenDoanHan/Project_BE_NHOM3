<?php
$u=require_login(); layout_start('Đăng ký chưa hoàn tất','student');
?><div class="card order-status empty"><div class="symbol">⚠️</div><h1>Đăng ký chưa hoàn tất</h1><p>Không có giao dịch trực tuyến nào được thực hiện ở bước này. Bạn có thể quay lại danh sách khóa học hoặc liên hệ hỗ trợ.</p><div class="btnrow" style="justify-content:center"><a class="btn" href="/courses.php">Khám phá khóa học</a><a class="btn alt" href="/support.php">Liên hệ hỗ trợ</a></div></div><?php layout_end(); ?>
