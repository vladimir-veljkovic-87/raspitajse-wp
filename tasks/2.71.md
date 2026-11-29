# Zadatak 2.71 — Immutable transactional snapshot i combined staging deploy

Status: READY
Staging baseline / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Release branch: feature/task-2.70-transactional-staging-rollback
Release HEAD / HEAD_SHA: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Previous task: 2.70 — PASS
Production: FORBIDDEN
Risk class: CONTROLLED_STAGING_MUTATION
Mutation class: ONE_TRANSACTIONAL_STAGING_DEPLOY_WITH_MANDATORY_ROLLBACK
Browser/fixture journey: FORBIDDEN
Time budget: 60 minutes

## Cilj

Izvrši tačno jedan kontrolisani combined `changed` deploy prihvaćenog release-a na staging, koristeći transakcioni release snapshot iz Zadatka 2.70.

Pre deploya potvrdi staging identitet, aktivne runtime zaštite i exact commit-pair snapshot. Posle deploya pokreni samo server-side read-only gate-ove. Ako deploy ili bilo koji post-deploy gate ne prođe, dok oba locka ostaju zauzeta odmah izvrši exact `restore-release` i dokaži kompletan povratak pre-deploy stanja.

Uspešan rezultat:

`PASS: TRANSACTIONAL_COMBINED_STAGING_DEPLOY_VERIFIED`

## Izričito odobrenje

Ovim zadatkom su bez dodatnog pitanja odobreni samo:

- SSH pristup odobrenom staging serveru;
- read-only Git, proces, fajl i runtime provere;
- task-private privremeni fajlovi i njihovo čišćenje;
- nonblocking preuzimanje lockova propisanim redosledom;
- jedno `snapshot-release` izvršenje za tačan PREVIOUS_SHA/HEAD_SHA par;
- tačno jedno `changed` deploy izvršenje na staging;
- read-only server-side post-deploy provere;
- jedno obavezno `restore-release` izvršenje samo ako deploy ili gate ne prođe;
- objavljivanje jednog konačnog izveštaja na `codex-reports`.

Nisu odobreni produkcija, drugi deploy pokušaj, `full` deploy, DB migracija, ručna izmena staging fajlova, brisanje snapshotova, browser testovi, poslovni fixture podaci, slanje poruka/mejlova, scheduler izvršavanje, payment operacije, merge ili pomeranje postojećih grana.

## Obavezni kontekst

Pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_WORKFLOW.md`;
- `CODEX_HOST_RESILIENCE.md`;
- `STAGING_MUTATION_POLICY.md`;
- `STAGING_DEFINITION_OF_DONE.md`;
- konačni izveštaj 2.69.2;
- konačni izveštaj 2.70;
- `deployment/deploy-staging.sh` na exact release HEAD-u;
- relevantne runtime protection MU plugine i postojeći dokazni helper iz 2.69.2.

Ne prepisuj ili reinterpretiraj interfejs iz 2.70:

- snapshot: `./deployment/deploy-staging.sh snapshot-release feature/task-2.70-transactional-staging-rollback f6093c11d71ddc175ebf83fc69453c20aaca5239`;
- deploy: `./deployment/deploy-staging.sh changed feature/task-2.70-transactional-staging-rollback`;
- rollback: `./deployment/deploy-staging.sh restore-release feature/task-2.70-transactional-staging-rollback f6093c11d71ddc175ebf83fc69453c20aaca5239`.

Sve komande izvršavaj iz serverskog repozitorijuma koji deploy skripta očekuje. Ne menjaj samu skriptu u ovom zadatku.

## Preflight — bez mutacije

Pre preuzimanja lockova potvrdi:

1. remote release branch postoji i njen HEAD je tačno `2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
2. `origin/staging` je tačno `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
3. release HEAD ima prihvaćeni release `0c233ad646d7f8f0bac1079eb21f7e73b43d29b0` kao direktnog pretka i delta 2.70 menja samo dva deployment fajla navedena u izveštaju;
4. serverski repozitorijum je čist, nije bare i nema neočekivan sparse/worktree režim;
5. staging realpath je tačno `/home/u601262303/domains/raspitajse.com/public_html/public_html_stage`, regularan direktorijum i nije symlink;
6. marker `/home/u601262303/deploy-state/raspitajse-staging.commit` je regularan non-symlink fajl i sadrži tačno PREVIOUS_SHA;
7. Communications manifest je regularan non-symlink fajl ili je njegovo odsustvo eksplicitno evidentirano;
8. Python 3, `flock`, Git, rsync, PHP i WP-CLI koji su potrebni zadatku već postoje; ništa ne instaliraj;
9. nema konkurentnog Git/rsync/deploy/core-update procesa u okviru Hosting naloga, uz prikaz samo PID/name/state/elapsed-time bez command arguments;
10. runtime lock nije preuzet od drugog procesa; samo postojanje lock fajla nije dokaz zauzetosti.

Ako bilo šta ne odgovara, rezultat je `BLOCKED: PREFLIGHT_MISMATCH`. Ne pravi snapshot, ne deployuj i ne pokušavaj popravku servera.

## Lock protokol

Pre bilo kog WordPress bootstrapa, snapshotovanja ili deploya preuzmi nonblocking i drži do konačnog ishoda:

1. `/tmp/raspitajse-staging-owned-cron-runner.lock`;
2. `/tmp/raspitajse-staging-runtime.lock`.

Oba moraju biti regularni non-symlink fajlovi. Preuzimanje izvrši `flock -n` preko otvorenih deskriptora. Ako bilo koji lock nije odmah dostupan, otpusti već preuzet lock i završi `BLOCKED: STAGING_LOCK_BUSY`.

Otpusti ih samo na samom kraju, obrnutim redosledom: runtime pa cron-runner. Trap mora zadržati isti redosled i očistiti samo task-private privremene resurse.

## Pre-deploy runtime zaštite

Dok su oba locka zauzeta, ponovi minimalnu fail-closed read-only attestation metodologiju iz 2.69.2. Dozvoljen je najviše jedan kontrolisani WordPress bootstrap pre deploya.

Obavezno potvrdi:

- efektivno okruženje je `staging`;
- `wp_using_ext_object_cache()` je false;
- `LITESPEED_OC_FAILURE`, `DISABLE_WP_CRON`, `AUTOMATIC_UPDATER_DISABLED`, `WP_HTTP_BLOCK_EXTERNAL` i `SAVEQUERIES` su true;
- `WP_AUTO_UPDATE_CORE` je false;
- mail safety, cron recovery guard i Action Scheduler drop guard runtime funkcije vraćaju true;
- callbackovi i prioriteti odgovaraju dokazu 2.69.2;
- mail closure identitet je potvrđen iz očekivanog MU-plugin fajla;
- pre/post sanitized cron dokaz je byte-identičan;
- nema mutating SQL-a, HTTP transporta, object-cache transporta, maila, scheduler/action izvršenja ili payment operacije.

Ne prikazuj DB konfiguraciju, SQL tekst, cron argumente, option vrednosti, tajne ili PII. Ako attestation ne prođe, završi `BLOCKED: RUNTIME_PROTECTION_ATTESTATION_FAILED` bez snapshota i deploya.

## Checkout i transakcioni snapshot

Dok lockovi ostaju zauzeti:

1. fetchuj samo potrebne Git refove;
2. checkoutuj tačan remote release HEAD bez kreiranja novog commita ili server-side izmene;
3. ponovo potvrdi clean tree i `HEAD_SHA=2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
4. sačuvaj read-only prestate dokaze za marker, Communications manifest i sve planirane runtime/deploy-state putanje;
5. izvrši tačno jednu gore propisanu `snapshot-release` komandu;
6. potvrdi izlaz `PASS snapshot-release f6093c11d71ddc175ebf83fc69453c20aaca5239--2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
7. nezavisno read-only proveri da exact snapshot postoji pod `/home/u601262303/deploy-state/raspitajse-release-snapshots-v1`, da nije symlink, da ima samo `metadata.json`, `manifest.json`, `payload`, i da metadata sadrži format 1 i tačan par SHA-eva;
8. potvrdi manifest SHA-256, plan, inventory i payload hashove bez menjanja snapshota.

Ne prihvataj ranije postojeći snapshot kao zamenu. Duplicate snapshot, unsafe tip, metadata/manifest mismatch ili runtime promena tokom snapshotovanja znači `BLOCKED: TRANSACTIONAL_SNAPSHOT_NOT_CREATED`; ne deployuj i ne briši ništa iz snapshot root-a.

## Jedini dozvoljeni deploy

Posle potpuno verifikovanog snapshota, i dalje pod oba locka, izvrši tačno jednu gore propisanu `changed` komandu.

Zabranjeno je:

- ponavljanje deploya;
- prelazak na `full` deploy;
- ručni rsync/copy/delete kao zamena;
- ručno menjanje markera ili manifesta;
- core/DB upgrade komanda;
- merge/push/update `staging`, `main` ili bilo koje druge grane.

Sačuvaj exit status i bezbedan sažetak izlaza. Ako deploy vrati non-zero ili se prekine, odmah pređi na obavezni rollback.

## Server-side post-deploy gate-ovi

Ako deploy vrati zero, bez browsera i fixture podataka potvrdi:

1. marker je regularan non-symlink fajl i sadrži tačno HEAD_SHA;
2. Communications manifest je regularan non-symlink fajl, format 1, commit je HEAD_SHA i njegov SHA-256 odgovara source i runtime Communications tree hash-u;
3. source i runtime Communications tree su byte-identični;
4. sve changed/deleted owned allowlisted putanje iz PREVIOUS_SHA..HEAD_SHA odgovaraju exact HEAD stanju;
5. sva tri package tree root-a i svih 15 kanonskih core root fajlova odgovaraju exact HEAD stanju, bez missing/extra fajlova unutar zaštićenih tree rootova;
6. runtime WordPress verzija je `7.1.2`, DB verzija definisana core-om je `61833`, a read-only DB option `db_version` odgovara očekivanom stanju; ne pokreći upgrade;
7. runtime WPForms paket odgovara exact HEAD stanju;
8. vendor root koji commit diff nije dodirnuo ostao je byte-identičan prestate-u;
9. nijedna putanja van verifikovanog snapshot/deploy plana nije promenjena prema task sentinelima;
10. serverski Git checkout je i dalje clean na exact HEAD-u;
11. efektivno WordPress okruženje je i dalje `staging`, external object cache je false i tri zaštitne runtime funkcije su aktivne;
12. nema mutating SQL-a, HTTP transporta, maila, scheduler/action izvršenja, payment operacije ili produkcijskog pristupa.

Za poslednju runtime proveru dozvoljen je najviše jedan dodatni minimalni kontrolisani bootstrap, sa istim fail-closed transport guardom i redakcijom kao 2.69.2. Ukupan broj WordPress bootstrapa u zadatku: najviše 2.

## Obavezni rollback na neuspeh

Ako deploy ili bilo koji post-deploy gate ne prođe:

1. ne otpuštaj lockove;
2. ne pokušavaj drugi deploy i ne popravljaj fajlove ručno;
3. izvrši tačno jednu gore propisanu `restore-release` komandu;
4. zahtevaj zero exit i `PASS restore-release ...`;
5. potvrdi da je marker byte-exact vraćen na PREVIOUS_SHA;
6. potvrdi da je Communications manifest byte-exact vraćen u prestate ili da je njegovo prethodno odsustvo vraćeno;
7. potvrdi aggregate inventory/hash svih snapshot ledger putanja jednak prestate-u;
8. potvrdi da su newly-created ledger putanje uklonjene, prethodno odsutni roditelji bezbedno očišćeni i unrelated sentineli netaknuti;
9. minimalno potvrdi da staging zaštite ostaju aktivne, bez dodatnog bootstrapa ako su dva već iskorišćena;
10. exact immutable snapshot zadrži netaknut; ne briši ga.

Ako rollback i svi dokazi prođu, rezultat je:

`PARTIAL: DEPLOY_FAILED_TRANSACTIONAL_ROLLBACK_VERIFIED`

Ako restore ili bilo koji rollback dokaz ne prođe, rezultat je:

`FAIL: TRANSACTIONAL_ROLLBACK_INCOMPLETE`

U tom slučaju ne preduzimaj dalje mutacije, zadrži oba locka samo dok prikupljaš minimalan bezbedan dokaz i zatim ih uredno otpusti. Jasno prijavi da staging zahteva ručnu intervenciju.

## Uspešan završetak

PASS je dozvoljen samo ako:

- preflight i obe runtime protection provere prođu;
- exact snapshot je kreiran i potpuno verifikovan;
- jedini `changed` deploy vrati zero;
- svi server-side gate-ovi prođu;
- marker ostane na HEAD_SHA;
- snapshot ostane immutable i nije korišćen rollback;
- oba locka su uredno otpuštena obrnutim redosledom;
- task-private privremeni resursi su uklonjeni;
- produkcijski pristup je 0.

Ne menjaj Git grane posle deploya. Posebno ne mergeuj release u `staging`; to pripada kasnijem zadatku posle E2E verifikacije.

## Izveštaj

Objavi tačno jedan konačni izveštaj preko postojećeg report helpera:

`Zadatak 2.71 — Immutable transactional snapshot i combined staging deploy`

Izveštaj mora navesti:

- rezultat PASS/PARTIAL/FAIL/BLOCKED i tačan reason code;
- remote release HEAD, remote staging HEAD i server checkout HEAD;
- staging realpath i pre/post marker SHA bez tajni;
- lock redosled, acquisition rezultat i release redosled;
- broj WordPress bootstrapa;
- sažetak runtime protections;
- exact snapshot root/key, metadata/manifest verifikaciju i činjenicu da nije obrisan;
- deploy invocation count i exit status;
- sve post-deploy gate rezultate;
- ako je rollback korišćen: restore count, izlaz, aggregate prestate dokaz i marker/manifest dokaz;
- DB/cache mutation count;
- HTTP/mail/scheduler/payment/browser action count;
- Deploy: `YES` samo ako je `changed` komanda zaista pokrenuta;
- Production access: `0`;
- `Production touched: NO`.

Ne stavljaj tajne, konfiguracione vrednosti, SQL tekst, cron argumente, PII ili command arguments procesa u izveštaj.

## Sledeći zadatak — samo definisati

Samo ako 2.71 završi PASS, preporuči:

`Zadatak 2.72 — Guarded staging E2E product journey i release acceptance`

2.72 treba da koristi strogo task-owned fixture podatke, ručni CAPTCHA korak samo ako je neizbežan, kontrolisanu cleanup proceduru i bez produkcije. Ne izvršavaj 2.72 sada.

Posle potvrđene objave konačnog izveštaja — STOP.
