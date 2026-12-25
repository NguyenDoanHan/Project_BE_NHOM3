<?php
$u = require_login();
$orderId = trim((string)($_GET['order'] ?? ''));
$courseId = trim((string)($_GET['course'] ?? ''));
$order = null; $course = null; $qrUrl = '';
if ($orderId !== '') {
    $order = one('SELECT o.*,c.title course_title,c.cover course_cover,c.price course_price FROM orders o JOIN courses c ON c.id=o.course_id WHERE o.id=? AND o.user_id=?', [$orderId,$u['id']]);
    if (!$order) { http_response_code(404); exit('Không tìm thấy đơn thanh toán.'); }
    if (empty($order['transfer_code'])) { $code = new_transfer_code(); q('UPDATE orders SET transfer_code=? WHERE id=? AND transfer_code IS NULL',[$code,$order['id']]); $order['transfer_code'] = (string)scalar('SELECT transfer_code FROM orders WHERE id=?',[$order['id']]); }
    $bankCode = strtoupper(setting('paymentBankCode'));
    $accountNo = preg_replace('/\s+/', '', setting('paymentAccountNo'));
    $accountName = setting('paymentAccountName');
    if ($bankCode !== '' && $accountNo !== '' && $accountName !== '') {
        $qrUrl = 'https://img.vietqr.io/image/'.rawurlencode($bankCode).'-'.rawurlencode($accountNo).'-compact2.png?amount='.(int)$order['amount'].'&addInfo='.rawurlencode($order['transfer_code']).'&accountName='.rawurlencode($accountName);
    }
} else {
    $course = course_row($courseId, true);
    if (!$course) { http_response_code(404); exit('Không tìm thấy khóa học.'); }
    if ((int)$course['price'] === 0) redirect('/course_detail.php?id='.rawurlencode($courseId));
    if (is_enrolled($u['id'],$courseId)) redirect('/my_courses.php');
    $existing=one("SELECT id FROM orders WHERE user_id=? AND course_id=? AND status='pending' ORDER BY created_at DESC LIMIT 1",[$u['id'],$courseId]);
    if($existing)redirect('/checkout.php?order='.rawurlencode($existing['id']));
    $coupons=available_coupons($u['id']);
}
layout_start('Thanh toán khóa học','student');
page_head($order ? 'Thông tin thanh toán' : 'Đăng ký khóa học', $order ? 'Chuyển khoản đúng số tiền và nội dung để Admin đối soát.' : 'Tạo đơn hàng trước, sau đó chuyển khoản theo mã đơn riêng.');
?>
<?php if (!$order): ?>
<div class="wide-narrow"><div class="card">
  <span class="tag">ĐƠN THANH TOÁN</span><h2><?=e($course['title'])?></h2>
  <p class="muted">Giảng viên: <?=e($course['instructor_name']??'EduFlow')?></p>
  <div class="flex-between"><span>Học phí cần thanh toán</span><strong class="course-price"><?=e(money($course['price']))?></strong></div>
  <div class="hr"></div>
  <p>Nhấn nút bên dưới để tạo đơn hàng. Hệ thống sẽ cấp mã chuyển khoản riêng cho đơn của bạn.</p>
  <form method="post" action="/action.php"><?=csrf_field()?>
    <input type="hidden" name="action" value="create_order"><input type="hidden" name="course_id" value="<?=e($courseId)?>">
    <div class="form-row"><label for="coupon">Mã giảm giá (không bắt buộc)</label><select id="coupon" name="coupon_code"><option value="" data-percent="0">Không sử dụng mã</option><?php foreach($coupons as $cp): ?><option value="<?=e($cp['code'])?>" data-percent="<?=(int)$cp['percent_off']?>"><?=e($cp['code'])?> — giảm <?=(int)$cp['percent_off']?>% (đến <?=e(date('d/m/Y',strtotime($cp['expires_at'])))?>)</option><?php endforeach; ?></select></div>
    <div class="flex-between"><span>Giảm giá dự kiến</span><strong id="discount-preview">0 ₫</strong></div><div class="flex-between"><span>Thành tiền</span><strong class="course-price" id="total-preview"><?=e(money($course['price']))?></strong></div><div class="hr"></div>
    <?php if(!$coupons): ?><p class="tiny muted">Bạn chưa có mã ưu đãi khả dụng.</p><?php endif; ?>
    <button class="btn">Tạo đơn và xem thông tin chuyển khoản</button>
    <script>(()=>{const select=document.getElementById('coupon'),price=<?=(int)$course['price']?>,fmt=new Intl.NumberFormat('vi-VN');select.addEventListener('change',()=>{const percent=Number(select.selectedOptions[0].dataset.percent),discount=Math.min(price-1,Math.floor(price*percent/100));document.getElementById('discount-preview').textContent=fmt.format(discount)+' ₫';document.getElementById('total-preview').textContent=fmt.format(price-discount)+' ₫';});})();</script>
  </form>
</div></div>
<?php else: ?>
<div class="payment-layout">
  <section class="stack">
    <div class="card payment-order-card">
      <div class="flex-between"><span class="tag">MÃ ĐƠN HÀNG</span><?= $order['status']==='approved'?'<span class="tag good">Đã xác nhận thanh toán</span>':($order['status']==='rejected'?'<span class="tag bad">Đơn bị từ chối</span>':'<span class="tag warn">Chờ xác nhận</span>') ?></div>
      <div class="payment-code-row"><strong><?=e($order['transfer_code'])?></strong><button class="btn gray sm" type="button" data-copy="<?=e($order['transfer_code'])?>">Sao chép mã</button></div>
      <h2><?=e($order['course_title'])?></h2>
      <?php if((int)$order['discount_amount']>0): ?><div class="flex-between"><span>Học phí trước ưu đãi</span><strong><?=e(money((int)$order['amount']+(int)$order['discount_amount']))?></strong></div><div class="flex-between"><span>Mã <?=e($order['coupon_code'])?></span><strong class="success-text">−<?=e(money($order['discount_amount']))?></strong></div><?php endif; ?>
      <div class="flex-between"><span>Số tiền cần chuyển</span><strong class="payment-amount"><?=e(money($order['amount']))?></strong></div>
      <p class="tiny muted">Ngày tạo đơn: <?=e(date('d/m/Y H:i',strtotime($order['created_at'])))?></p>
    </div>
    <div class="card">
      <h2>1. Thông tin chuyển khoản</h2>
      <?php if ($qrUrl !== ''): ?>
        <div class="payment-bank-grid"><div class="payment-qr"><img src="<?=e($qrUrl)?>" alt="Mã QR thanh toán EduFlow"><p class="tiny muted">Quét QR bằng ứng dụng ngân hàng</p></div><div class="payment-bank-details">
          <div><span>Ngân hàng</span><strong><?=e($bankCode)?></strong></div>
          <div><span>Số tài khoản</span><strong><?=e($accountNo)?></strong></div>
          <div><span>Chủ tài khoản</span><strong><?=e($accountName)?></strong></div>
          <div><span>Số tiền</span><strong><?=e(number_format((int)$order['amount'],0,',','.'))?> ₫</strong></div>
          <div class="payment-transfer-content"><span>Nội dung chuyển khoản – bắt buộc chính xác</span><strong><?=e($order['transfer_code'])?></strong><button type="button" class="btn gray sm" data-copy="<?=e($order['transfer_code'])?>">Sao chép nội dung</button></div>
        </div></div>
      <?php else: ?>
        <div class="banner warn">EduFlow chưa được cấu hình tài khoản nhận tiền. Vui lòng liên hệ Admin hoặc chờ Admin cập nhật thông tin ngân hàng trong mục Cài đặt.</div>
      <?php endif; ?>
      <?php if (setting('paymentInstructions') !== ''): ?><div class="payment-admin-instructions"><strong>Lưu ý từ EduFlow</strong><p><?=nl2br(e(setting('paymentInstructions')))?></p></div><?php endif; ?>
      <ol class="payment-steps"><li>Chuyển đúng số tiền hiển thị.</li><li>Giữ nguyên nội dung chuyển khoản là mã đơn <strong><?=e($order['transfer_code'])?></strong>.</li><li>Chỉ gửi minh chứng sau khi ứng dụng ngân hàng báo giao dịch thành công.</li></ol>
    </div>
    <div class="card">
      <h2>2. Gửi minh chứng thanh toán</h2>
      <?php if ($order['status']==='approved'): ?>
        <div class="banner success">Thanh toán đã được Admin xác minh. Khóa học đã được mở trong mục Khóa học của tôi.</div>
        <p class="small">Mã giao dịch Admin đối chiếu: <strong><?=e($order['verified_transaction_id']??'—')?></strong></p>
        <a class="btn" href="/my_courses.php">Vào khóa học</a>
      <?php elseif ($order['status']==='rejected'): ?>
        <div class="banner">Đơn bị từ chối. Lý do: <?=e($order['admin_note']?:'Vui lòng liên hệ hỗ trợ.')?></div>
      <?php elseif (!empty($order['payment_proof_path'])): ?>
        <div class="banner success">Bạn đã gửi minh chứng lúc <?=e(date('d/m/Y H:i',strtotime($order['proof_uploaded_at'])))?>. Đơn đang chờ Admin đối chiếu với tài khoản ngân hàng.</div>
        <div class="payment-submitted-meta"><div><span>Người chuyển khoản</span><strong><?=e($order['payer_name']?:'—')?></strong></div><div><span>Mã giao dịch bạn cung cấp</span><strong><?=e($order['bank_transaction_id']?:'—')?></strong></div><div><span>Thời gian chuyển</span><strong><?=e($order['paid_at']?date('d/m/Y H:i',strtotime($order['paid_at'])):'—')?></strong></div></div>
        <p class="tiny muted">Nếu nhập sai thông tin hoặc tải nhầm biên lai, bạn có thể gửi lại minh chứng bên dưới khi đơn vẫn đang chờ xử lý.</p>
      <?php else: ?>
        <p class="muted small">Sau khi chuyển khoản, nhập thông tin người chuyển, mã giao dịch hiển thị trên biên lai và tải ảnh/PDF biên lai.</p>
      <?php endif; ?>
      <?php if ($order['status']==='pending'): ?>
      <form method="post" action="/action.php" enctype="multipart/form-data" class="payment-proof-form">
        <?=csrf_field()?> <input type="hidden" name="action" value="upload_payment_proof"><input type="hidden" name="order_id" value="<?=e($order['id'])?>">
        <div class="form-row"><label>Tên người chuyển khoản *</label><input class="input" name="payer_name" maxlength="120" value="<?=e($order['payer_name']??'')?>" placeholder="Tên chủ tài khoản đã chuyển" required></div>
        <div class="form-row"><label>Mã giao dịch trên biên lai *</label><input class="input" name="bank_transaction_id" maxlength="120" value="<?=e($order['bank_transaction_id']??'')?>" placeholder="Mã tham chiếu / mã giao dịch ngân hàng" required></div>
        <div class="form-row"><label>Thời gian chuyển khoản</label><input class="input" type="datetime-local" name="paid_at" value="<?=e(!empty($order['paid_at'])?date('Y-m-d\TH:i',strtotime($order['paid_at'])):'')?>"></div>
        <div class="form-row"><label>Biên lai chuyển khoản * (JPG, PNG, WEBP hoặc PDF; tối đa 5 MB)</label><input class="input" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
        <button class="btn">Gửi minh chứng để Admin đối chiếu</button>
      </form>
      <?php endif; ?>
    </div>
  </section>
  <aside class="stack"><div class="card"><h3>Trạng thái xử lý</h3>
    <ol class="payment-timeline"><li class="done">Đã tạo đơn hàng</li><li class="<?=!empty($order['payment_proof_path'])?'done':''?>">Đã gửi minh chứng <?=!empty($order['proof_uploaded_at'])?'· '.e(date('d/m H:i',strtotime($order['proof_uploaded_at']))):''?></li><li class="<?=$order['status']==='approved'?'done':''?>">Admin đối chiếu tiền thực nhận</li><li class="<?=$order['status']==='approved'?'done':''?>">Mở khóa khóa học</li></ol>
  </div><div class="card"><h3>Vì sao cần mã đơn?</h3><p class="small muted">Mã <?=e($order['transfer_code'])?> giúp Admin tìm đúng khoản tiền trong sao kê và tránh nhầm lẫn khi nhiều học viên chuyển cùng số tiền.</p><a class="btn alt full" href="/checkout_success.php">Xem tất cả đơn hàng</a></div></aside>
</div>
<?php endif; ?>
<?php layout_end(); ?>
