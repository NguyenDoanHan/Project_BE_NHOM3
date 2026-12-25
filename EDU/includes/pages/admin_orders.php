<?php
$u=require_role(['admin']);
$rows=all('SELECT o.*,c.title course_title,u.name user_name,u.email user_email FROM orders o JOIN courses c ON c.id=o.course_id JOIN users u ON u.id=o.user_id ORDER BY CASE WHEN o.status="pending" AND o.payment_proof_path IS NOT NULL THEN 0 WHEN o.status="pending" THEN 1 ELSE 2 END,o.created_at DESC');
$pendingProof=(int)scalar("SELECT COUNT(*) FROM orders WHERE status='pending' AND payment_proof_path IS NOT NULL");
$waiting=(int)scalar("SELECT COUNT(*) FROM orders WHERE status='pending' AND payment_proof_path IS NULL");
$approved=(int)scalar("SELECT COUNT(*) FROM orders WHERE status='approved'");
layout_start('Đơn thanh toán','admin'); page_head('Đối soát thanh toán','Chỉ xác nhận sau khi tiền đã vào tài khoản ngân hàng và mã giao dịch khớp.');
?>
<div class="three payment-admin-stats"><div class="card stat"><div class="caption">Đã gửi biên lai, chờ đối soát</div><div class="metric"><?=$pendingProof?></div></div><div class="card stat"><div class="caption">Chưa có minh chứng</div><div class="metric"><?=$waiting?></div></div><div class="card stat"><div class="caption">Đã xác nhận thanh toán</div><div class="metric"><?=$approved?></div></div></div>
<div class="banner warn payment-admin-warning"><strong>Quy tắc:</strong> Không duyệt chỉ dựa vào ảnh chụp biên lai. Hãy mở ứng dụng ngân hàng/sao kê tài khoản nhận tiền, tìm mã chuyển khoản EduFlow, kiểm tra số tiền và nhập mã giao dịch thực tế ở phần xác nhận.</div>
<div class="stack">
<?php foreach($rows as $o): ?>
<article class="card payment-admin-order">
  <?php if(str_starts_with($o['id'],'demo_order_')): ?><div class="banner warn"><strong>Đơn mẫu</strong> — giao dịch giả lập, không phải khoản tiền thực nhận.</div><?php endif; ?>
  <div class="flex-between"><div><span class="tag">MÃ ĐƠN <?=e($o['transfer_code']?:'Chưa cấp')?></span> <?php if($o['status']==='approved'): ?><span class="tag good">Đã xác nhận</span><?php elseif($o['status']==='rejected'): ?><span class="tag bad">Từ chối</span><?php elseif($o['payment_proof_path']): ?><span class="tag warn">Chờ đối soát</span><?php else: ?><span class="tag gray">Chưa gửi minh chứng</span><?php endif; ?></div><span class="tiny muted"><?=e(date('d/m/Y H:i',strtotime($o['created_at'])))?></span></div>
  <div class="payment-admin-order-grid"><div><span>Học viên</span><strong><?=e($o['user_name'])?></strong><small><?=e($o['user_email'])?></small></div><div><span>Khóa học</span><strong><?=e($o['course_title'])?></strong></div><div><span>Số tiền phải nhận</span><strong class="payment-amount"><?=e(money($o['amount']))?></strong></div></div>
  <?php if($o['payment_proof_path']): ?>
  <div class="payment-proof-details"><div><span>Người chuyển khoản khai báo</span><strong><?=e($o['payer_name']?:'—')?></strong></div><div><span>Mã giao dịch trên biên lai</span><strong><?=e($o['bank_transaction_id']?:'—')?></strong></div><div><span>Thời gian học viên khai báo</span><strong><?=e($o['paid_at']?date('d/m/Y H:i',strtotime($o['paid_at'])):'—')?></strong></div><div><span>Đã tải biên lai lúc</span><strong><?=e($o['proof_uploaded_at']?date('d/m/Y H:i',strtotime($o['proof_uploaded_at'])):'—')?></strong></div><a class="btn alt sm" href="/payment_proof.php?order=<?=rawurlencode($o['id'])?>" target="_blank" rel="noopener">Xem biên lai học viên gửi</a></div>
  <?php else: ?><div class="banner">Học viên chưa gửi biên lai và thông tin giao dịch. Chưa đủ căn cứ để xác minh thanh toán.</div><?php endif; ?>
  <?php if($o['status']==='pending'): ?>
  <form method="post" action="/action.php" class="payment-admin-decision">
    <?=csrf_field()?> <input type="hidden" name="action" value="admin_order_decision"><input type="hidden" name="order_id" value="<?=e($o['id'])?>">
    <div class="form-row"><label>Mã giao dịch thực tế trên sao kê tài khoản nhận tiền (bắt buộc khi duyệt)</label><input class="input" name="verified_transaction_id" maxlength="120" placeholder="Nhập mã giao dịch bạn nhìn thấy trong app ngân hàng" value="<?=e($o['verified_transaction_id']??'')?>" <?=$o['payment_proof_path']?'':'disabled'?>></div>
    <div class="form-row"><label>Ghi chú cho học viên</label><input class="input" name="admin_note" maxlength="500" placeholder="Ví dụ: Đã nhận đủ tiền, giao dịch lúc 09:20..."></div>
    <div class="btnrow"><button class="btn" name="status" value="approved" <?=$o['payment_proof_path']?'':'disabled'?> data-confirm="Bạn đã kiểm tra sao kê và xác nhận tiền thực nhận đúng số tiền đơn hàng?">Xác nhận đã nhận tiền & mở khóa</button><button class="btn danger" name="status" value="rejected" data-confirm="Từ chối đơn thanh toán này?">Từ chối đơn</button></div>
  </form>
  <?php else: ?>
  <div class="payment-verified-note"><strong><?=$o['status']==='approved'?'Thông tin xác nhận':'Lý do xử lý'?></strong><p><?=e($o['admin_note']?:'—')?></p><?php if($o['status']==='approved'): ?><p class="tiny muted">Mã giao dịch Admin đối chiếu: <?=e($o['verified_transaction_id']?:'—')?> · <?=e($o['verified_at']?date('d/m/Y H:i',strtotime($o['verified_at'])):'')?></p><?php endif; ?></div>
  <?php endif; ?>
</article>
<?php endforeach; if(!$rows): ?><div class="card empty">Chưa có đơn thanh toán nào.</div><?php endif; ?>
</div>
<?php layout_end(); ?>
