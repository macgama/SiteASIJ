<?php
declare(strict_types=1);
/** Section « Actualités » de l'accueil: les dernières actualités publiées. @var array $b @var array $data */
use App\Auth;
use App\Blocks;
use App\Controllers\PageController;

$title = Blocks::str($data, 'title') ?: 'Actualités';
$link = Blocks::str($data, 'link') ?: 'Toutes les actualités';
$count = max(1, min(9, (int) ($data['count'] ?? 3)));
$news = PageController::latestNews($count);
if (!$news && !Auth::isAdmin()) {
    return;
}
$hid = 'news-' . e((string) ($b['id'] ?? 'home'));
?>
<section class="block block-news news-home" aria-labelledby="<?= $hid ?>">
  <div class="section-head">
    <h2 id="<?= $hid ?>" class="section-title"><?= e($title) ?></h2>
    <?php if ($news): ?><a class="section-link" href="<?= e(PageController::href(App\Pages::NEWS_PATH)) ?>"><?= e($link) ?></a><?php endif; ?>
  </div>
  <?php if ($news): ?>
  <div class="news-grid news-grid-home">
    <?php foreach ($news as $k => $n): ?><?= App\View::partial('public/news-card', ['n' => $n, 'featured' => $k === 0]) ?><?php endforeach; ?>
  </div>
  <?php else: ?>
  <p class="admin-hint">Aucune actualité publiée. <a href="/admin/pages/nouvelle?actualite=1">Publier une actualité</a> : elle apparaîtra ici (visible seulement par les administrateurs).</p>
  <?php endif; ?>
</section>
