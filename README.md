[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Code](https://img.shields.io/badge/Code-PHP-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

## Dokumentation

**Inhaltsverzeichnis**

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Funktionsreferenz](#4-funktionsreferenz)
5. [Konfiguration](#5-konfiguration)
6. [Anhang](#6-anhang)
7. [Versions-Historie](#7-versions-historie)

## 1. Funktionsumfang

Das Modul stellt eine Funktion zur Verfügung, um Texte mit Markdown in HTML umzuwandeln.
Zusätzlich gibt es die Möglichkeit, über einen externen WYSIWYG-Editor solche Texte zu erfassen.

## 2. Voraussetzungen

- Symcon ab Version 8.2

## 3. Installation

### a. Installation des Moduls

Im [Module Store](https://www.symcon.de/service/dokumentation/komponenten/verwaltungskonsole/module-store/) ist das Modul unter dem Suchbegriff *Markdown* zu finden.<br>
Alternativ kann das Modul über [Module Control](https://www.symcon.de/service/dokumentation/modulreferenz/module-control/) unter Angabe der URL
`https://github.com/demel42/IPSymconMarkdown.git` installiert werden.

### b. Einrichtung in IPS

_Instanz hinzufügen_ anwählen und als Hersteller _(sonstiges)_ sowie als Gerät _Markdown_ auswählen. Die entstehende Instanz hat keine Eigenschaften.

## 4. Funktionsreferenz

`string Markdown_Convert2HTML(integer $InstanzID, string $markdown, array $opts)`<br>
Wandelt den übergebenen Markdown-codierten Text in HTML um.<br>
Als Einstellungen stehen in _opts_ zur Verfügung, Beschreibung siehe _Properties_ -> _Standardwerte_

## 5. Konfiguration

### Markdown

#### Properties

| Eigenschaft                | Typ     | Standardwert   | Beschreibung |
| :------------------------- | :------ | :------------- | :----------- |
| Instanz deaktivieren       | boolean | false          | Instanz temporär deaktivieren |
|                            |         |                | |
| Zugriff zum Webhook        |         |                | |
| ... Webhook-Pfad           | string  | /hook/Markdown | muss geändert werden, wenn es mehr als eine Instanz gibt |
| ... Benutzerkennung        | string  |                | optionale Benutzerkennung zur Authentifizierung per _BasicAuth_; ohne Benutzerkennung und Passwort ist der Editor nur über _Editor öffnen_ (mit Zugangsschlüssel) erreichbar |
| ... Passwort               | string  |                | optionales Passwort zur Authentifizierung; verdeckt, mit _einblenden_ lesbar |
|                            |         |                | |
| Einträge                   | array   |                | Definition zulässiger Variablen |
| ... Markdown-Variable      | integer | 1              | Variable mit dem Markdown-Code _[1]_ |
| ... HTML-Variable          | integer | 1              | Variable mit dem erzeugten HTML-Code _[2]_ |
| ... Titel                  | string  |                | Titel zur Anzeige im Markdown-Editor _[3]_ |
|                            |         |                | |
| Parser-Standardwerte       |         |                | |
| ... SafeMode               | boolean | false          | siehe _[4]_ |
| ... MarkupEscaped          | boolean | false          | siehe _[4]_ |
| ... BreaksEnabled          | boolean | false          | siehe _[4]_ |
| ... UrlsLinked             | boolean | true           | siehe _[4]_ |
| ... Inline                 | boolean | false          | siehe _[4]_ |
|                            |         |                | |
| ... HtmlWrapper            | boolean | true           | HTML-Code als Wrapper hinzufügen |
|                            |         |                | |
| Editor-Konfiguration       |         |                | |
| ... spellChecker           | boolean | false          | siehe _[5]_ |
| ... codeSyntaxHighlighting | boolean | false          | siehe _[5]_ |

_[1]_: Variable vom Typ "String", die den original Markdown-Code enthält

_[2]_: Variable vom Typ "String" mit dem Variablenprofil "~HTMLBox", in diese Variablen werden beim Speichern im Editor der in HTML konvertierte Inhalt geschrieben

_[3]_: optionale Angabe eines Titels des Editors, wird hier nichts angegeben, wird die Bezeichnung der Variable ausgegeben.

_[4]_: Erklärung der Optionen siehe in [Github](https://github.com/erusev/parsedown#readme) bzw. im [Tutorial](https://github.com/erusev/parsedown/wiki/Tutorial:-Get-Started).

_[5]_: Erklärung der Konfiguration siehe in [Github](https://github.com/Ionaru/easy-markdown-editor#configuration).

##### Markdown-Editor

Um die Erfassung solcher Texte maximal zu unterstützen kann ein Editor aufgerufen werden. Hierzu wird der Webhook mit dem angehängten Kommando _editor_ ausgelöst.

`<IPSymcon-URL>:<Port>/hook/Markdown/editor?<ID der Markdown-Variable>&<ID der HTML-Variable>`

Es wird überprüft, ob die Markdown-Variable in der Instanz konfiguriert ist und ob die HTML-Variable dazu passt.
Der Zugriff erfordert immer eine Berechtigung: entweder den Zugangsschlüssel aus _Editor öffnen_ (Parameter `token`) oder, falls eingerichtet, Benutzerkennung und Passwort per _BasicAuth_. Ohne beides wird der Aufruf abgewiesen; so kann niemand über die Connect-Adresse die Texte lesen oder überschreiben. Beim Speichern werden höchstens 1 MB angenommen. Ist der WebHook nicht registriert oder einer anderen Instanz zugeordnet, weist ein Hinweis oben im Formular darauf hin. Sollte es den Bedarf geben, in einer Installation unterschiedliche Berechtigungen
zu vergeben, können weitere Instanzen angelegt werden, die getrennt konfiguriert werden.

Mit einer String-Variable mit dem Variablenprofil "~HTMLBox" mit einem der folgenden Inhalte kann der Editor für eine bestimmte Variable aufgerufen werden:

Integriert in die Web-GUI

```
<iframe width="100%" height="360" src="<IPSymcon-URL>:<Port>/hook/Markdown/editor?markdown_varID=<Markdown-ID>&html_varID=<HTML-ID>"></iframe>
```

Aufruf in einem externen Browser-Fenster

```
<a href="<IPSymcon-URL>:<Port>/hook/Markdown/editor?markdown_varID=<Markdown-ID>&html_varID=<HTML-ID>">Editor</a>
```

Anmerkung (aus Erfahrung): die mit spitzen Klammern gekennzeichneten \<Platzhalter\> müssen natürlich mit den entsprechenden Werten gefüllt werden.

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Editor öffnen              | Editor für die ausgewählte Variable öffnen, dabei wird vorzugsweise die _ipmagic-URL_ verwendet; die URL enthält einen zeitlich begrenzten Zugangsschlüssel (`token`, 8 Stunden ab dem letzten Öffnen der Konfiguration, geht bei einem Neustart verloren); ohne Benutzerkennung/Passwort ist das der einzige Zugang, sonst fragt der Browser damit nicht nach den Zugangsdaten |
| Experten-Bereich | Modul-Informationen, Ressourcenverbrauch |

### Variablenprofile

Die Instanz erstellt keine eigenen Variablenprofile.

## 6. Anhang

### GUIDs
- Modul: `{44955850-8F58-61DA-E22F-C0E11DC348EA}`
- Instanzen:
  - Markdown: `{DDC7D576-84FF-EA16-EDC9-1D27C495B806}`
- Nachrichten:

### Quellen
- [Parsedown - Better Markdown Parser in PHP](https://github.com/erusev/parsedown.git)
- der eingebundene Javascript-basierte Editor ist [EasyMDE](https://github.com/Ionaru/easy-markdown-editor) (Nachfolger von [SimpleMDE](https://github.com/sparksuite/simplemde-markdown-editor))

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
