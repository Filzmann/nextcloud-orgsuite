<?php
/** @var OCP\IL10N $l */
/** @var array $_ */
/** @var ?string $organizationAdminUrl */

$organizationAdminUrl = $_['organizationAdminUrl'] ?? null;
?>
<section id="orgsuite-admin" class="section" aria-labelledby="orgsuite-admin-heading">
    <h2 id="orgsuite-admin-heading"><?php p($l->t('Filzmann Hub')); ?></h2>
    <p><?php p($l->t('Organisationsweite Einstellungen (Organisation, Kalenderkontext, Rechte innerhalb von Fachgruppen) werden in der flz_organization-Verwaltung gepflegt.')); ?></p>
    <?php if ($organizationAdminUrl !== null): ?>
    <p><a class="button" href="<?php print_unescaped($organizationAdminUrl); ?>"><?php p($l->t('Zur Organisationsverwaltung (flz_organization)')); ?></a></p>
    <iframe class="orgsuite-org-admin-frame" src="<?php print_unescaped($organizationAdminUrl); ?>" title="<?php p($l->t('Organisationsverwaltung (flz_organization)')); ?>" loading="lazy"></iframe>
    <?php endif; ?>
    <div id="orgsuite-external-links-admin"></div>
    <div id="orgsuite-suite-label-admin"></div>
    <div id="orgsuite-suite-icon-admin"></div>
    <div id="orgsuite-suite-menu-admin"></div>
</section>
