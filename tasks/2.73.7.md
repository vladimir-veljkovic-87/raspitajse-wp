# Zadatak 2.73.7 — Skraćivanje čekanja na rezultate mobilne pretrage

Status READY • Lokalna implementacija i browser testovi

Počni od 5f2981755a1ad3c5d95706bdc4163673b77d8d9d na feature/task-2.73.6-mobile-performance. Kreiraj feature/task-2.73.7-filter-performance ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju i postojeći rad. Pročitaj tools/mobile/PERFORMANCE.md, profile.cjs u istom direktorijumu i reports/20261215T085541Z-zadatak-2_73_6.md na codex-reports.

## Cilj

Smanji vreme od slanja filtera do vidljivih tačnih rezultata. U 2.73.6 medijane su 4166 i 4158 ms. Lista je stabilnija, dok je LCP liste porastao 80–116 ms. Sačuvaj stabilnost i proveri da li isti uzrok utiče na oba vremena.

1. Ponovi početna merenja u izolovanom lokalnom WordPressu, sa privremenom MariaDB i istim sintetičkim podacima. Proveri da li test meri trenutak kada korisnik vidi tačan rezultat. Razdvoji vreme pre zahteva, TTFB, prenos i prikaz, uključujući eventualni prekrivač, inicijalizaciju skripti i čekanja u testu. Proveri ponašanje keša pri drugoj navigaciji. Ako koriguješ metod, ponovi početno i završno merenje istim postupkom i objasni razliku.
2. Otkloni najveći potvrđeni uzrok u projektnom kodu. Prednost ima najmanja izmena koja donosi ponovljivu korist. Ne uvodi novu infrastrukturu bez merene potrebe. Ne računaj indikator učitavanja, stare rezultate ili skriven HTML kao uspeh. Zadrži obične linkove, deljiv URL, povratak kroz istoriju, paginaciju, sortiranje, reset, prazne rezultate i postojeća pravila vidljivosti oglasa.
3. U dve nezavisne serije po pet uzoraka po verziji koristi profil 2.73.6 na 390 × 844, CPU 4×, latencija 150 ms, 1,6 Mbps preuzimanje i 750 kbps slanje. Uporedi medijane i pojedinačne uzorke za filter, LCP, CLS, TTFB, broj zahteva i prenete bajtove. Zadrži optimizaciju samo ako je korist ponovljiva bez značajne regresije. Ako nema bezbednog poboljšanja, sačuvaj dijagnostiku i testove i navedi konkretan preostali uzrok.
4. Proveri uzastopne promene filtera, lokaciju, povratak i reset na 390 px dodirom i 1440 px tastaturom. Potvrdi tačne oglase i broj rezultata. Ponovi relevantne regresije tools/mobile uključujući 360 i 768 px, SEO, prijavu, CV i komunikaciju. Bez menjanja poslovnih prava, core ili vendor koda.

## Objava

Iz čistog checkouta ponovi testove, relevantni lint i git diff --check. Dodaj uputstvo, tabelu pre i posle i sanitizovane dokaze. Lokalni PASS zahteva ponovljivo skraćenje čekanja u obe serije i prolaz regresija. U suprotnom prijavi PARTIAL i razdvoji nalaze od pretpostavki. Ne pripisuj laboratorijska vremena produkciji.

Pushuj feature granu, potvrdi udaljeni SHA i objavi novi izveštaj 2.73.7 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA i linkove do dokaza. Samo lokalni servisi, presretnuta pošta i blokiran spoljni saobraćaj tokom testova. Bez ponavljanja inventara, SSH-a, staginga, produkcije, merge-a ili deploya.
