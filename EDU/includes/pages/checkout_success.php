<?php
$u=require_login();
$orders=all('SELECT o.*,c.title course_title FROM orders o JOIN courses c ON c.id=o.course_id WHERE o.user_id=? ORDER BY o.created_at DESC',[$u['id']]);
layout_start('Đơn đăng ký','student'); page_head('Đơn đăng ký khóa học','Theo dõi thanh toán và trạng thái mở khóa từng khóa học.');
?>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Khóa học / Mã đơn</th><th>Số tiền</th><th>Ngày tạo</th><th>Trạng thái thanh toán</th><th>Ghi chú Admin</th><th></th></tr></thead><tbody>
<?php foreach($orders as $o): ?>
<tr><td><strong><?=e($o['course_title'])?></strong><div class="tiny muted">Mã: <?=e($o['transfer_code']?:'Chưa cấp')?></div></td><td><?=e(money($o['amount']))?></td><td><?=e(date('d/m/Y H:i',strtotime($o['created_at'])))?></td>
<td><?php if($o['status']==='approved'): ?><span class="tag good">Đã xác nhận – đã mở khóa</span><?php elseif($o['status']==='rejected'): ?><span class="tag bad">Bị từ chối</span><?php elseif(!empty($o['payment_proof_path'])): ?><span class="tag warn">Đã gửi minh chứng – chờ đối soát</span><?php else: ?><span class="tag warn">Chưa thanh toán / chưa gửi minh chứng</span><?php endif; ?></td>
<td><?=e($o['admin_note']?:'—')?></td><td><?php if($o['status']==='pending'): ?><a class="btn alt sm" href="/checkout.php?order=<?=rawurlencode($o['id'])?>"><?=!empty($o['payment_proof_path'])?'Xem trạng thái':'Thanh toán'?></a><?php elseif($o['status']==='approved'): ?><a class="btn sm" href="/my_courses.php">Vào học</a><?php endif; ?></td></tr>
<?php endforeach; if(!$orders): ?><tr><td colspan="6" class="muted">Bạn chưa có đơn đăng ký trả phí nào.</td></tr><?php endif; ?>
</tbody></table></div><p class="hint" style="margin-top:12px">EduFlow chỉ mở khóa khi Admin đối chiếu được tiền thực nhận trên tài khoản ngân hàng. Ảnh biên lai không tự động xác nhận thanh toán.</p></div>
<?php layout_end(); ?>
