# Codex Execution Report

- Task: Zadatak 2.72.6 — Uklanjanje zaposlenog iz firme uz očuvanje naloga
- Task ID: 2.72.6
- Result: PASS
- Recorded at (UTC): 2026-12-14T08:26:08Z
- Source branch: feature/task-2.72.6-employee-access
- Source HEAD: 258b05a8755c57c54b22f72f5ed5b996f580455d
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.72.6](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261214T082609Z-zadatak-2_72_6.md)

## Rezultat
Lokalni PASS prema codex-tasks a9c5dbe755da4f2225adb078f9982f7d5b15ee6e.
Grana feature/task-2.72.6-employee-access od ec053349f2a505b6482005bb6322333e46183bd8. [Potvrđen udaljeni commit 258b05a8755c57c54b22f72f5ed5b996f580455d](https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/258b05a8755c57c54b22f72f5ed5b996f580455d).
[Prethodni izveštaj](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/5122dde0173010251b4ddcd200e7161078ac47ff/reports/20261214T081215Z-zadatak-2_72_5.md) ostaje sačuvan.

## Politika i model
WPJB class-shortcodes.php registruje wp_job_board_pro_employer_employees za poslodavce. Superio prikazuje misc/employer-employees i employees-styles/inner-list-team. Pojedinačna prava zavise od Employee Settings u admin/class-settings.php i provera raspitajse-account-access.php. Nije pronađena izričita zabrana timova. Nije dodata nova stranica niti promenjena opcija sajta.
WPJB class-employer.php dodaje novog korisnika i vezu u _employer_employees i employee_employer_id. class-query.php i class-user.php koriste vezu prema firmi za izvođenje identiteta i prava. U pregledanom toku nema pozivnice sa tokenom za ponovno učlanjenje. Registraciona poruka ne obnavlja članstvo. Administrativno uređivanje članova ostaje zasebno. Stari wjbp_ajax_wp_job_board_pro_ajax_employer_remove_employee koji poziva wp_delete_user ostaje blokiran u raspitajse-account-privacy.php.

## Izmene
- wp-content/mu-plugins/raspitajse-team.php proverava aktivnu sesiju, vlasnika, status i autora firme, uloge, prava i obe veze. Nonce je vezan za identifikatore konkretnih redova. InnoDB transakcija ponavlja proveru pod zaključavanjem i uklanja samo dva reda članstva. Posle uspeha se osvežavaju WordPress keševi.
- wp-content/themes/superio-child/template-jobs/employees-styles/inner-list-team.php prikazuje obrazac sa obaveznom potvrdom očuvanja naloga.
- tools/account/http-test.py, http.php, http.sh i team-http.php proveravaju prikaz, HTTP obradu i stanje. Bez izmena core i vendor koda.

## Dokazi iz čistog klona
| Uloga ili slučaj | Rezultat |
|---|---|
| Vlasnik firme | PASS, dve prikazane kontrole, HTTP 200 posle potvrde, uklonjen samo izabrani par veza |
| Izabrani zaposleni | PASS, ista sesija na sledećem zahtevu gubi pristup prijavama i izmeni oglasa. Ostaju čitanje, uloga i nezavisno učešće u razgovoru. Ponovna prijava preko wp_signon uspešna bez povratka pristupa. |
| Drugi zaposleni | PASS, članstvo i izvedena prava ostaju |
| Gost, druga firma, kandidat i članovi | PASS, HTTP 403 |
| Vlasnik kao cilj, administrator, naknadno privilegovan zaposleni, pogrešna potvrda ili nonce | PASS, odbijeno bez promene |
| Dve firme za istog zaposlenog ili dva vlasnika firme | PASS, odbijeno |
| Direktni stari ulaz sa važećim vendor nonce | PASS, HTTP 403 |
| Simulirani prekid drugog upisa | PASS, HTTP 409 i vraćena oba reda, uspešno ponavljanje |
| Ponovljeni zahtev i stari obrazac nakon obnove članstva | PASS, HTTP 403 i obnovljena veza sačuvana |
| Privatni dokument prijave | PASS, zaposleni dobija 403 i pre i posle. Pravila 2.72.4 već zahtevaju neposredni profil poslodavca. Vlasnik i dalje dobija 200. Nije uvedeno novo pravo. |

Otisak korisnika, postova i metapodataka van veza i sesijskih tokena ostao je isti pri uklanjanju. Obuhvata sintetičke oglase, prijave, prepisku, pakete i finansijsku vezu. Članstva su poređena zasebno.
PASS za tools/account/run.sh, naloge i pristup, 2.72.4 multipart i privatna preuzimanja, 2.72.5 izvoz i zatvaranje obe uloge, privatnost logova, obaveštenja, PHP lint, bash -n i git diff --check. Čisto stanje pre i posle.

## Ograničenja
Docker bez mreže, lokalni WordPress, privremena MariaDB i loopback HTTP. Testni ruter poziva stvarne WordPress hookove. Sintetička članstva i obnova napravljeni su direktno u testnoj bazi preko WordPress API-ja. Dozvole zaposlenog uključene su samo u testnoj konfiguraciji. Test koristi Superio mapiranje foldera, zamene za avatar i paginaciju i presretnutu poštu. Prekid simuliran odbijanjem drugog SQL upisa. Nisu testirani produkcijski keš, browser, stvarne narudžbine, hosting ili nezavisna ekstenzija za pozivnice. Potrebne su transakcione InnoDB tabele i dostupna provera tipa tabela.
Bez kompletnog inventara, SSH-a, staginga, merge-a, deploya i izmene rokova ili politike brisanja. Privremena kopija codex-report.sh prilagođena lokalnoj putanji, trodelnom ID-u i linku.
Production touched: NO
