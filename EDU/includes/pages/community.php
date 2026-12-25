<?php
$u = require_login();
if ($u['role'] === 'admin') redirect('/admin/admin_community.php');
if (!in_array($u['role'], ['student','instructor'], true)) { http_response_code(403); exit('Bạn không có quyền truy cập khu vực này.'); }

$space = $u['role'] === 'student' ? 'students' : 'instructors';
$spaceTitle = $space === 'students' ? 'Hội đàm học viên' : 'Cộng đồng giảng viên';
$spaceDescription = $space === 'students'
    ? 'Nơi học viên đặt câu hỏi, chia sẻ tài liệu, tìm bạn học và cùng nhau giải quyết khó khăn trong quá trình học.'
    : 'Không gian riêng để giảng viên trao đổi phương pháp giảng dạy, chia sẻ học liệu và kinh nghiệm chuyên môn.';
$categories = $space === 'students'
    ? ['Hỏi đáp học tập','Chia sẻ tài liệu','Kinh nghiệm học tập','Tìm nhóm học','Trao đổi chung']
    : ['Phương pháp giảng dạy','Chia sẻ học liệu','Công nghệ giáo dục','Kinh nghiệm nghề nghiệp','Trao đổi chung'];
$topicId = trim((string)($_GET['topic'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));
$categoryFilter = trim((string)($_GET['category'] ?? ''));
$search = function_exists('mb_substr') ? mb_substr($search, 0, 100, 'UTF-8') : substr($search, 0, 100);
$topic = null;
$replies = [];
$topics = [];

if ($topicId !== '') {
    $topic = one("SELECT t.*,u.name author_name,u.avatar author_avatar FROM community_topics t JOIN users u ON u.id=t.author_id WHERE t.id=? AND t.space=? AND t.status='active'", [$topicId,$space]);
    if (!$topic) { http_response_code(404); exit('Chủ đề không tồn tại hoặc đã bị ẩn.'); }
    $replies = all("SELECT r.*,u.name author_name,u.avatar author_avatar FROM community_replies r JOIN users u ON u.id=r.author_id WHERE r.topic_id=? AND r.status='active' ORDER BY r.created_at ASC", [$topicId]);
} else {
    $sql = "SELECT t.*,u.name author_name,u.avatar author_avatar,(SELECT COUNT(*) FROM community_replies r WHERE r.topic_id=t.id AND r.status='active') reply_count FROM community_topics t JOIN users u ON u.id=t.author_id WHERE t.space=? AND t.status='active'";
    $params = [$space];
    if ($search !== '') { $sql .= " AND (t.title LIKE ? OR t.body LIKE ?)"; $params[]='%'.$search.'%'; $params[]='%'.$search.'%'; }
    if ($categoryFilter !== '' && in_array($categoryFilter,$categories,true)) { $sql .= " AND t.category=?"; $params[]=$categoryFilter; }
    $sql .= " ORDER BY t.is_pinned DESC,t.last_activity_at DESC LIMIT 60";
    $topics = all($sql,$params);
}
layout_start($spaceTitle, $u['role']);
page_head($spaceTitle, $spaceDescription);
?>
<div class="community-banner">
  <div class="community-banner-icon"><?= $space === 'students' ? '🎓' : '👩‍🏫' ?></div>
  <div class="community-banner-copy">
    <span class="tag"><?= $space === 'students' ? 'KHÔNG GIAN RIÊNG CHO HỌC VIÊN' : 'KHÔNG GIAN RIÊNG CHO GIẢNG VIÊN' ?></span>
    <h2><?= $space === 'students' ? 'Cùng học hỏi, cùng tiến bộ.' : 'Kết nối chuyên môn, nâng cao chất lượng dạy học.' ?></h2>
    <p><?=e($spaceDescription)?></p>
  </div>
  <div class="community-banner-stat"><strong><?= (int)scalar("SELECT COUNT(*) FROM community_topics WHERE space=? AND status='active'",[$space]) ?></strong><span>chủ đề đang mở</span></div>
</div>

<?php if ($topic): ?>
  <div class="community-back"><a class="btn alt sm" href="/community.php?space=<?=e($space)?>">← Quay lại danh sách</a></div>
  <article class="card community-post">
    <div class="community-post-top">
      <span class="tag"><?=e($topic['category'])?></span>
      <span class="tiny muted">Đăng lúc <?=e(date('d/m/Y H:i',strtotime($topic['created_at'])))?></span>
    </div>
    <h2 class="community-topic-title"><?=e($topic['title'])?></h2>
    <div class="community-author">
      <span class="avatar community-avatar"><?= $topic['author_avatar'] ? '<img src="'.e($topic['author_avatar']).'" alt="">' : e(function_exists('mb_substr') ? mb_substr($topic['author_name'],0,1,'UTF-8') : substr($topic['author_name'],0,1)) ?></span>
      <div><strong><?=e($topic['author_name'])?></strong><div class="tiny muted"><?= $space==='students'?'Học viên':'Giảng viên' ?></div></div>
    </div>
    <div class="community-post-body"><?=nl2br(e($topic['body']))?></div>
    <div class="community-post-actions">
      <?php if ($topic['author_id'] === $u['id']): ?>
        <form method="post" action="/action.php" onsubmit="return confirm('Ẩn chủ đề này? Nội dung sẽ không còn hiển thị với thành viên khác.')">
          <?=csrf_field()?><input type="hidden" name="action" value="community_hide_topic"><input type="hidden" name="topic_id" value="<?=e($topic['id'])?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>">
          <button class="btn gray sm">Ẩn chủ đề của tôi</button>
        </form>
      <?php else: ?>
        <form method="post" action="/action.php" class="community-report-form">
          <?=csrf_field()?><input type="hidden" name="action" value="community_report"><input type="hidden" name="space" value="<?=e($space)?>"><input type="hidden" name="target_type" value="topic"><input type="hidden" name="target_id" value="<?=e($topic['id'])?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>&topic=<?=e($topic['id'])?>">
          <input class="input" name="reason" minlength="10" maxlength="500" placeholder="Lý do báo cáo (ít nhất 10 ký tự)" required>
          <button class="btn gray sm">Báo cáo nội dung</button>
        </form>
      <?php endif; ?>
    </div>
  </article>

  <div class="section-title"><h2>Trao đổi (<?=count($replies)?>)</h2></div>
  <div class="community-replies">
    <?php foreach ($replies as $reply): ?>
      <article class="card community-reply" id="reply-<?=e($reply['id'])?>">
        <div class="community-reply-head">
          <div class="community-author">
            <span class="avatar community-avatar"><?= $reply['author_avatar'] ? '<img src="'.e($reply['author_avatar']).'" alt="">' : e(function_exists('mb_substr') ? mb_substr($reply['author_name'],0,1,'UTF-8') : substr($reply['author_name'],0,1)) ?></span>
            <div><strong><?=e($reply['author_name'])?></strong><div class="tiny muted"><?=e(date('d/m/Y H:i',strtotime($reply['created_at'])))?></div></div>
          </div>
          <?php if ($reply['author_id'] === $u['id']): ?>
            <form method="post" action="/action.php" onsubmit="return confirm('Ẩn phản hồi này?')">
              <?=csrf_field()?><input type="hidden" name="action" value="community_hide_reply"><input type="hidden" name="reply_id" value="<?=e($reply['id'])?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>&topic=<?=e($topic['id'])?>">
              <button class="btn gray sm">Ẩn phản hồi</button>
            </form>
          <?php else: ?>
            <details class="community-report-details"><summary>Báo cáo</summary><form method="post" action="/action.php">
              <?=csrf_field()?><input type="hidden" name="action" value="community_report"><input type="hidden" name="space" value="<?=e($space)?>"><input type="hidden" name="target_type" value="reply"><input type="hidden" name="target_id" value="<?=e($reply['id'])?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>&topic=<?=e($topic['id'])?>">
              <input class="input" name="reason" minlength="10" maxlength="500" placeholder="Lý do báo cáo" required><button class="btn gray sm">Gửi</button>
            </form></details>
          <?php endif; ?>
        </div>
        <div class="community-reply-body"><?=nl2br(e($reply['body']))?></div>
      </article>
    <?php endforeach; ?>
    <?php if (!$replies): ?><div class="card empty">Chưa có phản hồi. Hãy là người đầu tiên tham gia trao đổi.</div><?php endif; ?>
  </div>
  <div class="card community-compose">
    <h2>Viết phản hồi</h2>
    <form method="post" action="/action.php">
      <?=csrf_field()?><input type="hidden" name="action" value="community_reply"><input type="hidden" name="space" value="<?=e($space)?>"><input type="hidden" name="topic_id" value="<?=e($topic['id'])?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>&topic=<?=e($topic['id'])?>">
      <div class="form-row"><label>Nội dung trao đổi</label><textarea name="body" minlength="2" maxlength="6000" placeholder="Chia sẻ ý kiến hoặc câu trả lời của bạn..." required></textarea></div>
      <button class="btn">Gửi phản hồi</button>
    </form>
  </div>
<?php else: ?>
  <div class="community-layout">
    <section class="community-main">
      <div class="card">
        <form method="get" action="/community.php" class="community-search">
          <input type="hidden" name="space" value="<?=e($space)?>">
          <input class="input" type="search" name="q" value="<?=e($search)?>" placeholder="Tìm chủ đề hoặc nội dung...">
          <select name="category" class="input">
            <option value="">Tất cả danh mục</option>
            <?php foreach($categories as $cat): ?><option value="<?=e($cat)?>" <?=$categoryFilter===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach; ?>
          </select>
          <button class="btn">Tìm kiếm</button>
        </form>
        <div class="community-topic-list">
          <?php foreach($topics as $item): ?>
            <a class="community-topic-item" href="/community.php?space=<?=e($space)?>&topic=<?=e($item['id'])?>">
              <div class="community-topic-icon"><?= $space==='students'?'💬':'🗣️' ?></div>
              <div class="community-topic-content">
                <div class="community-topic-labels"><?php if((int)$item['is_pinned']===1): ?><span class="tag warn">📌 Được ghim</span><?php endif; ?><span class="tag"><?=e($item['category'])?></span></div>
                <h3><?=e($item['title'])?></h3>
                <p><?=e(function_exists('mb_substr')?mb_substr($item['body'],0,150,'UTF-8'):substr($item['body'],0,150))?><?= (function_exists('mb_strlen')?mb_strlen($item['body'],'UTF-8'):strlen($item['body']))>150?'…':'' ?></p>
                <div class="tiny muted"><?=e($item['author_name'])?> · <?=e(date('d/m/Y H:i',strtotime($item['created_at'])))?></div>
              </div>
              <div class="community-topic-replies"><strong><?= (int)$item['reply_count'] ?></strong><span>phản hồi</span></div>
            </a>
          <?php endforeach; ?>
          <?php if(!$topics): ?><div class="empty"><div class="symbol">🗨️</div><h3>Chưa có chủ đề phù hợp</h3><p class="muted">Hãy tạo chủ đề đầu tiên hoặc thử từ khóa khác.</p></div><?php endif; ?>
        </div>
      </div>
    </section>
    <aside class="community-aside">
      <div class="card">
        <h2>Tạo chủ đề mới</h2>
        <p class="muted small">Chia sẻ câu hỏi hoặc kinh nghiệm để mọi người cùng trao đổi.</p>
        <form method="post" action="/action.php">
          <?=csrf_field()?><input type="hidden" name="action" value="community_create_topic"><input type="hidden" name="space" value="<?=e($space)?>"><input type="hidden" name="return" value="/community.php?space=<?=e($space)?>">
          <div class="form-row"><label>Danh mục</label><select class="input" name="category" required><?php foreach($categories as $cat): ?><option value="<?=e($cat)?>"><?=e($cat)?></option><?php endforeach; ?></select></div>
          <div class="form-row"><label>Tiêu đề</label><input class="input" name="title" minlength="8" maxlength="180" placeholder="Bạn muốn trao đổi điều gì?" required></div>
          <div class="form-row"><label>Nội dung</label><textarea name="body" minlength="20" maxlength="8000" placeholder="Mô tả rõ câu hỏi hoặc chủ đề bạn muốn chia sẻ..." required></textarea></div>
          <button class="btn full">Đăng chủ đề</button>
        </form>
      </div>
      <div class="card community-guidelines">
        <h3>Nguyên tắc cộng đồng</h3>
        <ul>
          <li>Trao đổi lịch sự, tôn trọng các thành viên.</li>
          <li>Chia sẻ thông tin có ích, đúng chủ đề.</li>
          <li>Không đăng quảng cáo, spam hoặc nội dung xúc phạm.</li>
          <li>Dùng nút báo cáo khi gặp nội dung không phù hợp.</li>
        </ul>
      </div>
    </aside>
  </div>
<?php endif; ?>
<?php layout_end(); ?>
