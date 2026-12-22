<?php
declare(strict_types=1);
?>
<h2><?php p($l->t('Ansichten in den Apps')); ?></h2>
<?php if ($_['views'] === []): ?>
    <p><?php p($l->t('Keine App-Ansichten verfügbar.')); ?></p>
<?php endif; ?>
<?php foreach ($_['views'] as $view): ?>
    <details>
        <summary>
            <?php p($l->t($view['label'])); ?>
            <?php if ($view['visible'] === null): ?>
                · <?php p($l->t('Sichtbarkeit unbekannt')); ?>
            <?php elseif (!$view['visible']): ?>
                · <?php p($l->t('Kein Zugriff')); ?>
            <?php elseif (!$view['complete']): ?>
                · <?php p($l->t('Teilvorschau')); ?>
            <?php endif; ?>
        </summary>
        <?php if ($view['visible'] === null): ?>
            <p><?php p($l->t('Die App hat keine verlässliche Sichtprüfung geliefert.')); ?></p>
        <?php elseif (!$view['visible']): ?>
            <p><?php p($l->t('Für dieses Konto ist kein Einstieg in die App freigegeben.')); ?></p>
        <?php else: ?>
            <?php if (!$view['complete']): ?>
                <p><?php p($l->t('Die App kann nur einen Teil der Ansicht prüfen. Weitere Aktionen können vom jeweiligen Datensatz abhängen.')); ?></p>
            <?php endif; ?>
            <?php foreach ($view['sections'] as $section): ?>
                <details class="orgsuite-preview-section">
                    <summary><?php p($section['label']); ?></summary>
                    <?php if ($section['controls'] !== []): ?>
                        <ul>
                            <?php foreach ($section['controls'] as $control): ?>
                                <li><button type="button" disabled><?php p($control); ?></button></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p><?php p($l->t('Dieser Bereich ist sichtbar.')); ?></p>
                    <?php endif; ?>
                </details>
            <?php endforeach; ?>
            <?php if ($view['sections'] === []): ?>
                <p><?php p($l->t('Der App-Einstieg ist sichtbar.')); ?></p>
            <?php endif; ?>
        <?php endif; ?>
    </details>
<?php endforeach; ?>
