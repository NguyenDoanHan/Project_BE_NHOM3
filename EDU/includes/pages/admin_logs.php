<?php
$u=require_role(['admin']); $rows=all('SELECT a.*,COALESCE(u.name,\'Hệ thống\') actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 150');
layout_start('Nhật ký quản trị','admin'); page_head('Nhật ký quản trị','Theo dõi các thao tác quan trọng trong hệ thống.');
?>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Đối tượng</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?=e($r['created_at'])?></td><td><?=e($r['actor_name'])?></td><td><?=e($r['action'])?></td><td><?=e($r['target'])?></td></tr><?php endforeach; if(!$rows): ?><tr><td colspan="4">Chưa có nhật ký.</td></tr><?php endif; ?></tbody></table></div></div>
<?php layout_end(); ?>
