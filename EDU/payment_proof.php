<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$admin=require_role(['admin']);
// Tệp ảnh/PDF không được đi qua bộ lọc HTML rewrite của chế độ cài thư mục con.
if (ob_get_level() > 0) ob_end_clean();
$orderId=trim((string)($_GET['order']??''));
$order=one('SELECT payment_proof_path FROM orders WHERE id=?',[$orderId]);
if(!$order || empty($order['payment_proof_path'])){http_response_code(404);exit('Không tìm thấy biên lai.');}
$filename=basename((string)$order['payment_proof_path']);
$file=__DIR__.'/storage/payment_proofs/'.$filename;
if(!is_file($file)){http_response_code(404);exit('Tệp biên lai không còn tồn tại.');}
$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($file);
$allowed=['image/jpeg','image/png','image/webp','application/pdf'];
if(!in_array($mime,$allowed,true)){http_response_code(415);exit('Định dạng tệp không được hỗ trợ.');}
header('Content-Type: '.$mime);header('Content-Length: '.(string)filesize($file));header('Content-Disposition: inline; filename="payment-proof-'.$orderId.'.'.pathinfo($filename,PATHINFO_EXTENSION).'"');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');readfile($file);exit;
