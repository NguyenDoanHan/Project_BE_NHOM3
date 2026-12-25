<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
$pageKey = (string)($GLOBALS['pageKey'] ?? '');
$allowed = [
 'portal','auth','courses','course_detail','student_dashboard','my_courses','favorites','lecture','quiz','certificates','checkout','checkout_success','checkout_failed','review','notifications','profile','support','community',
 'instructor_dashboard','course_create','course_manage','lecture_manage','students_list','instructor_profile',
 'admin_dashboard','admin_courses','admin_orders','admin_users','admin_instructors','admin_reviews','admin_support','admin_settings','admin_logs','admin_community'
];
if (!in_array($pageKey,$allowed,true) || !is_file(__DIR__.'/pages/'.$pageKey.'.php')) { http_response_code(404); exit('Trang không tồn tại.'); }
require __DIR__.'/pages/'.$pageKey.'.php';
