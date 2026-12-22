<?php
declare(strict_types=1);
?>
<form method="post" action="<?php p($_['url']); ?>" autocomplete="off">
    <input type="hidden" name="requesttoken" value="<?php p($_['requesttoken']); ?>">
    <label for="orgsuite-target"><?php p($l->t('Nextcloud-Benutzer-ID')); ?></label>
    <input id="orgsuite-target" type="text" name="uid" maxlength="255" required>
    <button type="submit" class="primary"><?php p($l->t('Vorschau anzeigen')); ?></button>
</form>
