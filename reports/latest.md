# Codex Execution Report

- Task: Zadatak 2.75.2 — Oporavak WooCommerce porudžbina u HPOS režimu i priprema za staging
- Task ID: 2.75.2
- Result: PASS
- Recorded at (UTC): 2026-12-27T20:09:35Z
- Source branch: feature/task-2.75.2-hpos-restore
- Source HEAD: 4340255ac3909ee3f3f83de864244e881c87f09c
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.75.2](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T200935Z-zadatak-2_75_2.md)

## Lokalni PASS
Specifikacija e0c8daf698633a00d53c15a0adfca6ef75747032. Polazište feature/task-2.75.1-backup-restore 56b082e7b5a905f52c59e481d006f8682d669fa3. Potvrđen udaljeni feature/task-2.75.2-hpos-restore 4340255ac3909ee3f3f83de864244e881c87f09c i čisto stablo.

[Vodič i tabela spremnosti za staging](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/4340255ac3909ee3f3f83de864244e881c87f09c/tools/restore/README.md). Iz čistog korena pokrenuti `pwsh -NoProfile -File tools/restore/run.ps1`. U tools/restore dodati install.php i orders.php, izmenjeni README.md, config.py, copy.py, guard.php, run.ps1, seed.php, start.sh i verify.php.

## Završni SHA
Četiri sveža checkouta u Dockeru bez mreže. Za svaki režim zasebne MariaDB instance, ugašen izvor pre cilja i prenos samo za čitanje. Upoređene šema, redovi svih tabela i SHA-256 datoteka pre WordPressa. Bez popravke, ponovnog kreiranja zapisa ili sinhronizacije na cilju.

| Provera | HPOS | posts |
|---|---|---|
| WooCommerce 9.5.4 API i aktivno skladište na obe strane | OrdersTableDataStore | WC_Order_Data_Store_CPT |
| Tabele / redovi | 50 / 588 | 50 / 624 |
| Pune porudžbine u posts | 0 | 2 |
| Snimanje / oporavak sa proverama (s) | 16,93 / 24,42 | 17,63 / 15,95 |
| SQL bajtova | 141677 | 142307 |
| Osnovni negativni testovi | 11/11 | 11/11 |
| Prijave / slika / ovlašćeni CV | 3 / 1 / 2 | 3 / 1 / 2 |
| Odbijanja 403 / 404 | 2 / 8 | 2 / 8 |
| Pokušaji wp_mail / nadziranih plaćanja / pozadinskih poslova | 0 / 0 / 0 | 0 / 0 / 0 |

DataSynchronizer je na praznom HPOS izvoru pripremio šemu. Potvrđeni redovi u četiri HPOS tabele i samo dva placeholder zapisa u posts. Isključene obe vrste sinhronizacije. Pogrešan režim odbijen kroz proveru API i skladišta. Dve namenski izmenjene kopije sa ispravnim novim kontrolnim sumama i obnovljenim logičkim otiscima odbijene zbog nedostajuće adresne tabele i izgubljene veze stavke. Prenosni volumeni uklonjeni.

Provereni različiti vlasnici, statusi pending i on-hold, stavke, iznosi, valute, adresna polja i dodatni podaci. Prava odsutna pre ručnog dodeljivanja WPJB paketa, nakon oporavka prisutna samo kod vlasnika prve porudžbine. Bez stvarne naplate i bez testa automatske dodele posle kupovine. U razvoju je zaštita zaustavila pokušaj wp_mail. Pri pripremi sintetičkog izvora zato su isključena transakciona obaveštenja, a zaštita ostaje aktivna.

PASS git diff --check, PHP i Bash lint, izvršenje Python i PowerShell alata, tools/account/run.sh 82 PASS i tools/mail/run.sh 2.74.1–2.74.6 sa lokalnim STARTTLS.

## Spremnost
Lokalni PASS ne odobrava deploy. Prema origin/staging f6093c11 razlika obuhvata 353 datoteke. R3 je istorijski dokaz. Aktuelni marker i režim, spoljni okidači, bezbednosna izolacija, sveža kopija, povratak koda i podataka i relevantni otvoreni uslovi 2.71 traže posebnu proveru. Lokalna kopija codex-report.sh prilagođena putanji i numeraciji bez serverskih proba. Bez SSH-a, staginga, stvarnih podataka, core/vendor izmena, merge-a i deploya.
Production touched: NO
