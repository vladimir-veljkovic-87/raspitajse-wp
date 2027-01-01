# Codex Execution Report

- Task: Zadatak 2.76.11 — C2 provera posle iskljucenja staging CDN-a
- Task ID: 2.76.11
- Result: PARTIAL
- Recorded at (UTC): 2027-01-01T21:53:30Z
- Source branch: feature/task-2.76.11-private-staging
- Source HEAD: de2a54d89440aacc3617376212f8e6b12cb7c955
- Source working tree clean: YES
- Staging deploy marker: 4340255ac3909ee3f3f83de864244e881c87f09c
- Staging environment: not checked

## Task report

## C2 posle promene rute — PARTIAL

Odobreni termin 01.01.2027. 21:27:55 – 02.01.2027. 01:27:55 Europe/Belgrade. Nastavak posle potvrde vlasnika o intervenciji Hostingera. Prethodni izveštaj ad0e7c1645c797b68e9f7a6b0a3b0446b070b3bd. Bez ponavljanja C1 ili lokalnih C3 proba.

### Potvrđeno i ograničenja

- Prema dostavljenoj potvrdi Hostinger je isključio CDN samo za staging i automatski zamenio stage ALIAS direktnim A i AAAA zapisima. Navodi da ostali zapisi nisu menjani i da prethodne kopije nisu posebno očišćene. Nije vršena samostalna provera produkcije.
- Lokalni resolver za staging vratio 92.113.18.194 i 2a02:4780:3f:1790:0:23d6:88df:2. Uobičajeni HTTPS i direktni IPv4 sa staging SNI i Host potvrdili validan sertifikat i tačno 403 telo 27512 na statičkom CSS-u. Windows nema podrazumevanu IPv6 rutu, lokalni IPv6 pokušaj nije uspeo. Direktna IPv6 provera sa hostinga za isti hostname i statičku putanju prošla je TLS i 403 proveru. To nije nezavisna spoljašnja IPv6 proba.
- Četiri ranije zabeležene staging CDN IPv4 adrese, staging SNI i Host bez preusmerenja. CSS, JS i PNG, ukupno 12/12 tačnih odgovora 403 sa oznakom 27512 uz validan TLS. Nije poslužen sadržaj ni u jednoj probi. Ne dokazuje sve istorijske objekte, privatne medije ili sve regionalne tačke. Ne menjati deny-all na osnovu ovog uzorka.
- Ciljana SSH provera potvrdila fiksni koren, istorijski marker i SHA-256 zabrane 27512. Vidljivi runner i drugi ciljani izvršioci 0. Obe brave preuzete bez čekanja i otpuštene obrnutim redom. Poslednja SSH provera 22:52:42 Europe/Belgrade.
- Po potvrdi podrške serverski page cache je isključen. advanced-cache.php odsutan. object-cache.php je prisutan kao regularan fajl sa LiteSpeed referencama i uključivanjem drugih fajlova. LiteSpeed plugin je prisutan. Ovo nije dokaz aktivne konekcije. Raniji WordPress Overview je prikazao Object Cache ON. Trenutno efektivno stanje i mogućnost regeneracije nisu potvrđeni.

### STOP pre intervencije

Plan fd671e8b3a39d72f9da09c8dcce8a86f1e2e6c96 zabranjuje akciju sa nepoznatim opsegom, pokretanjem prethodnog PHP-a ili menjanjem 27512. Nema potvrde da per-installation deaktivacija Memcached-a ispunjava te uslove i ne čisti deljeni cache. Tražiti potvrdu za ovu instalaciju i način sprečavanja regeneracije pre prvog PHP-a. Za prethodnu CDN putanju tražiti potvrdu da ni preko stare adrese nije dostupna keširana kopija, odnosno ciljanu invalidaciju samo bivšeg staging vhosta. Bez globalnog flush-a, novih DNS promena ili otvaranja. Podrška nije kontaktirana u ime vlasnika.

C3 lokalni dokaz ostaje na de2a54d89440aacc3617376212f8e6b12cb7c955. Nije potvrđen izvršni rollback na hostingu. Nema kreiranja baze, prenosa, PHP bootstrapa, oglasa, otvaranja ni funkcionalnih testova nove instalacije. Nema promene aplikacije, originalnih podataka ili backupa. Nije bilo potrebe za rollbackom. Cron nije vraćen. Production touched: NO
