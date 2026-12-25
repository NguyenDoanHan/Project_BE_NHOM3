<?php
$u=require_role(['admin']);
$period=(string)($_GET['period']??'month'); if(!in_array($period,['day','month','year'],true))$period='month';
$today=new DateTimeImmutable('today');
$raw=(string)($_GET['date']??$today->format('Y-m-d'));
$date=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
if(!$date||$date->format('Y-m-d')!==$raw||$date->format('Y')<'2000'||$date->format('Y')>'2100')$date=$today;
$start=match($period){'day'=>$date,'year'=>$date->setDate((int)$date->format('Y'),1,1),default=>$date->modify('first day of this month')};
$end=$start->modify('+1 '.$period);
$from=$start->format('Y-m-d H:i:s');$to=$end->format('Y-m-d H:i:s');
$prev=$start->modify('-1 '.$period);
$label=match($period){'day'=>$start->format('d/m/Y'),'year'=>$start->format('Y'),default=>$start->format('m/Y')};
$revenueDate="COALESCE(NULLIF(verified_at,''),NULLIF(decided_at,''),created_at)";
$metrics=[
 'users'=>['Người dùng mới','👥','users','created_at','COUNT(*)','1=1'],
 'courses'=>['Khóa học mới','📚','courses','created_at','COUNT(*)','1=1'],
 'enrollments'=>['Lượt đăng ký mới','🎓','enrollments','joined_at','COUNT(*)','1=1'],
 'revenue'=>['Doanh thu xác nhận','💰','orders',$revenueDate,'COALESCE(SUM(amount),0)',"status='approved'"],
];
$stats=[];$previous=[];$series=[];$buckets=[];
$format=match($period){'day'=>'%Y-%m-%d %H','year'=>'%Y-%m',default=>'%Y-%m-%d'};
$step=match($period){'day'=>'+1 hour','year'=>'+1 month',default=>'+1 day'};
$keyformat=match($period){'day'=>'Y-m-d H','year'=>'Y-m',default=>'Y-m-d'};
for($d=$start;$d<$end;$d=$d->modify($step))$buckets[$d->format($keyformat)]=match($period){'day'=>$d->format('H:00'),'year'=>$d->format('m/Y'),default=>$d->format('d/m')};
foreach($metrics as $key=>$m){[$title,$icon,$table,$col,$agg,$where]=$m;
 $sql="SELECT $agg FROM $table WHERE $where AND $col>=? AND $col<?";
 $stats[$key]=(int)scalar($sql,[$from,$to]);$previous[$key]=(int)scalar($sql,[$prev->format('Y-m-d H:i:s'),$from]);
 $rows=all("SELECT DATE_FORMAT($col,'$format') bucket,$agg value FROM $table WHERE $where AND $col>=? AND $col<? GROUP BY bucket ORDER BY bucket",[$from,$to]);
 $series[$key]=array_replace(array_fill_keys(array_keys($buckets),0),array_map('intval',array_column($rows,'value','bucket')));
}
$pendingStats=['pending_courses'=>(int)scalar("SELECT COUNT(*) FROM courses WHERE status='pending'"),'pending_orders'=>(int)scalar("SELECT COUNT(*) FROM orders WHERE status='pending'"),'tickets'=>(int)scalar("SELECT COUNT(*) FROM tickets WHERE status='open'")];
$pending=all("SELECT c.*,COALESCE(u.name,c.instructor_name) instructor_name FROM courses c LEFT JOIN users u ON u.id=c.instructor_id WHERE c.status='pending' ORDER BY c.created_at DESC LIMIT 6");
$top=all('SELECT c.title,COUNT(e.user_id) total FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.joined_at>=? AND e.joined_at<? GROUP BY c.id,c.title ORDER BY total DESC,c.title LIMIT 5',[$from,$to]);
layout_start('Tổng quan Admin','admin'); page_head('Tổng quan hệ thống','Báo cáo theo ngày, tháng hoặc năm · múi giờ Việt Nam.');
?>
<style>.report-chart{display:flex;align-items:flex-end;gap:5px;min-height:175px;border-bottom:1px solid #e2e8f0;padding:10px 0}.report-slot{flex:1;min-width:12px;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px}.report-bar{width:85%;max-width:38px;background:#6366f1;border-radius:5px 5px 0 0}.report-label{font-size:10px;white-space:nowrap;writing-mode:vertical-rl;transform:rotate(180deg)}.report-scroll{overflow-x:auto}.report-delta{font-size:12px;margin-top:6px}.report-filters{display:flex;align-items:end;gap:12px;flex-wrap:wrap}.report-filters .form-row{margin:0;min-width:140px}.report-zero{color:#64748b;font-size:12px;margin:8px 0}</style>
<div class="card"><form method="get" class="report-filters"><div class="form-row"><label>Kỳ thống kê</label><select name="period"><?php foreach(['day'=>'Theo ngày','month'=>'Theo tháng','year'=>'Theo năm'] as $k=>$v): ?><option value="<?=$k?>" <?=$period===$k?'selected':''?>><?=$v?></option><?php endforeach; ?></select></div><div class="form-row"><label>Ngày thuộc kỳ</label><input class="input" type="date" name="date" value="<?=e($date->format('Y-m-d'))?>" min="2000-01-01" max="2100-12-31" required></div><button class="btn">Áp dụng</button><a class="btn alt" href="?period=<?=e($period)?>&amp;date=<?=e($today->format('Y-m-d'))?>">Hiện tại</a></form><div class="flex-between" style="margin-top:15px"><a class="btn alt sm" href="?period=<?=$period?>&amp;date=<?=$prev->format('Y-m-d')?>">← Kỳ trước</a><strong><?=e($label)?></strong><a class="btn alt sm" href="?period=<?=$period?>&amp;date=<?=$end->format('Y-m-d')?>">Kỳ sau →</a></div></div>
<div class="four" style="margin-top:18px"><?php foreach($metrics as $key=>$m): $old=$previous[$key];$delta=$stats[$key]-$old; ?><div class="card stat"><div class="symbol"><?=$m[1]?></div><div class="caption"><?=e($m[0])?></div><div class="metric" <?=$key==='revenue'?'style="font-size:22px"':''?>><?=e($key==='revenue'?money($stats[$key]):number_format($stats[$key]))?></div><div class="report-delta"><?= $old>0?e(sprintf('%+.1f%%',$delta/$old*100)):($delta>0?'Mới phát sinh':'Không thay đổi')?> so với kỳ trước</div></div><?php endforeach; ?></div>
<div class="two" style="margin-top:18px"><?php foreach($metrics as $key=>$m): $max=max(1,max($series[$key])); ?><div class="card"><h2><?=e($m[0])?></h2><p class="tiny muted"><?=e($label)?> · <?=$period==='day'?'theo giờ':($period==='year'?'theo tháng':'theo ngày')?></p><?php if(!$stats[$key]): ?><p class="report-zero">Chưa phát sinh dữ liệu trong kỳ này.</p><?php endif; ?><div class="report-scroll"><div class="report-chart" style="min-width:<?=count($buckets)*19?>px"><?php foreach($buckets as $k=>$tick): $v=$series[$key][$k]; ?><div class="report-slot" title="<?=e($tick.': '.($key==='revenue'?money($v):$v))?>"><div class="report-bar" style="height:<?=round($v/$max*135)?>px"></div><span class="report-label"><?=e($tick)?></span></div><?php endforeach; ?></div></div></div><?php endforeach; ?></div>
<div class="section-title"><h2>Chi tiết theo thời gian</h2></div><div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Thời gian</th><?php foreach($metrics as $m): ?><th><?=e($m[0])?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($buckets as $k=>$tick): ?><tr><td><?=e($tick)?></td><?php foreach($metrics as $key=>$m): ?><td><?=e($key==='revenue'?money($series[$key][$k]):number_format($series[$key][$k]))?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><p class="hint">Doanh thu tính theo thời điểm xác nhận (verified_at, nếu thiếu dùng decided_at hoặc ngày tạo đơn cũ), chỉ gồm đơn approved. Các chỉ số khác tính theo ngày tạo hoặc đăng ký.</p></div>
<div class="section-title"><h2>Khóa học có nhiều lượt đăng ký trong kỳ</h2></div><div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Khóa học</th><th>Lượt đăng ký</th></tr></thead><tbody><?php foreach($top as $r): ?><tr><td><?=e($r['title'])?></td><td><?= (int)$r['total']?></td></tr><?php endforeach; if(!$top): ?><tr><td colspan="2">Chưa có lượt đăng ký trong kỳ.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="section-title"><h2>Yêu cầu đang chờ xử lý (toàn hệ thống)</h2></div><div class="three"><?php foreach([['pending_courses','Khóa học chờ duyệt','admin_courses'],['pending_orders','Đơn thanh toán chờ','admin_orders'],['tickets','Yêu cầu hỗ trợ mở','admin_support']] as [$k,$title,$route]): ?><div class="card stat"><div class="caption"><?=e($title)?></div><div class="metric"><?=$pendingStats[$k]?></div><a class="btn alt sm" href="/admin/<?=$route?>.php">Xử lý</a></div><?php endforeach; ?></div><div class="section-title"><h2>Khóa học chờ duyệt</h2><a class="btn alt sm" href="/admin/admin_courses.php">Tất cả khóa học</a></div><div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Khóa học</th><th>Giảng viên</th><th>Giá</th><th>Trạng thái</th></tr></thead><tbody><?php foreach($pending as $c): ?><tr><td><?=e($c['title'])?></td><td><?=e($c['instructor_name']??'—')?></td><td><?=e(money($c['price']))?></td><td><?=status_badge($c['status'])?></td></tr><?php endforeach; if(!$pending): ?><tr><td colspan="4">Không có khóa học chờ duyệt.</td></tr><?php endif; ?></tbody></table></div></div>
<?php layout_end(); ?>
