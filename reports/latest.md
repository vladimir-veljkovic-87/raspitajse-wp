# Codex Execution Report

- Task: Zadatak 2.76.11 — E privatna autentifikacija i granice zaštite
- Task ID: 2.76.11
- Result: PARTIAL
- Recorded at (UTC): 2027-01-02T09:26:23Z
- Source branch: feature/task-2.76.11-private-staging
- Source HEAD: 504997befe099b08118abd512d8bebc76b1956aa
- Source working tree clean: YES
- Staging deploy marker: fc1edfb54c24fb7240ef904d1fb888a2e8744614 (closed manifest)
- Staging environment: not checked in E

## Task report

## PARTIAL — faza E, privatni web pristup ostaje zatvoren

Termin 02.01.2027. 10:22:18–18:22:18 Europe/Belgrade. Prihvaćen prethodni dokaz D 2f4a5f2ef07547d17a36186b63cb8d0427c46345. Nema ponavljanja prenosa, inicijalizacije ili backupa. Prethodno zatvoreni izvor fc1edfb54c24fb7240ef904d1fb888a2e8744614. Bez novog deploya ili promena na serveru. Stanje 27512 i zatvorene konfiguracije prema poslednjem dokazu, bez nove udaljene provere.

Feature grana feature/task-2.76.11-private-staging potvrđena na 504997befe099b08118abd512d8bebc76b1956aa. Dodati tools/private27611/ACCESS.md, access_lab.py, access_lab.sh, private-access.conf.in i test-access.ps1. Predložak nije aktivan.

### Rezultati

- PASS git diff --check i konačna izolovana lokalna proba Apache 2.4.72. Docker bez izlazne mreže, loopback TLS, sintetički podaci i privremeni volumen uklonjen. Anonimni pristup i pogrešna lozinka odbijeni pre CGI za pet putanja, ispravna lozinka dozvoljena na tačnom TLS hostu, HTTP i drugi host odbijeni, no-store potvrđen, osetljive putanje blokirane i vraćena lokalna zabrana. Prva proba ispravila je pogrešnu pretpostavku o redosledu .htaccess, naredna prepoznala nedostajući CGI modul. Završna proba zahteva stvarno izvršavanje sintetičkog handlera pri dozvoljenom pristupu.
- Roditeljski .htaccess u lokalnom modelu dao je 403. Zaseban model ranijeg vhost prepisivanja dao je 200 za sintetički roditeljski odgovor, bez izlaganja staging sadržaja. Rano odbijanje ugnježdenog prefiksa u četvrtom modelu blokiralo je sve testirane putanje uz očuvanu drugu kontrolnu putanju. Ovo nije dokaz Hostinger redosleda, curenja podataka, LSAPI ili keša.
- BLOCKED za uklanjanje 27512. Podrška nije potvrdila sve alternativne ulaze. Zabrana u poddirektorijumu ne može obuhvatiti raniju obradu u roditeljskom vhostu ili kešu. Izuzetak C3 ne važi. Udaljeni desktop i mobilni testovi i pristupni podaci SKIPPED. Nema potrebe za serverskim rollbackom.

### Najmanja potrebna promena

Tražiti dokaz ili staging ograničenje na nivou provajdera koje pre keša i roditeljskog prepisivanja isključuje ceo staging prefiks preko drugih ulaza, uključujući nepostojeće putanje. Na staging vhostu nezavisna autentifikacija pre PHP-a i keša mora se moći dokazati dok 27512 ostaje aktivna. Ako zahteva izmenu produkcije, ne primenjivati. Alternativa je izdvojen dokument koren istog staging hosta na istom originu uz očuvan DNS i SSL, samo ako Hostinger podrži takav zahvat i privatnu zaštitu. Prethodno je isključio proizvoljno remapiranje postojećeg poddomena. Nema zahteva podršci u ime vlasnika.

Bez DNS promena ili javnog otvaranja. Production touched: NO.
