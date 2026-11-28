<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت مقالات و وبلاگ';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $author = trim($_POST['author_name'] ?? 'مدیر سیستم');
        $status = isset($_POST['status']) ? 1 : 0;

        if (empty($title)) {
            $error = "عنوان مقاله نمی‌تواند خالی باشد.";
        } else {
            if (empty($slug)) {
                $slug = preg_replace('/\s+/', '-', mb_strtolower($title, 'UTF-8'));
                $slug = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '', $slug) . '-' . time();
            }
            $imagePath = null;
            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['cover_image']['tmp_name'];
                $fileName = $_FILES['cover_image']['name'];
                $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                if (in_array($ext, $allowed)) {
                    $upDir = __DIR__ . '/../public/images/articles/';
                    if (!is_dir($upDir)) {
                        @mkdir($upDir, 0777, true);
                    }
                    $newName = 'article_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
                    if (move_uploaded_file($fileTmp, $upDir . $newName)) {
                        $imagePath = 'images/articles/' . $newName;
                    }
                }
            }

            $stmt = $db->prepare("INSERT INTO articles (title, slug, summary, content, image, author_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssi", $title, $slug, $summary, $content, $imagePath, $author, $status);
            if ($stmt->execute()) {
                $msg = "مقاله جدید با موفقیت منتشر شد.";
            } else {
                $error = "خطا در ثبت مقاله: " . $db->error;
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['article_id'] ?? 0);
        if ($id > 0) {
            $db->query("UPDATE articles SET status = IF(status = 1, 0, 1) WHERE id = $id");
            $msg = "وضعیت انتشار مقاله تغییر کرد.";
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['article_id'] ?? 0);
        if ($id > 0) {
            $db->query("DELETE FROM articles WHERE id = $id");
            $msg = "مقاله با موفقیت حذف شد.";
        }
    }
}

// Fetch articles
$articles = $db->query("SELECT * FROM articles ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت مقالات و وبلاگ</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">انتشار مقالات تخصصی تغذیه، راهنمای مصرف مکمل‌ها و تمرینات ورزشی</p>
    </div>
  </div>

  <?php if ($msg): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(16,199,111,0.15); border: 1px solid #10c76f; color: #10c76f; margin-bottom: 16px; font-size: 13px;">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(255,76,96,0.15); border: 1px solid #ff4c60; color: #ff4c60; margin-bottom: 16px; font-size: 13px;">
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <!-- Add Article Form -->
  <details class="panel" style="margin-bottom: 20px; padding: 20px;">
    <summary style="font-size: 14px; font-weight: 700; color: #176cff; cursor: pointer; user-select: none;">
      + نگارش و انتشار مقاله جدید
    </summary>
    <form method="POST" action="articles.php" enctype="multipart/form-data" style="margin-top: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
      <input type="hidden" name="action" value="create">

      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">عنوان مقاله *</label>
        <input type="text" name="title" required placeholder="مثال: بهترین زمان مصرف پروتئین وی و کراتین" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">نامک انگلیسی (Slug)</label>
        <input type="text" name="slug" placeholder="اختیاری - مثال: whey-protein-timing" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">نام نویسنده</label>
        <input type="text" name="author_name" value="<?= htmlspecialchars($_SESSION['user']['fullname'] ?? 'مدیر سیستم') ?>" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Article Cover Image Upload -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">تصویر روی جلد مقاله (آپلود مستقیم یا عکس‌برداری با گوشی)</label>
        <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
          <label style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #176cff; color: #fff; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">
            <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            انتخاب تصویر کاور مقاله
            <input type="file" name="cover_image" id="article_cover_input" accept="image/*" style="display: none;" onchange="previewArticleCover(event)">
          </label>
          <span style="font-size: 12px; color: var(--muted);" id="article_filename_text">هیچ فایلی انتخاب نشده است</span>
        </div>
        <div id="article_cover_preview_container" style="display: none; margin-top: 10px;">
          <img id="article_cover_preview_img" src="" alt="پیش‌نمایش کاور" style="max-height: 120px; border-radius: 8px; border: 1px solid var(--line); object-fit: cover;">
        </div>
        <script>
          function previewArticleCover(e) {
            var file = e.target.files[0];
            if (file) {
              document.getElementById('article_filename_text').innerText = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
              var reader = new FileReader();
              reader.onload = function(evt) {
                var img = document.getElementById('article_cover_preview_img');
                img.src = evt.target.result;
                document.getElementById('article_cover_preview_container').style.display = 'block';
              };
              reader.readAsDataURL(file);
            }
          }
        </script>
      </div>

      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">خلاصه یا پیش‌درآمد مقاله</label>
        <textarea name="summary" rows="2" placeholder="چکیده کوتاه مقاله جهت نمایش در کارت‌های وبلاگ..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
      </div>

      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">متن کامل مقاله (با ویرایشگر هوشمند)</label>
        <textarea name="content" class="tinymce-editor" rows="8" placeholder="محتوای جامع مقاله ورزشی و تغذیه..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
      </div>

      <div style="grid-column: span 2; display: flex; align-items: center; gap: 8px;">
        <input type="checkbox" id="art-status" name="status" value="1" checked style="width: 16px; height: 16px;">
        <label for="art-status" style="font-size: 12px; color: var(--text); cursor: pointer;">مقاله بلافاصله منتشر شود</label>
      </div>

      <div>
        <button type="submit" style="padding: 10px 24px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          انتشار مقاله
        </button>
      </div>
    </form>
  </details>

  <!-- Articles List -->
  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
      <h2>فهرست مقالات وبلاگ <small>(<?= count($articles) ?> مقاله)</small></h2>
    </div>

    <div style="overflow-x: auto; width: 100%;">
      <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
            <th style="padding: 12px 16px;">عنوان مقاله</th>
            <th style="padding: 12px 16px;">نویسنده</th>
            <th style="padding: 12px 16px; text-align: center;">تعداد بازدید</th>
            <th style="padding: 12px 16px;">تاریخ انتشار</th>
            <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
            <th style="padding: 12px 16px; text-align: center;">عملیات</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($articles as $art): ?>
            <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
              <td style="padding: 12px 16px; font-weight: 700;">
                <div style="display: flex; align-items: center; gap: 10px;">
                  <?php if (!empty($art['image'])): ?>
                    <img src="../public/<?= htmlspecialchars($art['image']) ?>" alt="" style="width: 44px; height: 34px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line);">
                  <?php else: ?>
                    <div style="width: 44px; height: 34px; background: var(--surface-2); border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 10px; color: var(--muted);">بدون کاور</div>
                  <?php endif; ?>
                  <div>
                    <a href="../public/article-details.php?id=<?= $art['id'] ?>" target="_blank" style="color: var(--text); text-decoration: none;" title="مشاهده در سایت">
                      <?= htmlspecialchars($art['title']) ?>
                    </a>
                    <?php if (!empty($art['summary'])): ?>
                      <p style="font-size: 11px; color: var(--muted); font-weight: normal; margin-top: 3px; max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?= htmlspecialchars($art['summary']) ?>
                      </p>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                <?= htmlspecialchars($art['author_name']) ?>
              </td>
              <td style="padding: 12px 16px; text-align: center; font-weight: 700; color: #176cff;">
                <?= number_format($art['views']) ?>
              </td>
              <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                <?= DateHelper::format($art['created_at']) ?>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <form method="POST" action="articles.php" style="display: inline;">
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="article_id" value="<?= $art['id'] ?>">
                  <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $art['status'] == 1 ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>">
                    <?= $art['status'] == 1 ? 'منتشر شده' : 'پیش‌نویس' ?>
                  </button>
                </form>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <form method="POST" action="articles.php" onsubmit="return confirm('آیا از حذف این مقاله اطمینان دارید؟');" style="display: inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="article_id" value="<?= $art['id'] ?>">
                  <button type="submit" style="padding: 4px 8px; background: rgba(255,76,96,0.15); border: 1px solid rgba(255,76,96,0.3); color: #ff4c60; border-radius: 6px; font-size: 11px; cursor: pointer;">
                    حذف
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js"></script>
<script>
  if (typeof tinymce !== 'undefined') {
    tinymce.init({
      selector: 'textarea.tinymce-editor',
      directionality: 'rtl',
      height: 350,
      menubar: false,
      plugins: 'link lists table code wordcount',
      toolbar: 'undo redo | bold italic underline | formatselect | alignleft aligncenter alignright | bullist numlist | link table | code',
      content_style: 'body { font-family: Vazirmatn, Tahoma, sans-serif; font-size: 14px; direction: rtl; text-align: right; line-height: 1.8; }'
    });
  }
</script>

<?php require __DIR__ . '/includes/Footer.php'; ?>
