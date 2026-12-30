<?php
declare(strict_types=1);

style('orgsuite', 'preview');
?>
<div id="orgsuite-preview">
    <h1><?php p($l->t('Berechtigungsvorschau')); ?></h1>
    <?php if ($_['status'] === 403): ?>
        <p role="alert"><?php p($l->t('Für dieses Konto ist die Vorschau gesperrt.')); ?></p>
    <?php else: ?>
        <p><?php p($l->t('Prüfe die Menüs, Seiten und Bedienelemente eines Kontos. Deine Sitzung bleibt aktiv.')); ?></p>
        <?php require __DIR__ . '/partials/frontend/preview-form.php'; ?>
        <?php if ($_['status'] === 503): ?>
            <p role="alert"><?php p($l->t('Die Vorschau ist momentan nicht verfügbar.')); ?></p>
        <?php elseif ($_['status'] !== 200): ?>
            <p role="alert"><?php p($l->t('Bitte gib die genaue Benutzer-ID eines aktiven Kontos ein.')); ?></p>
        <?php elseif (isset($_['uid'])): ?>
            <h2><?php p($l->t('Schreibgeschützte Vorschau für %s', [$_['uid']])); ?></h2>
            <?php require __DIR__ . '/partials/frontend/preview-menu-list.php'; ?>
            <?php require __DIR__ . '/partials/frontend/preview-app-list.php'; ?>
            <a href="<?php p($_['url']); ?>"><?php p($l->t('Vorschau beenden')); ?></a>
        <?php endif; ?>
    <?php endif; ?>
</div>
