# Zadatak 2.71.1 — Ukloni tačno dve stale worktree registracije i ponovi transakcioni staging deploy

Status: READY
Supersedes blocked execution: 2.71 — BLOCKED: PREFLIGHT_MISMATCH
Staging baseline / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Release branch: feature/task-2.70-transactional-staging-rollback
Release HEAD / HEAD_SHA: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Production: FORBIDDEN
Risk class: CONTROLLED_STAGING_MUTATION
Mutation class: EXACT_STALE_GIT_METADATA_CLEANUP_THEN_ONE_TRANSACTIONAL_DEPLOY
Browser/fixture journey: FORBIDDEN
Time budget: 60 minutes

## Cilj

Zadatak 2.71 nije započeo lockove, WordPress bootstrap, snapshot ili deploy. Jedina blokada bile su dve stare Git worktree registracije čije putanje i gitdir ciljevi više ne postoje.

Bezbedno ukloni isključivo te dve stale registracije standardnim Git worktree prune mehanizmom, potvrdi da je serverski repozitorijum normalan i zatim izvrši kompletan Zadatak 2.71 od početka.

Uspešan rezultat:

`PASS: STALE_WORKTREE_METADATA_CLEANED_AND_TRANSACTIONAL_DEPLOY_VERIFIED`

## Obavezni kontekst

Pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_WORKFLOW.md`;
- `CODEX_HOST_RESILIENCE.md`;
- `STAGING_MUTATION_POLICY.md`;
- `STAGING_DEFINITION_OF_DONE.md`;
- `tasks/2.71.md` sa grane `codex-tasks`;
- konačni izveštaj 2.70;
- konačni izveštaj 2.71, `reports/20261129T075817Z-zadatak-2_71.md` sa grane `codex-reports`;
- aktuelni `deployment/deploy-staging.sh` na exact release HEAD-u.

Sve bezbednosne, lock, snapshot, deploy, rollback, runtime, reporting i production zabrane iz 2.71 ostaju obavezne. Ovaj dokument menja samo preflight pravilo za dve eksplicitno navedene stale worktree registracije i naziv konačnog zadatka/rezultata.

## Očekivano početno stanje

Pre bilo kakve mutacije potvrdi:

- remote release HEAD je `2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
- remote `staging` je `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
- primary server checkout je čist, non-bare i trenutno na `1da38e2cb4d53e1f4356d6454248b9a276c2c6fa`, grana `feature/task-2.68-wp-7.1.2-release-preparation`;
- `core.sparseCheckout` nije konfigurisan;
- staging marker je regularan non-symlink fajl i sadrži PREVIOUS_SHA;
- nema Git/rsync/deploy/core-update konkurentnog procesa u okviru naloga;
- izveštaj 2.71 potvrđuje snapshot count 0, deploy count 0, restore count 0 i WordPress bootstrap count 0.

Ako se serverski checkout, marker, remote reference ili procesno stanje razlikuje, završi:

`BLOCKED: STATE_CHANGED_SINCE_2_71`

Ne pokušavaj cleanup ili deploy.

## Tačno dozvoljeni stale worktree zapisi

Dozvoljeni su samo sledeći prunable zapisi:

1. `/tmp/raspitajse-task-2.49-report-fix.fE8qkX` na `f43ca1637b008837459bda8d3ae11fd4ccdc70fa`;
2. `/tmp/raspitajse-task-2.51.2-report-repair.GRTQwe` na `f082ca22fa1f3d22de481cc139796c96c5266bee`.

Za svaki potvrdi:

- `git worktree list --porcelain` ga označava kao prunable;
- worktree filesystem putanja ne postoji ni kao fajl, direktorijum ili symlink;
- njegov navedeni gitdir cilj ne postoji ni kao fajl, direktorijum ili symlink;
- commit u registraciji odgovara tačno navedenom SHA-u;
- nije primary worktree;
- nijedan proces ne koristi tu putanju.

Ne prati symlinkove i ne prikazuj command arguments procesa.

## Dry-run gate

Iz serverskog repozitorijuma pokreni samo standardni read-only Git dry-run:

`git worktree prune --dry-run --verbose --expire now`

Normalizovani dry-run skup mora sadržati tačno dve gore navedene stale registracije i ništa drugo.

Ako dry-run predlaže primary checkout, treću registraciju, drugačiju putanju ili drugačiji razlog, završi:

`BLOCKED: WORKTREE_PRUNE_SCOPE_MISMATCH`

Bez mutacije.

## Jedina dozvoljena Git metadata mutacija

Ako svi gate-ovi prođu, izvrši tačno jednom:

`git worktree prune --verbose --expire now`

Zabranjeno je:

- `rm`, `rmdir` ili ručno menjanje `.git/worktrees`;
- `git worktree remove` za bilo koju putanju;
- reset, clean, gc, repack ili force operacija;
- brisanje stvarnog worktree direktorijuma;
- menjanje Git konfiguracije;
- uklanjanje bilo čega van ta dva već nepostojeća stale zapisa.

Posle prune-a potvrdi:

- obe stale registracije više nisu u `git worktree list --porcelain`;
- ostao je samo očekivani primary worktree;
- primary checkout HEAD, grana, status i svi tracked/untracked fajlovi nisu promenjeni;
- `git fsck --full` prolazi;
- ponovljeni prune dry-run nema izlaz.

Ako cleanup verifikacija ne prođe, završi:

`FAIL: STALE_WORKTREE_METADATA_CLEANUP_INCOMPLETE`

Ne nastavljaj na staging deploy.

## Nastavak Zadatka 2.71

Tek posle potpunog cleanup dokaza izvrši ceo `tasks/2.71.md` od odeljka „Preflight — bez mutacije” nadalje, bez preskakanja.

Posebno ostaje obavezno:

1. ponoviti ceo preflight posle cleanup-a;
2. preuzeti nonblocking lockove redom cron-runner pa runtime i držati ih do konačnog ishoda;
3. potvrditi runtime zaštite metodologijom 2.69.2;
4. checkoutovati exact remote release HEAD uz clean tree;
5. napraviti tačno jedan exact commit-pair `snapshot-release`;
6. potpuno verifikovati immutable snapshot pre deploya;
7. izvršiti tačno jedan `changed` deploy;
8. pokrenuti samo server-side read-only gate-ove;
9. na bilo kom deploy/gate neuspehu, pod istim lockovima, izvršiti tačno jedan exact `restore-release`;
10. dokazati aggregate prestate, marker i Communications manifest posle rollbacka;
11. otpustiti lockove obrnutim redosledom;
12. ne pristupati produkciji.

Ne koristi cleanup kao razlog za ublažavanje bilo kog uslova iz 2.71. Snapshot, deploy i restore interfejsi i tačni SHA-evi ostaju identični.

## Ishodi

PASS samo ako cleanup i kompletan staging deploy sa svim gate-ovima prođu:

`PASS: STALE_WORKTREE_METADATA_CLEANED_AND_TRANSACTIONAL_DEPLOY_VERIFIED`

Ako cleanup prođe, ali pre snapshot/deploya nastane nova bezbednosna blokada:

`BLOCKED: POST_CLEANUP_PREFLIGHT_MISMATCH`

Ako je snapshot kreiran, a deploy/gate ne prođe i rollback je kompletno potvrđen:

`PARTIAL: DEPLOY_FAILED_TRANSACTIONAL_ROLLBACK_VERIFIED`

Ako rollback nije kompletan:

`FAIL: TRANSACTIONAL_ROLLBACK_INCOMPLETE`

Nema drugog deploy pokušaja, `full` deploya, ručne popravke ili brisanja immutable snapshota.

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.1 — Ukloni tačno dve stale worktree registracije i ponovi transakcioni staging deploy`

Pored svih obaveznih stavki iz 2.71, izveštaj mora sadržati:

- početni worktree inventory;
- proveru da obe filesystem i gitdir putanje nisu postojale;
- tačan dry-run skup;
- prune invocation count;
- post-prune worktree inventory;
- potvrdu nepromenjenog primary checkouta;
- `git fsck --full` rezultat;
- ponovljeni prazan prune dry-run;
- snapshot/deploy/restore invocation counts;
- produkcijski pristup 0 i `Production touched: NO`.

Ne objavljuj tajne, PII, konfiguracione vrednosti, SQL tekst, cron argumente ili process command arguments.

## Sledeći zadatak — samo definisati

Samo ako 2.71.1 završi PASS, preporuči:

`Zadatak 2.72 — Guarded staging E2E product journey i release acceptance`

Ne izvršavaj 2.72 sada. Posle potvrđene objave konačnog izveštaja — STOP.
