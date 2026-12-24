=== Staipa Visitatori ===
Contributors: staipa
Tags: condivisione, yourls, popup, pride, copia
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Funzioni per chi visita il sito, ognuna con il suo interruttore: condivisione, shortlink YOURLS, striscia Pride, sottotitolo casuale, firma sul testo copiato, popup.

== Description ==

Ogni funzione è un modulo che si accende e si spegne in Staipa → Visitatori; quelli spenti non vengono caricati.

* **Pulsanti di condivisione**: senza script esterni né tracciamento. Shortcode `[staipa_share]`.
* **Shortlink YOURLS**: link breve creato alla pubblicazione e conservato. Shortcode `[staipa_yourls_shortlink]`, anche con `id="123"` e `copy="true"`.
* **Striscia Pride**: colori della bandiera Progress Pride, ogni anno tra due date. Shortcode `[staipa_lgbtq_banner height="60px"]`.
* **Sottotitolo casuale**: cambia nel browser un sottotitolo del sito con una frase presa a caso.
* **Firma sul testo copiato**: chi copia un brano si ritrova in fondo nome del sito, titolo e link.
* **PopUp**: uno o più popup con immagine piccola o grande, ritardo, periodo di validità, pagine in cui compaiono e tempo prima di riproporli; anteprima per gli amministratori.

= Interruttore di emergenza =

In wp-config.php: `define( 'STAIPA_SPEGNI', 'visitatori' );` spegne tutto, `define( 'STAIPA_SPEGNI', 'visitatori/popup' );` un solo modulo. Più voci separate da virgola; `tutti` spegne tutti i plugin Staipa.

== Installation ==

1. Carica e attiva il plugin: all'inizio tutti i moduli sono spenti.
2. In Staipa → Visitatori accendi i moduli che ti servono e configurali nelle loro schede.
3. Se avevi i vecchi plugin separati (Share Buttons, YOURLS Shortlink, LGBTQ+ Banner, Random Tagline, CopyCopyright), disattivali: i moduli ne usano le stesse impostazioni. Finché un vecchio plugin è attivo, il modulo corrispondente resta fermo.
4. Cancellando il vecchio YOURLS Shortlink si cancellano anche URL e token di YOURLS: reinseriscili nella scheda Shortlink YOURLS.

== Changelog ==

= 1.4.2 =
* PopUp: immagine grande più bassa, così il pulsante resta visibile sul telefono anche con la barra degli indirizzi aperta.

= 1.4.1 =
* PopUp: l'immagine si scarica subito, senza passare dal lazy load di WP Fastest Cache (che la mostrava molto dopo l'apertura), e il popup si apre quando è pronta, al massimo 5 secondi dopo il ritardo impostato.

= 1.4 =
* PopUp: durata della scomparsa in giorni, in ore oppure "fino al giorno dopo" (al massimo una volta al giorno).
* PopUp: periodo di validità (dal, al), controllato nel browser e quindi valido anche nelle pagine in cache.
* PopUp: opzione "sospendi gli altri popup" finché è attivo.
* PopUp: immagine grande a tutta larghezza, in alternativa all'icona 56×56.
* PopUp: il pulsante senza link ora compare e chiude il popup.

= 1.3.2 =
* Nessuna modifica funzionale: versione usata per verificare che dopo l'aggiornamento il plugin resti attivo (Staipa Git Updater 1.9).

= 1.3.1 =
* Firma di "copia": il link nella firma copiata ora è costruito senza scriverlo come testo nel codice della pagina, così Google non prova più ad aprire un indirizzo finto (segnalato come 404 in Search Console).

= 1.3 =
* Le impostazioni sono nel menù **Staipa** della barra laterale dell'amministrazione (Staipa → …), che si apre su Staipa Git Updater. I vecchi indirizzi in Impostazioni e Strumenti portano alla pagina nuova; dopo il salvataggio compare di nuovo "Impostazioni salvate".

= 1.2 =
* Sicurezza: lo shortcode del link breve non accetta più indirizzo e token dell'API YOURLS come attributi (si poteva far mandare il token a un altro server); la richiesta a YOURLS non può raggiungere indirizzi interni; il token non viene più mostrato nelle impostazioni.
* Popup: l'immagine ha sempre un testo alternativo (nuovo campo "Descrizione dell'immagine", altrimenti il titolo): il lazy load di WP Fastest Cache toglieva l'alt vuoto.

= 1.1 =
* I colori di pulsanti, link breve e popup vengono dal tema (colore dei link), con le sue varianti più scura e più chiara; si possono forzare con "Colore principale".
* Pulsanti di condivisione solo nel contenuto principale della pagina, non dentro elenchi di altri contenuti (es. eventi).

= 1.0.1 =
* Shortlink YOURLS: le funzioni hanno nomi propri e si caricano solo a modulo acceso, così il vecchio plugin si può attivare o cancellare senza errori.

= 1.0 =
* Prima versione: riunisce Staipa Share Buttons 1.1, Staipa YOURLS Shortlink 1.6, Staipa LGBTQ+ Banner 3.3, Staipa Random Tagline 1.1 e Staipa CopyCopyright 1.1.1, e aggiunge il modulo PopUp (che sostituisce lo snippet del popup Telegram).
* Firma sul testo copiato: lunghezza minima e testo ora si impostano dal pannello.
* Sottotitolo casuale: si può scegliere dove cercare il sottotitolo (selettore CSS).
