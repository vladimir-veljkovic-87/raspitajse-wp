# Zadatak 2.71.4.1 — Završi staging transakciju u jednom izvršenju

Status: READY
Supersedes unfinished execution: 2.71.4 — local controller ready, SSH not started
Staging PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Release branch: feature/task-2.71.3-wp-7.1.5-postdeploy-verifier
Release HEAD: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da
Production: FORBIDDEN
Authorized SSH alias: raspitajse-hostinger
Required outcome: END_TO_END_THIS_EXECUTION

## Cilj

Završi celu staging transakciju sada, u istom Codex izvršenju.

Lokalni transaction controller i rollback state-machine su već pripremljeni i prošli su 17 simuliranih success/failure grana, uključujući exactly-once rollback i reverse lock release. Prihvati taj dokaz. Ne ponavljaj simulacije i ne zaustavljaj se ponovo posle pripreme wrappera.

Sledeće nije završetak zadatka:

- plan;
- pregled koda;
- pripremljen wrapper;
- lokalni test wrappera;
- poruka da server funkcije još nisu povezane.

Zadatak je završen tek kada je:

1. pokrenuta jedna SSH transakcija i objavljen konačni izveštaj; ili
2. konkretan propisani safety gate vratio BLOCKED/PARTIAL/FAIL i objavljen konačni izveštaj.

Ne traži dodatno korisničko odobrenje za rad koji je ovde eksplicitno dozvoljen.

## Obavezni izvori

Pročitaj:

- `tasks/2.71.4.md`;
- izveštaj 2.69.2 za tačan runtime protection probe;
- izveštaj 2.71.2 za poslednji uspešan bootstrap/rollback dokaz;
- izveštaj 2.71.3.2 za exact release HEAD i verifier;
- `deployment/deploy-staging.sh`;
- `deployment/verify-staging-release.sh`.

Svi safety, redaction, production, snapshot, rollback i reporting uslovi iz 2.71.4 ostaju obavezni. Ovaj zadatak menja samo način izvršenja: nema dodatnog međustanja između wrapper pripreme i jedine SSH transakcije.

## Prihvaćeno početno stanje

Prihvati sledeće već potvrđene činjenice, ali neposredno pre SSH-a brzo proveri remote SHA-eve:

- lokalni checkout je čist na release branch/HEAD-u;
- remote release HEAD je `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`;
- remote staging je `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
- 2.71.3.2 je PASS;
- `bash -n` prolazi za deploy i verifier;
- SSH/bootstrap/snapshot/deploy/restore u prethodnom pokušaju su `0/0/0/0/0`;
- konačni izveštaj za 2.71.4 još ne postoji;
- lokalni controller ima 17 PASS simulacija.

Ako se remote SHA promenio ili working tree više nije čist: objavi `BLOCKED: RELEASE_STATE_CHANGED` i STOP.

## Dovrši wrapper bez novog milestone-a

Odmah poveži postojeći controller sa konkretnim server funkcijama. Ako controller fajl iz prethodnog rada postoji, koristi ga. Ako ne postoji, rekonstruiši ekvivalentni task-private wrapper; to je implementacioni korak, ne razlog za prekid.

U wrapper ugradi:

- exact server/repo/target/state putanje iz deploy i verifier skripti;
- nonblocking lock acquisition cron-runner pa runtime;
- reverse release runtime pa cron-runner;
- server preflight;
- predeploy runtime probe zasnovan na već dokazanom 2.69.2/2.71.2 helperu;
- fresh snapshot;
- changed deploy;
- repository-owned verifier;
- postdeploy runtime probe;
- exactly-once rollback trap nakon početka deploy faze;
- task-private cleanup.

Dozvoljeno je task-private lokalno generisanje wrapper/probe fajla. Ne commituj ga. Pokreni `bash -n` nad finalnim wrapperom jednom. Ako sintaksa ne prođe, ispravi je i nastavi; sama sintaksna greška nije konačan BLOCKED ishod.

Ne traži još jednu lokalnu simulacionu fazu. Ne čekaj novu korisničku poruku.

## Jedina SSH transakcija

Posle finalnog `bash -n` odmah pokreni tačno jednu foreground invokaciju:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

sa wrapperom na stdin.

Zabranjeno:

- druga SSH veza;
- background/nohup/tmux/screen;
- komande kroz odvojene SSH procese dok drugi proces drži lockove;
- kill, lock-file deletion ili retry petlja;
- zaustavljanje radi status poruke posle wrapper pripreme.

Ako SSH transport nestane, ne otvaraj novu vezu. Objavi `BLOCKED: SSH_TRANSACTION_OUTCOME_UNCONFIRMED` sa poslednjim potvrđenim korakom.

## Remote redosled — sve u istom procesu

Remote wrapper mora bez prekida izvršiti sledeće:

1. Preuzmi `flock -n` cron-runner lock jednom.
2. Preuzmi `flock -n` runtime lock jednom.
3. Potvrdi expected server repo i staging realpath, clean repo, marker PREVIOUS_SHA, Communications manifest, jedan worktree i odsutan konkurentni deploy proces.
4. Fetchuj origin refove i checkoutuj exact release branch/HEAD.
5. Potvrdi da je stari snapshot bezbedan i nepromenjen:
   `f6093c11d71ddc175ebf83fc69453c20aaca5239--2c0c70123af61fc539f61d3349fff369fe1cd9d5`.
6. Potvrdi da novi snapshot key ne postoji:
   `f6093c11d71ddc175ebf83fc69453c20aaca5239--8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
7. Pokreni jedan predeploy fail-closed runtime probe: staging, WP 7.1.5, DB 61833, tri zaštite aktivne, external cache false, mutating SQL/HTTP/mail/scheduler/payment 0.
8. Pokreni tačno jedan:
   `./deployment/deploy-staging.sh snapshot-release feature/task-2.71.3-wp-7.1.5-postdeploy-verifier f6093c11d71ddc175ebf83fc69453c20aaca5239`
9. Potpuno verifikuj novi immutable snapshot pre deploya.
10. Aktiviraj rollback-on-failure flag.
11. Pokreni tačno jedan:
    `./deployment/deploy-staging.sh changed feature/task-2.71.3-wp-7.1.5-postdeploy-verifier`
12. Pokreni tačno jedan repository-owned verifier sa sedam argumenata iz 2.71.4.
13. Zahtevaj `READ_ONLY_FINGERPRINT=PASS` i exact `PASS verify-staging-release` liniju.
14. Pokreni jedan postdeploy fail-closed runtime probe: staging, WP 7.1.5, DB 61833, zaštite aktivne i svi mutation/transport brojači 0.
15. Potvrdi marker HEAD_SHA, Communications manifest HEAD_SHA, clean checkout i oba immutable snapshot fingerprinta.
16. Označi transakciju uspešnom, očisti task-private resurse i otpusti runtime pa cron-runner lock.

Ukupan broj WordPress bootstrapa: najviše 2.

## Rollback

Ako deploy započne i korak 11–15 ne prođe, rollback trap mora u istom procesu tačno jednom izvršiti:

`./deployment/deploy-staging.sh restore-release feature/task-2.71.3-wp-7.1.5-postdeploy-verifier f6093c11d71ddc175ebf83fc69453c20aaca5239`

Zatim potvrdi aggregate prestate, baseline marker, byte-exact Communications manifest, WP 7.1.5 prestate, clean checkout i oba snapshot stabla.

Ako rollback prođe: `PARTIAL: DEPLOY_FAILED_TRANSACTIONAL_ROLLBACK_VERIFIED`.

Ako rollback ne prođe: `FAIL: TRANSACTIONAL_ROLLBACK_INCOMPLETE`.

Nema drugog deploy pokušaja.

## Jedini dozvoljeni pre-SSH BLOCKED ishodi

Pre SSH-a dozvoljen je samo:

- `BLOCKED: RELEASE_STATE_CHANGED`.

Posle SSH-a dozvoljeni su samo konkretni gate ishodi iz 2.71.4: lock busy, server preflight mismatch, runtime attestation failure, fresh snapshot failure, verified rollback ili rollback incomplete.

„Wrapper nije kompletan“, „probe nisu povezane“ i „potrebna je dalja validacija“ nisu prihvatljivi završni ishodi ovog zadatka.

## Konačni izveštaj

Po završetku remote procesa odmah objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.4.1 — Završi staging transakciju u jednom izvršenju`

Izveštaj mora sadržati:

- PASS/PARTIAL/FAIL/BLOCKED reason code;
- release/staging/server SHA-eve;
- SSH invocation count;
- lock acquisition/release redosled;
- bootstrap/snapshot/deploy/verifier/restore counts;
- novi snapshot key i integritet starog snapshota;
- verifier PASS linije i `OWNED_CHANGED_COUNT`;
- WP/DB verzije i runtime protection dokaz;
- marker/manifest završno stanje;
- mutation/transport brojače;
- Deploy YES/NO;
- Production access `0`;
- `Production touched: NO`.

Ne objavljuj tajne, PII, DB konfiguraciju, SQL tekst, cron argumente ili process command arguments.

Samo ako rezultat bude PASS, preporuči 2.72. Posle potvrđene objave izveštaja — STOP.
