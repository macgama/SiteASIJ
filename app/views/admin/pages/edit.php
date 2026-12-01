<?php
/**
 * Formulaire de page + éditeur de blocs.
 * Variables: $page, $errors, $blocks, $media, $parents, $links, $revisionCount, $homeExists
 */
use App\Controllers\AdminMediaController;
use App\Controllers\PageController;
use App\Settings;

$extraScripts = ['js/editor.js'];
$bodyClass = 'is-editor';
$wide = true;
$id = $page['id'] ? (int) $page['id'] : null;
$isHome = ($page['path'] ?? '') === '/';
$canBeHome = empty($page['parent_id']) && ($isHome || !$homeExists);
$parentPath = '';
foreach ($parents as $p) {
    if ((int) $p['id'] === (int) ($page['parent_id'] ?? 0)) {
        $parentPath = rtrim((string) $p['path'], '/');
    }
}
$editorData = [
    'blocks' => $blocks,
    'media' => (object) $media,
    'links' => $links,
    'maxBytes' => AdminMediaController::maxBytes(),
    'accept' => AdminMediaController::acceptAttr(),
    'isHome' => $isHome,
];
$children = $children ?? [];
$crumbs = $crumbs ?? [];
$ownIll = (string) ($page['illustration'] ?? '');
$autoIll = $illustrationAuto ?? 'balloon';
$isNewsList = ($page['path'] ?? '') === App\Pages::NEWS_PATH;
$json = json_encode($editorData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$err = fn(string $k) => isset($errors[$k]) ? '<p class="error" id="err-' . e($k) . '">' . e($errors[$k]) . '</p>' : '';
?>
<p class="breadcrumb"><a href="/admin/pages">Pages</a> › <?= $id ? e($page['title']) : 'Nouvelle page' ?></p>

<?php if ($errors): ?>
<div class="flash flash-error" role="alert">La page n’a pas été enregistrée&nbsp;: <?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<form id="page-form" class="editor-form" method="post" action="<?= $id ? '/admin/pages/' . $id : '/admin/pages' ?>" data-dirty-check data-new="<?= $id ? '0' : '1' ?>">
  <?= csrf_field() ?>
  <div class="editor-grid">
    <div class="editor-main">
      <div class="field field-title">
        <label for="f-title">Titre de la page</label>
        <input id="f-title" name="title" type="text" required maxlength="255" value="<?= e($page['title']) ?>" placeholder="Ex. Transports scolaires"<?= isset($errors['title']) ? ' aria-invalid="true" aria-describedby="err-title"' : '' ?>>
        <?= $err('title') ?>
      </div>

      <?php if ($isHome): ?>
      <section class="frame-card" aria-labelledby="frame-top">
        <h2 class="frame-title" id="frame-top">En-tête de l’accueil</h2>
        <p class="help">Le grand bandeau bleu en haut de l’accueil. Le titre est celui de la page (ci-dessus)&nbsp;; la photo d’en-tête (colonne de droite) remplace les ballons.</p>
        <div class="field">
          <label for="f-home-tagline">Phrase sous le titre</label>
          <input id="f-home-tagline" name="home_tagline" type="text" maxlength="300" value="<?= e(Settings::get('site_tagline')) ?>">
        </div>
        <div class="field">
          <label for="f-home-desc">Texte d’introduction <span class="optional">(facultatif)</span></label>
          <p class="help">Le même texte que la « Description courte » (colonne de droite).</p>
          <textarea id="f-home-desc" rows="2" maxlength="500" data-mirror="#f-meta"><?= e((string) $page['meta_description']) ?></textarea>
        </div>
        <div class="field">
          <label for="f-home-banner">Bandeau d’information urgente <span class="optional">(facultatif)</span></label>
          <p class="help">Bande jaune tout en haut de toutes les pages (fermeture d’école, neige…). Laissez vide pour la masquer.</p>
          <textarea id="f-home-banner" name="home_banner" rows="2" maxlength="500"><?= e(Settings::get('banner_text')) ?></textarea>
        </div>
      </section>
      <?php elseif ($id): ?>
      <section class="frame-card frame-auto frame-head" aria-labelledby="frame-top">
        <div class="frame-head-text">
          <h2 class="frame-title" id="frame-top">En-tête de la page</h2>
          <?php if ($crumbs): ?><p class="frame-crumbs muted small"><?= e(implode(' › ', array_column($crumbs, 'title'))) ?> › <?= e($page['menu_title'] ?: $page['title']) ?></p><?php endif; ?>
          <p class="help">Affiché automatiquement en haut de la page&nbsp;: le fil d’Ariane, le titre et un dessin (ou la photo d’en-tête choisie dans la colonne de droite).</p>
          <div class="field">
            <label for="f-illustration">Dessin de l’en-tête</label>
            <select id="f-illustration" name="illustration" data-ill-select data-ill-base="<?= e(asset('img/illustrations/')) ?>">
              <option value=""<?= $ownIll === '' ? ' selected' : '' ?> data-ill="<?= e($autoIll) ?>">Automatique (<?= e(PageController::ILLUSTRATIONS[$autoIll] ?? 'aucun') ?>)</option>
              <?php foreach (PageController::ILLUSTRATIONS as $k => $label): ?>
              <option value="<?= e($k) ?>" data-ill="<?= e($k) ?>"<?= $ownIll === $k ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
              <option value="none" data-ill="none"<?= $ownIll === 'none' ? ' selected' : '' ?>>Aucun dessin</option>
            </select>
            <?php if (empty($page['parent_id'])): ?><p class="help">Ce dessin figure aussi sur la carte de la rubrique, sur l’accueil, et sur les pages de la rubrique réglées sur « Automatique ».</p><?php endif; ?>
          </div>
        </div>
        <?php $shownIll = $ownIll !== '' ? $ownIll : $autoIll; ?>
        <div class="frame-ill" data-ill-preview<?= $shownIll === 'none' ? ' hidden' : '' ?>><img src="<?= e(asset('img/illustrations/' . ($shownIll === 'none' ? 'balloon' : $shownIll) . '.svg')) ?>" alt=""></div>
      </section>
      <?php endif; ?>

      <div class="field">
        <h2 class="label" id="content-label">Contenu de la page</h2>
        <p class="help">Le contenu est composé de blocs (texte, photos, documents…). Cliquez sur « Ajouter un bloc » pour commencer, ou glissez directement des photos et documents depuis votre ordinateur. Déplacez un bloc en le tirant par sa poignée ⠿. Raccourci&nbsp;: <kbd>Ctrl</kbd>+<kbd>S</kbd> pour enregistrer.</p>
        <div id="block-editor" class="block-editor" aria-labelledby="content-label"></div>
        <noscript><p class="flash flash-error">L’éditeur nécessite JavaScript. Activez-le dans votre navigateur.</p></noscript>
        <input type="hidden" name="blocks" id="f-blocks" value="<?= e(json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
        <script type="application/json" id="editor-data"><?= $json ?></script>
        <?= $err('blocks') ?>
      </div>

      <?php if ($isNewsList): ?>
      <section class="frame-card frame-auto" aria-labelledby="frame-sub">
        <h2 class="frame-title" id="frame-sub">Liste des actualités</h2>
        <p class="help">Sous le contenu, toutes les actualités publiées (les sous-pages de cette page) s’affichent automatiquement, la plus récente en premier.</p>
      </section>
      <?php elseif ($children && !$isHome): ?>
      <?php $subShown = ($page['subpages'] ?? '') !== 'hide'; ?>
      <section class="frame-card frame-auto" aria-labelledby="frame-sub">
        <h2 class="frame-title" id="frame-sub">Liste des sous-pages</h2>
        <p class="help">Sous le contenu, des liens vers les <?= count($children) ?> sous-pages s’affichent automatiquement (dans l’ordre de la liste des pages).</p>
        <input type="hidden" name="subpages_shown" value="1">
        <label class="check"><input type="checkbox" name="subpages_show" value="1"<?= $subShown ? ' checked' : '' ?>><span>Afficher cette liste</span></label>
        <div class="field">
          <label for="f-subpages-title">Titre de la liste</label>
          <input id="f-subpages-title" name="subpages_title" type="text" maxlength="255" value="<?= e((string) ($page['subpages_title'] ?? '')) ?>" placeholder="<?= e(PageController::subpagesTitle($blocks !== [])) ?>">
        </div>
        <ul class="frame-sublist" role="list">
          <?php foreach ($children as $c): ?><li><a href="/admin/pages/<?= (int) $c['id'] ?>"><?= e($c['menu_title'] ?: $c['title']) ?></a><?= $c['status'] !== 'published' ? ' <span class="muted small">(brouillon, non affichée)</span>' : '' ?></li><?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>

    <aside class="editor-side">
      <section class="card side-card">
        <h2 class="h3">Publication</h2>
        <fieldset class="radio-cards">
          <legend class="sr-only">Statut</legend>
          <label class="radio-card">
            <input type="radio" name="status" value="draft"<?= $page['status'] !== 'published' ? ' checked' : '' ?>>
            <span><strong>Brouillon</strong><small>Visible seulement par les administrateurs</small></span>
          </label>
          <label class="radio-card">
            <input type="radio" name="status" value="published"<?= $page['status'] === 'published' ? ' checked' : '' ?>>
            <span><strong>Publiée</strong><small>Visible par tous les visiteurs</small></span>
          </label>
        </fieldset>
        <div class="side-actions">
          <button type="submit" class="btn btn-primary btn-block" data-save>Enregistrer</button>
          <button type="submit" class="btn btn-block" name="after" value="preview">Enregistrer et voir l’aperçu</button>
        </div>
        <p class="save-state muted small" data-save-state aria-live="polite"><?= $id ? 'Aucune modification en cours.' : 'Nouvelle page, pas encore enregistrée.' ?></p>
        <?php if ($id): ?>
        <ul class="side-links" role="list">
          <?php if ($page['status'] === 'published'): ?><li><a href="<?= e(implode('/', array_map('rawurlencode', explode('/', (string) $page['path'])))) ?>" target="_blank" rel="noopener">Voir la page sur le site ↗</a></li><?php endif; ?>
          <li><a href="/admin/pages/<?= $id ?>/apercu">Aperçu de la version enregistrée</a></li>
          <li><a href="/admin/pages/<?= $id ?>/versions">Versions précédentes (<?= (int) $revisionCount ?>)</a></li>
        </ul>
        <?php if (!empty($page['updated_at'])): ?><p class="muted small">Dernière modification le <?= e(date_fr((string) $page['updated_at'], true)) ?></p><?php endif; ?>
        <?php endif; ?>
      </section>

      <section class="card side-card">
        <h2 class="h3">Place dans le menu</h2>
        <div class="field">
          <label for="f-parent">Page parente</label>
          <select id="f-parent" name="parent_id"<?= isset($errors['parent_id']) ? ' aria-invalid="true"' : '' ?>>
            <option value="" data-path="">— Aucune (premier niveau du menu)</option>
            <?php foreach ($parents as $p): ?>
            <option value="<?= (int) $p['id'] ?>" data-path="<?= e(rtrim((string) $p['path'], '/')) ?>"<?= (int) $p['id'] === (int) ($page['parent_id'] ?? 0) ? ' selected' : '' ?>><?= str_repeat('— ', (int) $p['depth']) . e($p['title']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('parent_id') ?>
        </div>
        <label class="check">
          <input type="checkbox" name="show_in_menu" value="1"<?= (int) $page['show_in_menu'] === 1 ? ' checked' : '' ?>>
          <span>Afficher cette page dans le menu</span>
        </label>
        <div class="field">
          <label for="f-menu-title">Titre court dans le menu <span class="optional">(facultatif)</span></label>
          <input id="f-menu-title" name="menu_title" type="text" maxlength="255" value="<?= e((string) $page['menu_title']) ?>" placeholder="Identique au titre">
        </div>
        <?php if ($canBeHome): ?>
        <label class="check">
          <input type="checkbox" name="is_home" value="1" data-is-home<?= $isHome ? ' checked' : '' ?>>
          <span>C’est la page d’accueil du site</span>
        </label>
        <?php endif; ?>
        <div class="field" data-slug-field<?= $isHome ? ' hidden' : '' ?>>
          <label for="f-slug">Adresse de la page</label>
          <p class="help" id="h-slug">Créée automatiquement à partir du titre. Modifiez-la seulement si nécessaire.</p>
          <div class="slug-input">
            <span class="slug-prefix" data-slug-prefix><?= e($parentPath) ?>/</span>
            <input id="f-slug" name="slug" type="text" maxlength="120" value="<?= e((string) $page['slug']) ?>" aria-describedby="h-slug" spellcheck="false" autocapitalize="off" data-slug<?= $id ? ' data-touched="1"' : '' ?>>
          </div>
          <?= $err('slug') ?>
          <?php if ($id && !$isHome): ?><p class="help">Attention&nbsp;: changer l’adresse casse les liens déjà partagés vers cette page.</p><?php endif; ?>
        </div>
      </section>

      <section class="card side-card"<?= !empty($isNews) ? ' data-news-card' : '' ?>>
        <h2 class="h3">Image et date</h2>
        <div class="field">
          <span class="label" id="cover-label">Image d’en-tête <span class="optional">(facultatif)</span></span>
          <p class="help"><?= $isHome ? 'Photo affichée dans l’en-tête de l’accueil, à la place des ballons.' : 'Grande photo affichée en haut de la page (à la place du dessin) et sur la carte de l’actualité.' ?></p>
          <div class="logo-picker" data-image-picker data-empty="Aucune image : l’en-tête utilise la couleur de la rubrique.">
            <input type="hidden" name="cover_media_id" value="<?= e((string) ($page['cover_media_id'] ?? '')) ?>">
            <div class="logo-preview cover-preview" data-logo-preview>
              <?php if (!empty($cover)): ?><img src="<?= e($cover['url']) ?>" alt="Image choisie"><?php else: ?><span class="muted">Aucune image : l’en-tête utilise la couleur de la rubrique.</span><?php endif; ?>
            </div>
            <div class="btn-row">
              <button type="button" class="btn" data-logo-choose aria-describedby="cover-label">Choisir une image</button>
              <button type="button" class="btn btn-ghost" data-logo-clear<?= !empty($cover) ? '' : ' hidden' ?>>Retirer l’image</button>
            </div>
          </div>
          <?= $err('cover_media_id') ?>
        </div>
        <div class="field">
          <label for="f-news-date">Date de l’actualité <span class="optional">(pour les actualités)</span></label>
          <p class="help" id="h-news-date">Les actualités (pages placées sous « Actualités ») sont classées par cette date, la plus récente en premier sur l’accueil.</p>
          <input id="f-news-date" name="news_date" type="date" value="<?= e((string) ($page['news_date'] ?? '')) ?>" aria-describedby="h-news-date"<?= isset($errors['news_date']) ? ' aria-invalid="true"' : '' ?>>
          <?= $err('news_date') ?>
        </div>
      </section>

      <section class="card side-card">
        <h2 class="h3">Moteurs de recherche</h2>
        <div class="field">
          <label for="f-meta">Description courte <span class="optional">(facultatif)</span></label>
          <p class="help" id="h-meta">Une ou deux phrases affichées par Google sous le titre de la page<?= $isHome ? ', et sous le titre de l’accueil' : ', et sous le titre de la page quand elle n’a pas encore de contenu' ?>.</p>
          <textarea id="f-meta" name="meta_description" rows="3" maxlength="500" aria-describedby="h-meta f-meta-count" data-counter="160"><?= e((string) $page['meta_description']) ?></textarea>
          <p class="muted small" id="f-meta-count" data-counter-out></p>
        </div>
      </section>

      <?php if ($id): ?>
      <section class="card side-card side-danger">
        <h2 class="h3">Supprimer la page</h2>
        <p class="small">La suppression est définitive. Les sous-pages doivent d’abord être déplacées ou supprimées.</p>
        <button type="submit" form="delete-form" class="btn btn-danger btn-block">Supprimer cette page</button>
      </section>
      <?php endif; ?>
    </aside>
  </div>
  <div class="mobile-savebar">
    <span class="muted small" data-save-state-mobile></span>
    <button type="submit" class="btn btn-primary">Enregistrer</button>
  </div>
</form>
<?php if ($id): ?>
<form id="delete-form" method="post" action="/admin/pages/<?= $id ?>/supprimer" data-confirm="Supprimer définitivement la page « <?= e($page['title']) ?> » ? Cette action est irréversible." data-no-dirty>
  <?= csrf_field() ?>
</form>
<?php endif; ?>
