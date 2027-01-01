# Handbuch: Vereine für Dolibarr

Für alle, die im Verein mit Dolibarr arbeiten: Obfrau oder Obmann, Kassa, Schriftführung und wer
Dolibarr für den Verein betreut. Installation, Updates und die Anbindung einer Website stehen im
[README](../README.md). Dieses Handbuch erklärt, wer was darf, wie das Vereinsjahr im Modul abläuft
und was der Verein für den Datenschutz braucht.

Das Modul rechnet, erinnert und hält fest. Entscheiden müsst ihr selbst. Wo Gesetze vorkommen, steht
die Quelle in [LEGAL-SOURCES.md](LEGAL-SOURCES.md). Das ist keine Rechts- oder Steuerberatung.

Die Bilder zeigen einen Testverein mit erfundenen Namen. Sie liegen nur auf GitHub, nicht im ZIP des Moduls.

## Einrichten

Nach dem Einschalten führt *Start > Einstellungen > Module > Vereine > Erste Schritte* durch alles,
was ein Verein einstellen sollte. Die Seite erkennt an den Daten, was schon erledigt ist.

![Erste Schritte: was schon erledigt ist und was noch fehlt](bilder/erste-schritte.png)

Die übrigen Reiter der Einrichtung:

| Reiter | Was dort eingestellt wird |
| --- | --- |
| Verein | ZVR-Zahl, Vereinsbehörde, Vereinszweck |
| Mitglieder und Partner | ob zu jedem Mitglied ein Geschäftspartner entsteht, Kategorien |
| Steuerprofile | wie Einnahmen und Ausgaben steuerlich eingeordnet werden; die Codes für 0 % mit Begründung für E-Rechnungen |
| Beiträge | Beitragsmodell je Mitgliedsart, Familien, Ermäßigungen, SEPA, Kündigungsfrist für Austritte |
| Funktionen | Vorstand und andere Funktionen mit ihrer Funktionsperiode |
| Statuten | Einladungsfristen, Beschlussfähigkeit, Mehrheiten, Stimmrechtsvertretung, Statutentext |
| Sitzungsvorlagen, Veranstaltungsvorlagen | Tagesordnungen und Aufgaben zum Wiederverwenden |
| Unterschriften | wer welches Dokument unterschreibt; ID Austria, siehe [ID-AUSTRIA.md](ID-AUSTRIA.md) |
| Einwilligungen | Zwecke und Texte, zum Beispiel für Fotos |
| Mitgliedsantrag | welche Felder der Antrag hat, auch eigene Felder |
| Kanäle, Konten und Partner | Discord, Twitch, YouTube & Co. des Vereins für die Website; welche Konten der Antrag und die App abfragen; welche Kategorien von Geschäftspartnern als Partner und Sponsoren auf die Website gehen |
| Spendenmeldung | Art der Einrichtung, Finanzamtsnummern, Zugang zum Stammzahlenregister |
| Externe Identitäten, API, Webhooks | Website und Apps, siehe [Externe Anwendungen](#externe-anwendungen) |
| Datenschutz | was über ehemalige Mitglieder wie lange bleibt, siehe [Löschen nach dem Austritt](#löschen-nach-dem-austritt) |

## Wer darf was

Dolibarr vergibt Rechte je Benutzer oder, einfacher, je Gruppe (*Start > Benutzer & Gruppen >
Gruppen*). Das Modul nutzt Dolibarrs eigene Rechte für Mitglieder, Rechnungen und Bank und bringt
eigene mit. Alle Seiten des Moduls brauchen **Verein ansehen**.

| Aufgabe | Nötige Rechte |
| --- | --- |
| Überblick, Fristen, Veranstaltungen, Vereinsakte ansehen | *Vereine*: Verein ansehen |
| Sitzungen, Beschlüsse, Funktionen, Anträge, Reiter *Verein* der Mitgliedskarte ansehen | dazu *Mitglieder*: lesen |
| In Sitzungen abstimmen, unterschreiben, Umlaufbeschlüsse | dieselben zwei – und ein Benutzer, der mit dem eigenen Mitglied verknüpft ist |
| Sitzungen anlegen und einladen, Austritte, Einwilligungen, Auskunft erstellen | dazu *Mitglieder*: anlegen/ändern |
| Daten ehemaliger Mitglieder löschen | dazu *Mitglieder*: löschen |
| Mitglieder und Geschäftspartner abgleichen | *Vereine*: Mitglieder mit Geschäftspartnern verknüpfen, dazu *Mitglieder*: anlegen/ändern und *Geschäftspartner*: lesen und anlegen |
| Beitragslauf (Beitragsrechnungen erstellen) | dazu *Mitglieder*: Beiträge erfassen, *Rechnungen*: anlegen und freigeben |
| Einnahmen-Ausgaben-Rechnung | dazu *Banken*: lesen (ändern zum Bearbeiten) |
| Rechnungsprüfung, Überzahlungen | dazu *Rechnungen*: lesen |
| Spendenmeldung (sieht Geburtsdaten und vbPK) | *Vereine*: Spendenmeldung an das Finanzamt vorbereiten |
| Einrichtung des Moduls | Administrator |

Die Rechte, die mit **„Nur für die Website“** oder **„Nur für Website oder App“** beginnen, bekommt nur
der technische API-Benutzer eurer Website – nie ein Mensch.

### Rechte je Funktion

Ein Vorschlag, anzupassen an eure Statuten. Am einfachsten legt ihr dafür Gruppen an (*Benutzer &
Gruppen > Gruppen > Neue Gruppe*) und gebt jedem Benutzer die Gruppe seiner Funktion:

| Funktion | Vereine | Mitglieder | Geschäftspartner | Rechnungen | Banken |
| --- | --- | --- | --- | --- | --- |
| **Obmann/Obfrau** | Verein ansehen | lesen, anlegen/ändern | lesen | lesen | lesen |
| **Stellvertretung** | Verein ansehen | lesen, anlegen/ändern | lesen | lesen | – |
| **Schriftführung** | Verein ansehen | lesen, anlegen/ändern; löschen nur, wer sich um den Datenschutz kümmert | lesen | – | – |
| **Kassier/Kassierin** | Verein ansehen, Mitglieder mit Geschäftspartnern verknüpfen, Spendenmeldung (nur wenn spendenbegünstigt) | lesen, anlegen/ändern, Beiträge erfassen | lesen, anlegen | lesen, anlegen, freigeben, Zahlungen erfassen | lesen, ändern |
| **Rechnungsprüfung** | Verein ansehen | lesen | lesen | lesen | lesen |

Dazu für **alle im Vorstand**: unter *Benutzer > (die Person) > Mitglied* den Benutzer mit dem eigenen
Mitglied verknüpfen. Erst dann kann die Person selbst abstimmen und unterschreiben, und der Zähler
„wartet auf dich“ oben in Dolibarr zeigt ihre offenen Abstimmungen und Unterschriften. Wer nur
abstimmen und unterschreiben soll, braucht nicht mehr als *Verein ansehen* und *Mitglieder lesen*.

Wenig Rechte sind besser als viele: Wer nur lesen muss, bekommt nur Lesen.

## Das Vereinsjahr

Alles liegt unter *Mitglieder > Verein*. Die Übersicht zeigt oben *Zu erledigen*: fällige
Meldungen, Wahlen, Anträge, Unterschriften und Rückstände, das Dringendste zuerst.

![Die Übersicht mit „Zu erledigen“](bilder/uebersicht.png)

- **Beiträge**: *Beitragslauf* erstellt die Rechnungen des Zeitraums nach dem Beitragsmodell der
  Mitgliedsart. Zahlungen bucht ihr in Dolibarr wie immer. Eine Überzahlung meldet die Rechnung
  selbst, unter *Überzahlungen* ordnet ihr den Mehrbetrag zu.
  Die *Beitragsleistung* der Mitgliedsart ist eine Dienstleistung „Mitgliedsbeitrag“. Ein einmaliger
  Zusatz im Eintrittsjahr, etwa ein T-Shirt, bekommt sein eigenes Produkt unter *Einmaliger Zusatz:
  Leistung*. So trägt seine Rechnungszeile dessen Steuerprofil und Umsatzsteuer, nicht die des
  Beitrags. Bleibt das Feld leer, gilt die Beitragsleistung.
- **Beiträge automatisch verlängern**: einschalten unter *Einstellungen > Beiträge > Automatisch
  verlängern*. Einmal am Tag bekommt dann jedes Mitglied, dessen letzter Zeitraum abgelaufen ist, den
  nächsten Zeitraum und eine offene Rechnung als PDF per E-Mail. Dort stellt ihr auch die Fälligkeit
  ein (Zahlungsbedingungen des Geschäftspartners, Tage oder ein fester Tag wie der 31. März), die
  Dolibarr-Vorlage für die E-Mail und die Adresse für den Bericht. Fälligkeit und Vorlage gelten auch
  für den Beitragslauf von Hand.
  Beim ersten Mal erstellt ihr die offenen Beiträge am besten selbst im *Beitragslauf* und schaltet
  danach die Automatik ein. Bei euch bleiben der erste Beitrag neuer Mitglieder, mehrere offene
  Zeiträume und Mitglieder ohne Geschäftspartner oder Betrag. Der Bericht nennt sie.
  Jede Rechnung geht höchstens einmal hinaus. Was aus der E-Mail wurde, steht im Beitragslauf unter
  *Zuletzt erstellt*, mit *Nochmals verschicken*, wenn es nicht geklappt hat. Steht dort „unklar“, ist der Versand abgebrochen: an der Rechnung nachsehen und
  bei Bedarf dort mit *E-Mail senden* verschicken. Dolibarrs Modul *Geplante Aufträge* muss an sein.
- **Mahnungen**: macht das Modul *Mahnwesen*, wenn ihr es nutzt. Erreicht ein Beitrag dort die
  letzte Stufe „Mitgliedschaft prüfen“, erscheint er beim Anlegen der nächsten Vorstandssitzung als
  Vorschlag für die Tagesordnung. Ausgeschlossen wird niemand automatisch.
- **Sitzungen**: aus einer Vorlage anlegen, einladen, Anwesenheit und Abstimmungen erfassen, das
  Protokoll schreiben und unterschreiben lassen. Beschlüsse landen im *Beschlussbuch*, Aufgaben
  daraus bei der zuständigen Person. Zwischen Sitzungen gibt es *Umlaufbeschlüsse*. Bis zur Einladung
  lässt sich alles ändern (*Bearbeiten* oben auf der Sitzung). Danach ändert *Name und Termin ändern*
  noch Name, Datum und Uhrzeit, etwa wenn die Sitzung vorverlegt wird: Einladungstext, Tagesordnung,
  Protokollentwurf und Kalendertermin zeigen die neuen Angaben, der Verlauf unten auf der Sitzung hält
  fest, wer wann was von was auf was geändert hat. Ist die Einladung schon hinausgegangen, ist die
  *Änderungsmitteilung* angehakt: Wer per E-Mail eingeladen wurde, bekommt die Einladung mit den neuen
  Angaben, davor steht, was sich geändert hat; für Einladungen per Brief entsteht ein PDF zum Ausdrucken.
  Rückt eine Generalversammlung so nah, dass die Einladungsfrist der Statuten nicht mehr reicht, warnt
  das Modul. Nach Beginn der Sitzung berichtigt die Änderung nur noch die Angaben, ohne Mitteilung.
  Steht ein Beschluss der Sitzung im Beschlussbuch, bleibt der Tag; ist das Protokoll freigegeben,
  bleiben Name und Termin ganz. Für alles andere (Ort, Art, Tagesordnung) nach der Einladung: absagen
  und *Als neue Sitzung kopieren*. Eine geplante oder abgesagte Sitzung, in der nichts festgehalten
  wurde, lässt sich *löschen*.
- **Abstimmen im Vorstand**: In einer Vorstandssitzung stimmt jede anwesende Person **selbst in Dolibarr**
  ab. Zuerst die Anwesenheit eintragen, dann unter *Sitzung > Abstimmen lassen* die **Abstimmung starten**.
  Bei jedem Vorstandsmitglied erscheint oben in Dolibarr ein Zähler „wartet auf dich“, und ein Hinweis
  poppt auf. Es klickt auf *Ja*, *Nein* oder *Enthaltung*. Wer keinen eigenen Benutzer hat, dessen Stimme
  trägst du als Stimmzettel ein. **Schließen und Ergebnis übernehmen** schreibt das Ergebnis in die
  Sitzung und den Beschluss ins Beschlussbuch – ohne Eintippen. Dafür braucht jedes Vorstandsmitglied
  einen Dolibarr-Benutzer, der mit seinem Mitglied verknüpft ist (*Benutzer > Mitglied*), mit den Rechten
  *Vereinsübersicht lesen* und *Mitglieder lesen*. Derselbe Zähler zeigt offene Umlaufbeschlüsse und
  Unterschriften.
- **Unterschreiben**: Ist das Protokoll fertig, starten die Unterschriften von Vorsitz und Schriftführer
  von selbst, und bei beiden poppt es auf. Unterschreiben darf, wer dran ist – auch ohne das Recht,
  Mitglieder zu ändern; Dolibarr fragt das eigene Passwort ab. Einen Scan hochladen oder Unterschriften
  neu starten bleibt beim Vorstand mit Schreibrecht.
- **Geheime Wahl auf Papier**: Geheime Wahlen – etwa die Wahl des Vorstands – laufen auf Stimmzetteln im
  Saal. So bleibt die Stimme auch gegenüber der Verwaltung und den Sicherungen geheim. Der Ablauf:
  1. Unter *Sitzung > Abstimmungen* die Abstimmung mit dem Häkchen **geheim – Stimmzettel im Saal**
     anlegen, freigeben und am Versammlungstag öffnen. Die Stimmrechte samt Vollmachten werden dabei
     festgehalten.
  2. Die Wahlkommission gibt die Stimmzettel aus und hakt für jede Person **Stimmzettel ausgegeben** ab.
     Wer eine Vollmacht hat, bekommt einen Zettel je Stimmrecht. Festgehalten wird nur, wer einen
     Zettel bekommen hat, nie was darauf steht.
  3. Nach dem Wählen **schließen**, im Saal auszählen und die **Summen** eintragen: Stimmen je Antwort
     bzw. Kandidat und die ungültigen Zettel. Mehr Stimmen als ausgegebene Zettel nimmt das Modul nicht an.
  4. **Auswerten** erzeugt den Nachweis als PDF (ohne Personen), **Ergebnis bestätigen** trägt den
     Beschluss bzw. die Wahl ein.
  App und Webportal zeigen die Wahl an, bieten aber keine Stimmabgabe an.
- **Abstimmungen in der App**: In einer Generalversammlung können Mitglieder über ihre App oder das
  Webportal abstimmen, der Vorstand trägt Stimmzettel ein. Unter *Sitzung > Abstimmungen in der App*:
  anlegen, **Freigeben** (die Regeln werden festgehalten), am Versammlungstag **Öffnen** (die Stimmrechte
  werden festgehalten, Vollmachten kommen aus der Anwesenheitsliste), **Schließen**, **Auswerten** (ein
  Nachweis als PDF landet in der Vereinsakte) und zuletzt **Ergebnis bestätigen**. Erst die Bestätigung
  trägt den Beschluss ins Beschlussbuch ein und löst die Folgen aus, etwa die Funktionsperiode nach einer
  Wahl. Jedes Stimmrecht zählt genau einmal; über die App stimmt nur ab, wer laut Anwesenheitsliste da ist.

  ![Abstimmung mit Stimmrechten, Vollmacht und Stand](bilder/abstimmungen.png)

- **Funktionen**: wer welche Funktion hat und bis wann. Eine neue Bestellung meldet ihr binnen vier
  Wochen der Vereinsbehörde; das Schreiben dafür entsteht unter *Schreiben an die Behörde*.
- **Fristen und Aufgaben**: der Kalender der wiederkehrenden Pflichten, etwa Rechnungsabschluss,
  Rechnungsprüfung und Spendenmeldung, jede mit ihrer Frist und der zuständigen Funktion.
- **Einnahmen und Ausgaben, Rechnungsprüfung**: die Einnahmen-Ausgaben-Rechnung des Vereinsjahres
  und der Prüfbericht der Rechnungsprüfer.
- **Freiwilligenpauschale**: Einsätze erfassen, eine Auszahlungsliste erstellen, unterschreiben
  lassen, auszahlen.
- **Spendenmeldung**: Spender mit Geburtsdatum erfassen, bis Ende Februar das Vorjahr ans Finanzamt
  melden.
- **Inventar und Ausleihe**: Geräte als Ressourcen anlegen, ausgeben und zurücknehmen, jeweils mit
  Zustand. An Überfälliges erinnert das Modul selbst.

  ![Inventar und Ausleihe](bilder/inventar.png)

- **Ehrungen und Jubiläen**: vor der Generalversammlung nachsehen, wer ein Jubiläum hat – noch nicht
  geehrte Jubiläen des Jahres stehen auch unter *Was ist zu tun?*. Die Ehrung festhalten und die Urkunde
  drucken. Neben Jubiläum und Ehrenmitgliedschaft gibt es Auszeichnung und Verdienstabzeichen; eigene
  Arten wie „Goldenes Ehrenzeichen“ legt ihr unter *Einstellungen › Wörterbücher › Vereine: Arten von
  Ehrungen* an. Jede Ehrung hat eine Notiz, die nur der Vorstand sieht, und den Haken *darf veröffentlicht
  werden*: Nur solche Ehrungen bekommt eine angebundene Website. Setzt den Haken am besten erst, wenn das
  Mitglied einverstanden ist. Geburtstage nur mit Einwilligung.
- **Teilnahmen**: woran Mitglieder teilgenommen haben – Veranstaltungen, Wettbewerbe, Helferdienste. Ihr
  haltet sie am Mitglied fest (Reiter *Verein*) oder unter *Teilnahmen* für viele Mitglieder auf einmal,
  etwa alle von einer Veranstaltung (Link *Teilnahmen festhalten* bei der Veranstaltung). Eine App kann
  sie über die API melden. Bestätigte Helferdienste stehen von selbst da. Unter *Teilnahmen* steht je
  Jahr, wer aktiv war, mit Zahl und Stunden je Art – als Liste und als Datei, etwa für einen
  Förderantrag; die Zahl steht auch in der Mitgliederstatistik. Weitere Arten legt ihr unter
  *Einstellungen › Wörterbücher › Vereine: Arten von Teilnahmen* an.
- **Mitgliederstatistik**: Zahlen an einem Stichtag für den Verband, als Datei, dazu die aktiven
  Mitglieder des Jahres.
- **Partner und Sponsoren für die Website**: Unter *Einstellungen > Vereine > Kanäle, Konten und Partner*
  wählt ihr Kategorien von Geschäftspartnern, etwa „Hauptsponsor“, „Sponsor“, „Partner“ – in der
  Reihenfolge, in der die Website sie zeigen soll. Am Geschäftspartner (Reiter *Verein*) hinterlegt ihr je
  ein Logo und ein Banner für hellen und für dunklen Hintergrund; die Vorschau zeigt jedes Bild auf seinem
  Hintergrund. Jeder Platz ist freiwillig, ohne eigenes helles Logo gilt das Logo der Dolibarr-Karte. Die
  Website holt sich über die API, was sie braucht.
- **Vereinsakte**: jedes fertige Dokument mit seiner Kennung. Dort gibst du Dokumente für Vorstand,
  Mitglieder oder Öffentlichkeit frei, von Hand oder je Dokumentart automatisch, sobald sie unterschrieben
  sind; eine angebundene App oder die Website holt sie dann über die API. Für eine Übergabe an einen neuen
  Vorstand gibt es den Export eines Zeitraums als ZIP mit Inhaltsverzeichnis und Prüfsummen. Eine
  gekürzte Fassung, etwa ein Protokoll ohne Personalangelegenheiten, ladet ihr als eigene Datei hoch; das
  Original bleibt unverändert.

  ![Vereinsakte mit Veröffentlichungen](bilder/vereinsakte.png)
- **Steuerprofile** (Einrichtung): welche Einnahme wie besteuert wird. Für die drei Arten von 0 % legt
  „Codes anlegen“ eigene Einträge im Umsatzsteuer-Wörterbuch an, damit eine E-Rechnung den Grund nennen kann.

  ![Steuerprofile](bilder/steuerprofile.png)

## Datenschutz

### Verzeichnis der Verarbeitungstätigkeiten

Ein Verein, der laufend Mitgliederdaten verarbeitet, führt in der Regel ein Verzeichnis seiner
Verarbeitungstätigkeiten (Art. 30 DSGVO). Die folgende Tabelle ist ein **Textbaustein** für den Teil,
den dieses Modul abdeckt. Prüft sie für euren Verein und ergänzt, was ihr außerhalb von Dolibarr tut,
etwa eine Website mit Kontaktformular oder einen Newsletter-Dienst.

Verantwortlich ist der Verein, vertreten durch den Vorstand. Setzt Name, ZVR-Zahl und Anschrift ein
und, wenn es eine gibt, die Kontaktperson für Datenschutz.

| Tätigkeit | Zweck | Rechtsgrundlage | Daten, betroffene Personen | Empfänger | Wie lange |
| --- | --- | --- | --- | --- | --- |
| Mitgliederverwaltung | Mitgliedschaft führen, Mitglieder erreichen, Aufnahme und Austritt | Mitgliedschaft nach den Statuten (Art. 6 Abs. 1 lit. b DSGVO) | Name, Anschrift, Kontakt, Geburtsdatum, Mitgliedsart, eigene Felder des Vereins; Mitglieder und Antragsteller | Vorstand; bei Minderjährigen die Erziehungsberechtigten | Kontaktdaten bis zum Austritt, Name so lange wie Buchhaltung und Vereinsunterlagen |
| Beiträge und Buchhaltung | Beiträge verrechnen, Zahlungen verbuchen, Rechnungsabschluss | gesetzliche Pflicht (Art. 6 Abs. 1 lit. c DSGVO, § 132 BAO) | Rechnungen, Zahlungen, Bankverbindung für SEPA; Mitglieder und Zahler | Kassa, Rechnungsprüfer, Steuerberatung, Bank | sieben Jahre ab Ende des Jahres |
| Sitzungen und Beschlüsse | Einladen, Beschlüsse fassen und nachweisen, Vereinsgeschichte | Statuten und Vereinsgesetz (Art. 6 Abs. 1 lit. b und c DSGVO) | Einladungen, Anwesenheit, offene Stimmen bei Umlaufbeschlüssen, Protokolle, Unterschriften; Mitglieder und Organe | Mitglieder der Sitzung; Protokolle nach den Statuten | Vereinsunterlagen unbefristet; E-Mail-Adressen der Einladungen ein Jahr |
| Funktionen und Meldungen an die Behörde | Vertretung nach außen, Meldungen an die Vereinsbehörde | gesetzliche Pflicht (Art. 6 Abs. 1 lit. c DSGVO, § 14 VerG) | Name, Geburtsdatum und -ort, Zustellanschrift der Organe | Vereinsbehörde, Zentrales Vereinsregister | Vereinsunterlagen |
| Einwilligungen | etwa Fotos oder Namen auf der Website | Einwilligung (Art. 6 Abs. 1 lit. a DSGVO) | Zweck, Fassung des Textes, Datum, Nachweis; Mitglieder | – | Nachweis drei Jahre nach dem Austritt |
| Freiwilligenpauschale | Einsätze abrechnen und auszahlen | gesetzliche Pflicht (Art. 6 Abs. 1 lit. c DSGVO) | Einsätze, Beträge; Helferinnen und Helfer | Kassa, Rechnungsprüfer | sieben Jahre ab Ende des Jahres |
| Spendenmeldung | Spenden an das Finanzamt melden | gesetzliche Pflicht (Art. 6 Abs. 1 lit. c DSGVO, § 18 Abs. 8 EStG) | Name, Geburtsdatum (verschlüsselt), vbPK, Beträge; Spender | Finanzamt über FinanzOnline, Stammzahlenregister | sieben Jahre ab Ende des Jahres der letzten Spende |
| Beitragsrückstände (mit Mahnwesen) | Vorstand entscheidet über säumige Mitglieder | Mitgliedschaft nach den Statuten (Art. 6 Abs. 1 lit. b DSGVO) | Rechnung, Mahnstufe, Stand; Mitglieder | Vorstand | drei Jahre nach dem Austritt |
| Ehrungen und Jubiläen | Ehrungen, Jubiläen, Ehrenmitgliedschaft; Geburtstage | Mitgliedschaft nach den Statuten (Art. 6 Abs. 1 lit. b DSGVO); die Geburtstagsliste nur mit Einwilligung (lit. a) | Art der Ehrung, Jahre, Tag, interne Notiz, ob veröffentlicht werden darf; Mitglieder | Vorstand; eine angebundene Website nur die Ehrungen, die veröffentlicht werden dürfen | Vereinsunterlagen; Notiz und Veröffentlichung enden mit dem Namen |
| Teilnahmen | Ehrungen, Jahresbericht, Förderanträge mit aktiven Mitgliedern | Mitgliedschaft (Art. 6 Abs. 1 lit. b DSGVO) | Art, woran, Tag, Stunden, Herkunft; Mitglieder | Vorstand; eine angebundene Anwendung mit dem Recht für Teilnahmen | ein Jahr nach dem Austritt |
| Mitgliederstatistik | Meldungen an Dachverbände und Fördergeber | berechtigtes Interesse des Vereins (Art. 6 Abs. 1 lit. f DSGVO) | nur Zahlen je Mitgliedsart, Geschlecht, Altersgruppe und Kategorie, keine Namen | Dachverband | – |
| Geräte und Ausleihe | Vereinsgeräte ausgeben, zurücknehmen, an die Rückgabe erinnern | Mitgliedschaft, Leihe (Art. 6 Abs. 1 lit. b DSGVO) | Gerät, Tag, Zustand bei Ausgabe und Rückgabe; Mitglieder | Vorstand, Gerätewart | zurückgegebene Ausleihen ein Jahr nach dem Austritt; offene bleiben, solange der Verein das Gerät zurückfordert |
| Veröffentlichte Dokumente | Protokolle, Beschlüsse und Berichte für Mitglieder oder die Öffentlichkeit, persönliche Bestätigungen für eine Person | Statuten und Vereinsgesetz (Art. 6 Abs. 1 lit. b und c DSGVO) | die veröffentlichte Fassung, auch eine gekürzte; bei persönlichen Dokumenten die Person | Mitglieder, Öffentlichkeit oder nur die Person | bis zum Zurückziehen; die Vereinsakte bleibt |
| Abstimmungen in der App | Stimmen in der Generalversammlung über Apps oder Stimmzettel, genau einmal je Stimmrecht | Statuten und Vereinsgesetz (Art. 6 Abs. 1 lit. b DSGVO) | Stimmrecht, Vollmacht, offene Stimme, Weg; Mitglieder der Versammlung. Der Nachweis enthält nur Summen | Versammlungsleitung | Vereinsunterlagen |
| Veranstaltungen und Helferdienste | Dienste einteilen, auch auf Anfrage aus der App | Mitgliedschaft (Art. 6 Abs. 1 lit. b DSGVO) | Dienst, Stand, geleistete Stunden; Helferinnen und Helfer | Vorstand, Veranstaltungsleitung | ein Jahr nach dem Austritt; für die Freiwilligenpauschale sieben Jahre |
| Eigene Daten über App oder Portal | Mitglieder berichtigen Kontaktdaten und erklären den Austritt | Mitgliedschaft und Recht auf Berichtigung (Art. 6 Abs. 1 lit. b, Art. 16 DSGVO) | beantragte Änderung, Stand, Grund einer Ablehnung, ob der Vorstand eine Änderung ohne Prüfung erlaubt hat; Mitglieder | Vorstand | drei Jahre nach dem Austritt |
| Website, Apps und Webportal (wenn angebunden) | Mitglieder sehen ihre eigenen Daten, Anträge kommen herein | Mitgliedschaft (Art. 6 Abs. 1 lit. b DSGVO) | was die Rechte des technischen Benutzers bzw. die eingeschalteten Dienste des Portals erlauben | die angebundene Anwendung und ihr Betreiber; das Portal läuft in eurem Dolibarr | Verbindung bis zum Austritt; das Portal-Konto sperrt ihr beim Austritt |

Die Fristen stehen im Modul unter *Einstellungen > Datenschutz*. Ändert ihr dort eine Frist, ändert
sie auch hier.

### Auskunft

Fragt jemand, was der Verein über ihn speichert, habt ihr einen Monat Zeit. Auf der Mitgliedskarte im
Reiter *Verein* unter *Auskunft über gespeicherte Daten* tragt ihr ein, wann die Anfrage kam und wie
ihr geprüft habt, dass sie von der Person selbst kommt. Ihr bekommt sofort ein ZIP mit einem PDF zum
Lesen und einer JSON-Datei zum Mitnehmen. Die Kopie wird nicht aufbewahrt; festgehalten werden nur
Tag, Prüfung und Prüfsumme. Stimmen und Einträge anderer Leute stehen nicht darin, geheime Stimmen nie.

Was Dolibarr außerhalb dieses Moduls speichert, etwa Dokumente im Reiter *Dokumente* oder E-Mails im
Verlauf, schaut ihr zusätzlich selbst durch.

### Löschen nach dem Austritt

Nach dem Austritt zeigt der Reiter *Verein* unter *Löschen nach dem Austritt* je Art der Daten, was
noch gespeichert ist und wann es fällig wird. Nichts verschwindet von selbst:

![Löschen nach dem Austritt: je Art der Daten, was bleibt und was fällig ist](bilder/loeschen.png)

1. Die Liste ansehen. *Jetzt fällig* heißt: Die Frist ist vorbei, und nichts hält die Daten.
2. Gibt es einen Grund, noch nichts zu löschen, etwa ein laufendes Verfahren, sperrt ihr das Löschen
   mit einem kurzen Grund. Offene Rechnungen halten ohnehin alles an.
3. *Fällige Daten löschen* und die Rückfrage bestätigen. Festgehalten wird, wer wann wie viele
   Einträge je Art gelöscht hat, nie die Daten selbst.
4. Ist später wieder etwas fällig, etwa die Einwilligungen nach drei Jahren, zeigt die Liste es an.
   Dann noch einmal klicken.

Buchhaltung, Protokolle, Beschlüsse und Unterschriften bleiben unverändert. Der Name wird erst durch
„Anonymisiert“ ersetzt, wenn nichts Aufbewahrtes ihn mehr braucht, bei früheren Funktionärinnen und
Funktionären nie.

Nicht erfasst sind Dinge außerhalb des Moduls. Die Liste weist darauf hin: Dateien im Reiter
*Dokumente*, ein verbundener Dolibarr-Benutzer und der Geschäftspartner, der für die Rechnungen
bleibt. Den Geschäftspartner könnt ihr in Dolibarr löschen oder anonymisieren, wenn seine
Rechnungen älter als sieben Jahre sind.

### Website-Profil eines Mitglieds

Was der Verein über ein Mitglied auf seiner **eigenen Website** zeigt, bestimmt ihr selbst – etwa
Spitzname, Instrument, Position im Team oder ein kurzer Text. Unter *Einrichtung > Vereine >
Einwilligungen*, Abschnitt *Felder des Website-Profils*, wählt ihr Zusatzfelder des Mitglieds aus oder
legt dort neue an. Je Feld entscheidet ihr, wer es pflegt: der Vorstand auf der Mitgliedskarte oder das
Mitglied selbst im Webportal bzw. über eine App. Das Foto ist das Foto der Mitgliedskarte. Im Reiter
*Verein* der Mitgliedskarte seht ihr, was die Website bekommt.

Die Website holt das Profil nur, wenn das Mitglied der Einwilligung zugestimmt hat, die ihr im selben
Abschnitt wählt (etwa „Nennung auf der Website“); ein Widerruf wirkt beim nächsten Abruf. Wie eine
Website das Profil liest, steht in [API.md](API.md).

### Externe Anwendungen

Eine Website oder App bekommt immer einen **eigenen technischen Benutzer** mit genau den Rechten, die
sie braucht, und einen eigenen API-Schlüssel (siehe README). Weitere Punkte:

- **Verbindungen einzelner Personen** (*Einrichtung > Externe Identitäten*): Hier seht ihr, welche
  Person mit welcher Anwendung verbunden ist, und könnt die Verbindung widerrufen. Nach dem Austritt
  widerruft das Löschen sie ohnehin.
- **Eigene Daten ändern**: Anschrift und Telefon übernimmt das Modul sofort, wenn ihr das so eingestellt
  habt; alles andere, vor allem eine neue E-Mail-Adresse, prüft der Vorstand am Reiter *Verein*. Sollen
  veraltete Daten bereinigt werden, erlaubt dort mit *Einmal erlauben*, dass die nächste Änderung des
  Mitglieds ohne Prüfung gilt – über App, Website oder Webportal, auch die E-Mail-Adresse. Danach ist die
  Erlaubnis von selbst wieder aus; am Reiter steht „Einmalig selbst geändert“ mit Tag und Feldern.
- **Änderungen weitergeben**: Über den Änderungsfeed oder Webhooks erfährt eine Anwendung, dass sich
  ein Mitglied geändert hat, auch nach einem Löschen. Ob sie ihre eigene Kopie dann wirklich löscht,
  liegt bei ihr. Eine Benachrichtigung ist **kein Beweis** für eine Löschung beim Empfänger.
- **Vereinbarung mit dem Betreiber**: Betreibt jemand anderer die Anwendung, braucht ihr mit ihm in
  der Regel eine Vereinbarung über die Auftragsverarbeitung (Art. 28 DSGVO). Darin steht auch, wie er
  löscht.

### Webportal von Dolibarr

Ab Dolibarr 23 können Mitglieder im **Webportal** von Dolibarr die Seite „Mein Verein“ sehen: Dokumente,
Sitzungen mit Zu- oder Absage und Anträgen, Abstimmungen, Veranstaltungen mit Helferdiensten, Einwilligungen,
ihre eigenen Daten samt Austritt, ihre Konten bei Discord, Twitch & Co. und die veröffentlichten Statuten. Was dort erscheint, schaltet ihr unter *Einrichtung >
Externe Identitäten > Webportal von Dolibarr* je Dienst ein. Es gelten dieselben Regeln wie für eine App:
nur die eigenen Dokumente, nur die eigenen Stimmrechte, und eine Stimme zählt nur einmal, egal ob über
App, Portal oder Stimmzettel.

So richtet ihr es ein:

1. Das Modul „Webportal“ von Dolibarr einschalten und dort eine Benutzerin bzw. einen Benutzer wählen, als
   der das Portal in Dolibarr handelt.
2. Für jedes Mitglied, das das Portal nutzen soll, beim verknüpften Geschäftspartner ein Portal-Konto
   anlegen (Website-Konten, Seite „dolibarr_portal“).
3. Hier die gewünschten Dienste einschalten.

![Die Seite „Mein Verein“ im Webportal](bilder/webportal.png)

Tritt jemand aus, sperrt ihr das Portal-Konto. Mitgliederdokumente sieht ein ehemaliges Mitglied ohnehin
nicht mehr; persönliche Dokumente nur, solange sie veröffentlicht sind. In Dolibarr 22 bietet das
Webportal keinen Platz für Seiten von Modulen; dort nutzen Mitglieder eine App über die API.

### Sicherung und Wiederherstellung

Sichert die Datenbank **und** den Dokumente-Ordner von Dolibarr, und zwar gemeinsam: Protokolle,
Scans und die Vereinsakte liegen als Dateien, ihre Einträge in der Datenbank.

Nach einer Wiederherstellung ist alles wieder da, was zum Zeitpunkt der Sicherung da war, auch Daten,
die ihr seither gelöscht habt, und Verbindungen, die ihr seither widerrufen habt. Das Modul kann das
nicht von selbst erkennen. Darum nach jeder Wiederherstellung:

1. Unter *Einrichtung > Externe Identitäten* prüfen, ob eine seither widerrufene Verbindung wieder
   aktiv ist, und sie erneut widerrufen.
2. Bei ehemaligen Mitgliedern im Reiter *Verein* nachsehen, ob wieder etwas als *jetzt fällig*
   erscheint, und es erneut löschen.
3. Wenn eine Anwendung angebunden ist, ihr sagen, dass sie ab dem Stand der Sicherung neu abgleichen
   soll.

Haltet fest, wann ihr wiederhergestellt habt und was ihr danach nachgeholt habt.

## Mahnwesen

Das Modul *Mahnwesen* ist ein eigenes Modul für Mahnungen. Vereine funktioniert ohne es. Mit ihm:

1. Im Mahnwesen die Vorlage *Mitgliedsbeitrag* anlegen und einschalten. Sie erkennt Beitragsrechnungen
   an Dolibarrs Verknüpfung mit dem Mitgliedsbeitrag und endet mit „Mitgliedschaft prüfen“.
2. Erreicht ein Beitrag diese Stufe, zeigt *Zu erledigen* die Zahl der wartenden Rückstände.
3. Beim Anlegen der nächsten **Vorstandssitzung** die Rückstände anhaken. Bei einer
   Generalversammlung geht das nicht, weil deren Einladung an alle Mitglieder geht.
4. Der Vorstand entscheidet nach den Statuten. Ein Ausschluss läuft wie jeder andere über den Reiter
   *Verein* des Mitglieds.

Zahlt jemand inzwischen oder pausiert ihr die Mahnung, ändert sich der Stand im Reiter *Verein* von
selbst.

## Deaktivieren und Deinstallieren

Deaktivieren in der Modulliste behält alle Daten und Rechte; nach dem erneuten Aktivieren ist alles
wieder da. Wer das Modul ganz entfernen will, löscht nach dem Deaktivieren den Ordner
`custom/vereine`. Die Tabellen `llx_vereine_*` bleiben in der Datenbank, bis jemand sie bewusst
löscht. Das ist Absicht, weil Buchhaltung und Vereinsunterlagen aufbewahrt werden müssen.
