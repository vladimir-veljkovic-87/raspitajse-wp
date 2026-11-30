# Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy

Status: READY
Staging PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Release branch: feature/task-2.71.3-wp-7.1.5-postdeploy-verifier
Release HEAD / HEAD_SHA: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da
Previous task: 2.71.3.2 — PASS
Production: FORBIDDEN
Risk class: CONTROLLED_STAGING_MUTATION
Mutation class: ONE_FRESH_SNAPSHOT_ONE_CHANGED_DEPLOY_MANDATORY_ROLLBACK
Remote SSH transaction processes: EXACTLY_ONE
Browser/fixture journey: FORBIDDEN
Time budget: 60 minutes

## Cilj

Izvrši tačno jedan transakcioni `changed` deploy novog WordPress 7.1.5 release-a na staging.

Cela serverska transakcija mora teći unutar jednog neprekinutog foreground SSH procesa koji preuzima oba locka i drži iste deskriptore kroz preflight, runtime attestation, fresh-key snapshot, deploy, repository-owned verifier, postdeploy runtime gate i eventualni rollback.

Uspešan rezultat:

`PASS: WP_7_1_5_SINGLE_PROCESS_TRANSACTIONAL_STAGING_DEPLOY_VERIFIED`

## Izričito odobrenje

Bez dodatnog pitanja odobreni su samo:

- lokalne read-only Git/GitHub provere;
- tačno jedna foreground SSH invokacija ka odobrenom Hostinger staging nalogu;
- task-private lokalni wrapper/output fajlovi i cleanup;
- nonblocking lock acquisition propisanim redosledom;
- najviše dva kontrolisana fail-closed WordPress bootstrapa;
- jedan novi exact `snapshot-release` za PREVIOUS_SHA--HEAD_SHA;
- jedno `changed` deploy izvršenje;
- jedan read-only `verify-staging-release.sh` poziv;
- jedan `restore-release` samo ako deploy ili postdeploy gate ne prođe;
- objava jednog konačnog izveštaja na `codex-reports`.

Nisu odobreni drugi SSH proces, drugi deploy, `full` deploy, reuse ili brisanje starog snapshota, DB migracija, ručna runtime popravka, browser/fixture podaci, merge/push drugih grana ili produkcija.

## Obavezni kontekst

Pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_WORKFLOW.md`;
- `CODEX_HOST_RESILIENCE.md`;
- `STAGING_MUTATION_POLICY.md`;
- `STAGING_DEFINITION_OF_DONE.md`;
- `tasks/2.71.md`, `tasks/2.71.1.md`, `tasks/2.71.2.md`;
- konačne izveštaje 2.69.2, 2.70, 2.71.2 i 2.71.3.2;
- `deployment/deploy-staging.sh` na exact release HEAD-u;
- `deployment/verify-staging-release.sh` na exact release HEAD-u.

Ne menjaj tracked fajlove. Ne pravi novu feature granu ili commit.

## Lokalni preflight — bez SSH

Pre jedine SSH invokacije potvrdi:

1. remote release branch HEAD je tačno `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`;
2. remote `staging` je tačno `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
3. release HEAD ima `2c0c70123af61fc539f61d3349fff369fe1cd9d5` kao pretka;
4. konačni 2.71.3.2 izveštaj je PASS i remote feature HEAD mu odgovara;
5. lokalni checkout je čist na exact release grani/HEAD-u;
6. `bash -n` prolazi za deploy i verifier skriptu;
7. verifier interfejs je tačno:

`bash deployment/verify-staging-release.sh <branch> <previous> <head> <repo> <target> <marker> <communications-manifest>`

Ako bilo šta odstupa, završi `BLOCKED: LOCAL_RELEASE_PREFLIGHT_MISMATCH` bez SSH-a.

## Jedan remote proces

Serverski rad izvrši kroz tačno jednu foreground SSH komandu. Preporučeni oblik je jedan `ssh <odobreni-alias> 'bash --noprofile --norc -s'` proces sa proverljivim wrapperom prosleđenim na stdin.

Zabranjeno je:

- otvaranje pomoćne ili read-only SSH konekcije;
- držanje lockova u jednom procesu, a izvršavanje komandi kroz drugi;
- background, `nohup`, detached shell, tmux/screen ili cron;
- lokalni paralelni SSH poziv;
- oslanjanje na raniju SSH sesiju.

Wrapper mora imati `set -Eeuo pipefail`, eksplicitne state flagove i trap koji pre otpuštanja lockova pokušava tačno jedan rollback ako je deploy započet, transakcija nije označena uspešnom i rollback još nije pokušavan.

Ako jedina SSH veza neočekivano nestane, ne otvaraj drugu vezu u ovom zadatku. Rezultat je `BLOCKED: SSH_TRANSACTION_OUTCOME_UNCONFIRMED`; jasno prijavi poslednji potvrđeni korak.

## Lock protokol unutar istog procesa

Na samom početku remote wrappera:

1. potvrdi/bezbedno kreiraj samo regularan non-symlink `/tmp/raspitajse-staging-owned-cron-runner.lock`;
2. otvori deskriptor i izvrši tačno jedan `flock -n` pokušaj;
3. potvrdi/bezbedno kreiraj samo regularan non-symlink `/tmp/raspitajse-staging-runtime.lock`;
4. otvori drugi deskriptor i izvrši tačno jedan `flock -n` pokušaj;
5. iste deskriptore drži do konačnog cleanup-a;
6. otpusti runtime pa cron-runner.

Nema kill/signala, retry-a, sleep/poll petlje, brisanja ili zamene lock fajla.

Ako je prvi lock zauzet: `BLOCKED: CRON_RUNNER_LOCK_BUSY`.

Ako je drugi zauzet: otpusti prvi i završi `BLOCKED: RUNTIME_LOCK_BUSY`.

Snapshot/deploy/bootstrap counts tada ostaju 0.

## Server preflight pod lockovima

Dok isti proces drži oba locka, potvrdi:

- serverski repo je očekivani non-bare realpath;
- target realpath je tačno `/home/u601262303/domains/raspitajse.com/public_html/public_html_stage`, non-symlink;
- primary worktree je jedini registrovani worktree i prune dry-run je prazan;
- repo je čist;
- marker je regularan non-symlink i sadrži PREVIOUS_SHA;
- Communications manifest je regularan non-symlink;
- nema Git/rsync/deploy/core-update procesa osim sopstvenog procesa, koristeći samo PID/name/state/elapsed-time;
- Python 3, flock, Git, rsync, PHP i WP-CLI su dostupni bez instalacije.

Unutar istog procesa fetchuj potrebne origin refove, potvrdi remote SHA-eve, checkoutuj exact release branch/HEAD i ponovo potvrdi clean tree.

Ako server state odstupa, završi `BLOCKED: SERVER_PREFLIGHT_MISMATCH` bez bootstrapa, snapshota ili deploya.

## Stari i novi snapshot ključ

Stari immutable snapshot mora ostati netaknut:

`f6093c11d71ddc175ebf83fc69453c20aaca5239--2c0c70123af61fc539f61d3349fff369fe1cd9d5`

Pre rada read-only potvrdi njegov safe inventory, metadata/manifest integritet i manifest SHA-256 `57c0aa2b3a3c616a7d3d7584a5c0b0a11bd56aeb163f9c06246d9d21c59b15af`. Snimi fingerprint starog snapshot stabla i potvrdi isti fingerprint na kraju. Ne koristi ga za restore novog release-a.

Novi exact key mora biti odsutan pre snapshotovanja:

`f6093c11d71ddc175ebf83fc69453c20aaca5239--8bba193a0c81813dc9d4c022f0fbe2b05f9640da`

Ako novi key već postoji ili je unsafe, završi `BLOCKED: FRESH_SNAPSHOT_KEY_UNAVAILABLE` bez deploya. Ne briši, ne preimenuj i ne reuse-uj nijedan snapshot.

## Pre-deploy runtime attestation

Pod istim lockovima pokreni najviše jedan fail-closed pre-deploy WordPress bootstrap metodologijom 2.69.2/2.71.2.

Potvrdi:

- environment `staging`;
- external object cache false;
- obavezne preload konstante;
- mail, cron recovery i Action Scheduler zaštite i očekivane hook prioritete;
- WordPress runtime verzija `7.1.5`;
- core DB verzija i read-only DB option `61833`;
- sanitized cron pre/post identičan;
- mutating/unknown SQL 0;
- HTTP, object-cache transport, mail, scheduler/action i payment pokušaji 0.

Ne prikazuj DB konfiguraciju, SQL tekst, cron argumente, option vrednosti, tajne ili PII.

Ako attestation ne prođe, završi `BLOCKED: PREDEPLOY_RUNTIME_ATTESTATION_FAILED` bez snapshota/deploya.

## Fresh-key snapshot

Izvrši tačno jednom:

`./deployment/deploy-staging.sh snapshot-release feature/task-2.71.3-wp-7.1.5-postdeploy-verifier f6093c11d71ddc175ebf83fc69453c20aaca5239`

Zahtevaj exit 0 i exact novi key. Nezavisno read-only proveri:

- safe non-symlink root, metadata, manifest i payload;
- format 1, exact previous/head i manifest SHA-256;
- mutation plan i kompletan inventory;
- payload hashove i runtime prestate stabilnost;
- nema operation temp ostatka;
- stari snapshot fingerprint je nepromenjen.

Ako snapshot komanda ili nezavisna verifikacija ne prođe, ne deployuj. Rezultat je `FAIL: FRESH_TRANSACTIONAL_SNAPSHOT_INVALID`; snapshot ništa ne briši.

## Jedini deploy

Tek posle potpuno verifikovanog novog snapshota postavi wrapper flag da će svaki naredni neuspeh zahtevati rollback, zatim izvrši tačno jednom:

`./deployment/deploy-staging.sh changed feature/task-2.71.3-wp-7.1.5-postdeploy-verifier`

Nema drugog pokušaja, `full` deploya, ručnog rsync/copy/delete, marker izmene ili DB upgrade komande.

Ako deploy vrati non-zero, odmah izvrši rollback kroz isti proces i iste lockove.

## Repository-owned postdeploy verifier

Ako deploy vrati zero, izvrši tačno jednom:

`bash deployment/verify-staging-release.sh feature/task-2.71.3-wp-7.1.5-postdeploy-verifier f6093c11d71ddc175ebf83fc69453c20aaca5239 8bba193a0c81813dc9d4c022f0fbe2b05f9640da /home/u601262303/repo/raspitajse-wp /home/u601262303/domains/raspitajse.com/public_html/public_html_stage /home/u601262303/deploy-state/raspitajse-staging.commit /home/u601262303/deploy-state/raspitajse-staging-communications.manifest`

Zahtevaj:

- exit 0;
- `READ_ONLY_FINGERPRINT=PASS`;
- `PASS verify-staging-release f6093c11d71ddc175ebf83fc69453c20aaca5239--8bba193a0c81813dc9d4c022f0fbe2b05f9640da`;
- razuman nenulti `OWNED_CHANGED_COUNT` koji odgovara NUL-safe PREVIOUS..HEAD diff-u.

Na bilo kom verifier neuspehu odmah rollback.

## Postdeploy runtime gate

Posle verifier PASS pokreni najviše jedan dodatni kontrolisani bootstrap. Ukupan broj bootstrapa u zadatku je najviše 2.

Ponovo potvrdi sve zaštite i transport/SQL nulte brojače, plus:

- runtime WordPress `7.1.5`;
- core i DB option verzija `61833`;
- marker exact HEAD_SHA;
- Communications manifest exact HEAD_SHA;
- snapshot i stari snapshot fingerprinti nepromenjeni;
- server checkout čist na exact remote HEAD-u.

Ne pokreći browser, fixture journey, cron runner, Action Scheduler action, mail ili payment.

Na bilo kom neuspehu odmah rollback.

## Obavezni rollback

Ako deploy započne i bilo koji deploy/verifier/postdeploy gate ne prođe, kroz isti remote proces izvrši tačno jednom:

`./deployment/deploy-staging.sh restore-release feature/task-2.71.3-wp-7.1.5-postdeploy-verifier f6093c11d71ddc175ebf83fc69453c20aaca5239`

Zahtevaj restore exit 0 i nezavisno potvrdi:

- aggregate prestate svih new-snapshot ledger putanja;
- byte-exact marker vraćen na PREVIOUS_SHA;
- byte-exact Communications manifest vraćen;
- runtime WordPress vraćen na prestate `7.1.5`;
- unrelated/vendor sentineli netaknuti;
- oba immutable snapshot stabla netaknuta;
- repo čist.

Ako rollback prođe:

`PARTIAL: DEPLOY_FAILED_TRANSACTIONAL_ROLLBACK_VERIFIED`

Ako rollback ili dokaz ne prođe:

`FAIL: TRANSACTIONAL_ROLLBACK_INCOMPLETE`

Nema dodatne mutacije ili drugog deploya.

## PASS završetak

PASS je dozvoljen samo ako:

- isti remote proces i isti lock deskriptori pokrivaju celu transakciju;
- fresh snapshot, deploy, verifier i postdeploy runtime gate prođu;
- rollback nije korišćen;
- marker ostane HEAD_SHA;
- oba snapshot stabla ostanu immutable;
- lockovi se otpuste obrnutim redosledom;
- task-private resursi budu očišćeni;
- produkcijski pristup je 0.

Ne mergeuj release u `staging` u ovom zadatku.

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy`

Izveštaj mora sadržati:

- rezultat i tačan reason code;
- remote release/staging SHA i server checkout SHA;
- SSH invocation count i dokaz jednog foreground remote procesa;
- lock attempt/count/order i reverse release;
- bootstrap count i runtime protection sažetak;
- stari i novi snapshot key, manifest/fingerprint dokaze;
- snapshot/deploy/verifier/restore invocation counts i exit statuse;
- `OWNED_CHANGED_COUNT` i verifier PASS linije;
- WordPress/core DB/runtime verzije;
- marker i Communications manifest stanje;
- DB/cache mutation, HTTP/mail/scheduler/payment/browser counts;
- Deploy: `YES` samo ako je changed deploy pokrenut;
- Production access: `0`;
- `Production touched: NO`.

Ne objavljuj tajne, PII, DB konfiguraciju, SQL tekst, cron argumente ili process command arguments.

## Sledeći zadatak — samo definisati

Samo ako 2.71.4 završi PASS, preporuči:

`Zadatak 2.72 — Guarded staging E2E product journey i release acceptance`

Ne izvršavaj 2.72 sada. Posle potvrđene objave konačnog izveštaja — STOP.
