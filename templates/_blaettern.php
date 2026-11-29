<?php
/**
 * Blätterleiste für Listen mit Seiten: erste, zurück, Seitenzahlen mit Auslassungen,
 * weiter, letzte und ein Feld für die Seitenzahl. Reines GET, kein JavaScript.
 * Bei nur einer Seite erscheint nichts.
 *
 * @var int      $seite         aktuelle Seite (1 … $seitenAnzahl)
 * @var int      $seitenAnzahl
 * @var callable $seitenUrl     fn(int $seite): string – Adresse einer Seite mit allen übrigen Parametern
 * @var string   $seitenAktion  Ziel des Eingabeformulars (Pfad ohne Query)
 * @var array    $seitenParameter übrige GET-Parameter (name => wert oder Liste) für das Eingabeformular
 */
declare(strict_types=1);

use App\Helpers;

if ($seitenAnzahl <= 1) {
    return;
}
// Erste, letzte und zwei Nachbarn je Seite; Lücken als „…“.
$nummern = array_values(array_unique(array_filter(
    [1, $seite - 2, $seite - 1, $seite, $seite + 1, $seite + 2, $seitenAnzahl],
    static fn(int $n): bool => $n >= 1 && $n <= $seitenAnzahl,
)));
sort($nummern);
$versteckteFelder = static function (array $parameter, string $prefix = '') use (&$versteckteFelder): string {
    $html = '';
    foreach ($parameter as $name => $wert) {
        $voll = $prefix === '' ? (string) $name : $prefix . '[' . $name . ']';
        if (is_array($wert)) {
            $html .= $versteckteFelder($wert, $voll);
        } elseif (is_scalar($wert) && (string) $wert !== '') {
            $html .= '<input type="hidden" name="' . Helpers::e($voll) . '" value="' . Helpers::e((string) $wert) . '">';
        }
    }
    return $html;
};
?>
<nav class="seiten-nav blaettern" aria-label="<?= Helpers::e(t('blaettern.label')) ?>">
    <?php if ($seite > 1): ?>
        <a href="<?= Helpers::e($seitenUrl(1)) ?>" class="btn btn--klein"><?= Helpers::e(t('allg.erste_seite')) ?></a>
        <a href="<?= Helpers::e($seitenUrl($seite - 1)) ?>" class="btn btn--klein" rel="prev"><?= Helpers::e(t('allg.zurueck_seite')) ?></a>
    <?php endif; ?>
    <span class="blaettern__nummern">
        <?php $vorige = 0; foreach ($nummern as $n): ?>
            <?php if ($n > $vorige + 1): ?><span class="blaettern__luecke" aria-hidden="true">…</span><?php endif; ?>
            <?php if ($n === $seite): ?>
                <span class="btn btn--klein blaettern__aktuell" aria-current="page"><?= $n ?></span>
            <?php else: ?>
                <a href="<?= Helpers::e($seitenUrl($n)) ?>" class="btn btn--klein" aria-label="<?= Helpers::e(t('blaettern.seite_n', ['n' => $n])) ?>"><?= $n ?></a>
            <?php endif; ?>
        <?php $vorige = $n; endforeach; ?>
    </span>
    <?php if ($seite < $seitenAnzahl): ?>
        <a href="<?= Helpers::e($seitenUrl($seite + 1)) ?>" class="btn btn--klein" rel="next"><?= Helpers::e(t('allg.weiter_seite')) ?></a>
        <a href="<?= Helpers::e($seitenUrl($seitenAnzahl)) ?>" class="btn btn--klein"><?= Helpers::e(t('allg.letzte_seite')) ?></a>
    <?php endif; ?>
    <form method="get" action="<?= Helpers::e($seitenAktion) ?>" class="blaettern__sprung">
        <?= $versteckteFelder($seitenParameter) ?>
        <label for="blaettern-seite"><?= Helpers::e(t('blaettern.seite')) ?></label>
        <input type="number" id="blaettern-seite" name="seite" min="1" max="<?= $seitenAnzahl ?>" value="<?= $seite ?>" inputmode="numeric">
        <span class="text-sekundaer"><?= Helpers::e(t('blaettern.von_n', ['n' => $seitenAnzahl])) ?></span>
        <button type="submit" class="btn btn--klein"><?= Helpers::e(t('blaettern.los')) ?></button>
    </form>
</nav>
