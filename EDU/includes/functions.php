<?php
declare(strict_types=1);

function db(): PDO { global $pdo; return $pdo; }
function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(int|float|string|null $value): string { return ((int)$value) === 0 ? 'Miễn phí' : number_format((int)$value, 0, ',', '.') . ' ₫'; }
function now_sql(): string { return date('Y-m-d H:i:s'); }
function id_new(string $prefix = ''): string { return $prefix . bin2hex(random_bytes(10)); }
function new_transfer_code(): string { do { $code = 'EF' . date('ymd') . strtoupper(bin2hex(random_bytes(3))); } while (scalar('SELECT 1 FROM orders WHERE transfer_code=?', [$code])); return $code; }
function q(string $sql, array $params = []): PDOStatement { $st = db()->prepare($sql); $st->execute(array_values($params)); return $st; }
function one(string $sql, array $params = []): ?array { $row = q($sql, $params)->fetch(); return $row ?: null; }
function all(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function scalar(string $sql, array $params = []): mixed { return q($sql, $params)->fetchColumn(); }
function current_user(): ?array { global $currentUser; return $currentUser; }
function app_url(string $path): string {
    if (preg_match('~^(?:https?:)?//~i', $path)) return $path;
    if ($path === '' || $path[0] !== '/') $path = '/' . $path;
    $base = defined('APP_BASE_PATH') ? APP_BASE_PATH : '';
    if ($base !== '' && $path !== $base && !str_starts_with($path, $base . '/')) return $base . $path;
    return $path;
}
function redirect(string $url): never {
    if (!str_starts_with($url, '/') || str_starts_with($url, '//')) $url = '/index.php';
    $url = app_url($url);
    header('Location: ' . $url);
    exit;
}
function safe_return_url(?string $url, string $fallback = '/index.php'): string {
    $url = trim((string)$url);
    if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, "\r") || str_contains($url, "\n")) return $fallback;
    return $url;
}
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type, 'message'=>$message]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return is_array($f) ? $f : null; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $sent = (string)($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) { http_response_code(419); exit('Phiên làm việc hết hạn. Vui lòng quay lại và thử lại.'); }
}
function require_login(): array { $u = current_user(); if (!$u) { redirect('/auth.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/index.php')); } return $u; }
function require_role(array $roles): array { $u = require_login(); if (!in_array($u['role'], $roles, true) && $u['role'] !== 'admin') { http_response_code(403); exit('Bạn không có quyền truy cập chức năng này.'); } return $u; }
function audit(?array $user, string $action, string $target = ''): void { $target = function_exists('mb_substr') ? mb_substr($target,0,180,'UTF-8') : substr($target,0,180); q('INSERT INTO audit_logs (actor_id,action,target,created_at) VALUES (?,?,?,?)', [$user['id'] ?? null, $action, $target, now_sql()]); }
function notice(string $userId, string $title, string $body, string $kind='notice'): void { q('INSERT INTO notices (id,user_id,title,body,is_read,created_at) VALUES (?,?,?,?,0,?)', [id_new('n'),$userId,$title,$body,now_sql()]); try { email_queue($userId,$title,$body,$kind); } catch(Throwable $ex) { error_log('EduFlow: cannot queue email'); } }
function setting(string $key, string $default = ''): string { return (string)(scalar('SELECT `value` FROM settings WHERE `key`=?', [$key]) ?: $default); }
function course_row(string $id, bool $approvedOnly = true): ?array {
    $sql = "SELECT c.*,COALESCE(u.name,c.instructor_name) instructor_name,(SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id) student_count,(SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.course_id=c.id AND r.hidden=0) avg_rating FROM courses c LEFT JOIN users u ON u.id=c.instructor_id WHERE c.id=?";
    if ($approvedOnly) $sql .= " AND c.status='approved'";
    return one($sql, [$id]);
}
function can_manage_course(array $user, array $course): bool { return $user['role'] === 'admin' || ($user['role'] === 'instructor' && $course['instructor_id'] === $user['id']); }
function is_enrolled(string $userId, string $courseId): bool { return (bool)scalar('SELECT 1 FROM enrollments WHERE user_id=? AND course_id=?', [$userId,$courseId]); }
function course_lessons(string $courseId): array { return all('SELECT l.*,ch.title chapter_title,ch.id chapter_id FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE ch.course_id=? ORDER BY ch.position,ch.id,l.position,l.id', [$courseId]); }
function course_progress(string $userId, string $courseId): array {
    $total = (int)scalar('SELECT COUNT(*) FROM lessons l JOIN chapters ch ON ch.id=l.chapter_id WHERE ch.course_id=?', [$courseId]);
    $done = (int)scalar('SELECT COUNT(*) FROM progress p JOIN lessons l ON l.id=p.lesson_id JOIN chapters ch ON ch.id=l.chapter_id WHERE ch.course_id=? AND p.user_id=?', [$courseId,$userId]);
    return ['total'=>$total,'done'=>$done,'percent'=>$total ? (int)round($done/$total*100) : 0];
}
function issue_certificate(string $userId, string $courseId): void {
    if (!is_enrolled($userId,$courseId) || scalar('SELECT 1 FROM certificates WHERE user_id=? AND course_id=?',[$userId,$courseId])) return;
    $progress = course_progress($userId,$courseId);
    if ($progress['total'] < 1 || $progress['done'] < $progress['total']) return;
    foreach (all('SELECT DISTINCT chapter_id FROM questions WHERE course_id=?',[$courseId]) as $group) {
        $chapter=$group['chapter_id'];
        if (!scalar('SELECT 1 FROM attempts WHERE user_id=? AND course_id=? AND passed=1 AND '.($chapter===null?'chapter_id IS NULL':'chapter_id=?'), $chapter===null?[$userId,$courseId]:[$userId,$courseId,$chapter])) return;
    }
    if(!q('INSERT IGNORE INTO certificates (id,user_id,course_id,issued_at) VALUES (?,?,?,?)',[id_new('cert'),$userId,$courseId,now_sql()])->rowCount())return;
    notice($userId,'Chúc mừng! Bạn nhận được chứng chỉ','Bạn đã hoàn thành khóa học. Xem tại mục Chứng chỉ.');
}
function status_badge(string $status): string {
    $labels = ['approved'=>'Đã duyệt','pending'=>'Chờ duyệt','rejected'=>'Từ chối','hidden'=>'Đã ẩn','active'=>'Hoạt động','locked'=>'Đã khóa','open'=>'Đang xử lý','closed'=>'Đã xử lý','enrolled'=>'Đã đăng ký'];
    $cls = in_array($status,['approved','active','enrolled'],true) ? 'good' : ($status==='pending'||$status==='open' ? 'warn' : (in_array($status,['rejected','hidden','locked'],true) ? 'bad' : 'gray'));
    return '<span class="tag '.$cls.'">'.e($labels[$status] ?? $status).'</span>';
}
function course_card(array $c): string {
    $cover = $c['cover'] ?: '/assets/covers/ai.svg';
    if (!str_starts_with($cover,'/') && !str_starts_with($cover,'http')) $cover = '/' . $cover;
    $oldPrice = ((int)($c['original_price'] ?? 0) > (int)$c['price']) ? '<br><small class="muted"><s>'.e(money($c['original_price'])).'</s></small>' : '';
    return '<article class="card course-card"><a href="/course_detail.php?id='.rawurlencode($c['id']).'"><img class="cover" src="'.e($cover).'" alt="Ảnh bìa khóa học"></a><div class="course-body"><div class="flex-between"><span class="tag">'.e($c['category']).'</span><span class="tiny muted">'.e($c['level']).'</span></div><a href="/course_detail.php?id='.rawurlencode($c['id']).'"><h3>'.e($c['title']).'</h3></a><p class="tiny muted">'.e($c['instructor_name'] ?? 'Đội ngũ EduFlow').'</p><div class="course-meta"><span>⭐ '.e($c['avg_rating'] ?: 'Chưa có đánh giá').'</span><span>👥 '.(int)($c['student_count'] ?? 0).' học viên</span></div><div class="course-foot"><span><span class="course-price">'.e(money($c['price'])).'</span>'.$oldPrice.'</span><a class="btn sm" href="/course_detail.php?id='.rawurlencode($c['id']).'">Xem chi tiết →</a></div></div></article>';
}

function page_head(string $title, string $desc = '', string $right = ''): void {
    echo '<div class="head"><div><h1>'.e($title).'</h1><p class="lead">'.e($desc).'</p></div>'.$right.'</div>';
}
function layout_start(string $title, string $role = 'student'): void {
    $u = current_user();
    $menus = [
      'student'=>[['Tổng quan','/index.php','🏠'],['Khám phá khóa học','/courses.php','📚'],['Khóa học của tôi','/my_courses.php','🎓'],['Yêu thích','/favorites.php','♡'],['Bài kiểm tra','/quiz.php','📝'],['Chứng chỉ','/certificates.php','🏅'],['Đơn đăng ký','/checkout_success.php','🛒'],['Đánh giá','/review.php','⭐'],['Thông báo','/notifications.php','🔔'],['Hội đàm học viên','/community.php?space=students','💬'],['Hồ sơ','/profile.php','👤'],['Hỗ trợ','/support.php','💬']],
      'instructor'=>[['Tổng quan','/instructor/instructor_dashboard.php','🏠'],['Tạo khóa học','/instructor/course_create.php','➕'],['Quản lý khóa học','/instructor/course_manage.php','📚'],['Chương & bài giảng','/instructor/lecture_manage.php','🎬'],['Danh sách học viên','/instructor/students_list.php','👥'],['Cộng đồng giảng viên','/community.php?space=instructors','💬'],['Hồ sơ','/instructor/instructor_profile.php','👤']],
      'admin'=>[['Tổng quan','/admin/admin_dashboard.php','📊'],['Khóa học','/admin/admin_courses.php','📚'],['Đơn thanh toán','/admin/admin_orders.php','💳'],['Tài khoản','/admin/admin_users.php','👥'],['Giảng viên','/admin/admin_instructors.php','🧑‍🏫'],['Đánh giá','/admin/admin_reviews.php','⭐'],['Yêu cầu hỗ trợ','/admin/admin_support.php','💬'],['Quản lý hội đàm','/admin/admin_community.php','🗣️'],['Cài đặt','/admin/admin_settings.php','⚙️'],['Nhật ký','/admin/admin_logs.php','🗂️']]
    ];
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''; if (defined('APP_BASE_PATH') && APP_BASE_PATH !== '' && str_starts_with($path, APP_BASE_PATH)) $path = substr($path, strlen(APP_BASE_PATH)) ?: '/';
    $roleLabel = $role==='admin'?'Quản trị viên':($role==='instructor'?'Giảng viên':'Học viên');
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#6057e8"><title>'.e($title).' | '.e(setting('siteName','EduFlow LMS')).'</title><link rel="stylesheet" href="/assets/app.css"></head><body><div class="app"><aside class="side" id="sidebar"><a href="/portal.php" class="brand"><span class="brandicon">'.(setting('siteLogo')?'<img src="'.e(setting('siteLogo')).'" alt="Logo" style="width:100%;height:100%;object-fit:contain">':'✦').'</span><span>'.e(setting('siteName','EduFlow')).'</span></a><div class="navgroup">'.e(strtoupper($roleLabel)).'</div>';
    $unread = $u && $role==='student' ? unread_count($u['id']) : 0;
    foreach ($menus[$role] as [$label,$href,$ico]) { $hrefPath = app_url(parse_url($href, PHP_URL_PATH) ?: $href); echo '<a class="navitem '.($path===$hrefPath?'selected':''). '" href="'.e($href).'"><span class="navicon">'.$ico.'</span>'.e($label).($href==='/notifications.php'?unread_badge($unread):'').'</a>'; }
    echo '<div class="sidefoot"><a class="navitem" href="/portal.php">🌐 Cổng chung</a>';
    if ($u && $u['role'] !== $role) echo '<a class="navitem" href="'.($u['role']==='admin'?'/admin/admin_dashboard.php':($u['role']==='instructor'?'/instructor/instructor_dashboard.php':'/index.php')).'">🔄 Vai trò của tôi</a>';
    echo '<form method="post" action="/action.php" style="margin:0">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="navitem" style="background:transparent;border:0;width:100%;text-align:left">🚪 Đăng xuất</button></form><div class="sidebarinfo">Dữ liệu được lưu trên máy chủ EduFlow.</div></div></aside><div class="main"><header class="top"><div class="flex"><button class="menu-btn" type="button" data-menu>☰</button><div><div class="tiny">EduFlow / '.e($roleLabel).'</div><h3>'.e($title).'</h3></div></div><div class="flex">'.($u&&$role==='student'?'<a class="notification-bell" href="/notifications.php" aria-label="Thông báo" data-notification-endpoint="'.e(app_url('/notification_count.php')).'">🔔'.unread_badge($unread).'</a>':'').'<a href="'.($role==='instructor'?'/instructor/instructor_profile.php':'/profile.php').'" class="avatar">'.(!empty($u['avatar'])?'<img src="'.e($u['avatar']).'" alt="Ảnh đại diện" style="width:100%;height:100%;object-fit:cover;border-radius:50%">':e(function_exists('mb_strtoupper') ? mb_strtoupper(function_exists('mb_substr') ? mb_substr($u['name'] ?? 'U',0,1,'UTF-8') : substr($u['name'] ?? 'U',0,1),'UTF-8') : strtoupper(substr($u['name'] ?? 'U',0,1)))).'</a><div><strong>'.e($u['name'] ?? 'Tài khoản').'</strong><div class="tiny muted">'.e($roleLabel).'</div></div></div></header><main class="page">';
    if (setting('eduflow_demo_v1') !== '') echo '<div class="banner warn" style="margin-bottom:16px"><strong>Dữ liệu mẫu:</strong> Báo cáo bao gồm số liệu mô phỏng; không dùng để đối soát tiền thật.</div>';
    $f = take_flash();
    if ($f) echo '<div class="toast '.($f['type']==='error'?'error':'').'" style="position:static;margin:0 0 18px">'.e($f['message']).'</div>';
}
function layout_end(): void { echo '</main></div></div><script src="/assets/ui.js" defer></script></body></html>'; }
function public_start(string $title): void { echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | EduFlow LMS</title><link rel="stylesheet" href="/assets/app.css"></head><body class="auth-shell">'; $f=take_flash(); if($f) echo '<div class="toast '.($f['type']==='error'?'error':'').'">'.e($f['message']).'</div>'; }
function public_end(): void { echo '<script src="/assets/ui.js" defer></script></body></html>'; }
