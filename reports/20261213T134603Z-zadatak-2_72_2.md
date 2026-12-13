# Codex Execution Report

- Task: Zadatak 2.72.2 — Registracija, prijava i resetovanje lozinke
- Task ID: 2.72.2
- Result: PASS
- Recorded at (UTC): 2026-12-13T13:46:03Z
- Source branch: feature/task-2.72.2-account-auth
- Source HEAD: 537bae94603caba0d5c961a1f7f1fb0833b95084
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Lokalni rezultat
PASS za lokalni obim iz codex-tasks f403faa408ecf30bccca2189e0787da81f517b19.
Grana feature/task-2.72.2-account-auth polazi od 2a2e195fc0a1cbdc034cee477403cdb92585a784 na feature/task-2.72.1-log-privacy.
[Potvrđen udaljeni commit 537bae94603caba0d5c961a1f7f1fb0833b95084](https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/537bae94603caba0d5c961a1f7f1fb0833b95084). Čist checkout.

- wp-content/mu-plugins/raspitajse-account-auth.php proverava javne forme pre WPJB upisa, koristi wp_signon i retrieve_password i ograničava odredišta na lokalni sajt. Postojeća obrada profila ostaje u WPJB.
- tools/account/check.php proverava odgovore i stanje baze po zahtevu.
- tools/account/run.sh izoluje privremenu MariaDB i pokreće regresije.

## Dokazi
| Tok | Kandidat | Poslodavac | Pre i posle |
|---|---|---|---|
| Registracija | PASS | PASS | Ranije je nepodržana uloga postajala kandidat. Sada se odbija bez novog korisnika ili profila. Obe forme upisuju tačnu ulogu i povezan profil. |
| Validacija | PASS | PASS | Odbijeni duplikat, izostavljeno polje, nevažeći oblik polja, nepodudaranje lozinki, izostavljen nonce, neispravan telefon, konflikt uloge i tipa i nepoznat tip. Broj korisnika i profila ostao isti. |
| Aktivacija | PASS | PASS | Odobren nalog dobija redirect. Administrativno odobravanje ostavlja pending bez redirecta. |
| Prijava | PASS | PASS | Ranije je poruka otkrivala denied. Sada pending, denied, nepoznat nalog i pogrešna lozinka daju isti neuspeh. Uspeh potvrđen identitetom i ulogom posle promene lozinke. Lokalni URL očuvan, spoljni i prazan vraćaju početnu stranu. |
| Oporavak | PASS | PASS | Ranije je sam zahtev promenio lozinku. Sada javni odgovor ostaje isti za poznat, nepoznat i neodobren nalog. Samo odobren dobija presretnutu poruku. Lozinka ostaje do potvrde. |
| Ključ | PASS | PASS | Core odbija neispravan, istekao i iskorišćen ključ. Važeći omogućava promenu, stara lozinka prestaje da važi. |

Docker bez mreže, sintetički nalozi, lokalni socket. Svež klon završnog SHA prošao 34/34 scenarija uključujući reprodukciju starog ponašanja bez novog dodatka. PASS za test-debug-privacy.php, candidate-application-tracking-harness.php, private-message-notifications-harness.php, PHP lint, bash -n i git diff --check prema roditelju.

## Granice provere
Stvarni WordPress, WPJB class-user, AJAX hookovi, nonce, korisnici, profili i provera ključa. Istek simuliran filterom vremena važenja. CMB polja, podešavanja, jezičko mapiranje i WPJB šabloni pošte zamenjeni testnim implementacijama. CAPTCHA isključena. Core pošta presretnuta lokalno. Odredišta proverena na filterima. Browser, stvarna isporuka, aktivna CAPTCHA i kompletna instalacija sa svim dodacima nisu provereni. Nema izmene core, vendora ili zaštite pošte.
Privremena kopija codex-report.sh prilagođena lokalnoj putanji i trodelnom ID-u.
Bez SSH, staginga, kompletnog inventara, merge-a ili deploya. Rollback nije potreban. Otvoreni uslovi 2.71 ostaju obavezni za lansiranje.

Production touched: NO
