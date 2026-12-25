<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
$config = require __DIR__ . '/../config.php';

// Tự nhận diện thư mục cài đặt để hỗ trợ cả htdocs/EduFlow và cài trực tiếp trong htdocs.
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$appRoot = realpath(__DIR__ . '/..') ?: '';
$docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
$appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
$basePath = '';
if ($docNorm !== '' && $appNorm !== '') {
    $prefix = strtolower($docNorm . '/');
    if (strtolower($appNorm) === strtolower($docNorm)) {
        $basePath = '';
    } elseif (str_starts_with(strtolower($appNorm . '/'), $prefix)) {
        $basePath = '/' . trim(substr($appNorm, strlen($docNorm)), '/');
    }
}
if (!defined('APP_BASE_PATH')) define('APP_BASE_PATH', $basePath);

// Rewrite URL gốc trong HTML sang đúng thư mục cài đặt con.
if (APP_BASE_PATH !== '') {
    ob_start(static function (string $html): string {
        $base = APP_BASE_PATH;
        $pattern = "/\\b(href|src|action|poster|formaction)=([\"'])(\\/(?!\\/)[^\"']*)\\2/i";
        return preg_replace_callback($pattern, static function (array $m) use ($base): string {
            $path = $m[3];
            if ($path === $base || str_starts_with($path, $base . '/')) return $m[0];
            return $m[1] . '=' . $m[2] . $base . $path . $m[2];
        }, $html) ?? $html;
    });
}

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($config['secure_cookies']));
session_name('eduflow_session');
$cookiePath = APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/';
session_set_cookie_params(['lifetime'=>0,'path'=>$cookiePath,'secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/engagement.php';
try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']);
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    // Fail with a repair instruction instead of an uncaught missing-column error.
    $schemaCheck = $pdo->query("SELECT COUNT(DISTINCT TABLE_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('questions','attempts') AND COLUMN_NAME = 'chapter_id'");
    if ((int)$schemaCheck->fetchColumn() !== 2) {
        http_response_code(503);
        echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Cần cập nhật EduFlow</title><body style="font:16px Arial;padding:40px;max-width:760px;margin:auto"><h1>Cần cập nhật cơ sở dữ liệu EduFlow</h1><p>Database hiện tại chưa có cột chapter_id trong questions hoặc attempts. Hãy sao lưu database, bật MySQL và chạy <code>CAP_NHAT_DATABASE.bat</code> trong thư mục dự án, hoặc chạy <code>php install.php</code> từ Terminal. Sau khi cập nhật thành công, tải lại trang.</p></body></html>';
        exit;
    }
    $emailTables=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('email_outbox','email_codes','email_verifications')")->fetchColumn();
    if($emailTables!==3){http_response_code(503);exit('Cần cập nhật email: hãy chạy CAP_NHAT_EMAIL.bat trong thư mục EduFlow.');}
    if(!(int)$pdo->query("SELECT COUNT(*) FROM settings WHERE `key`='engagement_v1'")->fetchColumn()){http_response_code(503);exit('Cần cập nhật ưu đãi: chạy CAP_NHAT_UU_DAI.bat trong thư mục EduFlow.');}
    $currentUser = null;
    if (!empty($_SESSION['user_id'])) $currentUser = one("SELECT id,name,email,role,status,phone,bio,birth_date,gender,address,avatar,notify_email,notify_courses,created_at FROM users WHERE id=? AND status='active' LIMIT 1", [$_SESSION['user_id']]);
    if($currentUser){$hash=(string)scalar('SELECT password_hash FROM users WHERE id=?',[$currentUser['id']]);if(!hash_equals(hash('sha256',$hash),(string)($_SESSION['password_stamp']??''))||email_needs_verification($currentUser['id']))$currentUser=null;}
    if (!$currentUser) unset($_SESSION['user_id'],$_SESSION['password_stamp']);
    if($currentUser && $currentUser['role']==='student' && PHP_SAPI!=='cli' && basename($_SERVER['SCRIPT_NAME']??'')!=='notification_count.php')issue_student_coupon($currentUser['id'],'loyalty');
    // Only send newly queued messages after the request's transaction is committed.
    if(PHP_SAPI!=='cli')register_shutdown_function(static function(){
        if(empty($GLOBALS['email_new_ids'])||db()->inTransaction())return;
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
        ignore_user_abort(true);
        try{email_process((int)$GLOBALS['email_new_ids'][0]);}catch(Throwable $e){error_log('EduFlow: email delivery worker failed');}
    });
} catch (Throwable $ex) {
    http_response_code(503);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>EduFlow chưa sẵn sàng</title><body style="font:16px Arial;padding:40px;max-width:760px;margin:auto"><h1>Không kết nối được MySQL</h1><p>Hãy bật MySQL trong XAMPP/Laragon, kiểm tra <code>config.php</code> và chạy <code>php install.php</code>.</p><p>Chi tiết: '.htmlspecialchars($ex->getMessage(),ENT_QUOTES,'UTF-8').'</p></body></html>';
    exit;
}
