<?php
declare(strict_types=1);

require __DIR__ . '/upload_pruefung.php';
require __DIR__ . '/src/bootstrap.php';

use App\Ansicht;
use App\Auth;
use App\GruppeRepository;
use App\Helpers;
use App\WerkRepository;

Auth::requireAdmin();
$werkRepo = WerkRepository::neu();

// Filter und Standardsortierung kommen aus dem Feldset. Parameter für Filter, die das Set
// nicht anbietet, werden ignoriert (auch aus alten Lesezeichen).
$angebot = Ansicht::filter();
$text = static fn(string $n): string => is_scalar($_GET[$n] ?? null) ? mb_substr(trim((string) $_GET[$n]), 0, 200) : '';
$filter = ['q' => $text('q')];
foreach (['ort', 'maler', 'technik', 'herkunft', 'werktyp', 'format', 'status', 'web_freigabe', 'ohne_bild'] as $f) {
    $filter[$f] = in_array($f, $angebot, true) ? $text($f) : '';
}
foreach (['entstehungsjahr' => 'jahr', 'wert' => 'wert'] as $f => $n) {
    foreach (['von', 'bis'] as $g) {
        $filter[$n . '_' . $g] = in_array($f, $angebot, true) ? $text($n . '_' . $g) : '';
    }
}
// Ohne Angabe gilt „in Gruppe“, die Auswahl zeigt dann aber neutral „–“.
$filter['gruppe_modus'] = in_array('gruppe', $angebot, true) && in_array($text('gruppe_modus'), ['in', 'nicht_in'], true) ? $text('gruppe_modus') : '';
$filter['filter_gruppe'] = in_array('gruppe', $angebot, true) && ctype_digit($text('filter_gruppe')) ? $text('filter_gruppe') : '';
$filter['suche_felder'] = Ansicht::suche();

$standardSortierung = Ansicht::sortierung();
// Sortieren nach einem ausgeblendeten Feld gilt nicht (auch nicht über die Adresse).
$sortAngefragt = is_string($_GET['sort'] ?? null) && isset(WerkRepository::SORTIERUNGEN[$_GET['sort']])
    && Ansicht::sichtbar(substr(WerkRepository::SORTIERUNGEN[$_GET['sort']], 2));
$sortierung = $sortAngefragt ? (string) $_GET['sort'] : WerkRepository::sortierSchluessel($standardSortierung['feld']);
$absteigend = $sortAngefragt ? ($_GET['richtung'] ?? '') === 'ab' : $standardSortierung['richtung'] === 'desc';
$proSeite = 50;

$gruppe = null;
if (($_GET['gruppe_id'] ?? '') !== '') {
    $gruppe = GruppeRepository::neu()->finde((int) $_GET['gruppe_id']);
    if ($gruppe === null) {
        Helpers::flashSet('fehler', t('gruppen.nicht_gefunden'));
        Helpers::redirect('/gruppen.php');
    }
}

$gesamtAnzahl = $werkRepo->zaehle($filter);
$seitenAnzahl = max(1, (int) ceil($gesamtAnzahl / $proSeite));
$seite = min(max(1, (int) ($_GET['seite'] ?? 1)), $seitenAnzahl);

render('werke_liste', [
    'titel' => $gruppe ? t('werke.fuer_gruppe', ['name' => $gruppe['name']]) : t('werke.titel'),
    'aktuelleSeite' => 'werke',
    'breit' => true,
    'werke' => $werkRepo->suche($filter, $sortierung, $absteigend, $proSeite, ($seite - 1) * $proSeite),
    'trefferIds' => $werkRepo->ids($filter),
    'orte' => $werkRepo->orte(),
    'malerListe' => $werkRepo->maler(),
    'filterWerte' => array_combine(['technik', 'herkunft', 'werktyp', 'format'], array_map(
        static fn(string $f): array => in_array($f, $angebot, true) ? $werkRepo->werte($f) : [],
        ['technik', 'herkunft', 'werktyp', 'format'],
    )),
    'angebot' => $angebot,
    'spalten' => Ansicht::spalten(),
    'gruppenListe' => in_array('gruppe', $angebot, true) ? GruppeRepository::neu()->namen() : [],
    'filter' => $filter,
    'sortierung' => $sortierung,
    'absteigend' => $absteigend,
    'seite' => $seite,
    'seitenAnzahl' => $seitenAnzahl,
    'gesamtAnzahl' => $gesamtAnzahl,
    'summen' => $werkRepo->summe($filter),
    'gruppe' => $gruppe,
    'aktuelleMitglieder' => $gruppe ? $werkRepo->mitgliedIds((int) $gruppe['id']) : [],
    'freieBilder' => \App\BildUpload::unzugeordnet(),
]);
