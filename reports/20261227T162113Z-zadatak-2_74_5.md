# Codex Execution Report

- Task: Zadatak 2.74.5 — Podsetnik poslodavcu dan pre isteka oglasa
- Task ID: 2.74.5
- Result: PASS
- Recorded at (UTC): 2026-12-27T16:21:13Z
- Source branch: feature/task-2.74.5-expiry-notices
- Source HEAD: 3199a490af5075866e1c3815d9e61e18573ef843
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.74.5](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T162113Z-zadatak-2_74_5.md)

## Lokalni PASS
Specifikacija d5237f400bb91515746548cd452bb1fe01de2ca5. Potvrđeno polazište feature/task-2.74.4-expiry-race 7e08247f4730c3ca8c693d68501fb9610decd70e. Čisto stablo, potvrđen udaljeni feature/task-2.74.5-expiry-notices 3199a490af5075866e1c3815d9e61e18573ef843.

[Komande, simulacije i očekivani i izmereni brojevi po scenariju](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/3199a490af5075866e1c3815d9e61e18573ef843/tools/mail/EXPIRY-NOTICES.md)

## Implementacija
Na početnom kodu prvih 50 isporučenih blokiralo je 51. oglas. U zasebnom testu dva radnika sa istim oglasom i rokom proizvela su dve prihvaćene poruke. U raspitajse-communications.php selektor izuzima isporučenu reviziju pre LIMIT. Preuzimanje koristi jedinstven unos bez prepisivanja, a radnik pod zaključavanjem osvežava podatke. Pravila ponavljanja ostaju ista. U tools/mail prošireni alerts.php i test.py, dodati notices.php, notice-workers.php i EXPIRY-NOTICES.md.

## Validacija završnog SHA
Dva čista checkouta u izolovanom Dockeru bez spoljne mreže. Sintetički podaci, stvarni WordPress, WPJB, Superio child, communications, MariaDB i lokalni STARTTLS. PASS git diff --check, Bash i PHP lint, Python, 2.74.1–2.74.4 uključujući privatnost logova, Job Alerts, 50/1/0, kandidate i konkurentni upis. Account 82 PASS.

Brojevi redom označavaju pozive wp_mail, SMTP pokušaje i lokalna prihvatanja. Svi odgovaraju očekivanju.
- Jedan satni raspored posle ponovljenih init ciklusa, samo ciljani wp-cron.php događaj, sledeći termin +3600 s, stari callbackovi odsutni. Dva poslodavca 2/2/2, ponavljanje 0/0/0. Provereni nalog i profil, pošiljalac, naslov, datum, sadržaj i jedini link. Bez kandidata ili tuđih podataka.
- UTC−12 i UTC+12 simuliraju uzastopne lokalne datume. Danas, juče, prekosutra, nedostajući i nevažeći rok, nacrt i istekli bez slanja. Obnova pre obrade i novi rok posle uspeha zajedno 2/2/2 kada dospeju.
- Serija 50/50/50 pa 1/1/1. Nezavisne konekcije i barijere pre INSERT i tokom SMTP, potvrđeno zaključavanje, oslobađanje i samo 1/1/1.
- Eksplicitno odbijanje 1/1/0, prerano 0/0/0, oporavak 1/1/1. Tri odbijanja 3/3/0 bez četvrtog. Proverena odlaganja 900 i 3600 s, simulirano dospeće. Odbijanje 1/1/0 pa izvan perioda 0/0/0.
- Simuliran gubitak rezultata posle prihvatanja 1/1/1. Stanje in_flight 600 s, bez trenutnog ponavljanja. Kod nepoznatog ishoda kasniji duplikat ostaje moguć. SQL optimizacija zavisi od redosleda polja serijalizovanog stanja.

## Granice
Lokalna kopija codex-report.sh prilagođena putanji i numeraciji bez serverskih proba. Bez SSH-a, staginga, spoljnog slanja, merge-a i deploya. Hosting i stvarna isporučivost nisu provereni. Rollback nije potreban.
Production touched: NO
