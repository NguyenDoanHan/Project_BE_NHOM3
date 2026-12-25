<?php
$u=require_login(); $rows=all("SELECT c.*,COALESCE(u.name,c.instructor_name) instructor_name,(SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id) student_count,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.course_id=c.id AND r.hidden=0) avg_rating FROM favorites f JOIN courses c ON c.id=f.course_id LEFT JOIN users u ON u.id=c.instructor_id WHERE f.user_id=? ORDER BY c.title",[$u['id']]);
layout_start('Khóa học yêu thích','student'); page_head('Khóa học yêu thích','Những khóa học bạn đã lưu để xem lại sau.');
?>
<div class="catalog"><?php foreach($rows as $c) echo course_card($c); if(!$rows): ?><div class="card empty"><div class="symbol">♡</div><h2>Chưa có khóa học yêu thích</h2><a class="btn" href="/courses.php">Khám phá khóa học</a></div><?php endif; ?></div>
<?php layout_end(); ?>
