# Codex Execution Report

- Task: Zadatak 2.74.3 — Automatski istek oglasa i zaštita profila kandidata
- Task ID: 2.74.3
- Result: PASS
- Recorded at (UTC): 2026-12-27T14:03:49Z
- Source branch: feature/task-2.74.3-job-expiry
- Source HEAD: 0f7137891325bb90f1830ecf6d708c89e45cbc5b
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.74.3](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T140349Z-zadatak-2_74_3.md)

## Lokalni PASS
Polazište feature/task-2.74.2-job-alerts f51c92c33012d20052bac8ab7c7dd9c2ce7ed786. Specifikacija d7c30da3d43a511b955e2ba9f1015af2fcb81c9c. Udaljeni feature/task-2.74.3-job-expiry 0f7137891325bb90f1830ecf6d708c89e45cbc5b potvrđen, stablo čisto.

Reprodukovani su prepisivanje živog zaključavanja posle keširanog promašaja, istek posle obnove roka i blokiranje serije nemogućim datumima. U raspitajse-communications.php uvedeni su jedinstveni INSERT, provera vlasnika iz baze, osvežavanje podataka pre odluke i provera dana pre LIMIT. Testovi u tools/mail obuhvataju alerts.php, expiry.php, expiry-cron.php, expiry.py, test.py i run.sh.

[Komande i tabela po događaju](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/0f7137891325bb90f1830ecf6d708c89e45cbc5b/tools/mail/JOB-EXPIRY.md)

## Validacija
- Dva čista checkouta završnog SHA u Dockeru bez spoljne mreže. Sintetički podaci, stvarni WordPress, WPJB, Superio child, communications, privremena MariaDB i lokalni STARTTLS. PASS git diff --check, PHP lint, bash -n, Python, 2.74.1 SMTP i privatnost logova, 2.74.2 sve četiri učestalosti, konkurencija, ponavljanja i nastavak serije. Account i privatnost 82 PASS.
- Jedan satni događaj nakon više init ciklusa, šest starih callbackova odsutno. Lokalni wp-cron.php obradio samo ciljani istek, naredni termin +3600 s. Simulirani dospeli termin i zastareli rok zaključavanja. Stvarni sat, Europe/Belgrade i privremena zona sa datumom različitim od UTC.
- Istekao jučerašnji oglas. Današnji, sutrašnji, obnovljeni, nevažeći i odsutni rok, nacrt i ranije istekli bez promene. Otisci dva profila kandidata sa starim rokovima, poslodavca i kontrolnih oglasa ostali isti.
- Serija 50/1/0 uz 50 nemogućih datuma. Dva PHP procesa, odbijen drugi vlasnik aktivnog zaključavanja. Obnova između izbora i provere sačuvana. Posle simuliranog isteka stari vlasnik stao, nezavisna provera potvrdila novog vlasnika i potom oslobađanje.
- wp_mail / SMTP pokušaji / prihvaćeno za pripremu, datume, seriju, preklapanje, obnovu, preuzimanje, cron i ponavljanje pojedinačno 0/0/0. Job Alert 1/1/1 samo pravom kandidatu sa jedinim aktivnim pogotkom. Bez starih obaveštenja.

## Ograničenja
Ponovna provera i završni upis nisu atomski. Hosting cron i stvarna isporučivost nisu provereni. Lokalna kopija codex-report.sh prilagođena putanji, numeraciji i radu bez serverskih proba. Bez SSH-a, staginga, deploya, merge-a ili spoljnog slanja. Rollback nije potreban.
Production touched: NO
