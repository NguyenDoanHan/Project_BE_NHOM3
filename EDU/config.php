<?php
declare(strict_types=1);
/* EduFlow LMS - cấu hình PHP thuần + MySQL */
return [
    'db_host' => getenv('EDUFLOW_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('EDUFLOW_DB_PORT') ?: '3306',
    'db_name' => getenv('EDUFLOW_DB_NAME') ?: 'eduflow_lms_native',
    'db_user' => getenv('EDUFLOW_DB_USER') ?: 'root',
    'db_pass' => getenv('EDUFLOW_DB_PASS') !== false ? getenv('EDUFLOW_DB_PASS') : '',
    'secure_cookies' => (getenv('EDUFLOW_SECURE_COOKIES') ?: '0') === '1',
];
