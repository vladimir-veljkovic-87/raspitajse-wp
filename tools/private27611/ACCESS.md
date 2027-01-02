# 2.76.11 • Privatni pristup, faza E

Status PARTIAL. Datoteka private-access.conf.in je predložak za pregled. Ne postavljati je kao aktivni .htaccess. Datoteke sa pristupnim podacima, sesijama i prilozima moraju ostati izvan web stabla. Zaštita 27512 i zatvoreni wp-config ostaju nepromenjeni.

## Granice dokaza

Pokrenuti pwsh -NoProfile -File tools/private27611/test-access.ps1 uz postojeće slike navedene u skripti i lokalni Docker Desktop. Server radi bez mreže osim loopback-a. Klijent deli taj mrežni prostor. Test koristi privremeni volumen samo za sintetičke podatke, lokalni sertifikat, generisanu lozinku i CGI brojač. Ime staging hosta je TLS i HTTP identifikator, TCP ide isključivo na 127.0.0.1. Nema zahteva ka stvarnom roditeljskom domenu ili hostingu.

- Apache proverava HTTPS, tačan Host i Basic autentifikaciju, zabranu osetljivih i skrivenih putanja, statiku, lažne medije i zahtev koji se prepisuje. Neispravna lozinka i anonimni zahtevi pre i posle uspešne prijave ne pokreću CGI. Test zahteva no-store i vraća zabranu atomskom zamenom na lokalnom filesystemu.
- U modelu sa roditeljskim .htaccess odgovor na nepostojeću ugnježdenu putanju bio je 403. U posebnom modelu sa ranijim prepisivanjem u vhostu stigao je 200 sa sintetičkim odgovorom roditelja. Nije bilo pristupa sadržaju staginga. To nije nalaz o redosledu pravila na Hostingeru.
- Četvrti model odbija samo ugnježdeni prefiks pre ranog prepisivanja, uz nepromenjenu kontrolnu putanju. To je laboratorijski primer za hosting podršku. Ne primenjivati na produkciju.
- CGI brojač nije LSAPI. Test ne dokazuje ponašanje deljenog keša, starih CDN odgovora, normalizacije svih URL-ova, obradu konfiguracije na LiteSpeed-u ili atomsku aktivaciju na različitim radnicima.

## Najmanji potreban korak

Prvo tražiti od podrške postojeći dokaz ili mogućnost zabrane pristupa staging podstablu sa svih ulaza osim staging TLS vhosta pre keša i roditeljskog fallback-a. Kontrola mora obuhvatiti i nepostojeće putanje. Potrebna je nezavisna zaštita na staging vhostu pre LSAPI i keša koja može biti aktivirana dok 27512 i dalje važi. Ne oslanjati se na PHP ili samo na Host. Ne menjati roditeljski domen ni DNS.

Ako hosting ne može obezbediti takvo ograničenje bez izmene produkcije, najmanja promena topologije je izdvajanje korena istog staging vhosta iz svih drugih web korena na istom originu. Hostinger je ranije naveo da proizvoljno remapiranje postojećeg poddomena nije podržano. Potrebna je potvrda podrške o mogućem reprovisioningu uz očuvanje imena, DNS-a, SSL-a, zabrane i mogućnosti povratka. I tada proveriti alternativne ulaze i autentifikaciju pre PHP-a i keša. Nije odobreno automatsko brisanje ili ponovno kreiranje sajta.

## Tek nakon potvrde

1. Sa 27512 na mestu uključiti nezavisnu zaštitu. Dokazati da anonimni zahtevi i pogrešna lozinka staju pre PHP-a i keša, a ispravan identitet dolazi do postojeće zabrane. Proveriti alternativne ulaze kroz dokaz provajdera bez produkcijskih zahteva. Ne koristiti podatke administratora za HTTP autentifikaciju.
2. Tek iza te zaštite probati bezazlenu statiku i kontrolisani povratak na 27512. Očuvati postojeću konfiguraciju i plan povratka C3. Nikad ne uklanjati zaštitu radi probe. Ako stanje nije nedvosmisleno, ostati zatvoren.
3. Proveriti vhost PHP ograničenja i odsustvo aktivnih drop-in komponenti, pripremiti zatvoreni povratak konfiguracije i zaseban web bootstrap sa privatnim postavkama iz D. Ne koristiti CLI instalater za web. Odbiti nepodudarne hostove, izvršavanje priloga, registraciju, mail, poslove, izmene datoteka i spoljne isporuke.
4. Zasebno potvrditi stvarni desktop i mobilni tok prijave, pretrage, detalja i odjave. Ponoviti anonimne testove sa hladnim i toplim kešom. Pri neuspehu vratiti zabranu pod nezavisnom zaštitom. Ne davati pristupna uputstva pre stvarnog uspeha.
