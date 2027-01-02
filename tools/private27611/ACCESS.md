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

## Dopuna 02.01.2027. — aktivna privatna faza E

Ova odluka zamenjuje prethodni uslov nezavisne vhost kontrole za ovaj staging. Vlasnik je prihvatio ograničenje ugnježdenog direktorijuma i odobrio zaštitu na nivou direktorijuma i aplikacije. Produkcija i roditeljski ulazi se ne ispituju. Ne postoji tvrdnja da su sve putanje na drugim vhostovima pod kontrolom staginga.

Jednokratni postupak je završen. Ne ponavljati Open-Private.ps1 na aktivnom sajtu. private-access.conf.in ostaje samo laboratorijski primer. Aktivna pravila generišu private_gate.py i open_private.py. Prvo je proveren pristup sintetičkoj datoteci i zatim minimalnom PHP izvršiocu. Uspela je kombinacija AuthUserFile van web prostora u zasebnom direktorijumu dostupnom serveru i slučajne lozinke visoke entropije. Stari privatni direktorijumi nisu dobili šira prava. Verifikator za Basic mora biti čitljiv web serveru. Nije pogodan za kratke ili ponovo korišćene lozinke.

- access-session.sh proverava zatvoreni manifest, vreme, procese i obe brave. open-private.cjs koristi provereni SSH kanal bez tajni u argumentima i čeka stvarne Chrome provere. web-config.inc je šablon konfiguracije, bez privatnih vrednosti. Vezan je za otiske aktivnih pravila, privatne konfiguracije, stranica i zaštitnog MU plugina. Aktivne su zabrane isporuka kroz WP, cron-a, neodobrenih putanja i keširanja. Nema tvrdnje o nezavisnom mrežnom firewall-u.
- Otvaranje koristi renameat2 EXCHANGE po datoteci. Prvo konfiguracija pod zabranom, potom pravila. Greška radnika, istek nadzora ili negativna potvrda preglednika vraćaju prvo zabranu pa zatvorenu konfiguraciju. Prekid celog hosta ili prinudni prestanak nadzornika zahteva proveru sačuvanog stanja. Nadzor se završava nakon uspeha. Nije stalni servis.
- Za naknadni povratak uz odobrenje prvo preuzeti iste brave i pronaći jedini aktivni runtime/access-* direktorijum sa enabled i record. Proveriti originalne i aktivne identitete u record. Kod svake nejasnoće zaustaviti se. Podudaranje omogućava obrnutu atomsku zamenu .htaccess sa rules, proveru 27512 nakon osvežavanja LiteSpeed-a i zamenu wp-config.php sa config. Proveriti 403 i zatvoreni manifest pre C3 povratka. Nikad ne uklanjati aktivnu datoteku pre zamene. Ne pokretati stari C3 restore preko privatne konfiguracije.
- Posle odjave iz WP zatvoriti sve privatne prozore pregledača radi uklanjanja HTTP Basic sesije. Testirani opseg je pregled, pretraga, detalj, login, dashboard i logout. Dodatne administratorske operacije i direktne putanje su namerno ograničene.
