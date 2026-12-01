<?php
declare(strict_types=1);
/** Encadré « Informations importantes » (accueil). @var array $b @var array $data */
use App\Auth;
use App\Blocks;

$title = Blocks::str($data, 'title') ?: 'Informations importantes';
$html = App\Html::display(Blocks::str($data, 'html'));
if ($html === '' && !Auth::isAdmin()) {
    return;
}
$hid = 'infos-' . e((string) ($b['id'] ?? 'home'));
?>
<aside class="block block-infos infos-panel" aria-labelledby="<?= $hid ?>">
  <h2 id="<?= $hid ?>" class="infos-title"><span class="infos-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 3a6 6 0 0 0-6 6v3.5L4.5 16h15L18 12.5V9a6 6 0 0 0-6-6zM10 19a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/></svg></span><?= e($title) ?></h2>
  <?php if ($html !== ''): ?><div class="infos-body prose"><?= $html ?></div>
  <?php else: ?><p class="admin-hint">Encadré vide : ajoutez-y les informations urgentes (visible seulement par les administrateurs).</p><?php endif; ?>
</aside>
