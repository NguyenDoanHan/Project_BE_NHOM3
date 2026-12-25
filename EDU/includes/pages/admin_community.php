<?php
$u = require_role(['admin']);
$spaceFilter = (string)($_GET['space'] ?? 'all');
if (!in_array($spaceFilter,['all','students','instructors'],true)) $spaceFilter='all';
$topicWhere = $spaceFilter==='all' ? '' : ' WHERE t.space=?';
$topicParams = $spaceFilter==='all' ? [] : [$spaceFilter];
$topics = all("SELECT t.*,u.name author_name,(SELECT COUNT(*) FROM community_replies r WHERE r.topic_id=t.id) reply_count FROM community_topics t JOIN users u ON u.id=t.author_id".$topicWhere." ORDER BY t.is_pinned DESC,t.last_activity_at DESC LIMIT 100",$topicParams);
$reportWhere = " WHERE cr.status='open'";
$reportParams = [];
if ($spaceFilter!=='all') { $reportWhere .= ' AND cr.space=?'; $reportParams[]=$spaceFilter; }
$reports = all("SELECT cr.*,u.name reporter_name,
  CASE WHEN cr.target_type='topic' THEN t.title ELSE CONCAT('Phản hồi trong: ',COALESCE(t2.title,'chủ đề đã xóa')) END target_title,
  CASE WHEN cr.target_type='topic' THEN t.body ELSE r.body END target_body,
  CASE WHEN cr.target_type='topic' THEN t.status ELSE r.status END target_status
  FROM community_reports cr
  JOIN users u ON u.id=cr.reporter_id
  LEFT JOIN community_topics t ON cr.target_type='topic' AND t.id=cr.target_id
  LEFT JOIN community_replies r ON cr.target_type='reply' AND r.id=cr.target_id
  LEFT JOIN community_topics t2 ON t2.id=r.topic_id
  ".$reportWhere." ORDER BY cr.created_at DESC LIMIT 100",$reportParams);
$studentTopics=(int)scalar("SELECT COUNT(*) FROM community_topics WHERE space='students'");
$instructorTopics=(int)scalar("SELECT COUNT(*) FROM community_topics WHERE space='instructors'");
$openReports=(int)scalar("SELECT COUNT(*) FROM community_reports WHERE status='open'");
layout_start('Quản lý hội đàm','admin');
page_head('Quản lý hội đàm','Kiểm duyệt hai cộng đồng độc lập: học viên và giảng viên.');
?>
<div class="three">
  <div class="card stat"><div class="symbol">🎓</div><div class="caption">Chủ đề học viên</div><div class="metric"><?=$studentTopics?></div></div>
  <div class="card stat"><div class="symbol">👩‍🏫</div><div class="caption">Chủ đề giảng viên</div><div class="metric"><?=$instructorTopics?></div></div>
  <div class="card stat"><div class="symbol">🚩</div><div class="caption">Báo cáo chờ xử lý</div><div class="metric"><?=$openReports?></div></div>
</div>
<div class="section-title"><h2>Chọn cộng đồng</h2></div>
<div class="btnrow community-admin-tabs">
  <a class="btn <?=$spaceFilter==='all'?'':'alt'?>" href="/admin/admin_community.php?space=all">Tất cả</a>
  <a class="btn <?=$spaceFilter==='students'?'':'alt'?>" href="/admin/admin_community.php?space=students">🎓 Học viên</a>
  <a class="btn <?=$spaceFilter==='instructors'?'':'alt'?>" href="/admin/admin_community.php?space=instructors">👩‍🏫 Giảng viên</a>
</div>
<div class="section-title"><h2>Chủ đề cộng đồng</h2><span class="tiny muted">Tối đa 100 chủ đề gần nhất</span></div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Chủ đề</th><th>Không gian</th><th>Người đăng</th><th>Phản hồi</th><th>Trạng thái</th><th>Kiểm duyệt</th></tr></thead>
    <tbody>
    <?php foreach($topics as $t): ?>
      <tr>
        <td><strong><?=e($t['title'])?></strong><div class="tiny muted"><?=e($t['category'])?> · <?=e(date('d/m/Y H:i',strtotime($t['created_at'])))?></div><div class="tiny muted"><?=e(function_exists('mb_substr')?mb_substr($t['body'],0,110,'UTF-8'):substr($t['body'],0,110))?>…</div></td>
        <td><?= $t['space']==='students'?'🎓 Học viên':'👩‍🏫 Giảng viên' ?></td>
        <td><?=e($t['author_name'])?></td><td><?=(int)$t['reply_count']?></td>
        <td><?=status_badge($t['status'])?> <?php if((int)$t['is_pinned']===1): ?><span class="tag warn">Đã ghim</span><?php endif; ?></td>
        <td><div class="community-admin-actions">
          <form method="post" action="/action.php"><?=csrf_field()?><input type="hidden" name="action" value="admin_community_moderate"><input type="hidden" name="target_type" value="topic"><input type="hidden" name="target_id" value="<?=e($t['id'])?>"><input type="hidden" name="return" value="/admin/admin_community.php?space=<?=e($spaceFilter)?>"><button class="btn sm <?=$t['status']==='active'?'danger':'alt'?>" name="mode" value="<?=$t['status']==='active'?'hide':'show'?>"><?=$t['status']==='active'?'Ẩn':'Hiện lại'?></button></form>
          <form method="post" action="/action.php"><?=csrf_field()?><input type="hidden" name="action" value="admin_community_moderate"><input type="hidden" name="target_type" value="topic"><input type="hidden" name="target_id" value="<?=e($t['id'])?>"><input type="hidden" name="return" value="/admin/admin_community.php?space=<?=e($spaceFilter)?>"><button class="btn sm gray" name="mode" value="<?=$t['is_pinned']?'unpin':'pin'?>"><?=$t['is_pinned']?'Bỏ ghim':'Ghim'?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if(!$topics): ?><tr><td colspan="6" class="muted">Chưa có chủ đề trong không gian này.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="section-title"><h2>Báo cáo nội dung</h2><span class="tiny muted">Các báo cáo chưa được xử lý</span></div>
<div class="stack">
  <?php foreach($reports as $report): ?>
    <article class="card community-report-card">
      <div class="flex-between">
        <div><span class="tag warn">Chờ xử lý</span> <span class="tag"><?=$report['space']==='students'?'Hội đàm học viên':'Cộng đồng giảng viên'?></span></div>
        <span class="tiny muted"><?=e(date('d/m/Y H:i',strtotime($report['created_at'])))?></span>
      </div>
      <h3><?=e($report['target_title']??'Nội dung không còn tồn tại')?></h3>
      <p class="small muted">Người báo cáo: <?=e($report['reporter_name'])?> · Loại: <?=e($report['target_type'])?></p>
      <div class="community-report-reason"><strong>Lý do:</strong> <?=e($report['reason'])?></div>
      <p class="small"><?=nl2br(e(function_exists('mb_substr')?mb_substr((string)$report['target_body'],0,400,'UTF-8'):substr((string)$report['target_body'],0,400)))?></p>
      <div class="community-admin-actions">
        <?php if($report['target_status']==='active'): ?>
          <form method="post" action="/action.php"><?=csrf_field()?><input type="hidden" name="action" value="admin_community_moderate"><input type="hidden" name="target_type" value="<?=e($report['target_type'])?>"><input type="hidden" name="target_id" value="<?=e($report['target_id'])?>"><input type="hidden" name="return" value="/admin/admin_community.php?space=<?=e($spaceFilter)?>"><button class="btn danger sm" name="mode" value="hide">Ẩn nội dung bị báo cáo</button></form>
        <?php endif; ?>
        <form method="post" action="/action.php" class="community-resolve-form"><?=csrf_field()?><input type="hidden" name="action" value="admin_community_resolve_report"><input type="hidden" name="report_id" value="<?=e($report['id'])?>"><input type="hidden" name="return" value="/admin/admin_community.php?space=<?=e($spaceFilter)?>"><input class="input" name="admin_note" maxlength="500" placeholder="Ghi chú xử lý (không bắt buộc)"><button class="btn sm">Đánh dấu đã xử lý</button></form>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if(!$reports): ?><div class="card empty">Không có báo cáo nào đang chờ xử lý.</div><?php endif; ?>
</div>
<?php layout_end(); ?>
