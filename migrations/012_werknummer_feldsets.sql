-- Migration 012: Werksnummer, Blättern je Gruppe, vorbereitete Ansicht je Konto.
-- Feldsets, Beschriftungen und Standardwerte liegen in der Tabelle einstellungen
-- (Schlüssel feldset, beschriftungen, standardwerte) und brauchen keine Schemaänderung.

-- Werksnummer (Werks-ID), optional, nicht eindeutig erzwungen
ALTER TABLE kunstwerke ADD COLUMN werknummer TEXT;
CREATE INDEX idx_kunstwerke_werknummer ON kunstwerke(werknummer);

-- Werke pro Seite in Gruppenansicht und Web-Galerie; NULL = alle auf einer Seite
ALTER TABLE gruppen ADD COLUMN pro_seite INTEGER;

-- Vorbereitet für eine spätere Version: Ansicht je Konto (JSON); in 1.2.8 nicht ausgewertet
ALTER TABLE benutzer ADD COLUMN ansicht TEXT;
