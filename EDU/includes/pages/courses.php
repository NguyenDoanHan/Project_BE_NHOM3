<?php
$qText = trim((string)($_GET['q'] ?? '')); $category = trim((string)($_GET['category'] ?? '')); $level = trim((string)($_GET['level'] ?? '')); $priceFilter = trim((string)($_GET['price'] ?? '')); 
$where = ["c.status='approved'"]; $params=[];
if ($qText!=='') { $where[]='(c.title LIKE ? OR c.description LIKE ?)'; $params[]='%'.$qText.'%'; $params[]='%'.$qText.'%'; }
if ($category!=='') { $where[]='c.category=?'; $params[]=$category; }
if ($level!=='') { $where[]='c.level=?'; $params[]=$level; }
if ($priceFilter==='free') $where[]='c.price=0'; elseif ($priceFilter==='paid') $where[]='c.price>0';
$courses = all("SELECT c.*,COALESCE(u.name,c.instructor_name) instructor_name,(SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id) student_count,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.course_id=c.id AND r.hidden=0) avg_rating FROM courses c LEFT JOIN users u ON u.id=c.instructor_id WHERE ".implode(' AND ',$where)." ORDER BY c.created_at DESC",$params);
$categories = all("SELECT DISTINCT category FROM courses WHERE status='approved' ORDER BY category");
$logged = current_user() !== null; if($logged) layout_start('Khám phá khóa học','student'); else public_start('Khám phá khóa học');
?>
<?php if(!$logged): ?><nav class="public-nav"><a href="/portal.php" class="public-brand">Edu<span>Flow</span></a><div class="btnrow"><a class="btn alt" href="/auth.php">Đăng nhập</a><a class="btn" href="/auth.php?mode=register">Đăng ký</a></div></nav><section class="landing" style="padding-top:20px"><?php else: ?><?php page_head('Khám phá khóa học','Tìm khóa học phù hợp với mục tiêu của bạn.'); ?><?php endif; ?>
<?php if(!$logged): ?><h1>Khám phá khóa học</h1><p class="lead">Chọn lộ trình học tập phù hợp với bạn.</p><?php endif; ?>
<form class="filters" method="get" action="/courses.php"><input class="input" name="q" placeholder="Tìm tên khóa học hoặc nội dung..." value="<?=e($qText)?>"><select name="category"><option value="">Tất cả danh mục</option><?php foreach($categories as $c): ?><option value="<?=e($c['category'])?>" <?=$category===$c['category']?'selected':''?>><?=e($c['category'])?></option><?php endforeach; ?></select><select name="level"><option value="">Mọi trình độ</option><?php foreach(['Cơ bản','Trung cấp','Nâng cao','Mọi cấp độ'] as $lv): ?><option value="<?=e($lv)?>" <?=$level===$lv?'selected':''?>><?=e($lv)?></option><?php endforeach; ?></select><select name="price"><option value="">Tất cả mức giá</option><option value="free" <?=$priceFilter==='free'?'selected':''?>>Miễn phí</option><option value="paid" <?=$priceFilter==='paid'?'selected':''?>>Trả phí</option></select><button class="btn">Tìm kiếm</button><a class="btn alt" href="/courses.php">Xóa lọc</a></form>
<p class="muted small">Tìm thấy <?=count($courses)?> khóa học.</p><div class="catalog"><?php foreach($courses as $c) echo course_card($c); if(!$courses): ?><div class="card empty"><div class="symbol">🔎</div><h2>Không tìm thấy khóa học</h2><p>Thử từ khóa hoặc danh mục khác.</p></div><?php endif; ?></div>
<?php if($logged) layout_end(); else { echo '</section>'; public_end(); } ?>
