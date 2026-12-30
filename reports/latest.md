# Codex Execution Report

- Task: Zadatak 2.76.3 — Trajno lokalno WordPress okruženje za Windows
- Task ID: 2.76.3
- Result: PASS
- Recorded at (UTC): 2026-12-30T07:19:54Z
- Source branch: feature/task-2.76.3-local-dev
- Source HEAD: fde367c247a7311a9741e0c5bebd1e64f839e0f8
- Source working tree clean: YES
- Staging deploy marker: not checked (local only)
- Staging environment: unavailable

[Izveštaj 2.76.3](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261230T071954Z-zadatak-2_76_3.md)

## Rezultat
PASS za lokalno korišćenje i vraćanje u izdvojene volumene. Projekat ostavljen pokrenut za vlasnika. Specifikacija 663dc4f9d88aa75c1b18111febd94dcb88f48f84. Zasebno radno stablo iz c9669675c3e0111d2b6425ea10f2ff5f60f3b5ac. Potvrđen remote feature/task-2.76.3-local-dev fde367c247a7311a9741e0c5bebd1e64f839e0f8. [Kod i uputstvo](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/fde367c247a7311a9741e0c5bebd1e64f839e0f8/tools/local2763). Samo tools/local2763, 26 fajlova. Bez promena poslovnog koda. Aplikacija iz 4340255ac3909ee3f3f83de864244e881c87f09c, provera 22/22 pre i posle i na obnovi. Superio sa child temom i izbor dodataka prema smoke276, bez njegovog rutera i pomoćnih sesija.

## Lokalna bezbednost
Docker Desktop Linux 29.9.3, Compose 5.7.0, lokalni named pipe, zaseban projekat i interna mreža sa jednim gateway servisom bez podrazumevane rute. WordPress i MariaDB imaju samo loopback. Unix soketi, DB skip_networking uključen i event scheduler OFF. Nema Docker socket mounta, Docker objavljenih portova, javnog SMTP-a ili DB-a. Zbog ograničenja interne mreže upotrebljen Windows Node posrednik do kontejnera preko docker exec. Proverena samo dva IPv4 loopback listenera. CSP istog porekla za resurse i forme. Nema autostarta, promene firewall-a niti drugih projekata.

Novi ključevi i sintetički nalozi, lokalno sanduče hvata wp_mail bez slanja. Spoljni HTTP blokiran, nema spoljnih mreža u PHP servisu, onemogućeni gateway-i plaćanja, WC isporuke, automatski poslovi i ažuriranja. Cron putanja 403, AS bez aktivnih ili završenih akcija u uzorku. CLI validacija WP okruženja i blokade HTTP-a prošla. Proces web korisnika nema pristup datoteci početnih lozinki. Prečice Start, Stop, Backup i lokalno preuzimanje pristupa napravljene bez prepisivanja. Privatne putanje i pristup nisu deo javnog izveštaja.

## Provere
- PHP 8.3.37 sa GD, WordPress 7.1.5, MariaDB 10.11.19, Chrome 159.0.8154.58, Node 24.22.3, Playwright 1.55.0. Inicijalizacija ograničena na prazno stanje. Prva priprema oglasa odbijena zbog vlasništva, zatim objavljena pod odgovarajućim sintetičkim vlasnikom u inicijalizaciji. Nema promene poslovnog pravila. Prvobitni HTML upload selektor bio je skriven. Administratorski wp.apiFetch je korišćen iz prijavljenog browsera za kreiranje i izmenu nacrta i unos medija. Nedostatak GD je otklonjen dodatnim lokalnim slojem. Potvrđeno prihvatanje PDF i PNG i dostupnost medija.
- PASS login lozinkom sva tri naloga, administratorska tabla, naslov oglasa, izmenjeni nacrt, medij u biblioteci i prijem WordPress poruke u web sandučetu. Stop i Start izvršeni tokom konzistentnog backupa. Ponovljen pregled u čistim browser kontekstima nakon restarta, izlaz 0. Start proveren i kroz Windows PowerShell bez automatskog otvaranja prozora. Završna provera sajt 200, admin bez prijave 302, pošta 200.
- PASS backup posle urednog gašenja baze, AES-256-GCM, DPAPI CurrentUser i privatni ACL, SHA-256 i manifest. Obuhvata bazu, sajt, medije, privatne dokumente, ključeve, poštu i alat. Nova tri probna volumena, provera autentikacije arhive pre ekstrakcije, zasebno pokrenuta obnovljena baza i WordPress CLI bez mreže. Potvrđena sva tri početna pristupa, oglas, izmenjen nacrt, PDF, postojanje pošte i manifest. Proba ne prepisuje radne podatke. Privremeni volumeni i pomoćni kontejneri uklonjeni. Oporavak zahteva sačuvan Windows profil i lokalne slike. Ovo nije nezavisna rezervna kopija za slučaj gubitka laptopa.
- PASS nezavisni HTTP i browser testovi 2.76 i 2.76.1 iz čistog 3cd2b10ad156fb45610663104e04c9fa347a7235, nula JS izuzetaka. MariaDB upozorenje o MAC adresi u izolovanom testu bez uticaja na rezultat. Privremeno regresiono stablo i QA zavisnosti uklonjeni. git diff --check prošao.

## Resursi
Docker stats, pojedinačni uzorci, nisu maksimumi. Memorija u MiB i CPU u procentima jednog logičkog CPU.

| Servis | Limit MiB / CPU | Mirovanje | Browser provera |
|---|---|---|---|
| Web | 1800 / 1.10 | 80.53 / 0.01% | 76.78 / 10.05% |
| DB | 1200 / 0.65 | 85.70 / 0.03% | 85.43 / 0.07% |
| Gateway i pošta | 256 / 0.25 | 20.59 / 0.03% | 21.75 / 18.82% |

Ukupno 3256 MiB i 2 CPU kvote. Windows posrednik zasebno 74162176 bajtova radne memorije u uzorku. Docker Desktop, WSL i browser nisu uključeni i njihov dodatni trošak nije meren. Prostor pre rada oko 238 GB slobodno. Volumeni du u KiB sajt 358220, baza 199384, sanduče 12, IPC 4 i 8. Šifrovana kopija 158189283 bajta uz manifest 800 bajtova.

Postojeća slika iz tools/data-readiness/Dockerfile, php:8.3-cli-bookworm i Debian paketi, ID c07fba030730d8cd085683d74a2b69afe551bb12ad8b652a5b7ab40a90b1d532. Nova slika iz lokalne osnove i zvaničnih Debian razvojnih paketa i PHP GD, bez slanja radnog stabla u build, ID e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851. Docker system df prijavio 1.22 i 1.23 GB, deljeno 1.217 GB, jedinstveno 14.41 kB i 13.37 MB. Nisu sabirane deljene veličine. Rast WSL diska i build cache nisu procenjivani.

Hostinger 2.76.2 ostaje PARTIAL. Bez SSH-a, kontakta sa hostingom, deploya, merge-a i promene staginga. Production touched: NO
