# Codex Execution Report

- Task: Zadatak 2.75.1 — Rezervna kopija i probni oporavak sajta u izolovanom okruženju
- Task ID: 2.75.1
- Result: PASS
- Recorded at (UTC): 2026-12-27T17:44:46Z
- Source branch: feature/task-2.75.1-backup-restore
- Source HEAD: 56b082e7b5a905f52c59e481d006f8682d669fa3
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.75.1](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T174446Z-zadatak-2_75_1.md)

## Lokalni PASS
Specifikacija ed051f33a0973f7e350821b3e7dd4d237ddcc267. Polazište feature/task-2.74.6-scheduler-health b4f608ec03111ea879f04b8dd5c41df111623040. Potvrđen udaljeni feature/task-2.75.1-backup-restore 56b082e7b5a905f52c59e481d006f8682d669fa3 i čisto stablo.

[Vodič i granice probe](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/56b082e7b5a905f52c59e481d006f8682d669fa3/tools/restore/README.md). Pokretanje iz čistog korena preko `pwsh -NoProfile -File tools/restore/run.ps1`. Dodati samo README.md, run.ps1, start.sh, config.py, guard.php, seed.php, copy.py, verify.php i http-check.py u tools/restore.

## Izvršenje
Dva uzastopna Docker kontejnera bez mreže, odvojeni sveži checkouti, MariaDB, skladišta i lokalno generisani ključevi. Izvorni CLI završio je pre izvoza. Izvorna šema, broj redova, otisci logičkog sadržaja i datoteka isti pre i posle snimanja. Izvor uklonjen pre pokretanja cilja. Prenosni volumen na cilju samo za čitanje. SHA-256 manifesta prenet odvojeno. Nema ponovnog kreiranja poslovnih zapisa na cilju.

| Provera | Izmereno |
|---|---|
| Snimanje sa pripremom / samo faza kopije | 18,92 s / 2,316 s |
| Oporavak sa pripremom i HTTP / faza provere i uvoza | 16,49 s / 2,181 s |
| SQL / slika / sintetički dokument / manifest | 137762 / 3032 / 64 / 5767 bajtova |
| Pre pokretanja aplikacije | 50 tabela, 547 redova, nula razlika u šemi, sadržaju i otiscima |
| Negativni testovi | 11 odbijanja pre uvoza |
| HTTP prijave / slika | 3 / 1 |
| CV vlasnik oglasa i kandidat | 2 odgovora 200, identični bajtovi |
| Gost i drugi poslodavac / direktni pristup | 2 × 403 / 8 × 404 |
| Pokušaji wp_mail i nadziranih pozadinskih poslova tokom probe | 0 / 0 na obe instance |

Odbijeni izvor kao cilj, nepoznati cilj, zauzeto skladište i baza, oštećeni SQL, izostavljen dokument, pogrešan manifest, izlazak iz direktorijuma, apsolutna putanja, simbolička i čvrsta veza. Provereni vlasništvo i veze prijave, oglasa i privatnog priloga, slika, WooCommerce pending porudžbina u posts režimu, stavka i prava ručno dodeljenog WPJB paketa, Job Alert, tri termina i simulirana ranija potvrda podsetnika. Bez plaćanja i pokretanja dospelih događaja. Prenosni volumen uklonjen.

Tokom razvoja su izdvojene generisane pomoćne datoteke iz javne kopije i učitana postojeća politika vlasništva na obe instance nakon početnog odbijanja ovlašćenog pristupa. Završne regresije iz čistog SHA prolaze. PASS PHP i Bash lint, Python izvršenje, git diff --check, tools/account/run.sh 82 PASS i tools/mail/run.sh 2.74.1–2.74.6 sa lokalnim STARTTLS.

## Granice
Pre nastavka usluga uskladiti akcije nastale posle snimka sa spoljnim evidencijama porudžbina, naplata i slanja. Nepoznate ishode ne ponavljati automatski. Hosting, spoljno čuvanje kopija, upravljanje ključevima i produkcijski RPO/RTO ostaju neprovereni. Lokalna kopija codex-report.sh prilagođena putanji i numeraciji bez serverskih proba. Bez stvarnih podataka, SSH-a, staginga, spoljnih servisa za probu, merge-a i deploya.
Production touched: NO
