# Staipa Visitatori

Plugin WordPress che riunisce le funzioni pensate per chi visita il sito. Ogni funzione è un **modulo** con il suo interruttore: quelle spente non vengono nemmeno caricate.

| Modulo | Cosa fa | Shortcode |
|---|---|---|
| Pulsanti di condivisione | Pulsanti per condividere articoli e pagine, senza script esterni né tracciamento | `[staipa_share]` |
| Shortlink YOURLS | Crea con YOURLS un link breve per ogni contenuto alla pubblicazione e lo conserva | `[staipa_yourls_shortlink]`, `[staipa_yourls_shortlink id="123" copy="true"]` |
| Striscia Pride | Striscia con i colori della bandiera Progress Pride, ogni anno tra due date | `[staipa_lgbtq_banner height="60px"]` |
| Sottotitolo casuale | Sostituisce nel browser un sottotitolo del sito con una frase presa a caso | |
| Firma sul testo copiato | Chi copia un brano si ritrova in fondo nome del sito, titolo e link | |
| PopUp | Uno o più popup con immagine piccola o grande, ritardo, periodo (dal, al), pagine in cui compaiono, tempo prima di riproporli (giorni, ore o una volta al giorno) e sospensione degli altri popup | |

## Come si usa

*Staipa → Visitatori*: nella prima scheda accendi i moduli che ti servono; ogni modulo ha la sua scheda con impostazioni e guida.

**Colori**: pulsanti, link breve e popup prendono il colore dei link del tema (variabile `--wp--preset--color--text-link`), con una versione più scura per il testo bianco e una più chiara per gli sfondi. Si può forzare un colore con *Colore principale* nella prima scheda.

## Provenienza

Sostituisce i plugin separati *Staipa Share Buttons*, *Staipa YOURLS Shortlink*, *Staipa LGBTQ+ Banner*, *Staipa Random Tagline* e *Staipa CopyCopyright*, di cui usa le stesse impostazioni e gli stessi shortcode: passando dai vecchi al nuovo non si perde nulla. Finché un vecchio plugin è attivo, il modulo corrispondente resta fermo (e un avviso lo segnala), così non compaiono doppioni.

**Attenzione:** cancellando dal pannello il vecchio *Staipa YOURLS Shortlink* vengono cancellati anche URL e token di YOURLS, che il modulo usa: dopo averlo cancellato vanno reinseriti nella scheda *Shortlink YOURLS*.

## Interruttore di emergenza

In `wp-config.php`:

```php
define( 'STAIPA_SPEGNI', 'visitatori' );        // spegne tutto il plugin
define( 'STAIPA_SPEGNI', 'visitatori/popup' );  // spegne un solo modulo
```

Più voci separate da virgola; `tutti` spegne tutti i plugin Staipa.

## Menù Staipa

Le impostazioni sono nella voce **Staipa** della barra laterale dell'amministrazione, condivisa da tutti i plugin Staipa e aperta su Staipa Git Updater. Il menù è nel file `staipa-menu.php`, uguale in ogni plugin: vale la prima copia caricata. I vecchi indirizzi (Impostazioni → …, Strumenti → …) portano alla pagina nuova.

## Aggiornamenti

Si aggiorna da GitHub con [Staipa Git Updater](https://github.com/staipa/staipa-git-updater) quando cambia il numero di `Version` nell'intestazione.

## Disinstallazione

Cancellando il plugin dal pannello si cancellano le impostazioni di tutti i moduli; gli shortlink salvati negli articoli restano.

## Licenza

GPLv2 o successiva.
