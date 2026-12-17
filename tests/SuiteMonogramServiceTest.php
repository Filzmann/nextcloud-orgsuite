<?php

declare(strict_types=1);

namespace {
    use OCA\OrgSuite\Service\SuiteMonogramService;
    use function OCA\OrgSuite\Tests\Support\assertSameValue;
    use function OCA\OrgSuite\Tests\Support\assertThrows;

    // Kerninvariante: Das Monogramm sind die Anfangsbuchstaben der Namensbestandteile
    // ohne Rechtsformzusätze, maximal drei Buchstaben, nur Unicode-Buchstaben.
    assertSameValue('AD', SuiteMonogramService::monogram('ambulante dienste e.V.'), 'ambulante dienste e.V. muss AD ergeben.');
    assertSameValue('AD', SuiteMonogramService::monogram('Ambulante Dienste'), 'Ambulante Dienste muss AD ergeben.');
    assertSameValue('F', SuiteMonogramService::monogram('Filzmann'), 'Ein einzelnes Wort ergibt seinen Anfangsbuchstaben.');
    assertSameValue('MS', SuiteMonogramService::monogram('Müller & Söhne GmbH'), 'Rechtsformen und Sonderzeichen werden ausgelassen.');
    assertSameValue('ÄDZ', SuiteMonogramService::monogram('Ärzte Dienst Zentrum'), 'Umlaute bleiben Buchstaben und werden großgeschrieben.');
    assertSameValue('ABG', SuiteMonogramService::monogram('Alpha Beta Gamma Delta'), 'Das Monogramm ist auf drei Buchstaben begrenzt.');
    assertSameValue('AB', SuiteMonogramService::monogram('Alpha Beta Gamma', 2), 'Die Buchstabenanzahl ist begrenzbar.');
    assertSameValue('', SuiteMonogramService::monogram(''), 'Ein leerer Name ergibt kein Monogramm.');
    assertSameValue('', SuiteMonogramService::monogram('   '), 'Ein Name aus Leerzeichen ergibt kein Monogramm.');
    assertSameValue('', SuiteMonogramService::monogram('e.V.'), 'Eine reine Rechtsform ergibt kein Monogramm.');
    assertSameValue('', SuiteMonogramService::monogram('### 123'), 'Ein Name ohne Buchstaben ergibt kein Monogramm.');
    assertSameValue('', SuiteMonogramService::monogram("\xC3"), 'Ungültige UTF-8-Eingabe ergibt kein Monogramm statt Fehlausgabe.');
    assertSameValue('A', SuiteMonogramService::monogram('Alpha', 0), 'Eine ungültige Begrenzung wird auf mindestens einen Buchstaben korrigiert.');

    foreach (['ambulante dienste e.V.', 'Ambulante Dienste', 'Müller & Söhne GmbH'] as $name) {
        $letters = SuiteMonogramService::monogram($name);
        if (preg_match('/^[\p{L}]+$/u', $letters) !== 1) {
            throw new RuntimeException("Das Monogramm von {$name} enthält Nicht-Buchstaben: {$letters}");
        }
    }

    echo "OrgSuite monogram service tests passed\n";
}
