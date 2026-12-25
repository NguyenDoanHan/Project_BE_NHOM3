<?php
// Idempotent migration; never deletes existing records.
function upgrade_engagement_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_coupons (id VARCHAR(40) PRIMARY KEY, user_id VARCHAR(40) NOT NULL, code VARCHAR(32) NOT NULL UNIQUE, kind VARCHAR(20) NOT NULL, percent_off TINYINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, order_id VARCHAR(40) NULL, UNIQUE KEY uq_coupon_user_kind (user_id,kind), INDEX idx_coupon_order (order_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS course_announcements (course_id VARCHAR(40) PRIMARY KEY, announced_at DATETIME NOT NULL, FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $cols=array_column($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_ASSOC),'Field');
    foreach(['coupon_code'=>'VARCHAR(32) NULL','discount_amount'=>'BIGINT NOT NULL DEFAULT 0'] as $name=>$definition) if(!in_array($name,$cols,true))$pdo->exec("ALTER TABLE orders ADD COLUMN `$name` $definition");
    $pdo->beginTransaction();
    try {
        $s=$pdo->prepare("INSERT IGNORE INTO settings (`key`,`value`) VALUES ('engagement_v1','1')");$s->execute();
        if($s->rowCount())$pdo->exec("INSERT IGNORE INTO course_announcements (course_id,announced_at) SELECT id,NOW() FROM courses WHERE status='approved'");
        $pdo->commit();
    }catch(Throwable $e){$pdo->rollBack();throw $e;}
}
