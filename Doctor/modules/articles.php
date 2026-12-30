<div class="card">
    <h3>إضافة مقال جديد</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add_article">
        <div class="form-group"><label>عنوان المقال</label><input type="text" name="title" required></div>
        <div class="form-group"><label>محتوى المقال</label><textarea name="content" rows="6" required></textarea></div>
        <button type="submit" class="btn btn-success">نشر المقال</button>
    </form>
</div>

<div class="card">
    <h3>مقالاتي</h3>
    <?php if (empty($my_articles)): ?>
        <p>لم تقم بإضافة أي مقالات بعد.</p>
    <?php else: ?>
    <?php foreach ($my_articles as $art): ?>
    <div style="border:1px solid #e2e8f0; border-radius:16px; padding:1rem; margin-bottom:1rem;">
        <h4><?= htmlspecialchars($art['title']) ?></h4>
        <p style="color:#64748b; font-size:0.85rem;"><?= date('Y-m-d', strtotime($art['published_at'])) ?>
            <span style="display:inline-block; padding:2px 10px; border-radius:12px; font-size:0.75rem; font-weight:600; margin-right:8px; <?= ($art['status'] ?? 'active') == 'active' ? 'background:#dcfce7; color:#166534;' : 'background:#fee2e2; color:#991b1b;' ?>">
                <?= ($art['status'] ?? 'active') == 'active' ? 'منشور' : 'غير نشط' ?>
            </span>
        </p>
        <p><?= nl2br(htmlspecialchars(mb_substr($art['content'], 0, 200))) ?>...</p>
        <button class="btn btn-warning" onclick="editArticle(<?= $art['id'] ?>, '<?= addslashes($art['title']) ?>', '<?= addslashes($art['content']) ?>')">تعديل</button>
        <button class="btn btn-danger" onclick="deleteArticle(<?= $art['id'] ?>)">حذف</button>
        <?php if (($art['status'] ?? 'active') == 'active'): ?>
            <button class="btn btn-info" onclick="changeStatus(<?= $art['id'] ?>, 'inactive')">إخفاء</button>
        <?php else: ?>
            <button class="btn btn-success" onclick="changeStatus(<?= $art['id'] ?>, 'active')">نشر</button>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h3>جميع المقالات</h3>
    <?php if (empty($all_articles)): ?>
        <p>لا توجد مقالات.</p>
    <?php else: ?>
    <?php foreach ($all_articles as $art): ?>
    <div style="border:1px solid #e2e8f0; border-radius:16px; padding:1rem; margin-bottom:1rem;">
        <h4><?= htmlspecialchars($art['title']) ?></h4>
        <p style="color:#64748b; font-size:0.85rem;">بقلم: <?= htmlspecialchars($art['author_name'] ?? 'غير معروف') ?> | <?= date('Y-m-d', strtotime($art['published_at'])) ?>
            <span style="display:inline-block; padding:2px 10px; border-radius:12px; font-size:0.75rem; font-weight:600; margin-right:8px; <?= ($art['status'] ?? 'active') == 'active' ? 'background:#dcfce7; color:#166534;' : 'background:#fee2e2; color:#991b1b;' ?>">
                <?= ($art['status'] ?? 'active') == 'active' ? 'منشور' : 'غير نشط' ?>
            </span>
        </p>
        <p><?= nl2br(htmlspecialchars(mb_substr($art['content'], 0, 300))) ?>...</p>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<form method="POST" id="articleForm">
    <input type="hidden" name="action" id="article_action">
    <input type="hidden" name="article_id" id="article_id">
    <input type="hidden" name="title" id="article_title_hidden">
    <input type="hidden" name="content" id="article_content_hidden">
</form>
<form method="POST" id="statusForm">
    <input type="hidden" name="action" value="change_article_status">
    <input type="hidden" name="article_id" id="status_article_id">
    <input type="hidden" name="new_status" id="status_new_status">
</form>
<script>
function deleteArticle(id) {
    if (confirm('حذف المقال؟')) {
        document.getElementById('article_action').value = 'delete_article';
        document.getElementById('article_id').value = id;
        document.getElementById('articleForm').submit();
    }
}
function changeStatus(id, status) {
    if (confirm('تأكيد تغيير حالة المقال؟')) {
        document.getElementById('status_article_id').value = id;
        document.getElementById('status_new_status').value = status;
        document.getElementById('statusForm').submit();
    }
}
function editArticle(id, title, content) {
    let modal = document.createElement('div');
    modal.id = 'editArticleModal';
    modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;justify-content:center;align-items:center;z-index:1000;';
    modal.innerHTML = '<div style="background:white;padding:2rem;border-radius:24px;width:90%;max-width:600px;">' +
        '<h3>تعديل المقال</h3>' +
        '<form method="POST">' +
        '<input type="hidden" name="action" value="edit_article">' +
        '<input type="hidden" name="article_id" value="' + id + '">' +
        '<div class="form-group"><label>العنوان</label><input type="text" name="title" value="' + title.replace(/"/g, '&quot;') + '" required></div>' +
        '<div class="form-group"><label>المحتوى</label><textarea name="content" rows="6" required>' + content.replace(/</g, '&lt;') + '</textarea></div>' +
        '<button type="submit" class="btn btn-success">حفظ</button>' +
        '<button type="button" class="btn btn-danger" onclick="this.closest(\'#editArticleModal\').remove()">إلغاء</button>' +
        '</form></div>';
    document.body.appendChild(modal);
}
</script>