# Versions-Historie

- 2.0.3 @ 26.12.2026 14:28
  - Neu: Hinweis im Formular, wenn der WebHook nicht registriert oder einer anderen Instanz zugeordnet ist
  - Neu: WebHook-Passwort im Formular verdeckt, mit _einblenden_ lesbar
  - interne Änderungen
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 2.0.2 @ 23.12.2026 14:46
  - Fix: Größe der Daten beim Speichern aus dem Editor begrenzt (1 MB)
  - Änderung: Anfragedaten im Debug maskiert

- 2.0.1 @ 22.12.2026 11:49
  - Fix: ohne Benutzer und Passwort ist der Editor (Laden/Speichern) nur noch mit dem Zugangsschlüssel aus „Editor öffnen“ erreichbar
  - Änderung: Konfigurationsformular – Modul-Informationen und Ressourcenverbrauch im Panel „Protokollierung und Debug“
  - update submodule CommonStubs

- 2.0 @ 20.12.2026 13:33
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - WebHook werden direkt bei Symcon registriert; die bisherigen Einträge in der WebHook-Control werden automatisch entfernt
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`

- 1.11 @ 18.12.2026 15:11
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Geheimnisse im Debug), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Mindestversion Symcon 8.0
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 1.10.1 @ 03.12.2026 08:14
  - Neu: Warnung oben im Formular direkt unter der Titelzeile, solange der Webhook nicht durch Benutzerkennung und Passwort abgesichert ist; das Panel "Zugriff auf Webhook" ist dann aufgeklappt
  - Neu: "Editor öffnen" übergibt bei abgesichertem Webhook einen zeitlich begrenzten Zugangsschlüssel (8 Stunden) statt nach Benutzerkennung/Passwort zu fragen; funktioniert auch mit Safari/iOS
  - Fix: Fehler beim Speichern im Editor (z. B. abgelaufene Anmeldung) wird angezeigt statt still ignoriert
  - Fix: doppelter Schrägstrich in der URL von "Editor öffnen", wenn keine Connect-Adresse verfügbar ist
  - Änderung: Spaltenbreiten der Liste "Bearbeitbare Elemente" und Breite der Auswahl bei "Editor öffnen" angepasst
  - Änderung: Zugangsdaten (Webhook-Passwort, Basic Auth, Zugangsschlüssel des Editors) werden im Debug maskiert; im Panel "Information" lassen sie sich für eine begrenzte Zeit einblenden
  - update submodule CommonStubs
    - `MaskSecrets()` inkl. optionaler unmaskierter Ausgabe
    - `GetOAuthState()`, `CheckOAuthState()`, `ClearOAuthState()`, `UnregisterOAuth()`
    - Fix `UnregisterHook()`

- 1.10 @ 30.11.2026 09:09
  - Änderung: Markdown-Editor von SimpleMDE (seit 2016 nicht mehr gepflegt) auf den Nachfolger EasyMDE 2.21.0 umgestellt; Editor und highlight.js werden mit fester Version und Integritätsprüfung (SRI) geladen
  - Fix: Markdown-Editor lädt/speichert über den konfigurierten Webhook (bisher fest "/hook/Markdown", ein geänderter Webhook-Pfad funktionierte nicht)
  - Änderung: Feld für den Webhook in der Konfiguration heißt jetzt "Webhook-Pfad" (statt "Bezeichnung")
  - Fix: Markdown-Editor gegen Einschleusen von Code über die Webhook-Parameter abgesichert (XSS)
  - Fix: Speichern im Editor prüft die übergebenen Daten (kein Absturz bei leerem/ungültigem Inhalt)
  - Änderung: Passwort für den Webhook wird als Passwortfeld (verdeckt) eingegeben, Vergleich der Zugangsdaten in konstanter Zeit
  - Änderung: Texte des Markdown-Editors übersetzbar
  - Fix: Absicherung bei fehlerhafter/unvollständiger Liste der Einträge
  - Fix: Tippfehler in Fehlermeldung und README
  - Änderung: neue Einträge in der Liste haben als Variable "kein Objekt" (1) statt 0 vorbelegt
  - interne Änderungen: Versions-Historie aus README in CHANGELOG.md verschoben, fortlaufende Build-Nummer, Code-Bereinigung
    - GitHub-Action (Style-Check) entfernt
  - update submodule CommonStubs
    - GetArrayElem(): Default wird zurückgeliefert, wenn ein Pfad nicht gefunden wird
    - GitHub-Action und Submodul .style entfernt

- 1.9 @ 11.05.2026 15:02
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 1.8 @ 27.03.2026 14:27
  - Änderung: Absicherung der Eingabe des WebHook durch einen regulären Ausdruck
  - Fix: Anpassung für IPS 9
  - interne Änderung
  - update submodule CommonStubs

- 1.7 @ 02.01.2025 14:28
  - interne Änderung
  - update submodule CommonStubs

- 1.6 @ 21.02.2024 11:10
  - Fix: Absicherung des Zugriffs auf fehlende Variablen
  - update submodule CommonStubs

- 1.5 @ 06.02.2024 09:46
  - Änderung: Angleichung interner Bibliotheken anlässlich IPS 7
  - update submodule CommonStubs

- 1.4 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 1.3 @ 04.07.2023 14:44
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.2 @ 24.10.2022 10:20
  - Neu: Markdown-Editor kann direkt von der Instanz-Konfiguration ausgerufen werden
  - Neu: Konfiguration des Markdown-Editors

- 1.1 @ 21.10.2022 17:41
  - Neu: Einbindung eines Markdown-Editors, der Webhook aufgerufen werden kann

- 1.0 @ 19.10.2022 16:48
  - Initiale Version
