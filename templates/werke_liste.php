<?php
/** @var array $werke */
/** @var int[] $trefferIds */
/** @var string[] $orte */
/** @var string[] $malerListe */
/** @var array<string, mixed> $filter */
/** @var string $sortierung */
/** @var bool $absteigend */
/** @var int $seite */
/** @var int $seitenAnzahl */
/** @var int $gesamtAnzahl */
/** @var array $summen */
/** @var array|null $gruppe */
/** @var int[] $aktuelleMitglieder */
/** @var string[] $freieBilder */
/** @var array<string, string[]> $filterWerte */
/** @var string[] $angebot */
/** @var string[] $spalten */
/** @var array $gruppenListe */
declare(strict_types=1);

use App\Helpers;

$gruppeId = $gruppe !== null ? (int) $gruppe['id'] : null;
$auswahlSchluessel = $gruppeId !== null ? 'auswahl_gruppe_' . $gruppeId : 'auswahl_neu';
$auswahlStart = $gruppeId !== null ? json_encode($aktuelleMitglieder) : 'null';

$url = static function (array $ueberschreiben = []): string {
    $params = array_merge($_GET, $ueberschreiben);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '/werke.php?' . http_build_query($params);
};

$kopf = static function (string $feld, string $text, bool $zahl = false) use ($url, $sortierung, $absteigend): string {
    $aktiv = $sortierung === $feld;
    $richtung = $aktiv && !$absteigend ? 'ab' : null;
    $pfeil = $aktiv ? ($absteigend ? ' ▼' : ' ▲') : '';
    return '<th' . ($zahl ? ' class="num"' : '') . '><a class="' . ($aktiv ? 'sortiert' : '') . '" href="'
        . Helpers::e($url(['sort' => $feld, 'richtung' => $richtung, 'seite' => null])) . '">'
        . Helpers::e($text) . $pfeil . '</a></th>';
};
// Alle Filterparameter der Werkliste (zum Zurücksetzen und zur Erkennung „Filter aktiv“).
$filterParameter = ['q', 'ort', 'maler', 'technik', 'herkunft', 'werktyp', 'format', 'jahr_von', 'jahr_bis', 'wert_von', 'wert_bis', 'status', 'web_freigabe', 'ohne_bild', 'filter_gruppe', 'gruppe_modus'];
$filterAktiv = false;
foreach ($filterParameter as $p) {
    if ($p !== 'gruppe_modus' && ($filter[$p] ?? '') !== '') {
        $filterAktiv = true;
    }
}
$zuruecksetzen = $url(array_fill_keys(array_merge($filterParameter, ['seite']), null));
// Tabellenkopf: "(€)"-Suffix weglassen, da Spaltenbreite begrenzt.
$thLabel = static fn(string $key): string => str_replace(' (€)', '', t($key));
$geldLocale = \App\I18n::aktiv() === 'de' ? 'de-DE' : 'en-US';

// Spalten der Werkliste (Feldset): Sortierschlüssel, Beschriftung, Ausrichtung, Klasse.
$spaltenDef = static function (string $sp) use ($thLabel): array {
    return match ($sp) {
        'bild'            => ['sort' => null, 'label' => t('werke.spalte_bild'), 'zahl' => false, 'klasse' => 'zelle-bild'],
        'ort'             => ['sort' => 'ort', 'label' => t('werke.spalte_ort'), 'zahl' => false, 'klasse' => 'zelle-ort'],
        'maler'           => ['sort' => 'maler', 'label' => t('feld.maler'), 'zahl' => false, 'klasse' => 'zelle-maler'],
        'titel'           => ['sort' => 'titel', 'label' => t('feld.titel'), 'zahl' => false, 'klasse' => 'zelle-titel'],
        'werknummer'      => ['sort' => 'werknummer', 'label' => t('feld.werknummer'), 'zahl' => false, 'klasse' => 'zelle-werknummer'],
        'entstehungsjahr' => ['sort' => 'jahr', 'label' => t('werke.spalte_jahr'), 'zahl' => true, 'klasse' => 'num'],
        'ankaufjahr'      => ['sort' => 'ankaufsjahr', 'label' => $thLabel('feld.ankaufjahr'), 'zahl' => true, 'klasse' => 'num'],
        'ankauf'          => ['sort' => 'gekauft_von', 'label' => t('feld.ankauf'), 'zahl' => false, 'klasse' => ''],
        'ankaufswert'     => ['sort' => 'ankaufswert', 'label' => $thLabel('feld.ankaufswert'), 'zahl' => true, 'klasse' => 'num'],
        'wert'            => ['sort' => 'wert', 'label' => $thLabel('feld.wert'), 'zahl' => true, 'klasse' => 'num'],
        default           => ['sort' => null, 'label' => \App\Felder::label($sp), 'zahl' => false, 'klasse' => ''],
    };
};
$zelle = static function (string $sp, array $w): string {
    $wert = $w[$sp] ?? null;
    return match ($sp) {
        'ankaufswert', 'wert' => Helpers::formatGeld($wert !== null ? (float) $wert : null),
        default               => Helpers::e((string) ($wert ?? '')),
    };
};
?>
<div data-auswahl-schluessel="<?= Helpers::e($auswahlSchluessel) ?>"
     data-geld-locale="<?= Helpers::e($geldLocale) ?>"
     data-auswahl-start="<?= Helpers::e($auswahlStart) ?>"
     data-treffer-ids="<?= Helpers::e(json_encode($trefferIds)) ?>">

<?php if ($gruppe): ?>
    <h2><?= Helpers::e(t('werke.fuer_gruppe', ['name' => $gruppe['name']])) ?></h2>
    <p class="text-sekundaer"><?= Helpers::e(t('werke.gruppe_hinweis')) ?></p>
<?php else: ?>
    <div class="toolbar">
        <h2 style="margin:0;"><?= Helpers::e(t('werke.titel')) ?></h2>
        <a href="/werk_bearbeiten.php" class="btn btn--primaer"><?= Helpers::e(t('werke.neu_anlegen')) ?></a>
    </div>
<?php endif; ?>

<form method="get" action="/werke.php" class="werkstatt-leiste">
    <?php if ($gruppeId !== null): ?><input type="hidden" name="gruppe_id" value="<?= $gruppeId ?>"><?php endif; ?>
    <input type="hidden" name="sort" value="<?= Helpers::e($sortierung) ?>">
    <?php if ($absteigend): ?><input type="hidden" name="richtung" value="ab"><?php endif; ?>
    <div class="feld">
        <label for="q"><?= Helpers::e(t('werke.suche_label')) ?></label>
        <input type="search" id="q" name="q" value="<?= Helpers::e($filter['q']) ?>" placeholder="<?= Helpers::e(t('werke.suche_placeholder')) ?>">
    </div>
    <?php // Am Handy sind die Filter eingeklappt (reines CSS, kein JavaScript); mit aktivem Filter offen.
    $aktiveFilter = count(array_filter($filterParameter, static fn(string $p): bool => !in_array($p, ['q', 'gruppe_modus'], true) && ($filter[$p] ?? '') !== '')); ?>
    <input type="checkbox" id="filter-zeigen" class="filter-schalter" <?= $aktiveFilter > 0 ? 'checked' : '' ?>>
    <label for="filter-zeigen" class="btn filter-schalter__knopf"><?= Helpers::e($aktiveFilter > 0 ? t('werke.filter_zeigen_aktiv', ['n' => $aktiveFilter]) : t('werke.filter_zeigen')) ?></label>
    <div class="filter-felder">
    <?php foreach ($angebot as $baustein): ?>
        <?php if ($baustein === 'ort' || $baustein === 'maler' || isset($filterWerte[$baustein])):
            $optionen = $baustein === 'ort' ? $orte : ($baustein === 'maler' ? $malerListe : $filterWerte[$baustein]);
            $beschriftung = $baustein === 'ort' ? t('werke.spalte_ort') : \App\Felder::label($baustein); ?>
        <div class="feld feld--filter">
            <label for="filter-<?= $baustein ?>"><?= Helpers::e($beschriftung) ?></label>
            <select id="filter-<?= $baustein ?>" name="<?= $baustein ?>">
                <option value=""><?= Helpers::e(t('werke.alle_werte')) ?></option>
                <?php foreach ($optionen as $wert): ?>
                    <option value="<?= Helpers::e((string) $wert) ?>" <?= $filter[$baustein] === (string) $wert ? 'selected' : '' ?>><?= Helpers::e((string) $wert) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php elseif ($baustein === 'entstehungsjahr' || $baustein === 'wert'):
            $n = $baustein === 'entstehungsjahr' ? 'jahr' : 'wert';
            $schritt = $baustein === 'entstehungsjahr' ? '1' : '0.01'; ?>
        <div class="feld feld--bereich">
            <span class="feld-titel"><?= Helpers::e($baustein === 'entstehungsjahr' ? t('werke.spalte_jahr') : str_replace(' (€)', '', \App\Felder::label('wert'))) ?></span>
            <span class="bereich">
                <input type="number" name="<?= $n ?>_von" step="<?= $schritt ?>" value="<?= Helpers::e((string) $filter[$n . '_von']) ?>" placeholder="<?= Helpers::e(t('filter.von')) ?>" aria-label="<?= Helpers::e(t('filter.von')) ?>">
                <span aria-hidden="true">–</span>
                <input type="number" name="<?= $n ?>_bis" step="<?= $schritt ?>" value="<?= Helpers::e((string) $filter[$n . '_bis']) ?>" placeholder="<?= Helpers::e(t('filter.bis')) ?>" aria-label="<?= Helpers::e(t('filter.bis')) ?>">
            </span>
        </div>
        <?php elseif ($baustein === 'status'): ?>
        <div class="feld feld--filter">
            <label for="status"><?= Helpers::e(t('feld.status_farbe')) ?></label>
            <select id="status" name="status">
                <option value=""><?= Helpers::e(t('werke.alle_status')) ?></option>
                <option value="ohne" <?= $filter['status'] === 'ohne' ? 'selected' : '' ?>><?= Helpers::e(t('werke.ohne_markierung')) ?></option>
                <?php foreach (Helpers::STATUS_FARBEN as $wert => $label): ?>
                    <option value="<?= $wert ?>" <?= $filter['status'] === $wert ? 'selected' : '' ?>><?= Helpers::e(t('status.' . $wert)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php elseif ($baustein === 'web_freigabe'): ?>
        <div class="feld feld--filter">
            <label for="web_freigabe"><?= Helpers::e(t('werke.web_freigabe_label')) ?></label>
            <select id="web_freigabe" name="web_freigabe">
                <option value=""><?= Helpers::e(t('werke.alle_status')) ?></option>
                <option value="ja" <?= $filter['web_freigabe'] === 'ja' ? 'selected' : '' ?>><?= Helpers::e(t('werke.freigegeben')) ?></option>
                <option value="nein" <?= $filter['web_freigabe'] === 'nein' ? 'selected' : '' ?>><?= Helpers::e(t('werke.nicht_freigegeben')) ?></option>
            </select>
        </div>
        <?php elseif ($baustein === 'ohne_bild'): ?>
        <div class="feld feld--schalter">
            <span class="feld-titel" aria-hidden="true">&nbsp;</span>
            <label class="schalter-beschriftung">
                <input type="checkbox" name="ohne_bild" value="1" <?= $filter['ohne_bild'] ? 'checked' : '' ?>>
                <?= Helpers::e(t('werke.ohne_bild')) ?>
            </label>
        </div>
        <?php elseif ($baustein === 'gruppe'): ?>
        <div class="feld feld--gruppe">
            <span class="feld-titel"><?= Helpers::e(t('werke.filter_gruppe')) ?></span>
            <span class="gruppenfilter">
                <select name="gruppe_modus" aria-label="<?= Helpers::e(t('werke.filter_gruppe_modus')) ?>">
                    <option value="" <?= $filter['gruppe_modus'] === '' ? 'selected' : '' ?>><?= Helpers::e(t('werke.gruppe_modus_offen')) ?></option>
                    <option value="in" <?= $filter['gruppe_modus'] === 'in' ? 'selected' : '' ?>><?= Helpers::e(t('werke.in_gruppe')) ?></option>
                    <option value="nicht_in" <?= $filter['gruppe_modus'] === 'nicht_in' ? 'selected' : '' ?>><?= Helpers::e(t('werke.nicht_in_gruppe')) ?></option>
                </select>
                <select name="filter_gruppe" aria-label="<?= Helpers::e(t('werke.filter_gruppe')) ?>">
                    <option value=""><?= Helpers::e(t('werke.gruppe_waehlen')) ?></option>
                    <?php foreach ($gruppenListe as $g): ?>
                        <option value="<?= (int) $g['id'] ?>" <?= $filter['filter_gruppe'] === (string) $g['id'] ? 'selected' : '' ?>><?= Helpers::e($g['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </span>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
    <button type="submit" class="btn"><?= Helpers::e(t('werke.filtern')) ?></button>
    <?php if ($filterAktiv): ?>
        <a href="<?= Helpers::e($zuruecksetzen) ?>" class="btn"><?= Helpers::e(t('werke.filter_zuruecksetzen')) ?></a>
    <?php endif; ?>
</form>

<div class="treffer-auswahl text-klein">
    <span class="text-sekundaer"><?= Helpers::e(t('werke.treffer_info', ['n' => $gesamtAnzahl, 'seite' => $seite, 'gesamt' => $seitenAnzahl])) ?></span>
    <?php if ($gesamtAnzahl > 0): ?>
        <button type="button" class="btn btn--klein" data-treffer-auswaehlen><?= Helpers::e(t('werke.alle_auswaehlen', ['n' => $gesamtAnzahl])) ?></button>
        <button type="button" class="btn btn--klein" data-treffer-abwaehlen><?= Helpers::e(t('werke.abwaehlen')) ?></button>
    <?php endif; ?>
</div>

<table class="werkliste">
    <thead>
        <tr>
            <th></th>
            <?php foreach ($spalten as $sp): $d = $spaltenDef($sp); ?>
                <?= $d['sort'] !== null ? $kopf($d['sort'], $d['label'], $d['zahl']) : '<th' . ($d['zahl'] ? ' class="num"' : '') . '>' . Helpers::e($d['label']) . '</th>' ?>
            <?php endforeach; ?>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($werke as $w):
        $thumb = Helpers::bildUrl($w['bild_id'], $w['bild_dateiname'], 't');
        // Am Handy wird das Bild bildschirmbreit gezeigt – dafür die mittlere Größe.
        $bildMittel = $thumb ? Helpers::bildUrl($w['bild_id'], $w['bild_dateiname'], 'm') : null;
        $zeilenUrl = $url() . '#werk-' . (int) $w['id'];
        $werkText = trim(($w['maler'] ?? '') . ' – ' . ($w['titel'] ?? ''), ' –'); ?>
        <tr id="werk-<?= (int) $w['id'] ?>"
            data-ankaufswert="<?= $w['ankaufswert'] !== null && \App\Ansicht::sichtbar('ankaufswert') ? Helpers::e((string) $w['ankaufswert']) : '' ?>"
            data-wert="<?= $w['wert'] !== null ? Helpers::e((string) $w['wert']) : '' ?>">
            <td class="zelle-auswahl" data-label="<?= Helpers::e(t('werke.auswahl_label')) ?>"><input type="checkbox" data-werk-id="<?= (int) $w['id'] ?>" aria-label="<?= Helpers::e(t('werke.auswahl_aria')) ?>"></td>
            <?php foreach ($spalten as $sp): $d = $spaltenDef($sp); ?>
            <?php if ($sp === 'bild'): ?>
                <td class="zelle-bild" data-label="<?= Helpers::e(t('werke.spalte_bild')) ?>">
                    <?php if ($thumb): ?>
                        <div class="thumb-wrapper">
                            <a href="/werk.php?id=<?= (int) $w['id'] ?>" class="thumb-link" tabindex="-1" aria-hidden="true"><img class="thumb" src="<?= Helpers::e($thumb) ?>"
                                 srcset="<?= Helpers::e($thumb) ?> 96w, <?= Helpers::e($bildMittel) ?> 800w"
                                 sizes="(max-width: 720px) 100vw, 48px" alt="" loading="lazy"></a>
                            <?php if (($w['bild_anzahl'] ?? 1) > 1): ?>
                                <span class="bild-anzahl-badge">+<?= (int) $w['bild_anzahl'] - 1 ?></span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <button type="button" class="platzhalter-thumb platzhalter-thumb--aktiv"
                                data-bild-zuweisen="<?= (int) $w['id'] ?>"
                                data-werk-text="<?= Helpers::e($werkText) ?>"
                                data-erwartet="<?= Helpers::e((string) $w['bild_dateiname']) ?>"
                                data-ruecksprung="<?= Helpers::e($zeilenUrl) ?>"
                                title="<?= $w['bild_dateiname'] ? Helpers::e(t('werke.bild_fehlt', ['name' => $w['bild_dateiname']])) : Helpers::e(t('werke.bild_hochladen')) ?>"
                                aria-label="<?= Helpers::e(t('werke.bild_hochladen')) ?>">+</button>
                    <?php endif; ?>
                </td>
            <?php else: ?>
                <td<?= $d['klasse'] !== '' ? ' class="' . $d['klasse'] . '"' : '' ?> data-label="<?= Helpers::e($d['label']) ?>"><?= $zelle($sp, $w) ?></td>
            <?php endif; ?>
            <?php endforeach; ?>
            <td class="zelle-aktionen" data-label="" style="white-space:nowrap;">
                <?php if ($w['status_farbe']): ?><span class="status-punkt status-punkt--<?= Helpers::e($w['status_farbe']) ?>" title="<?= Helpers::e(Helpers::statusLabel($w['status_farbe'])) ?>"></span><?php endif; ?>
                <a href="/werk.php?id=<?= (int) $w['id'] ?>" class="ikon-link" title="<?= Helpers::e(t('werk.ansehen')) ?>" aria-label="<?= Helpers::e(t('werk.ansehen')) ?>"><?= Helpers::icon('auge') ?></a>
                <a href="/werk_bearbeiten.php?id=<?= (int) $w['id'] ?>&amp;zurueck=<?= rawurlencode($zeilenUrl) ?>" class="ikon-link" title="<?= Helpers::e(t('allg.bearbeiten')) ?>" aria-label="<?= Helpers::e(t('allg.bearbeiten')) ?>"><?= Helpers::icon('stift') ?></a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$werke): ?>
        <tr><td colspan="<?= count($spalten) + 2 ?>" class="text-sekundaer"><?= Helpers::e(t('werke.leer')) ?></td></tr>
    <?php endif; ?>
    </tbody>
    <tfoot>
        <tr class="summen-zeile">
            <?php // Summen stehen unter Ankaufswert und Preis; der Text füllt die Spalten davor.
            $summenSpalten = array_values(array_filter($spalten, static fn(string $sp): bool => in_array($sp, ['ankaufswert', 'wert'], true)));
            $erste = $summenSpalten === [] ? count($spalten) : (int) array_search($summenSpalten[0], $spalten, true);
            ?>
            <td colspan="<?= $erste + 1 ?>" class="text-sekundaer text-klein">
                <?= Helpers::e(t('werke.summe_label')) ?>
                · <?= Helpers::e(t('werke.summe_info', ['n' => $gesamtAnzahl, 'm' => (int) ($summen['ohne_wert'] ?? 0)])) ?>
            </td>
            <?php foreach (array_slice($spalten, $erste) as $sp): ?>
                <td class="num text-sekundaer text-klein"><?= in_array($sp, ['ankaufswert', 'wert'], true) ? Helpers::formatGeld((float) ($summen[$sp] ?? 0) ?: null) : '' ?></td>
            <?php endforeach; ?>
            <td></td>
        </tr>
    </tfoot>
</table>

<?php
$seitenUrl = static fn(int $n): string => $url(['seite' => $n > 1 ? $n : null]);
$seitenAktion = '/werke.php';
$seitenParameter = array_diff_key($_GET, ['seite' => true]);
require __DIR__ . '/_blaettern.php';
?>

<div class="auswahl-leiste">
    <span>
        <strong data-auswahl-zaehler>0</strong> <?= Helpers::e(t('gruppe_neu.zaehler_suffix')) ?>
        <span class="text-sekundaer" data-auswahl-summen hidden>
            · <?= Helpers::e(t('werke.auswahl_summe_wert', ['betrag' => ''])) ?><span data-auswahl-wert></span>
            <?php if (\App\Ansicht::sichtbar('ankaufswert')): ?>
            · <?= Helpers::e(t('werke.auswahl_summe_ankaufswert', ['betrag' => ''])) ?><span data-auswahl-ankaufswert></span>
            <?php endif; ?>
        </span>
    </span>
    <div class="toolbar-aktionen">
        <button type="button" class="btn btn--klein" data-auswahl-leeren><?= Helpers::e(t('werke.auswahl_leeren')) ?></button>
        <?php if ($gruppe): ?>
            <form method="post" action="/gruppe.php" data-auswahl-formular>
                <?= Helpers::csrfField() ?>
                <input type="hidden" name="aktion" value="mitglieder_speichern">
                <input type="hidden" name="gruppe_id" value="<?= $gruppeId ?>">
                <button type="submit" class="btn btn--klein btn--primaer"><?= Helpers::e(t('werke.mitglieder_speichern')) ?></button>
            </form>
            <a href="/gruppe.php?id=<?= $gruppeId ?>" class="btn btn--klein"><?= Helpers::e(t('allg.abbrechen')) ?></a>
        <?php else: ?>
            <a href="/gruppe_neu.php" class="btn btn--klein btn--akzent"><?= Helpers::e(t('werke.gruppe_anlegen')) ?></a>
            <form method="post" action="/papierkorb.php" data-auswahl-formular
                  data-bestaetigen="<?= Helpers::e(t('werke.papierkorb_frage')) ?>">
                <?= Helpers::csrfField() ?>
                <input type="hidden" name="aktion" value="bulk_papierkorb">
                <button type="submit" class="btn btn--klein btn--gefahr"><?= Helpers::icon('papierkorb') ?> <?= Helpers::e(t('werke.in_papierkorb')) ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

</div>

<dialog id="bild-dialog" class="dialog">
    <form method="post" action="/werk_bild.php" enctype="multipart/form-data">
        <?= Helpers::csrfField() ?>
        <input type="hidden" name="werk_id" value="">
        <input type="hidden" name="zurueck" value="">
        <h3><?= Helpers::e(t('werke.bild_dialog_titel')) ?></h3>
        <p class="text-sekundaer" data-dialog-werk></p>
        <p class="text-klein text-sekundaer" data-dialog-erwartet hidden></p>
        <div class="feld">
            <label for="dialog-bild"><?= Helpers::e(t('werke.bild_upload_label')) ?></label>
            <input type="file" id="dialog-bild" name="bild" accept=".jpg,.jpeg,.png,.gif,.webp,image/*">
        </div>
        <div class="feld">
            <label for="dialog-vorhanden"><?= Helpers::e(t('werke.bild_vorhanden_label')) ?></label>
            <input type="text" id="dialog-vorhanden" name="vorhandenes_bild" list="liste-freie-bilder" autocomplete="off"
                   placeholder="<?= $freieBilder ? Helpers::e(t('werke.bild_placeholder_viele', ['n' => count($freieBilder)])) : Helpers::e(t('werke.bild_placeholder_leer')) ?>">
        </div>
        <div class="toolbar-aktionen">
            <button type="submit" class="btn btn--primaer"><?= Helpers::e(t('werke.bild_zuweisen')) ?></button>
            <button type="button" class="btn" data-dialog-schliessen><?= Helpers::e(t('allg.abbrechen')) ?></button>
        </div>
    </form>
</dialog>
<datalist id="liste-freie-bilder"><?php foreach ($freieBilder as $b): ?><option value="<?= Helpers::e($b) ?>"><?php endforeach; ?></datalist>

<script src="<?= \App\Helpers::asset('/assets/auswahl.js') ?>"></script>
<script src="<?= \App\Helpers::asset('/assets/bild-dialog.js') ?>"></script>
