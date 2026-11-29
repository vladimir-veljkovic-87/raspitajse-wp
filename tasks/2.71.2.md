# Zadatak 2.71.2 — Novi SSH lock recovery i transakcioni staging deploy

Status: READY
Supersedes interrupted execution: 2.71.1 — NO REPORT / NO CONFIRMED STAGING MUTATION
Staging baseline / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Release branch: feature/task-2.70-transactional-staging-rollback
Release HEAD / HEAD_SHA: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Production: FORBIDDEN
Risk class: CONTROLLED_STAGING_RECOVERY
Mutation class: NONBLOCKING_LOCK_RECOVERY_THEN_ONE_TRANSACTIONAL_DEPLOY
Browser/fixture journey: FORBIDDEN
Time budget: 60 minutes

## Cilj

Prethodno izvršenje je prekinuto bez potvrde da li raniji SSH proces još drži staging lock. Nema dokaza da su WordPress bootstrap, snapshot, deploy ili restore pokrenuti.

Iz nove SSH sesije bezbedno utvrdi stanje preko stvarnog `flock` mehanizma. Ne ubijaj procese, ne briši lock fajlove i ne pokušavaj prisilno otključavanje. Samo ako oba locka mogu odmah da se preuzmu propisanim redosledom, drži ih u jednom neprekinutom remote procesu i izvrši preostali transakcioni staging zadatak.

Uspešan rezultat:

`PASS: FRESH_SSH_LOCK_RECOVERY_AND_TRANSACTIONAL_DEPLOY_VERIFIED`

## Obavezni kontekst

Pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_WORKFLOW.md`;
- `CODEX_HOST_RESILIENCE.md`;
- `STAGING_MUTATION_POLICY.md`;
- `STAGING_DEFINITION_OF_DONE.md`;
- `tasks/2.71.md`;
- `tasks/2.71.1.md`;
- izveštaje 2.69.2, 2.70 i 2.71;
- aktuelni `deployment/deploy-staging.sh` na exact release HEAD-u.

Svi snapshot, deploy, rollback, runtime, reporting i production uslovi iz 2.71 ostaju obavezni. Pravila tačno ograničenog stale worktree cleanup-a iz 2.71.1 takođe ostaju obavezna.

## Izričite zabrane

Zabranjeno je:

- nastavljanje ili pretpostavljanje stanja stare SSH sesije;
- `kill`, `pkill`, `killall`, signaliziranje ili čekanje tuđeg procesa;
- brisanje, preimenovanje, truncation ili zamena bilo kog lock fajla;
- blokirajući `flock`, retry petlja ili sleep/poll čekanje;
- čitanje `/proc/<pid>/cmdline`, process arguments, tajni ili DB konfiguracije;
- bootstrap, snapshot ili deploy izvan procesa koji dokazano drži oba locka;
- drugi deploy pokušaj, `full` deploy ili ručna popravka runtime fajlova;
- produkcijski pristup.

## Lokalni preflight

Potvrdi lokalno:

- checkout je čist;
- grana je `feature/task-2.70-transactional-staging-rollback`;
- HEAD je tačno `2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
- remote release HEAD je isti;
- `origin/staging` je `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
- na `codex-reports` nema novijeg konačnog izveštaja za 2.71.1;
- task 2.71 report potvrđuje snapshot/deploy/restore/bootstrap count 0.

Ako se razlikuje, završi `BLOCKED: LOCAL_OR_REMOTE_STATE_CHANGED`.

## Nova SSH sesija i read-only identitet

Otvori novu SSH konekciju koristeći postojeći odobreni alias/config. Ne menjaj SSH konfiguraciju.

Pre transakcione komande potvrdi samo read-only:

- očekivani Hostinger nalog i serverski repo realpath;
- staging realpath je tačno `/home/u601262303/domains/raspitajse.com/public_html/public_html_stage` i nije symlink;
- marker je regularan non-symlink fajl i sadrži PREVIOUS_SHA;
- Communications manifest je regularan non-symlink fajl ili je odsustvo evidentirano;
- exact snapshot key za PREVIOUS_SHA--HEAD_SHA ne postoji;
- nema očiglednog Git/rsync/deploy/core-update procesa u prikazu PID/name/state/elapsed-time.

Postojanje praznog lock fajla nije dokaz da je lock zauzet ili slobodan. Ne izvodi zaključak iz inode-a, vremena izmene ili process liste.

Ako je marker već HEAD_SHA, snapshot postoji ili staging identitet odstupa, završi `BLOCKED: UNEXPECTED_STAGING_STATE` bez mutacije.

## Jedina autoritativna lock provera

Sva dalja server-side logika mora biti unutar jednog neprekinutog remote shell procesa. Taj proces mora:

1. proveriti da su oba lock path-a regularni non-symlink fajlovi, kreirajući regularan fajl samo ako je path potpuno odsutan;
2. otvoriti deskriptor za `/tmp/raspitajse-staging-owned-cron-runner.lock`;
3. izvršiti tačno jedan `flock -n` pokušaj za cron-runner lock;
4. tek posle uspeha otvoriti deskriptor za `/tmp/raspitajse-staging-runtime.lock`;
5. izvršiti tačno jedan `flock -n` pokušaj za runtime lock;
6. registrovati trap koji otpušta runtime pa cron-runner i čisti samo task-private resurse;
7. zadržati oba ista otvorena deskriptora kroz preflight, bootstrap, snapshot, deploy, gate-ove i eventualni rollback.

Lockovi se ne smeju preuzeti u jednoj SSH komandi, a posao nastaviti u drugoj. Lokalni gubitak veze mora prekinuti remote proces ili ostaviti njegov stvarni lock vidljiv sledećem nonblocking pokušaju; nikad ne pretpostavljaj vlasništvo.

Ako cron-runner nije odmah dostupan, završi:

`BLOCKED: CRON_RUNNER_LOCK_BUSY`

Ako runtime nije odmah dostupan, otpusti cron-runner i završi:

`BLOCKED: RUNTIME_LOCK_BUSY`

Bez retry-a, bootstrap-a, snapshota ili deploya. U izveštaju navedi samo koji lock je bio busy, bez pokušaja identifikacije/ubijanja holdera.

## Server repository i stale worktree recovery

Tek pod oba locka potvrdi serverski repo identitet, clean status i worktree inventory.

Za dve registracije iz 2.71.1 dozvoljena su dva prihvatljiva početna stanja:

- obe su već odsutne, primary worktree je jedini zapis i prune dry-run je prazan; ili
- obe tačno navedene registracije su i dalje prunable, njihove worktree i gitdir putanje ne postoje, a prune dry-run predlaže tačno njih i ništa drugo.

U drugom slučaju izvrši tačno jednom standardni `git worktree prune --verbose --expire now` i kompletne post-cleanup provere iz 2.71.1.

Ako je samo jedna ostala, pojavi se treći zapis, putanja postoji ili dry-run odstupa, završi `BLOCKED: WORKTREE_STATE_AMBIGUOUS` bez prune-a i deploya.

Nikada ručno ne menjaj `.git/worktrees` i ne koristi `rm` za Git administrativne zapise.

## Nastavak transakcije

Dok isti remote proces i dalje drži oba locka, izvrši ceo 2.71 od pre-deploy runtime attestation koraka nadalje:

1. potvrdi runtime zaštite metodologijom 2.69.2;
2. checkoutuj exact remote release HEAD uz clean tree;
3. napravi i potpuno verifikuj tačno jedan exact commit-pair `snapshot-release`;
4. izvrši tačno jedan `changed` deploy;
5. izvrši samo propisane server-side read-only gate-ove;
6. na deploy/gate neuspehu odmah izvrši tačno jedan exact `restore-release`;
7. dokaži aggregate prestate, marker i Communications manifest ako je rollback korišćen;
8. zadrži immutable snapshot;
9. otpusti runtime pa cron-runner lock;
10. ukloni samo task-private privremene resurse.

Komande, SHA-evi, bootstrap limit, transport guard, gate-ovi i rollback semantika iz 2.71 ne smeju se ublažiti ili menjati.

## Ishodi

PASS:

`PASS: FRESH_SSH_LOCK_RECOVERY_AND_TRANSACTIONAL_DEPLOY_VERIFIED`

Ako je lock busy, rezultat je odgovarajući BLOCKED reason code iznad i mutation counts ostaju 0.

Ako snapshot postoji ili stanje nije nedvosmisleno, BLOCKED bez reuse-a snapshota ili ručne popravke.

Ako deploy/gate ne prođe, a rollback je kompletno dokazan:

`PARTIAL: DEPLOY_FAILED_TRANSACTIONAL_ROLLBACK_VERIFIED`

Ako rollback nije kompletan:

`FAIL: TRANSACTIONAL_ROLLBACK_INCOMPLETE`

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.2 — Novi SSH lock recovery i transakcioni staging deploy`

Izveštaj mora sadržati sve stavke iz 2.71 i 2.71.1, plus:

- potvrdu da je korišćena nova SSH sesija;
- broj nonblocking pokušaja za svaki lock;
- rezultat svakog lock pokušaja;
- potvrdu da su isti deskriptori držani kroz celu remote transakciju;
- da nije bilo kill/signala, retry-a ili brisanja lock fajlova;
- pre/post worktree stanje;
- bootstrap/snapshot/deploy/restore counts;
- marker i snapshot key;
- cleanup i reverse lock release rezultat;
- Production access: `0` i `Production touched: NO`.

Ne objavljuj tajne, PII, DB konfiguraciju, SQL tekst, cron argumente ili process command arguments.

## Sledeći zadatak — samo definisati

Samo ako 2.71.2 završi PASS, preporuči:

`Zadatak 2.72 — Guarded staging E2E product journey i release acceptance`

Ne izvršavaj 2.72 sada. Posle potvrđene objave konačnog izveštaja — STOP.
