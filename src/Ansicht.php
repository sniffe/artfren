<?php
declare(strict_types=1);

namespace App;

/**
 * Feldsets: wie die Installation Werke zeigt (Spalten, Sortierung, Filter und Suche der
 * Werkliste, ausgeblendete Felder, Beschriftungen) und welche Standardwerte neue Werke
 * bekommen.
 *
 * Einzige Stelle, an der die Sets stehen. Sie sollen sich nach den ersten Erfahrungen
 * leicht ändern lassen, darum sind sie Daten (SETS) und kein verstreuter Code.
 *
 * Wirksame Ansicht, in dieser Reihenfolge:
 *   1. Konto (benutzer.ansicht) – vorbereitet, in 1.2.8 nie gesetzt
 *   2. Installation (einstellungen.feldset)
 *   3. Set 'sammlung' (entspricht dem Verhalten bis 1.2.7)
 * Aufrufer fragen nur diese Klasse, nie die Einstellung selbst. Eigene Sets kommen später
 * als weitere Quelle hinzu, ohne dass sich die Aufrufer ändern.
 *
 * Ausgeblendete Felder behalten ihre Daten; das Set blendet nur aus, es schaltet nie frei
 * (Rechte und Web-Freigabe gelten weiter).
 */
final class Ansicht
{
    public const STANDARD_SET = 'sammlung';

    /** Spalten der Werkliste: 'bild' ist das Vorschaubild, alle anderen sind Feldschlüssel. */
    public const SETS = [
        'sammlung' => [
            'spalten'      => ['bild', 'ort', 'maler', 'titel', 'format', 'technik', 'entstehungsjahr', 'ankaufjahr', 'ankauf', 'ankaufswert', 'wert'],
            'sortierung'   => ['feld' => 'maler', 'richtung' => 'asc'],
            'ausgeblendet' => [],
            'filter'       => ['ort', 'maler', 'status', 'web_freigabe', 'ohne_bild', 'gruppe'],
            'suche'        => ['maler', 'titel', 'ort', 'technik', 'ankauf', 'werknummer'],
            'beschriftungen' => ['de' => [], 'en' => []],
        ],
        'werkverzeichnis' => [
            'spalten'      => ['bild', 'werknummer', 'titel', 'entstehungsjahr', 'technik', 'format', 'ort', 'wert'],
            'sortierung'   => ['feld' => 'werknummer', 'richtung' => 'asc'],
            'ausgeblendet' => ['ankaufjahr', 'ankauf', 'ankaufswert'],
            'filter'       => ['ort', 'technik', 'entstehungsjahr', 'status', 'web_freigabe', 'ohne_bild', 'gruppe'],
            'suche'        => ['werknummer', 'titel', 'ort', 'technik'],
            'beschriftungen' => [
                'de' => ['feld.ort' => 'Standort', 'feld.maler' => 'Künstler/in'],
                'en' => ['feld.ort' => 'Location', 'feld.maler' => 'Artist'],
            ],
        ],
    ];

    /** Filterbausteine der Werkliste in fester Reihenfolge. */
    public const FILTER_BAUSTEINE = ['ort', 'maler', 'technik', 'herkunft', 'werktyp', 'format', 'entstehungsjahr', 'wert', 'status', 'web_freigabe', 'ohne_bild', 'gruppe'];

    /** Felder, die die Suche durchsuchen kann (Textspalten in kunstwerke). */
    public const SUCH_FELDER = ['werknummer', 'maler', 'titel', 'ort', 'technik', 'ankauf', 'format', 'herkunft', 'copyright'];

    /** Felder mit Standardwert (einzeilige Textfelder, ohne Werksnummer: die ist je Werk verschieden). */
    public const STANDARDWERT_FELDER = ['maler', 'titel', 'ort', 'format', 'technik', 'ankauf', 'herkunft', 'copyright'];

    /**
     * Abgeleitete Beschriftungen: Gibt es für den Schlüssel nichts Eigenes, gilt die
     * Beschriftung des Formularfelds (aus Set oder Installation), sonst die Sprachdatei.
     */
    private const ABGELEITET = [
        'werke.spalte_ort'  => 'feld.ort',
        'werke.spalte_jahr' => 'feld.entstehungsjahr',
    ];

    public const MAX_BESCHRIFTUNG = 60;
    public const MAX_STANDARDWERT = 500;

    /** @var array<string, mixed>|null */
    private static ?array $wirksam = null;
    /** @var array<string, array<string, string>>|null */
    private static ?array $installation = null;
    private static bool $inAufloesung = false;

    // ------------------------------------------------------------ Set

    /** Name des wirksamen Sets. */
    public static function setName(): string
    {
        return self::wirksam()['name'];
    }

    /**
     * Wirksame Ansicht. $benutzerId ist für die spätere Einstellung je Konto vorbereitet
     * und wird in 1.2.8 nicht ausgewertet.
     *
     * @return array{name: string, spalten: string[], sortierung: array{feld: string, richtung: string}, ausgeblendet: string[], filter: string[], suche: string[], beschriftungen: array<string, array<string, string>>}
     */
    public static function fuer(?int $benutzerId = null): array
    {
        return self::wirksam();
    }

    public static function istSet(string $name): bool
    {
        return isset(self::SETS[$name]);
    }

    public static function sichtbar(string $feld): bool
    {
        return !in_array($feld, self::wirksam()['ausgeblendet'], true);
    }

    /** @return string[] */
    public static function ausgeblendet(): array
    {
        return self::wirksam()['ausgeblendet'];
    }

    /** @return string[] */
    public static function spalten(): array
    {
        return array_values(array_filter(self::wirksam()['spalten'], static fn(string $s): bool => $s === 'bild' || self::sichtbar($s)));
    }

    /** @return array{feld: string, richtung: string} */
    public static function sortierung(): array
    {
        return self::wirksam()['sortierung'];
    }

    /** @return string[] Filterbausteine der Werkliste, nie mit ausgeblendeten Feldern */
    public static function filter(): array
    {
        return array_values(array_filter(self::wirksam()['filter'], static fn(string $f): bool => self::sichtbar($f)));
    }

    /** @return string[] Felder, die die Suche durchsucht, nie ausgeblendete */
    public static function suche(): array
    {
        return array_values(array_filter(self::wirksam()['suche'], static fn(string $f): bool => in_array($f, self::SUCH_FELDER, true) && self::sichtbar($f)));
    }

    /** Leert den Zwischenspeicher (nach dem Speichern von Einstellungen). */
    public static function vergiss(): void
    {
        self::$wirksam = null;
        self::$installation = null;
    }

    // ------------------------------------------------------------ Beschriftungen

    /**
     * Eigene Beschriftung für einen Übersetzungsschlüssel oder null (dann gilt die Sprachdatei).
     * Reihenfolge: Installation → Set; für abgeleitete Schlüssel danach das Formularfeld.
     */
    public static function beschriftung(string $key, string $sprache): ?string
    {
        if (!self::istBeschriftbar($key) || self::$inAufloesung) {
            return null;
        }
        self::$inAufloesung = true; // Einstellungen lesen darf nicht wieder hierher führen
        try {
            $installation = self::installationsBeschriftungen()[$sprache] ?? [];
            $set = self::wirksam()['beschriftungen'][$sprache] ?? [];
            foreach ([$key, self::ABGELEITET[$key] ?? null, self::exportBasis($key)] as $k) {
                if ($k === null) {
                    continue;
                }
                if (($installation[$k] ?? '') !== '') {
                    return $installation[$k];
                }
                if (($set[$k] ?? '') !== '') {
                    return $set[$k];
                }
            }
            return null;
        } catch (\Throwable) {
            return null;
        } finally {
            self::$inAufloesung = false;
        }
    }

    /** Schlüssel, deren Text Set und Installation ersetzen dürfen. */
    public static function istBeschriftbar(string $key): bool
    {
        if (isset(self::ABGELEITET[$key])) {
            return true;
        }
        if (!str_starts_with($key, 'feld.')) {
            return false;
        }
        $basis = substr($key, 5);
        if (str_ends_with($basis, '.export')) {
            $basis = substr($basis, 0, -7);
        }
        return in_array($basis, array_column(Felder::definiert(), 'key'), true);
    }

    /** Beschriftung des Sets (ohne Installation) für die Admin-Seite; null = Sprachdatei. */
    public static function setBeschriftung(string $key, string $sprache): ?string
    {
        $set = self::wirksam()['beschriftungen'][$sprache] ?? [];
        return ($set[$key] ?? '') !== '' ? $set[$key] : null;
    }

    /** @return array<string, array<string, string>> sprache => [key => text] */
    public static function installationsBeschriftungen(): array
    {
        if (self::$installation !== null) {
            return self::$installation;
        }
        $daten = self::json('beschriftungen');
        $ergebnis = [];
        foreach (I18n::SPRACHEN as $sprache => $_) {
            foreach ((array) ($daten[$sprache] ?? []) as $k => $text) {
                $text = is_string($text) ? self::sauber($text) : '';
                if (is_string($k) && self::istBeschriftbar($k) && $text !== '') {
                    $ergebnis[$sprache][$k] = mb_substr($text, 0, self::MAX_BESCHRIFTUNG);
                }
            }
        }
        return self::$installation = $ergebnis;
    }

    // ------------------------------------------------------------ Standardwerte

    /** @return array<string, string> feld => Standardwert (nur gesetzte, nur sichtbare Felder) */
    public static function standardwerte(): array
    {
        $daten = self::json('standardwerte');
        $ergebnis = [];
        foreach (self::STANDARDWERT_FELDER as $feld) {
            $wert = $daten[$feld] ?? null;
            if (is_string($wert) && ($wert = trim((string) preg_replace('/\s+/u', ' ', $wert))) !== '' && self::sichtbar($feld)) {
                $ergebnis[$feld] = mb_substr($wert, 0, self::MAX_STANDARDWERT);
            }
        }
        return $ergebnis;
    }

    // ------------------------------------------------------------ Speichern

    /**
     * Speichert Set, Beschriftungen und Standardwerte der Installation (nur geprüfte Werte).
     *
     * @param array<string, array<string, string>> $beschriftungen sprache => [key => text]
     * @param array<string, string> $standardwerte feld => wert
     */
    public static function speichern(string $set, array $beschriftungen, array $standardwerte): void
    {
        $sauber = [];
        foreach (I18n::SPRACHEN as $sprache => $_) {
            foreach ((array) ($beschriftungen[$sprache] ?? []) as $k => $text) {
                $text = is_scalar($text) ? self::sauber((string) $text) : '';
                if (is_string($k) && self::istBeschriftbar($k) && $text !== '') {
                    $sauber[$sprache][$k] = mb_substr($text, 0, self::MAX_BESCHRIFTUNG);
                }
            }
        }
        $werte = [];
        foreach (self::STANDARDWERT_FELDER as $feld) {
            $w = $standardwerte[$feld] ?? '';
            $w = is_scalar($w) ? trim((string) preg_replace('/\s+/u', ' ', (string) $w)) : '';
            if ($w !== '') {
                $werte[$feld] = mb_substr($w, 0, self::MAX_STANDARDWERT);
            }
        }
        Einstellungen::setze('feldset', self::istSet($set) ? $set : self::STANDARD_SET);
        Einstellungen::setze('beschriftungen', $sauber === [] ? '' : (string) json_encode($sauber, JSON_UNESCAPED_UNICODE));
        Einstellungen::setze('standardwerte', $werte === [] ? '' : (string) json_encode($werte, JSON_UNESCAPED_UNICODE));
        self::vergiss();
    }

    // ------------------------------------------------------------ intern

    /**
     * Beschriftung bereinigen: eine Zeile, ohne geschweifte Klammern (sonst könnte sie wie
     * ein Platzhalter {…} wirken) und ohne Steuerzeichen.
     */
    private static function sauber(string $text): string
    {
        return trim((string) preg_replace(['/[{}\x00-\x1F\x7F]/u', '/\s+/u'], ['', ' '], $text));
    }

    /** @return array<string, mixed> */
    private static function wirksam(): array
    {
        if (self::$wirksam !== null) {
            return self::$wirksam;
        }
        $name = Einstellungen::hol('feldset', self::STANDARD_SET);
        if (!self::istSet($name)) {
            $name = self::STANDARD_SET;
        }
        return self::$wirksam = ['name' => $name] + self::SETS[$name];
    }

    private static function exportBasis(string $key): ?string
    {
        return str_starts_with($key, 'feld.') && str_ends_with($key, '.export') ? substr($key, 0, -7) : null;
    }

    /**
     * JSON-Einstellung lesen. Ungültiges JSON gilt als leer, wird einmal protokolliert
     * und geleert, damit keine Seite daran scheitert.
     *
     * @return array<string, mixed>
     */
    private static function json(string $schluessel): array
    {
        $roh = Einstellungen::hol($schluessel);
        if ($roh === '') {
            return [];
        }
        $daten = json_decode($roh, true);
        if (is_array($daten)) {
            return $daten;
        }
        try {
            Einstellungen::setze($schluessel, '');
            Protokoll::schreibe('einstellung_ungueltig', "Einstellung {$schluessel} war kein gültiges JSON und wurde geleert", ['id' => null, 'benutzername' => 'System']);
        } catch (\Throwable) {
            // Lesen darf daran nie scheitern.
        }
        return [];
    }
}
