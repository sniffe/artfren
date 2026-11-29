<?php
/** @var string $setName */
/** @var array<int, array{key: string, feld: string, export: bool}> $zeilen */
/** @var array<string, array<string, string>> $eigene */
/** @var array<string, string> $standardwerte */
declare(strict_types=1);

use App\Ansicht;
use App\Helpers;
use App\I18n;

// Standardtext einer Beschriftung ohne eigene Angabe der Installation: Set, sonst Sprachdatei.
$standardText = static function (string $key, string $sprache): string {
    $set = Ansicht::setBeschriftung($key, $sprache)
        ?? (str_ends_with($key, '.export') ? Ansicht::setBeschriftung(substr($key, 0, -7), $sprache) : null);
    if ($set !== null) {
        return $set;
    }
    $datei = APP_ROOT . '/lang/' . $sprache . '.php';
    $texte = is_file($datei) ? (array) (require $datei) : [];
    return (string) ($texte[$key] ?? $key);
};
$feldName = static fn(string $feld): string => \App\Felder::label($feld);
?>
<div class="toolbar">
    <h2 class="toolbar__titel"><?= Helpers::e(t('feldansicht.titel')) ?></h2>
</div>
<p class="text-sekundaer"><?= Helpers::e(t('feldansicht.beschreibung')) ?></p>

<form method="post" action="/felder_ansicht.php" class="feldansicht">
    <?= Helpers::csrfField() ?>

    <section class="karte mt-m">
        <h3><?= Helpers::e(t('feldansicht.set_titel')) ?></h3>
        <p class="text-klein text-sekundaer"><?= Helpers::e(t('feldansicht.set_hinweis')) ?></p>
        <div class="set-auswahl">
            <?php foreach (array_keys(Ansicht::SETS) as $name): ?>
                <label class="set-karte">
                    <span class="set-karte__kopf">
                        <input type="radio" name="feldset" value="<?= Helpers::e($name) ?>" <?= $setName === $name ? 'checked' : '' ?>>
                        <strong><?= Helpers::e(t('feldansicht.set_' . $name)) ?></strong>
                    </span>
                    <span class="text-klein text-sekundaer"><?= Helpers::e(t('feldansicht.set_' . $name . '_beschr')) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="mt-m"><button type="submit" class="btn btn--primaer"><?= Helpers::e(t('allg.speichern')) ?></button></p>
    </section>

    <section class="karte mt-m">
        <h3><?= Helpers::e(t('feldansicht.beschriftungen_titel')) ?></h3>
        <p class="text-klein text-sekundaer"><?= Helpers::e(t('feldansicht.beschriftungen_hinweis', ['max' => Ansicht::MAX_BESCHRIFTUNG])) ?></p>
        <table class="liste beschriftungen">
            <thead>
                <tr>
                    <th><?= Helpers::e(t('feldansicht.spalte_feld')) ?></th>
                    <?php foreach (I18n::SPRACHEN as $sprache => $anzeige): ?>
                        <th><?= Helpers::e(t('feldansicht.spalte_eigen', ['sprache' => $anzeige])) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($zeilen as $z): ?>
                <tr<?= $z['export'] ? ' class="beschriftung-export"' : '' ?>>
                    <td data-label="<?= Helpers::e(t('feldansicht.spalte_feld')) ?>">
                        <?= Helpers::e($z['export'] ? t('feldansicht.export_ueberschrift') : $feldName($z['feld'])) ?>
                        <?php if (!Ansicht::sichtbar($z['feld'])): ?><span class="text-klein text-sekundaer"> <?= Helpers::e(t('feld.ausgeblendet_zusatz')) ?></span><?php endif; ?>
                    </td>
                    <?php foreach (array_keys(I18n::SPRACHEN) as $sprache): ?>
                        <td data-label="<?= Helpers::e(I18n::SPRACHEN[$sprache]) ?>">
                            <input type="text" name="beschriftung[<?= $sprache ?>][<?= Helpers::e($z['key']) ?>]"
                                   value="<?= Helpers::e($eigene[$sprache][$z['key']] ?? '') ?>"
                                   placeholder="<?= Helpers::e($standardText($z['key'], $sprache)) ?>"
                                   maxlength="<?= Ansicht::MAX_BESCHRIFTUNG ?>"
                                   aria-label="<?= Helpers::e($feldName($z['feld']) . ($z['export'] ? ' – ' . t('feldansicht.export_ueberschrift') : '') . ' (' . I18n::SPRACHEN[$sprache] . ')') ?>">
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="karte mt-m">
        <h3><?= Helpers::e(t('feldansicht.standardwerte_titel')) ?></h3>
        <p class="text-klein text-sekundaer"><?= Helpers::e(t('feldansicht.standardwerte_hinweis')) ?></p>
        <div class="feldreihe">
            <?php foreach (Ansicht::STANDARDWERT_FELDER as $feld): if (!Ansicht::sichtbar($feld)) { continue; } ?>
                <div class="feld">
                    <label for="standardwert-<?= $feld ?>"><?= Helpers::e($feldName($feld)) ?></label>
                    <input type="text" id="standardwert-<?= $feld ?>" name="standardwert[<?= $feld ?>]"
                           value="<?= Helpers::e($standardwerte[$feld] ?? '') ?>" maxlength="<?= Ansicht::MAX_STANDARDWERT ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <p class="mt-m"><button type="submit" class="btn btn--primaer"><?= Helpers::e(t('allg.speichern')) ?></button></p>
</form>
