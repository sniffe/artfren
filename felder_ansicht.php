<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use App\Ansicht;
use App\Auth;
use App\Felder;
use App\Helpers;
use App\I18n;
use App\Protokoll;

// Feldset, eigene Beschriftungen und Standardwerte der Installation.
Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Helpers::checkCsrf();
    $set = (string) ($_POST['feldset'] ?? '');
    if (!Ansicht::istSet($set)) {
        $set = Ansicht::STANDARD_SET;
    }
    $beschriftungen = [];
    foreach (array_keys(I18n::SPRACHEN) as $sprache) {
        $eingabe = $_POST['beschriftung'][$sprache] ?? [];
        $beschriftungen[$sprache] = is_array($eingabe) ? $eingabe : [];
    }
    $standardwerte = is_array($_POST['standardwert'] ?? null) ? $_POST['standardwert'] : [];

    Ansicht::speichern($set, $beschriftungen, $standardwerte);
    $anzahlB = array_sum(array_map('count', Ansicht::installationsBeschriftungen()));
    $anzahlS = count(Ansicht::standardwerte());
    Protokoll::schreibe('felder_ansicht', "Set {$set}, {$anzahlB} eigene Beschriftungen, {$anzahlS} Standardwerte");
    Helpers::flashSet('erfolg', t('feldansicht.gespeichert'));
    Helpers::redirect('/felder_ansicht.php');
}

// Je Feld: Formular- und Exportbeschriftung, der Standardtext ohne eigene Angabe der Installation.
$zeilen = [];
foreach (Felder::definiert() as $feld) {
    foreach (['feld.' . $feld['key'], 'feld.' . $feld['key'] . '.export'] as $key) {
        $zeilen[] = ['key' => $key, 'feld' => $feld['key'], 'export' => str_ends_with($key, '.export')];
    }
}

render('felder_ansicht', [
    'titel' => t('feldansicht.titel'),
    'aktuelleSeite' => 'felder_ansicht',
    'setName' => Ansicht::setName(),
    'zeilen' => $zeilen,
    'eigene' => Ansicht::installationsBeschriftungen(),
    'standardwerte' => Ansicht::standardwerte(),
]);
