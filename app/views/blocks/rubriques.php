<?php
declare(strict_types=1);
/** Cartes des rubriques du menu (accueil). @var array $b @var array $data */
use App\Blocks;
use App\Controllers\PageController;

$title = Blocks::str($data, 'title');
$max = max(0, min(12, (int) ($data['links'] ?? 4)));
$rubs = [];
$n = 0;
foreach (PageController::menu() as $it) {
    if ($it['path'] !== '/') {
        $rubs[] = $it + ['color' => PageController::rubriqueColor($n++)];
    }
}
if (!$rubs) {
    return;
}
$hid = 'rub-' . e((string) ($b['id'] ?? 'home'));
?>
<section class="block block-rubriques rubriques"<?= $title !== '' ? ' aria-labelledby="' . $hid . '"' : ' aria-label="Rubriques"' ?>>
  <?php if ($title !== ''): ?><h2 id="<?= $hid ?>" class="section-title"><?= e($title) ?></h2><?php endif; ?>
  <ul class="rub-grid" role="list">
    <?php foreach ($rubs as $r): ?>
    <li class="rub-card" style="--rub: var(--b-<?= e($r['color']) ?>)">
      <a class="rub-main" href="<?= e(PageController::href($r['path'])) ?>">
        <?php $ill = (string) ($r['illustration'] ?? PageController::rubriqueIcon((string) $r['path'])); if ($ill !== 'none'): ?>
        <span class="rub-ill" aria-hidden="true"><img src="<?= e(asset('img/illustrations/' . $ill . '.svg')) ?>" alt="" width="480" height="360" loading="lazy"></span>
        <?php endif; ?>
        <span class="rub-balloon" aria-hidden="true"></span>
        <span class="rub-name"><?= e($r['title']) ?></span>
      </a>
      <?php if ($max > 0 && !empty($r['children'])): ?>
      <ul class="rub-links" role="list">
        <?php foreach (array_slice($r['children'], 0, $max) as $c): ?>
        <li><a href="<?= e(PageController::href($c['path'])) ?>"><?= e($c['title']) ?></a></li>
        <?php endforeach; ?>
        <?php if (count($r['children']) > $max): ?>
        <li class="rub-more"><a href="<?= e(PageController::href($r['path'])) ?>">Toutes les pages (<?= count($r['children']) ?>)</a></li>
        <?php endif; ?>
      </ul>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
