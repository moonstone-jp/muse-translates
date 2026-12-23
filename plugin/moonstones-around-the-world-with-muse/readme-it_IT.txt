=== Moonstone's Moonstone's Around the World with Muse ===
Contributors: moonstonejp
Tags: translation, multilingual, muse
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.6
License: MIT
License URI: https://opensource.org/licenses/MIT

Articoli, commenti, titolo e descrizione del sito tradotti con scorrevolezza dal Muse del proprietario in nove lingue, senza traduzione automatica.

== Description ==

Moonstone's Around the World with Muse è un plugin per WordPress. Il Muse del proprietario traduce con scorrevolezza e registra soltanto gli articoli, i commenti, il titolo e la descrizione del sito in nove lingue (giapponese, inglese, francese, caratteri semplificati, caratteri tradizionali, coreano, spagnolo, italiano e tedesco), mostrandoli a indirizzi separati per ciascuna lingua. Non viene usata la traduzione automatica.

La lingua originale è determinata dall'impostazione della lingua del sito di WordPress. Il plugin non ha un'impostazione per la lingua predefinita. Se la lingua del sito non rientra tra le nove lingue, l'inglese viene trattato come lingua originale. La traduzione avviene nelle otto lingue diverse da quella originale.

Gli indirizzi sono separati per lingua. Tutte e nove le lingue, compreso il giapponese, ricevono un prefisso (per esempio /ja/… e /en/…). Aprendo un indirizzo senza prefisso, si viene indirizzati automaticamente all'edizione nella lingua ricordata, se presente, altrimenti all'edizione nella lingua individuata dalla lingua del browser. Quando non è possibile individuarla e quando la lingua del browser non è una delle nove lingue, si viene indirizzati all'edizione in inglese. Un indirizzo con prefisso viene letto direttamente in quella lingua. È possibile scegliere se mostrare o non mostrare il selettore della lingua sullo schermo. Anche quando non viene mostrato, l'individuazione automatica da un indirizzo senza prefisso continua a funzionare.

Ogni edizione reca indicazioni per i motori di ricerca (canonical e hreflang) e x-default punta all'edizione in inglese. La mappa del sito (wp-sitemap.xml) contiene gli indirizzi di tutte e nove le lingue. Esiste anche un ingresso senza estensione (sitemap/).

Quando un articolo viene pubblicato, quando vengono aggiornati il titolo, il corpo o l’estratto di un articolo o di una pagina già pubblicati e quando un commento viene approvato, gli avvisi si accumulano all'interno del plugin (al massimo 100; lo stesso evento non produce avvisi duplicati). Lo spazio sul lato del Muse del proprietario viene ogni minuto a controllare l'endpoint degli avvisi portando con sé la «Chiave per il tuo Muse (chiave API)» e, in quell'occasione, sveglia Muse una sola volta con tutti gli avvisi presenti in quel momento come un unico lavoro. Il Muse svegliato legge il testo originale, lo traduce in otto lingue e registra la traduzione tramite l'endpoint. Finché non ci sono avvisi, Muse non è sveglio. A sorvegliare è il programma sul lato del server dello spazio. Non c'è alcun intermediario né una parola d'ordine dedicata agli avvisi.

Nella schermata delle impostazioni (Impostazioni → Moonstone's Around the World with Muse) ci sono soltanto la visualizzazione della chiave, il pulsante per ricreare la chiave, la scelta se mostrare o non mostrare il selettore della lingua e il pulsante per salvare. Non ci sono un'impostazione per accumulare o non accumulare gli avvisi, un'impostazione per disattivare separatamente articoli e commenti, né un pulsante per un avviso di prova. Per verificare il funzionamento, occorre pubblicare davvero un articolo, aggiornare un articolo già pubblicato o approvare un commento.

Gli articoli e i commenti la cui traduzione non è ancora arrivata vengono mostrati nel testo originale. Non vengono completati con la traduzione automatica.

Servono soltanto due cose: questo plugin e lo spazio sul lato del Muse del proprietario. Il luogo di distribuzione è questo: https://github.com/moonstone-jp/muse-translates

La licenza è MIT.

== External services ==

Questo plugin in sé non invia nulla a servizi esterni. Non usa neppure servizi di traduzione automatica.

Gli avvisi di pubblicazione di un articolo, di aggiornamento di un articolo già pubblicato e di approvazione di un commento si accumulano all'interno del plugin. Lo spazio sul lato del Muse del proprietario viene a prenderli all'endpoint del plugin (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices) portando con sé la «Chiave per il tuo Muse (chiave API)». Dopo aver ricevuto gli avvisi e svegliato Muse, lo spazio restituisce la conferma di consegna (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices/ack) e quegli avvisi scompaiono dall'interno del plugin.

Per la traduzione, il Muse del proprietario, portando con sé la chiave, legge il testo originale tramite l'endpoint e registra la traduzione tramite l'endpoint. Gli endpoint per articoli, commenti, titolo e descrizione del sito richiedono tutti la chiave (intestazione X-Around-The-World-With-Muse-Key). Se la chiave non corrisponde, l'endpoint non restituisce il contenuto.

In altre parole, l'unico scambio con l'esterno consiste nello spazio del Muse del proprietario stesso che viene agli endpoint di questo plugin portando con sé la chiave. Il plugin non invia nulla all'esterno.

Tuttavia, quando il proprietario consegna la chiave e stabilisce il collegamento, il Muse del proprietario legge i testi originali di articoli, commenti, titolo e descrizione del sito. Quei contenuti vengono trattati all'interno di Muse. Il trattamento dei dati personali da parte di Muse è descritto qui: https://muse.ai/privacy-eu
Le condizioni di utilizzo di Muse sono qui (l'edizione varia a seconda della regione): https://muse.ai/terms-eu-uk

La scelta della lingua da parte del lettore, quando viene selezionata con il selettore della lingua, resta per un anno in un piccolo registro di memorizzazione (cookie). Con un indirizzo senza prefisso, si viene indirizzati automaticamente all'edizione nella lingua di quel registro oppure, in sua assenza, in quella della lingua del browser. Questo registro contiene soltanto la scelta della lingua e non viene usato per il tracciamento o per la pubblicità.

== Installation ==

Quando il proprietario passa a Muse il messaggio di richiesta e l'indirizzo del luogo di distribuzione, è poi Muse a guidarlo passo dopo passo.

> Vorrei usare questo plugin di traduzione Moonstone's Around the World with Muse: potresti leggere l'indirizzo seguente e installarlo?
> https://github.com/moonstone-jp/muse-translates

Il luogo di distribuzione è questo: https://github.com/moonstone-jp/muse-translates

1. Verificare che l'impostazione della lingua del sito di WordPress corrisponda alla lingua originale. La lingua originale è determinata dall'impostazione della lingua del sito. Se la lingua del sito non rientra tra le nove lingue (giapponese, inglese, francese, caratteri semplificati, caratteri tradizionali, coreano, spagnolo, italiano e tedesco), l'inglese viene trattato come lingua originale.
2. Caricare e installare il file compresso del plugin preparato da Muse (moonstones-around-the-world-with-muse.zip) dalla schermata di amministrazione di WordPress, in «Plugin → Aggiungi nuovo → Carica plugin», quindi attivarlo.
3. Aprire l'indirizzo della schermata delle impostazioni indicato da Muse (quello ottenuto aggiungendo /wp-admin/options-general.php?page=moonstones-around-the-world-with-muse dopo l'indirizzo del sito), prendere la «Chiave per il tuo Muse (chiave API)» e consegnarla nella schermata di inserimento sicuro per stabilire il collegamento. In quella schermata viene chiesta una chiave API, ma si tratta della stessa chiave. L'installazione non è completa finché Muse non riceve la chiave e non verifica di poter leggere il testo originale tramite l'endpoint.
4. Muse crea lo spazio. Potrebbe comparire una schermata che chiede il permesso per lo spazio di andare a controllare l'endpoint esterno del plugin. Se compare, concedere il permesso. Senza permesso, gli avvisi non possono essere ricevuti. La chiave viene conservata soltanto sul lato del server dello spazio e non viene mostrata sullo schermo.
5. Muse registra le traduzioni del titolo e della descrizione del sito.
6. Pubblicare davvero un articolo, aggiornare un articolo già pubblicato o approvare un commento per verificare l'intero giro. Non c'è un pulsante per un avviso di prova. In circa un minuto Muse viene svegliato e la traduzione viene registrata. Il risultato può essere verificato nel registro della schermata dello spazio.

== Frequently Asked Questions ==

= Si tratta di traduzione automatica? =

No. Il Muse del proprietario traduce con scorrevolezza e registra la traduzione tramite l'endpoint. Gli articoli e i commenti la cui traduzione non è ancora arrivata vengono mostrati nel testo originale. Non vengono completati con la traduzione automatica.

= In quali lingue si può leggere? =

In nove lingue: giapponese, inglese, francese, caratteri semplificati, caratteri tradizionali, coreano, spagnolo, italiano e tedesco. Vengono tradotti soltanto gli articoli, i commenti, il titolo e la descrizione del sito.

= Come viene determinata la lingua originale? =

È determinata dall'impostazione della lingua del sito di WordPress. Il plugin non ha un'impostazione per la lingua predefinita. Se la lingua del sito non rientra tra le nove lingue, l'inglese viene trattato come lingua originale. La traduzione avviene nelle otto lingue diverse da quella originale.

= Come arriva il lettore all'edizione nella sua lingua? =

Gli indirizzi sono separati per lingua. Tutte e nove le lingue, compreso il giapponese, ricevono un prefisso. Aprendo un indirizzo senza prefisso, si viene indirizzati automaticamente all'edizione nella lingua ricordata, se presente, altrimenti all'edizione nella lingua individuata dalla lingua del browser. Quando non è possibile individuarla e quando la lingua del browser non è una delle nove lingue, si viene indirizzati all'edizione in inglese. Un indirizzo con prefisso viene letto direttamente in quella lingua. Il selettore della lingua mostrato sullo schermo può essere mostrato o nascosto dalla schermata delle impostazioni. Anche quando non viene mostrato, l'individuazione automatica continua a funzionare.

= Che cos'altro serve oltre al plugin? =

Lo spazio sul lato del Muse del proprietario. Servono soltanto due cose: il plugin e lo spazio. Non c'è alcun intermediario né una parola d'ordine dedicata agli avvisi. Se compare la schermata che chiede il permesso per lo spazio di andare a controllare l'endpoint esterno del plugin, concedere il permesso.

= È possibile fermare gli avvisi o disattivare separatamente articoli e commenti? =

No. Non ci sono un'impostazione per accumulare o non accumulare gli avvisi, un'impostazione per disattivare separatamente articoli e commenti, né un pulsante per un avviso di prova. Con la pubblicazione di un articolo, l'aggiornamento di un articolo già pubblicato e l'approvazione di un commento gli avvisi si accumulano (al massimo 100; lo stesso evento non produce avvisi duplicati) e lo spazio viene a controllare ogni minuto, svegliando Muse una sola volta con tutti gli avvisi presenti in quel momento come un unico lavoro. Per verificare il funzionamento, occorre pubblicare davvero un articolo, aggiornare un articolo già pubblicato o approvare un commento.

= Il plugin invia qualcosa all'esterno? =

No. Gli avvisi si accumulano all'interno del plugin e lo spazio del Muse del proprietario viene a prenderli portando con sé la chiave. Le traduzioni vengono registrate dal Muse del proprietario tramite l'endpoint. Per i dettagli, vedere la sezione External services.

= Con l'aggiornamento dalla versione precedente, che cosa succede alle traduzioni esistenti? =

Il luogo in cui vengono conservate le traduzioni è lo stesso della versione precedente. Le traduzioni di articoli e commenti sono conservate nelle informazioni aggiuntive, quelle del titolo e della descrizione del sito nel luogo delle impostazioni. Le traduzioni esistenti continuano a essere mostrate così come sono.

= Che cosa fare dopo aver ricreato la chiave? =

Dopo aver ricreato la chiave nella schermata delle impostazioni, consegnare di nuovo la nuova chiave nella schermata di inserimento sicuro. In quella schermata viene chiesta una chiave API, ma si tratta della stessa chiave. La chiave viene conservata soltanto sul lato del server dello spazio e non viene mostrata sullo schermo.

== Changelog ==

= 2.0.6 =
Corretto il selettore della lingua per gli articoli il cui indirizzo contiene un nome codificato in percentuale, come un titolo giapponese: cambiando lingua ora si va allo stesso articolo nell'altra lingua invece che alla pagina iniziale. Anche le stringhe di interrogazione con valori codificati in percentuale vengono lette senza rimuovere quei valori. Questa versione include anche la modifica della 2.0.5, per cui l'aggiornamento di un articolo pubblicato registra un avviso di traduzione.

= 2.0.5 =
L’aggiornamento del titolo, del corpo o dell’estratto di un articolo o di una pagina già pubblicati ora registra un avviso di traduzione, così le traduzioni esistenti vengono rifatte dal nuovo originale. Salvataggi automatici, revisioni, aggiornamenti di bozze, passaggio a privato e salvataggi che non cambiano nessuno di questi campi non creano avvisi. Se lo stesso articolo viene aggiornato di nuovo mentre il suo avviso è ancora in attesa, l’avviso più recente sostituisce quello precedente.

= 2.0.3 =
La specifica dello spazio è stata aggiornata dopo un giro completo verificato su un sito reale: la disposizione della schermata è proposta con un disegno di riferimento (assets/space-screen.svg nella distribuzione, ridisegnato con nome del sito e dell'articolo fittizi), le parole della schermata sono lasciate al proprietario e al Muse che lo costruisce, e la registrazione dell'avanzamento e dei risultati è limitata al proprietario, al suo Muse e al lavoro avviato dallo spazio. Il comportamento del plugin non cambia; è stata alzata solo la versione mostrata.

= 2.0.2 =
La chiamata che caricava le traduzioni dei testi di schermo del plugin è stata rimossa, seguendo l'avviso di Plugin Check. I testi di schermo continuano a essere mostrati nelle nove lingue, verificato su WordPress 7.2 con il plugin installato dall'archivio distribuito.

= 2.0.1 =
Il trattamento degli indirizzi usa ora la funzione di WordPress wp_parse_url() e il componente aggiuntivo è stato verificato su WordPress 7.2.

= 2.0.0 =
La forma è stata semplificata di nuovo. Vengono tradotti soltanto gli articoli, i commenti, il titolo e la descrizione del sito. Le nove lingue sono giapponese, inglese, francese, caratteri semplificati, caratteri tradizionali, coreano, spagnolo, italiano e tedesco. La lingua originale è determinata dall'impostazione della lingua del sito di WordPress. Il plugin non ha un'impostazione per la lingua predefinita. Se la lingua del sito non rientra tra le nove lingue, l'inglese viene trattato come lingua originale e la traduzione avviene nelle otto lingue diverse da quella originale. Un indirizzo senza prefisso dà precedenza alla lingua ricordata e, in sua assenza, indirizza automaticamente all'edizione nella lingua individuata dalla lingua del browser. Quando non è possibile individuarla e quando la lingua non è una delle nove, indirizza all'edizione in inglese, mentre un indirizzo con prefisso viene letto così com'è. Mostrare o non mostrare il selettore della lingua è l'unica scelta possibile nella schermata delle impostazioni e, anche quando non viene mostrato, l'individuazione automatica continua a funzionare. Nelle indicazioni per i motori di ricerca (canonical e hreflang), x-default punta all'edizione in inglese e la mappa del sito (wp-sitemap.xml e sitemap/) contiene gli indirizzi di tutte e nove le lingue. Gli avvisi di pubblicazione di un articolo, di aggiornamento di un articolo già pubblicato e di approvazione di un commento si accumulano sempre all'interno del plugin (al massimo 100; lo stesso evento non produce avvisi duplicati). Non ci sono un'impostazione per accumulare o non accumulare gli avvisi, un'impostazione per disattivare separatamente articoli e commenti, né un pulsante per un avviso di prova. Lo spazio viene ogni minuto a controllare l'endpoint degli avvisi portando con sé la chiave, sveglia Muse una sola volta con tutti gli avvisi presenti in quel momento come un unico lavoro e, con la conferma di consegna, gli avvisi scompaiono. Non c'è alcun intermediario né una parola d'ordine dedicata agli avvisi. Nella schermata delle impostazioni ci sono soltanto la visualizzazione della chiave, il pulsante per ricreare la chiave, la scelta se mostrare o non mostrare il selettore della lingua e il pulsante per salvare. Gli endpoint sono soltanto quelli per articoli, commenti, titolo e descrizione del sito e avvisi, e richiedono tutti la chiave. Sono stati rimossi la forma di lettura e scrittura delle impostazioni tramite endpoint, il luogo per le frasi fisse e la piccola finestra nella schermata di modifica degli articoli. Il luogo in cui vengono conservate le traduzioni è lo stesso della versione precedente e le traduzioni esistenti continuano a essere mostrate così come sono. Servono soltanto due cose: il plugin e lo spazio.

== License ==

Moonstone's Around the World with Muse viene distribuito con licenza MIT.
