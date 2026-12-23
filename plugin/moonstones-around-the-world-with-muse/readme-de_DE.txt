=== Moonstone's Moonstone's Around the World with Muse ===
Contributors: moonstonejp
Tags: translation, multilingual, muse
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.6
License: MIT
License URI: https://opensource.org/licenses/MIT

Beiträge, Kommentare sowie Titel und Beschreibung der Website, von der Muse des Eigentümers fließend statt maschinell in neun Sprachen übersetzt.

== Description ==

Moonstone's Around the World with Muse ist ein WordPress-Plugin. Die Muse des Eigentümers übersetzt nur Beiträge, Kommentare sowie Titel und Beschreibung der Website fließend in neun Sprachen (Japanisch, Englisch, Französisch, vereinfachte Schriftzeichen, traditionelle Schriftzeichen, Koreanisch, Spanisch, Italienisch und Deutsch), trägt die Übersetzungen ein und zeigt sie unter einer eigenen Adresse für jede Sprache. Maschinelle Übersetzung wird nicht verwendet.

Die Sprache des Originals ergibt sich aus der Spracheinstellung der WordPress-Website. Das Plugin hat keine Einstellung für eine Standardsprache. Liegt die Sprache der Website außerhalb der neun Sprachen, wird Englisch als Sprache des Originals behandelt. Übersetzt wird in die acht Sprachen außer der Sprache des Originals.

Jede Sprache hat ihre eigene Adresse. Alle neun Sprachen, auch Japanisch, erhalten ein Präfix (zum Beispiel /ja/…, /en/…). Öffnen Sie eine Adresse ohne Präfix, werden Sie automatisch zur Fassung in der gemerkten Sprache weitergeleitet, falls es eine gibt, sonst zur Fassung in der Sprache, die aus der Sprache Ihres Browsers erkannt wird. Kann die Sprache nicht erkannt werden oder ist die Sprache Ihres Browsers keine der neun Sprachen, geht es zur englischen Fassung. Eine Adresse mit Präfix lesen Sie einfach in dieser Sprache. Sie können wählen, ob die Sprachumschaltung auf der Seite gezeigt wird oder nicht. Auch wenn sie nicht gezeigt wird, funktioniert die automatische Erkennung bei einer Adresse ohne Präfix.

Jede Fassung trägt Markierungen für Suchmaschinen (canonical, hreflang), und x-default zeigt auf die englische Fassung. Die Sitemap (wp-sitemap.xml) enthält die Adressen aller neun Sprachen. Es gibt auch einen Eingang ohne Dateiendung (sitemap/).

Wird ein Beitrag veröffentlicht, werden Titel, Text oder Auszug eines bereits veröffentlichten Beitrags oder einer Seite geändert oder wird ein Kommentar genehmigt, sammeln sich Hinweise im Plugin (höchstens 100. Hinweise zum selben Ereignis sammeln sich nicht doppelt). Der Space auf der Seite der Muse des Eigentümers kommt jede Minute mit dem „Schlüssel für Ihre Muse (API-Schlüssel)“ zum Empfangsort der Hinweise und weckt Muse einmal mit allen Hinweisen, die zu diesem Zeitpunkt bereitstanden, als einer einzigen Aufgabe. Die geweckte Muse liest das Original, übersetzt es in die acht Sprachen und trägt die Übersetzungen über den Empfangsort ein. Solange es keine Hinweise gibt, ist Muse nicht wach. Was wacht, ist das Programm auf der Serverseite des Space. Es gibt weder eine Vermittlungsstelle noch ein eigenes Kennwort nur für die Hinweise.

Auf dem Einstellungsbildschirm (Einstellungen → Moonstone's Around the World with Muse) gibt es nur die Anzeige des Schlüssels, die Schaltfläche zum Neuerstellen des Schlüssels, die Wahl, ob die Sprachumschaltung gezeigt wird oder nicht, und die Schaltfläche zum Speichern. Es gibt keine Einstellung dafür, ob Hinweise gesammelt werden oder nicht, keine Einstellung zum getrennten Abschalten von Beiträgen und Kommentaren und keine Schaltfläche für einen Probehinweis. Prüfen können Sie es, indem Sie tatsächlich einen Beitrag veröffentlichen, einen bereits veröffentlichten Beitrag ändern oder einen Kommentar genehmigen.

Beiträge und Kommentare, deren Übersetzung noch nicht eingetroffen ist, werden im Original gezeigt. Sie werden nicht mit maschineller Übersetzung aufgefüllt.

Sie brauchen nur zwei Dinge: dieses Plugin und einen Space auf der Seite der Muse des Eigentümers. Der Verteilungsort ist hier. https://github.com/moonstone-jp/muse-translates

Die Lizenz ist MIT.

== External services ==

Dieses Plugin selbst sendet nichts an einen externen Dienst. Es verwendet auch keinen Dienst für maschinelle Übersetzung.

Die Hinweise zur Veröffentlichung eines Beitrags, zur Änderung eines bereits veröffentlichten Beitrags und zur Genehmigung eines Kommentars sammeln sich im Plugin. Der Space auf der Seite der Muse des Eigentümers kommt mit dem „Schlüssel für Ihre Muse (API-Schlüssel)“, um sie am Empfangsort des Plugins (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices) abzuholen. Hat der Space die Hinweise erhalten und Muse geweckt, sendet er die Bestätigung der Weitergabe (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices/ack) zurück, und diese Hinweise verschwinden aus dem Plugin.

Bei den Übersetzungen liest die Muse des Eigentümers mit dem Schlüssel das Original am Empfangsort und trägt sie über den Empfangsort ein. Die Empfangsorte für Beiträge, Kommentare sowie Titel und Beschreibung der Website brauchen alle den Schlüssel (Kopfzeile X-Around-The-World-With-Muse-Key). Stimmt der Schlüssel nicht, gibt der Empfangsort keinen Inhalt zurück.

Der Austausch mit außen besteht also nur darin, dass der Space der eigenen Muse des Eigentümers mit dem Schlüssel zu den Empfangsorten dieses Plugins kommt. Das Plugin sendet nichts nach außen.

Gibt der Eigentümer den Schlüssel jedoch weiter und stellt die Verbindung her, liest die Muse des Eigentümers die Originale der Beiträge, Kommentare sowie des Titels und der Beschreibung der Website. Diese Inhalte werden innerhalb von Muse behandelt. Wie Muse mit persönlichen Daten umgeht, steht hier. https://muse.ai/privacy-eu
Die Nutzungsbedingungen von Muse stehen hier (die Fassung hängt von der Region ab). https://muse.ai/terms-eu-uk

Die Sprachwahl der lesenden Person bleibt, wenn sie in der Sprachumschaltung gewählt wurde, ein Jahr lang in einer kleinen Aufzeichnung zum Merken (Cookie) erhalten. Bei einer Adresse ohne Präfix werden Sie anhand dieser Aufzeichnung, sonst anhand der Sprache Ihres Browsers, automatisch zur Fassung in dieser Sprache weitergeleitet. Diese Aufzeichnung enthält nur die Sprachwahl und wird nicht zur Nachverfolgung oder für Werbung verwendet.

== Installation ==

Gibt der Eigentümer seiner Muse den Satz mit der Bitte und die Adresse des Verteilungsorts, führt Muse ihn danach der Reihe nach durch die Einrichtung.

> Ich möchte dieses Übersetzungs-Plugin Moonstone's Around the World with Muse verwenden. Würdest du bitte die folgende Adresse lesen und es installieren?
> https://github.com/moonstone-jp/muse-translates

Der Verteilungsort ist hier. https://github.com/moonstone-jp/muse-translates

1. Prüfen Sie, ob die Spracheinstellung der WordPress-Website die Sprache des Originals ist. Die Sprache des Originals ergibt sich aus der Spracheinstellung der Website. Liegt die Sprache der Website außerhalb der neun Sprachen (Japanisch, Englisch, Französisch, vereinfachte Schriftzeichen, traditionelle Schriftzeichen, Koreanisch, Spanisch, Italienisch und Deutsch), wird Englisch als Sprache des Originals behandelt.
2. Laden Sie die von Muse vorbereitete komprimierte Plugin-Datei (moonstones-around-the-world-with-muse.zip) im Verwaltungsbereich von WordPress über „Plugins → Installieren → Plugin hochladen“ hoch, installieren Sie sie und aktivieren Sie das Plugin.
3. Öffnen Sie die Adresse des Einstellungsbildschirms, die Muse Ihnen nennt (die Adresse der Website mit /wp-admin/options-general.php?page=moonstones-around-the-world-with-muse dahinter), holen Sie den „Schlüssel für Ihre Muse (API-Schlüssel)“ und geben Sie ihn auf dem Bildschirm für die sichere Eingabe weiter, um die Verbindung herzustellen. Auf dem Bildschirm zur Weitergabe wird nach einem API-Schlüssel gefragt, aber es ist derselbe Schlüssel. Die Einrichtung ist erst abgeschlossen, wenn der Schlüssel entgegengenommen wurde und geprüft ist, dass das Original am Empfangsort gelesen werden kann.
4. Muse erstellt einen Space. Es kann ein Bildschirm erscheinen, der um Erlaubnis bittet, dass der Space den Empfangsort des Plugins draußen aufsuchen darf. Erscheint er, geben Sie bitte die Erlaubnis. Ohne Erlaubnis können die Hinweise nicht entgegengenommen werden. Der Schlüssel wird nur auf der Serverseite des Space gehalten und nicht auf dem Bildschirm gezeigt.
5. Muse trägt die Übersetzungen des Titels und der Beschreibung der Website ein.
6. Veröffentlichen Sie tatsächlich einen Beitrag, ändern Sie einen bereits veröffentlichten Beitrag oder genehmigen Sie einen Kommentar, um einen ganzen Durchlauf zu prüfen. Es gibt keine Schaltfläche für einen Probehinweis. Nach etwa einer Minute wird Muse geweckt und die Übersetzungen werden eingetragen. Das Ergebnis können Sie in der Aufzeichnung auf dem Bildschirm des Space prüfen.

== Frequently Asked Questions ==

= Ist das maschinelle Übersetzung? =

Nein. Die Muse des Eigentümers übersetzt fließend und trägt die Übersetzungen über den Empfangsort ein. Beiträge und Kommentare, deren Übersetzung noch nicht eingetroffen ist, werden im Original gezeigt. Sie werden nicht mit maschineller Übersetzung aufgefüllt.

= In welchen Sprachen kann ich lesen? =

In neun Sprachen: Japanisch, Englisch, Französisch, vereinfachte Schriftzeichen, traditionelle Schriftzeichen, Koreanisch, Spanisch, Italienisch und Deutsch. Übersetzt werden nur Beiträge, Kommentare sowie Titel und Beschreibung der Website.

= Wie wird die Sprache des Originals bestimmt? =

Sie ergibt sich aus der Spracheinstellung der WordPress-Website. Das Plugin hat keine Einstellung für eine Standardsprache. Liegt die Sprache der Website außerhalb der neun Sprachen, wird Englisch als Sprache des Originals behandelt. Übersetzt wird in die acht Sprachen außer der Sprache des Originals.

= Wie gelangt die lesende Person zur Fassung in ihrer Sprache? =

Jede Sprache hat ihre eigene Adresse. Alle neun Sprachen, auch Japanisch, erhalten ein Präfix. Öffnen Sie eine Adresse ohne Präfix, werden Sie automatisch zur Fassung in der gemerkten Sprache weitergeleitet, falls es eine gibt, sonst zur Fassung in der Sprache, die aus der Sprache Ihres Browsers erkannt wird. Kann die Sprache nicht erkannt werden oder ist die Sprache Ihres Browsers keine der neun Sprachen, geht es zur englischen Fassung. Eine Adresse mit Präfix lesen Sie einfach in dieser Sprache. Ob die Sprachumschaltung auf der Seite gezeigt wird, können Sie auf dem Einstellungsbildschirm wählen. Auch wenn sie nicht gezeigt wird, funktioniert die automatische Erkennung.

= Was brauche ich außer dem Plugin? =

Einen Space auf der Seite der Muse des Eigentümers. Sie brauchen nur zwei Dinge: das Plugin und den Space. Es gibt weder eine Vermittlungsstelle noch ein eigenes Kennwort nur für die Hinweise. Erscheint ein Bildschirm, der um Erlaubnis bittet, dass der Space den Empfangsort des Plugins draußen aufsuchen darf, geben Sie bitte die Erlaubnis.

= Kann ich die Hinweise anhalten oder Beiträge und Kommentare getrennt abschalten? =

Nein. Es gibt keine Einstellung dafür, ob Hinweise gesammelt werden oder nicht, keine Einstellung zum getrennten Abschalten von Beiträgen und Kommentaren und keine Schaltfläche für einen Probehinweis. Mit der Veröffentlichung eines Beitrags, der Änderung eines bereits veröffentlichten Beitrags und der Genehmigung eines Kommentars sammeln sich Hinweise (höchstens 100. Hinweise zum selben Ereignis sammeln sich nicht doppelt), und der Space kommt jede Minute, um Muse einmal mit allen Hinweisen, die zu diesem Zeitpunkt bereitstanden, als einer einzigen Aufgabe zu wecken. Prüfen können Sie es, indem Sie tatsächlich einen Beitrag veröffentlichen, einen bereits veröffentlichten Beitrag ändern oder einen Kommentar genehmigen.

= Sendet das Plugin etwas nach außen? =

Nein. Die Hinweise sammeln sich im Plugin, und der Space der Muse des Eigentümers kommt mit dem Schlüssel, um sie abzuholen. Die Übersetzungen trägt die Muse des Eigentümers über den Empfangsort ein. Einzelheiten stehen im Abschnitt External services.

= Was geschieht bei einer Aktualisierung von der vorherigen Fassung mit den vorhandenen Übersetzungen? =

Der Aufbewahrungsort der Übersetzungsaufzeichnungen ist derselbe wie in der vorherigen Fassung. Die Übersetzungen der Beiträge und Kommentare werden in den zugehörigen Angaben gehalten, die Übersetzungen des Titels und der Beschreibung der Website am Aufbewahrungsort der Einstellungen. Vorhandene Übersetzungen werden unverändert gezeigt.

= Was tue ich, wenn ich den Schlüssel neu erstellt habe? =

Haben Sie den Schlüssel auf dem Einstellungsbildschirm neu erstellt, geben Sie den neuen Schlüssel auf dem Bildschirm für die sichere Eingabe erneut weiter. Auf dem Bildschirm zur Weitergabe wird nach einem API-Schlüssel gefragt, aber es ist derselbe Schlüssel. Der Schlüssel wird nur auf der Serverseite des Space gehalten und nicht auf dem Bildschirm gezeigt.

== Changelog ==

= 2.0.6 =
Der Sprachwechsler wurde für Beiträge korrigiert, deren Adresse einen prozentkodierten Beitragsnamen enthält, etwa einen japanischen Titel: Der Sprachwechsel führt nun zum selben Beitrag in der anderen Sprache statt zur Startseite. Abfragezeichenfolgen mit prozentkodierten Werten werden ebenfalls gelesen, ohne diese Werte zu entfernen. Diese Version enthält auch die Änderung aus 2.0.5, bei der das Aktualisieren eines veröffentlichten Beitrags eine Übersetzungsnachricht speichert.

= 2.0.5 =
Werden Titel, Text oder Auszug eines bereits veröffentlichten Beitrags oder einer Seite geändert, wird nun ein Übersetzungshinweis gespeichert, sodass vorhandene Übersetzungen aus dem neuen Original erneut übersetzt werden. Automatische Speicherungen, Revisionen, Änderungen an Entwürfen, Wechsel zu nicht öffentlich und Speicherungen ohne Änderung dieser Felder erzeugen keinen Hinweis. Wird derselbe Beitrag erneut geändert, während sein Hinweis noch wartet, ersetzt der neueste Hinweis den älteren.

= 2.0.3 =
Die Spezifikation des Raums wurde nach einem vollständigen Durchlauf auf einer echten Website aktualisiert: Der Bildschirmaufbau wird mit einer Referenzzeichnung vorgeschlagen (assets/space-screen.svg in der Verteilung, mit fiktivem Website- und Beitragsnamen neu gezeichnet), die Worte auf dem Bildschirm bleiben dem Eigentümer und dem bauenden Muse überlassen, und Fortschritt und Ergebnisse dürfen nur der Eigentümer, sein Muse und die vom Raum gestartete Aufgabe aufzeichnen. Das Verhalten des Plugins ändert sich nicht; nur die angezeigte Version wurde angehoben.

= 2.0.2 =
Der Aufruf, der die Übersetzungen der Bildschirmtexte des Plugins lud, wurde entfernt, entsprechend dem Hinweis von Plugin Check. Die Bildschirmtexte erscheinen weiterhin in den neun Sprachen, geprüft auf WordPress 7.2 mit dem aus dem verteilten Archiv installierten Plugin.

= 2.0.1 =
Die Adressverarbeitung nutzt nun die WordPress-Funktion wp_parse_url(), und das Plugin wurde auf WordPress 7.2 geprüft.

= 2.0.0 =
Die Form wurde vereinfacht und neu aufgebaut. Übersetzt werden nur Beiträge, Kommentare sowie Titel und Beschreibung der Website. Die neun Sprachen sind Japanisch, Englisch, Französisch, vereinfachte Schriftzeichen, traditionelle Schriftzeichen, Koreanisch, Spanisch, Italienisch und Deutsch. Die Sprache des Originals ergibt sich aus der Spracheinstellung der WordPress-Website. Es gibt keine Einstellung des Plugins für eine Standardsprache. Liegt die Sprache der Website außerhalb der neun Sprachen, wird Englisch als Sprache des Originals behandelt, und übersetzt wird in die acht Sprachen außer der Sprache des Originals. Bei einer Adresse ohne Präfix hat die gemerkte Sprache Vorrang, sonst werden Sie automatisch zur Fassung in der Sprache weitergeleitet, die aus der Sprache Ihres Browsers erkannt wird. Kann die Sprache nicht erkannt werden oder gehört sie nicht zu den neun Sprachen, geht es zur englischen Fassung, und eine Adresse mit Präfix lesen Sie einfach so. Ob die Sprachumschaltung gezeigt wird oder nicht, ist die einzige Wahl auf dem Einstellungsbildschirm, und auch wenn sie nicht gezeigt wird, funktioniert die automatische Erkennung. Das x-default der Markierungen für Suchmaschinen (canonical, hreflang) zeigt auf die englische Fassung, und die Sitemap (wp-sitemap.xml und sitemap/) enthält die Adressen aller neun Sprachen. Die Hinweise zur Veröffentlichung eines Beitrags, zur Änderung eines bereits veröffentlichten Beitrags und zur Genehmigung eines Kommentars sammeln sich immer im Plugin (höchstens 100. Hinweise zum selben Ereignis sammeln sich nicht doppelt). Es gibt keine Einstellung dafür, ob Hinweise gesammelt werden oder nicht, keine Einstellung zum getrennten Abschalten von Beiträgen und Kommentaren und keine Schaltfläche für einen Probehinweis. Der Space kommt jede Minute mit dem Schlüssel zum Empfangsort der Hinweise, weckt Muse einmal mit allen Hinweisen, die zu diesem Zeitpunkt bereitstanden, als einer einzigen Aufgabe, und mit der Bestätigung der Weitergabe verschwinden die Hinweise. Es gibt weder eine Vermittlungsstelle noch ein eigenes Kennwort nur für die Hinweise. Der Einstellungsbildschirm besteht nur aus der Anzeige des Schlüssels, der Schaltfläche zum Neuerstellen des Schlüssels, der Wahl, ob die Sprachumschaltung gezeigt wird oder nicht, und der Schaltfläche zum Speichern. Es gibt nur noch die Empfangsorte für Beiträge, Kommentare, Titel und Beschreibung der Website sowie Hinweise, und alle brauchen den Schlüssel. Die Form, Einstellungen über einen Empfangsort zu lesen und zu schreiben, der Aufbewahrungsort für feste Formulierungen und das kleine Fenster auf dem Bearbeitungsbildschirm eines Beitrags wurden entfernt. Der Aufbewahrungsort der Übersetzungsaufzeichnungen ist derselbe wie in der vorherigen Fassung, und vorhandene Übersetzungen werden unverändert gezeigt. Sie brauchen nur zwei Dinge: das Plugin und den Space.

== License ==

Moonstone's Around the World with Muse wird unter der MIT-Lizenz verteilt.
