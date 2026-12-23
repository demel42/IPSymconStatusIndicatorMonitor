# Versions-Historie

- 2.0.1 @ 23.12.2026 15:28
  - Änderung: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im neuen Panel „Protokollierung und Debug“ statt im Experten-Bereich
  - interne Änderungen
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Panel „Protokollierung und Debug“ mit Modul-Informationen/Ressourcenverbrauch, verdeckte Felder mit _einblenden_, Zuordnung des WebHooks prüfbar, Datenfluss-Helfer, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 2.0 @ 20.12.2026 13:16
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - die übergeordnete Instanz wird beim Anlegen über die Konsole vorgeschlagen
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`
    - Hilfsfunktionen für den Datenfluss (HEX-Kodierung bei `IPSModuleStrict`)
    - Fix: Datenfluss mit sehr großen Datenpaketen

- 1.11 @ 18.12.2026 11:31
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Änderung: Konfigurationsformular: Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Variablenprofile werden erst beim Übernehmen der Konfiguration angelegt
  - Änderung: Mindestversion Symcon 8.0
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Modul-Informationen als Dialog und auch im Debug
    - CheckVarProfile4Value(): Texte auch ohne angelegtes Variablenprofil (Darstellungen)
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 1.10.1 @ 07.12.2026 12:35
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt

- 1.10 @ 04.12.2026 08:07
  - Fix: Inaktivitäts-Alarm verglich Sekunden mit Minuten; dadurch ggfs. Fehlalarm kurz nach dem Blinken (bzw. immer bei "maximale Dauer von Inaktivität" = 0)
  - Fix: bei der Erkennung von "blinkt" wurde die Anzahl der Zustandswechsel um eins falsch ermittelt
  - Fix: Timer wird bei deaktivierter Instanz gestoppt bzw. beim Systemstart nicht gestartet
  - Fix: fehlerhafte MQTT-Meldungen (kein JSON, unerwartetes Topic, ungültige Zeitangabe) werden abgefangen
  - Neu: Panel "Modul-Aktivitäten" (Wechsel des Zustands, Alarm)
  - Änderung: Versions-Historie aus dem README in CHANGELOG.md verschoben; README ergänzt
  - update submodule CommonStubs
    - MaskSecrets(), unmaskierte Ausgabe per Formular
    - GetArrayElem() korrigiert
    - GetOAuthState()/CheckOAuthState()/ClearOAuthState(), UnregisterOAuth(), Fix UnregisterHook()
    - Submodul .style und GitHub-Action entfernt

- 1.9 @ 11.05.2026 15:02
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 1.8 @ 03.01.2025 14:17
  - update submodule CommonStubs

- 1.7 @ 28.09.2024 17:33
  - Verbesserung: mehr Debug bei der Verarbeitung der "States"
  - update submodule CommonStubs

- 1.6 @ 06.02.2024 09:46
  - Verbesserung: Angleichung interner Bibliotheken anlässlich IPS 7
  - update submodule CommonStubs

- 1.5 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 1.4 @ 06.07.2023 09:41
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.3 @ 14.05.2023 14:33
  - "Instanz ist inaktiv" beachten

- 1.2 @ 31.03.2023 15:14
  - mehr Debug für den Ergebnisempfang

- 1.1 @ 15.03.2023 10:17
  - Fix: Fehler bei der Datenverarbeitung vor dem ersten Datenempfang

- 1.0 @ 14.03.2023 11:09
  - Initiale Version
