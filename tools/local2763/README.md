# Raspitajse za Windows

Ovo je lokalna razvojna kopija. Koristiti samo sintetičke podatke. Sajt radi na http://127.0.0.1:8080/, administracija na /wp-admin/, sanduče na http://127.0.0.1:8025/. Svi lokalni korisnici računara koji mogu da pristupe loopback adresama mogu videti sanduče, uključujući poruke za promenu lozinke. Ne koristiti prave adrese ili podatke.

## Rad
Pokrenite Docker Desktop za Linux kontejnere, zatim Start Raspitajse iz privatnog foldera Precice. Pokretanje proverava oba HTTP servisa i otvara sajt. Pristup nalozima kopira odabranu početnu lozinku na najviše 45 sekundi. Promena lozinke unutar WordPressa ne ažurira ovu početnu vrednost. Za različite naloge koristite različite profile browsera. Stop Raspitajse čuva radne volumene. Backup Raspitajse kratko zaustavlja projekat, pravi zasebnu kopiju i vraća ga u prethodno pokrenuto stanje. Pre backupa završite izmene. Ne pokrećite komande istovremeno.

Pristup, Objavi, Prijave, Poruke i Odjava su stranice sa postojećim shortcode-ovima. Mediji, baza i izmenjivi sadržaj opstaju u Docker volumenima. Aplikacija je nezavisna kopija Git blobova. Lokalno uređivanje fajlova izvornog repozitorijuma ih ne menja automatski. Ne uklanjati radno stablo sa ovim paketom. Nema automatskog ažuriranja ni sinhronizacije prema hostingu.

## Backup i povratak
U privatnom folderu pored Precice svaki Backup-* sadrži data.enc i manifest.json. Čuvati ih zajedno. AES-256-GCM i Windows DPAPI CurrentUser zahtevaju isti Windows nalog i odgovarajući profil. Ovo nije prenosiv oporavak posle gubitka računara. Nema kopije Docker slika u arhivi. Sačuvajte lokalne slike. Backup obuhvata ugašenu MariaDB, sajt, uploads, privatno skladište, podešavanja, lokalne ključeve, poštu i paket alata. Manifest sadrži verzije, SHA-256 i zaštićeni ključ. U sajtu je i manifest 22 datoteke.

U PowerShell-u iz ovog direktorijuma pokrenite ./Restore-Test.ps1 -Folder 'puna putanja do Backup-...'. Proverava se šifrovana arhiva pre raspakivanja. Test koristi nove volumene i uklanja samo svoje volumene. Proverava početna tri naloga, ogledni oglas, probni nacrt, PDF i sanduče. Izmena početnih lozinki ili brisanje probnih artefakata zahteva prilagođavanje tih očekivanja. Neuspeh te provere nije sam po sebi dokaz korupcije.

Za stvarni oporavak zaustavite projekat, zadržite postojeće volumene i najpre proverite backup. Za izdvojenu kopiju kreirajte nov prefiks rs2763trial sa 32 mala heksadecimalna znaka (GUID N) i tri nova prazna volumena sa sufiksima _site, _database i _box. Iz ovog direktorijuma učitajte . ./common.ps1 i pokrenite node backup.cjs restore $Folder $gd $tag uz pune vrednosti putanje i prefiksa. Ne prepisujte radne volumene. Pre prelaska na proverenu kopiju posebno usaglasite zamenu veza u Compose i backup proceduri. Restore-Test ne menja aktivni sajt.

## Tehničke granice
Konteksti samo Docker Desktop desktop-linux. Baza preko Unix soketa, web i DB bez mreže. Gateway na zasebnoj internoj mreži, bez objavljenih Docker portova. Node na Windows loopback-u prosleđuje preko docker exec. Mail je lokalno prikazan tekst WordPress poruka bez SMTP-a. CSP ograničava učitavanje resursa i slanje obrazaca na isti origin. Ne otvarajte spoljne linkove. CLI koristite samo u web kontejneru. Ne pokretati cron ili Action Scheduler ručno.

Instalacija samo za prazno okruženje preko install.ps1. Zahteva Git for Windows, Node 24, Docker Desktop Compose i postojeću lokalnu sliku raspitajse-data-readiness-2715 iz tools/data-readiness/Dockerfile. GD sloj koristi Dockerfile u ovom folderu putem stdin bez slanja build konteksta. common.ps1 proverava identitet obe slike. Ponovna izgradnja zahteva novu proveru otisaka. Fiksni portovi ove instalacije zahtevaju slobodne 8080 i 8025. Test verify.cjs zahteva lokalni playwright-core 1.55 i Chrome. Opcija write je za jednokratnu pripremu probnog sadržaja, bez argumenta proverava sačuvane artefakte. Pokretati samo na sopstvenoj izolovanoj instalaciji.
