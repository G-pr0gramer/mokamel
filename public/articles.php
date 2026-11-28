<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

// Filters & Sorting
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$sortOptions = ['newest' => 'جدیدترین', 'popular' => 'پربازدیدترین', 'oldest' => 'قدیمی‌ترین'];
$sort = $_GET['sort'] ?? 'newest';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'newest';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$where = ["status = 1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(title LIKE ? OR summary LIKE ?)";
    $searchWild = '%' . $search . '%';
    $params[] = $searchWild;
    $params[] = $searchWild;
    $types .= "ss";
}

$whereClause = implode(" AND ", $where);

// Sorting
$orderBy = "id DESC";
if ($sort === 'popular') {
    $orderBy = "views DESC, id DESC";
} elseif ($sort === 'oldest') {
    $orderBy = "id ASC";
}

// Count total matching
$countSql = "SELECT COUNT(*) as total FROM articles WHERE $whereClause";
$cStmt = $db->prepare($countSql);
if (!empty($params)) {
    $cStmt->bind_param($types, ...$params);
}
$cStmt->execute();
$totalArticles = (int)($cStmt->get_result()->fetch_assoc()['total'] ?? 0);
$cStmt->close();

$totalPages = max(1, (int)ceil($totalArticles / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Fetch articles
$sql = "SELECT id, title, slug, summary, image, author_name, created_at FROM articles WHERE $whereClause ORDER BY $orderBy LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$fetchParams = $params;
$fetchParams[] = $perPage;
$fetchParams[] = $offset;
$fetchTypes = $types . "ii";
$stmt->bind_param($fetchTypes, ...$fetchParams);
$stmt->execute();
$articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// URL Helper
function articleFilterUrl($overrides = []) {
    $params = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    if (!isset($overrides['page'])) {
        unset($params['page']);
    }
    return htmlspecialchars('articles.php' . (!empty($params) ? '?' . http_build_query($params) : ''), ENT_QUOTES, 'UTF-8');
}

$pageTitle = 'وبلاگ و مقالات تخصصی مکمل‌های ورزشی | کارین شاپ';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="./styles/app.css">
    <link rel="stylesheet" href="./swiper/swiper.css">
    <link rel="stylesheet" href="./styles/articles.css">
    <script type="text/javascript">
        if (
            localStorage.theme === "dark" ||
            (!("theme" in localStorage) &&
                window.matchMedia("(prefers-color-scheme: dark)").matches)
        ) {
            document.documentElement.classList.add("dark");
        } else {
            document.documentElement.classList.remove("dark");
        }
    </script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 font-Dana">
    <!-- SVG SPRITE -->
    <svg class="hidden">
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="calendar" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
        </symbol>
        <symbol id="eye" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </symbol>
        <symbol id="user" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
        </symbol>
        <symbol id="search" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </symbol>
        <symbol id="sort-list" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0-3.75-3.75M17.25 21 21 17.25" />
        </symbol>
        <symbol id="chevron-left" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container archive-page">
        <nav class="archive-breadcrumb" aria-label="مسیر صفحه">
            <a href="index.php"><svg aria-hidden="true"><use href="#home"/></svg>خانه</a>
            <svg aria-hidden="true"><use href="#chevron-left"/></svg>
            <span aria-current="page">مقالات ورزشی</span>
        </nav>

        <header class="archive-hero">
            <div>
                <h1>مقالات ورزشی</h1>
                <p>راهنمای تغذیه، تمرین و مصرف مکمل‌های ورزشی</p>
            </div>
            <form action="articles.php" method="get" role="search">
                <label for="article-search">جست‌وجو در مقالات</label>
                <?php if ($sort !== 'newest'): ?>
                    <input type="hidden" name="sort" value="<?= $sort ?>">
                <?php endif; ?>
                <div class="archive-search">
                    <input id="article-search" type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="عنوان یا موضوع مقاله">
                    <button type="submit"><svg aria-hidden="true"><use href="#search"/></svg>جست‌وجو</button>
                </div>
            </form>
        </header>

        <div class="archive-toolbar">
            <div class="archive-results">
                <span><?= number_format($totalArticles) ?> مقاله<?= $search !== '' ? ' برای «' . htmlspecialchars($search) . '»' : '' ?></span>
                <?php if ($search !== ''): ?>
                    <a href="<?= articleFilterUrl(['search' => null]) ?>">پاک کردن جست‌وجو</a>
                <?php endif; ?>
            </div>
            <nav class="archive-sort" aria-label="مرتب‌سازی مقالات">
                <svg aria-hidden="true"><use href="#sort-list"/></svg>
                <?php foreach ($sortOptions as $value => $label): ?>
                    <a href="<?= articleFilterUrl(['sort' => $value]) ?>"<?= $sort === $value ? ' aria-current="true"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if (empty($articles)): ?>
            <div class="archive-empty">
                <svg aria-hidden="true"><use href="#search"/></svg>
                <h2><?= $search !== '' ? 'مقاله‌ای برای این جست‌وجو پیدا نشد' : 'هنوز مقاله‌ای منتشر نشده است' ?></h2>
                <?php if ($search !== ''): ?>
                    <a href="<?= articleFilterUrl(['search' => null]) ?>">مشاهده همه مقالات</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="archive-grid">
                <?php foreach ($articles as $index => $article): ?>
                    <article class="archive-card">
                        <a class="archive-card-link" href="article-details.php?id=<?= (int)$article['id'] ?>" aria-labelledby="article-title-<?= (int)$article['id'] ?>">
                            <img class="archive-cover" src="./<?= htmlspecialchars($article['image'] ?: 'images/slider/home/design-whey.webp') ?>" alt=""<?= $index >= 3 ? ' loading="lazy"' : '' ?>>
                            <div class="archive-card-body">
                                <div class="archive-meta">
                                    <?php if (!empty($article['author_name'])): ?>
                                        <span><svg aria-hidden="true"><use href="#user"/></svg><?= htmlspecialchars($article['author_name']) ?></span>
                                    <?php endif; ?>
                                    <time datetime="<?= htmlspecialchars(substr($article['created_at'], 0, 10)) ?>"><svg aria-hidden="true"><use href="#calendar"/></svg><?= DateHelper::format($article['created_at']) ?></time>
                                </div>
                                <h2 id="article-title-<?= (int)$article['id'] ?>"><?= htmlspecialchars($article['title']) ?></h2>
                                <?php if (!empty($article['summary'])): ?>
                                    <p><?= htmlspecialchars($article['summary']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="archive-card-footer">
                                <span class="archive-read">مطالعه مقاله<svg aria-hidden="true"><use href="#chevron-left"/></svg></span>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="archive-pagination" aria-label="صفحه‌بندی مقالات">
                    <?php if ($page > 1): ?>
                        <a href="<?= articleFilterUrl(['page' => $page - 1]) ?>" rel="prev">صفحه قبل</a>
                    <?php endif; ?>
                    <span>صفحه <?= number_format($page) ?> از <?= number_format($totalPages) ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= articleFilterUrl(['page' => $page + 1]) ?>" rel="next">صفحه بعد</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>
</body>
</html>
