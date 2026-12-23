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

## 1. Funktionsumfang

Überwachung einer Status-LED (z. B. einer Heizung) mit Hilfe eines Lichtsensors, der an einem Tasmota-Gerät als Schalteingang angeschlossen ist.
Aus den Schaltzuständen, die das Tasmota-Gerät per MQTT meldet, wird ermittelt, ob die LED aus ist, leuchtet oder blinkt.
Bleiben die Meldungen länger aus, wird ein Alarm gesetzt.

## 2. Voraussetzungen

- Symcon ab Version 8.2
- ein Tasmota-Gerät mit Lichtsensor als Schalteingang (z. B. `Switch1`), das über den MQTT-Server von IP-Symcon angebunden ist und bei jedem Wechsel `tele/<Topic>/SENSOR` mit `Time` und dem Schaltzustand sendet

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 2.0).

## 3. Installation

### a. Installation des Moduls

Im [Module Store](https://www.symcon.de/service/dokumentation/komponenten/verwaltungskonsole/module-store/) ist das Modul unter dem Suchbegriff *StatusIndicatorMonitor* zu finden.<br>
Alternativ kann das Modul über [Module Control](https://www.symcon.de/service/dokumentation/modulreferenz/module-control/) unter Angabe der URL `https://github.com/demel42/IPSymconStatusIndicatorMonitor` installiert werden.

### b. Einrichtung in IPS

Instanz _StatusIndicatorMonitor_ anlegen; als übergeordnete Instanz wird ein MQTT-Server verwendet. In der Instanz das Topic des Tasmota-Geräts eintragen.

## 4. Funktionsreferenz

## 5. Konfiguration

### StatusIndicatorMonitor Device

#### Properties

| Eigenschaft                            | Typ      | Standardwert | Beschreibung |
| :------------------------------------- | :------  | :----------- | :----------- |
| Instanz deaktivieren                   | boolean  | false        | Instanz temporär deaktivieren |
|                                        |          |              | |
| Topic                                  | string   |              | Topic des Tasmota-Geräts |
|                                        |          |              | |
| Beobachtungs-Zeitraum                  | integer  | 3            | Zeitraum in Sekunden, in dem die Zustandswechsel gezählt werden |
| minimale Anzahl von Zustandsänderungen | integer  | 5            | ab dieser Anzahl von Wechseln im Beobachtungs-Zeitraum gilt die LED als blinkend |
|                                        |          |              | |
| maximale Dauer von Inaktivität         | integer  | 5            | Alarm, wenn so viele Minuten keine Meldung kam (0: keine Überwachung) |
|                                        |          |              | |
| Darstellungen statt Variablenprofilen  | boolean  | _[1]_        | Darstellungen statt Variablenprofilen verwenden (ab Symcon 9.0) _[1]_ |

_[1]_: Darstellungen statt Variablenprofilen<br>
Die Variable _State_ erhält statt des Variablenprofils `StatusIndicatorMonitor.State` eine Darstellung (_Wertanzeige_ mit den Texten unbekannt/an/aus/blinkt), ebenso _Alarm_ (`~Alert`).
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang. Unter Symcon < 9.0 ist die Einstellung nicht sichtbar.

Nicht im Formular, ggfs. per `IPS_SetProperty()` zu setzen:

| Eigenschaft | Typ     | Standardwert | Beschreibung |
| :---------- | :------ | :----------- | :----------- |
| state_name  | string  | Switch1      | Name des Schaltzustands in der Tasmota-Meldung |
| max_age     | integer | 900          | Sekunden, wie lange empfangene Zustände aufbewahrt werden |

Die Auswertung ist bewusst invertiert: Eingang `ON` (Lichtsensor dunkel) bedeutet „LED aus“, `OFF` bedeutet „LED an“.

#### Variablen

| Ident | Typ     | Beschreibung |
| :---- | :------ | :----------- |
| State | integer | Zustand der LED (unbekannt, an, aus, blinkt) |
| Alarm | boolean | keine Meldung innerhalb der maximalen Dauer von Inaktivität |

Im Panel _Protokollierung und Debug_ stehen die Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_.

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Experten-Bereich           | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |
| Modul-Aktivitäten          | die letzten Ereignisse (Wechsel des Zustands, Alarm gesetzt/aufgehoben) |

### Variablenprofile

Es werden folgende Variablenprofile angelegt:
* Integer<br>
StatusIndicatorMonitor.State

## 6. Anhang

### GUIDs
- Modul: `{C359DCFA-C34F-80BD-1C50-67C3A55A1257}`
- Instanzen:
  - StatusIndicatorMonitor: `{A54DAEA0-DFE7-D8DE-7BDD-803381C23EDF}`
- Nachrichten:

### Quellen
