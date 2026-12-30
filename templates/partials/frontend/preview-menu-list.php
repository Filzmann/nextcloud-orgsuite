<?php
declare(strict_types=1);
?>
<?php if ($_['menus'] === []): ?>
    <p><?php p($l->t('Für dieses Konto sind keine Suite-Menüs sichtbar.')); ?></p>
<?php endif; ?>
<?php foreach ($_['menus'] as $menu): ?>
    <section>
        <h3><?php p($menu['label']); ?></h3>
        <ul>
            <?php foreach ($menu['items'] as $item): ?>
                <li><?php p($item); ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>
