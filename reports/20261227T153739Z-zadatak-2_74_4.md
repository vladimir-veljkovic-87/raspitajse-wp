# Codex Execution Report

- Task: Zadatak 2.74.4 — Zaštita obnovljenog oglasa pri istovremenom isteku
- Task ID: 2.74.4
- Result: PASS
- Recorded at (UTC): 2026-12-27T15:37:39Z
- Source branch: feature/task-2.74.4-expiry-race
- Source HEAD: 7e08247f4730c3ca8c693d68501fb9610decd70e
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.74.4](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T153739Z-zadatak-2_74_4.md)

## Lokalni PASS
Specifikacija d2786c21f7e465412298153ce934b1e4dc5efa16. Potvrđeno polazište feature/task-2.74.3-job-expiry 0f7137891325bb90f1830ecf6d708c89e45cbc5b. Čisto stablo i udaljeni feature/task-2.74.4-expiry-race 7e08247f4730c3ca8c693d68501fb9610decd70e.

[Komande i matrica rezultata](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/7e08247f4730c3ca8c693d68501fb9610decd70e/tools/mail/EXPIRY-RACE.md)

## Dokaz pre i posle
Na početnom SHA proces A pročitao dospeli rok i zaustavljen je na query filteru neposredno pre UPDATE. Proces B sa drugim ID konekcije pozvao je stvarni WPJB save_expiry_date preko simuliranog CMB2 polja. Potvrdio je budući rok direktnim čitanjem iz MariaDB. Tek tada je A nastavio i pogrešno upisao expired. Treći PHP proces potvrdio je konflikt. Sinhronizacija preko barijera sa ograničenjem vremena.

U raspitajse-communications.php jedan uslovni UPDATE proverava tačan prethodno validiran dospeli datum, publish i isti aktivni zakup. Menja status i vremena izmene. Keš se osvežava, a prelaz i WordPress hookovi za izmenu i čuvanje slede samo posle stvarne promene. Bez izmene šeme, core ili WPJB. Testovi u tools/mail/expiry-race.php, expiry.php, expiry.py i test.py.

- Obnova ostaje objavljena. Povlačenje ostaje nacrt sa izmenjenim naslovom. Simulirana zamena vlasnika čuva tuđi zakup. Svaki slučaj ima jedan preskok i nula uspešnih isteka.
- Simulirana greška wpdb daje jedan neuspeh i oslobađanje svog zakupa. U sva četiri slučaja nema prelaza publish u expired ni odgovarajućeg post_updated.
- Konkurent odbijen. Običan istek ima tačno jedan prelaz i jedan odgovarajući post_updated. Naknadna promena datuma sama ne objavljuje ponovo oglas. Ponavljanje bez promena.
- Svih pet slučajeva pojedinačno 0/0/0 za wp_mail, SMTP pokušaje i prihvaćene poruke.

## Regresije
Dva čista checkouta završnog SHA u Dockeru bez spoljne mreže. PASS git diff --check, PHP i Bash lint, Python, 2.74.1 lokalni STARTTLS i privatnost logova, 2.74.2 Job Alerts, 2.74.3 lokalni cron, 50/1/0, kandidati, preuzimanje zaključavanja i aktivni oglas u obaveštenju. Account paket 82 PASS.

## Granice
Sintetički podaci. Testiran je WPJB upis roka, bez forme i plaćanja. Dupli rokovi se preskaču. Kasnije nezavisne izmene i izvršenje hookova nisu deo SQL transakcije. Bez SSH-a, staginga, spoljnog slanja, merge-a i deploya. Rollback nije potreban. Lokalna kopija codex-report.sh prilagođena putanji i numeraciji bez serverskih proba.
Production touched: NO
