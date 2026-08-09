# NoteFlow — versione self-hosted per CasaOS (Docker)

App di note completa (cartelle, preferiti, editor ricco, backup/ripristino ZIP, cronologia versioni) che gira come container Docker sul tuo NAS/CasaOS, accessibile da qualunque browser sulla tua rete — telefono, PC, tablet — senza bisogno di app native, APK, o passaggi di build.

## Perché questa versione invece dell'app Android

È la stessa applicazione (stesso frontend, stesse funzionalità), ma il backend gira su un vero server invece che dentro l'app del telefono. Vantaggi:
- **Un solo posto dove vivono i dati**: le note sono sul NAS, non intrappolate nella sandbox di un singolo telefono
- **Accessibile da più dispositivi** contemporaneamente (telefono, PC, tablet), tutti sincronizzati sullo stesso database
- **Aggiornamenti istantanei**: basta ricostruire il container, niente compilazione APK, niente firma, niente disinstallazioni

## Installazione su CasaOS

### Metodo 1 — Importa il docker-compose.yml (consigliato)

1. Copia l'intera cartella `NoteFlow-Docker/` sul tuo NAS (es. via Samba/SFTP), in un percorso a tua scelta — ad esempio `/DATA/AppData/noteflow/`
2. Apri **CasaOS** → **App Store** → in alto a destra, **"Installa un'app personalizzata"** (icona `+` o "Custom Install")
3. Scegli **"Importa"** e seleziona il file `docker-compose.yml` dentro la cartella che hai copiato
4. CasaOS leggerà automaticamente titolo, descrizione, porta e volume — rivedi le impostazioni (puoi cambiare la porta se `8299` è già occupata) e conferma **Installa**

### Metodo 2 — Da terminale (SSH sul NAS)

```bash
cd /DATA/AppData/noteflow    # o dove hai copiato la cartella
docker compose up -d --build
```

L'app sarà raggiungibile su `http://INDIRIZZO-DEL-TUO-NAS:8299`

## Indirizzo icona da mettere su Casa OS:
https://i.ibb.co/Q72RDyhb/Note-Flow.png

## Primo accesso

Un utente demo è già pronto: **demo@noteflow.app** / **demo1234** — oppure registra il tuo account dalla pagina di login.

## Dove vivono i tuoi dati

Il database (tutte le note, cartelle, account) è salvato nella cartella `./data/` accanto al `docker-compose.yml`, **fuori** dal container: sopravvive a riavvii, aggiornamenti dell'immagine, e persino alla cancellazione e ricreazione del container. Fai periodicamente una copia di quella cartella (o usa il pulsante 💾 "Scarica backup" dentro l'app) se vuoi un backup extra.

## Aggiornare l'app in futuro

Se in futuro modifichi il codice PHP (o te lo fornisco aggiornato), basta:
```bash
cd /DATA/AppData/noteflow
docker compose up -d --build
```
Il database in `./data/` non viene mai toccato da questo comando: i tuoi dati restano intatti.

## Sicurezza

- Il file del database SQLite vive **fuori dalla cartella pubblica** servita da PHP (percorso `/data` dentro il container, mappato su `./data` fuori): non è mai raggiungibile/scaricabile via browser, anche se qualcuno indovinasse l'URL.
- L'app non espone porte extra oltre a quella dell'interfaccia web (8299 di default).
- Essendo pensata per una rete domestica, non ha un sistema di rate-limiting sofisticato sul login: se la esponi su internet (fuori dalla tua rete locale), valuta di metterla dietro un reverse proxy con autenticazione aggiuntiva (es. tramite CasaOS stesso o un servizio come Authelia).
