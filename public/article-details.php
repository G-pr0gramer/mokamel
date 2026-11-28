<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$articleId = (int)($_GET['id'] ?? 0);
if (!$articleId) {
    header("Location: articles.php");
    exit;
}

// Increment view count
$stmt = $db->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
$stmt->bind_param("i", $articleId);
$stmt->execute();
$stmt->close();

// Fetch Article
$stmt = $db->prepare("SELECT * FROM articles WHERE id = ? AND status = 1 LIMIT 1");
$stmt->bind_param("i", $articleId);
$stmt->execute();
$article = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$article) {
    header("Location: articles.php");
    exit;
}

// Fetch recent articles for sidebar
$stmt = $db->prepare("SELECT id, title, created_at, image FROM articles WHERE id != ? AND status = 1 ORDER BY id DESC LIMIT 5");
$stmt->bind_param("i", $articleId);
$stmt->execute();
$recentArticles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch popular articles
$stmt = $db->prepare("SELECT id, title, image FROM articles WHERE id != ? AND status = 1 ORDER BY views DESC LIMIT 4");
$stmt->bind_param("i", $articleId);
$stmt->execute();
$popularArticles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$coverImg = !empty($article['image']) ? $article['image'] : 'images/slider/home/design-whey.webp';
$pageTitle = htmlspecialchars($article['title']) . ' | وبلاگ کارین شاپ';
?>
<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="./styles/app.css">
    <link rel="stylesheet" href="./swiper/swiper.css">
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
    <link rel="stylesheet" href="./styles/article-details.css">
</head>

<body class="bg-gray-100 dark:bg-gray-900 font-Dana text-gray-800 dark:text-gray-100">
    <!-- SVG ICONS -->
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
        <symbol id="share" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" />
        </symbol>
        <symbol id="chevron-left" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container article-page">
        <nav class="article-breadcrumb" aria-label="مسیر صفحه">
            <a href="index.php"><svg aria-hidden="true"><use href="#home"/></svg>خانه</a>
            <svg aria-hidden="true"><use href="#chevron-left"/></svg>
            <a href="articles.php">مقالات ورزشی</a>
            <svg aria-hidden="true"><use href="#chevron-left"/></svg>
            <span aria-current="page"><?= htmlspecialchars($article['title']) ?></span>
        </nav>

        <article class="article-layout">
            <header class="article-hero">
                <div class="article-intro">
                    <h1><?= htmlspecialchars($article['title']) ?></h1>
                    <div class="article-meta">
                        <span><svg aria-hidden="true"><use href="#user"/></svg><?= htmlspecialchars($article['author_name'] ?? 'تیم تحریریه کارین شاپ') ?></span>
                        <time datetime="<?= htmlspecialchars(substr($article['created_at'], 0, 10)) ?>"><svg aria-hidden="true"><use href="#calendar"/></svg><?= DateHelper::format($article['created_at']) ?></time>
                    </div>
                    <button type="button" onclick="copyArticleLink()" class="article-share">
                        <svg aria-hidden="true"><use href="#share"/></svg>
                        <span id="share-btn-text" aria-live="polite">کپی لینک مقاله</span>
                    </button>
                </div>
                <img class="article-cover" src="./<?= htmlspecialchars($coverImg) ?>" alt="<?= htmlspecialchars($article['title']) ?>">
            </header>

            <div class="article-reading">
                <?php if (!empty($article['summary'])): ?>
                    <section class="article-summary">
                        <h2>خلاصه مقاله</h2>
                        <p><?= nl2br(htmlspecialchars($article['summary'])) ?></p>
                    </section>
                <?php endif; ?>
                <div class="article-content">
                    <?= $article['content'] ?>
                </div>
                <footer class="article-reading-footer">
                    <a href="articles.php">بازگشت به مقالات <svg aria-hidden="true"><use href="#chevron-left"/></svg></a>
                </footer>
            </div>

            <aside class="article-sidebar" aria-label="مقالات دیگر">
                <?php foreach ([
                    ['title' => 'جدیدترین مقالات', 'icon' => 'calendar', 'items' => $recentArticles],
                    ['title' => 'پربازدیدترین مقالات', 'icon' => 'eye', 'items' => $popularArticles],
                ] as $section): ?>
                    <?php if (!empty($section['items'])): ?>
                        <section class="article-widget">
                            <h2><svg aria-hidden="true"><use href="#<?= $section['icon'] ?>"/></svg><?= $section['title'] ?></h2>
                            <ul>
                                <?php foreach ($section['items'] as $item): ?>
                                    <li>
                                        <a href="article-details.php?id=<?= (int)$item['id'] ?>">
                                            <img loading="lazy" src="./<?= htmlspecialchars($item['image'] ?: 'images/slider/home/design-whey.webp') ?>" alt="">
                                            <div>
                                                <span class="article-widget-title"><?= htmlspecialchars($item['title']) ?></span>
                                                <?php if ($section['icon'] === 'calendar'): ?>
                                                <span class="article-widget-meta"><?= DateHelper::format($item['created_at']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                <?php endforeach; ?>
                <a class="article-shop-link" href="shop.php">مشاهده فروشگاه مکمل‌ها <svg aria-hidden="true"><use href="#chevron-left"/></svg></a>
            </aside>
        </article>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <script>
        function copyArticleLink() {
            var url = window.location.href;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function() {
                    var btnText = document.getElementById('share-btn-text');
                    btnText.innerText = 'لینک کپی شد!';
                    setTimeout(function() {
                        btnText.innerText = 'کپی لینک مقاله';
                    }, 2500);
                }).catch(function() {
                    prompt("لینک مقاله را کپی کنید:", url);
                });
            } else {
                prompt("لینک مقاله را کپی کنید:", url);
            }
        }
    </script>
</body>
</html>
