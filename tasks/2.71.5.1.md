# Zadatak 2.71.5.1 — Implementiraj i završi Production-data readiness

Status: READY
Supersedes unfinished execution: 2.71.5 — preflight only, no implementation
Parent specification: `tasks/2.71.5.md`
Required outcome: END_TO_END_THIS_EXECUTION
Base/release HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Target branch: `feature/task-2.71.5-production-data-readiness`
Current staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Nalog

Nastavi i završi ceo Zadatak 2.71.5 sada. Prethodno izvršenje je završilo samo lokalni preflight i nije pronašlo safety blocker. To nije prihvatljiv završni ishod.

Pročitaj `tasks/2.71.5.md` i izvrši njegov kompletan scope. Ovaj korektivni zadatak ne smanjuje acceptance kriterijume; menja samo izvršni zahtev: posle preflighta moraš preći na implementaciju i nastaviti do konačnog rezultata.

Ne završavaj ponovo porukom da:

- implementacija nije započeta;
- testovi nisu pokrenuti;
- staging nije proveren;
- zadatak nije završen;
- potreban je novi zadatak;
- obim je veliki.

To su statusi rada, ne konačni ishodi. Koristi commentary za napredak i nastavi rad u istoj sesiji.

## Prihvaćeno početno stanje

Prihvati kao već provereno:

- pročitan je task sa revizije `bcd24677dfba7627c19c92395ab56bce006f5980`;
- checkout je bio čist;
- base HEAD je tačan;
- implementacija, testovi, SSH, staging mutacije, push i izveštaj su bili 0;
- safety blocker nije pronađen;
- staging i produkcija nisu pristupani.

Ne troši novu fazu samo na ponavljanje tih činjenica. Kratko osveži remote refs i nastavi. Ako se stanje od tada stvarno promenilo, prijavi samo tačan propisani blocker sa dokazom.

## Obavezno izvršenje

U ovom izvršenju moraš:

1. kreirati ili nastaviti `feature/task-2.71.5-production-data-readiness` iz tačnog base HEAD-a;
2. iz izvornog koda izvesti i dokumentovati inventar podatkovnog modela;
3. dodati mašinski čitljiv manifest sa stabilnim redosledom;
4. implementirati deterministički task-owned fixture alat sa `plan/import/verify/cleanup` ponašanjem;
5. obuhvatiti candidate, employer, desired positions, jobs, applications, messages, package/entitlement i bezbedne attachment slučajeve iz roditeljskog taska;
6. implementirati fail-closed environment, namespace, PII/secret i non-task deletion zaštite;
7. napraviti disposable DB/WordPress harness;
8. izvršiti prvi import + verify;
9. izvršiti drugi import i dokazati idempotenciju;
10. izvršiti injected-failure rollback/resume slučaj;
11. izvršiti cleanup i dokazati jednak pre/post aggregate fingerprint;
12. ponoviti finalni harness iz svežeg checkouta;
13. tek potom izvršiti najviše jednu propisanu read-only staging SSH proveru;
14. commitovati i pushovati samo ciljnu feature granu;
15. objaviti i udaljeno potvrditi tačno jedan konačni izveštaj.

Ako za implementaciju postoji više bezbednih pristupa, izaberi najmanji repo-native pristup koji ispunjava sve kriterijume. Ne traži od korisnika da bira nazive fajlova, interne klase, strukturu JSON-a, Docker image ili detalje harnessa.

## Lokalno okruženje

- Docker je preferiran, ali nije jedini dozvoljeni pristup.
- Ako nedostaje image ili paket, prvo proveri postojeće lokalne resurse i dozvoljenu mrežu.
- Ako Docker zaista nije upotrebljiv, koristi disposable lokalni MariaDB/MySQL i PHP runtime.
- Ako jedan test alat nije instaliran, zameni ga ekvivalentnom proverom i dokumentuj zamenu.
- Nedostatak preferiranog alata nije blocker dok postoji bezbedna ekvivalentna realizacija.
- Test runtime mora biti bez mrežnog izlaza tokom fixture operacija.

Ne koristi stub-only test kao jedini dokaz: najmanje jedan kompletan prolaz mora koristiti stvarnu kompatibilnu bazu i WordPress data API/runtime.

## Staging granica

Staging provera ostaje read-only i izvršava se samo kada su implementacija i svi lokalni testovi završeni.

- najviše jedan foreground SSH;
- cron-runner pa runtime `flock -n`, oslobađanje obrnutim redosledom;
- potvrdi marker i staging environment;
- najviše jedan guarded bootstrap;
- dozvoljeni su samo schema/table/type identifikatori i aggregate opsezi;
- poslovne vrednosti, PII, option/meta vrednosti, cron argumenti, konfiguracija, SQL tekst i tajne ne smeju se čitati niti prikazivati;
- DB/cache/filesystem poslovne mutacije 0;
- mail/HTTP/scheduler/payment transport 0;
- task-private probe mora biti uklonjen u istoj sesiji;
- nema druge SSH veze i nema deploya.

Nemogućnost potvrde pojedinog modela bez čitanja vrednosti beleži se kao `UNVERIFIED_RUNTIME` i vodi u dozvoljeni PARTIAL samo ako su implementacija i lokalni testovi kompletni.

## Završni gate

Pre push-a zahtevaj:

- kompletan inventar i validan stabilni JSON;
- stvarnu DB/WordPress import probu;
- dva puna fixture harness prolaza;
- idempotentni drugi import;
- failure rollback/resume PASS;
- corrupted/wrong namespace rejection PASS;
- non-task cleanup rejection PASS;
- PII/secret linter pozitivni i negativni test PASS;
- cleanup i pre/post fingerprint equality PASS;
- fokusirane product regresije PASS;
- `git diff --check`, Bash/PHP/JSON lint PASS;
- fresh-checkout finalni harness PASS;
- stvarni spoljni transporti 0;
- finalni working tree čist posle commit-a.

## Jedini dozvoljeni konačni ishodi

- `PASS: PRODUCTION_DATA_READINESS_FOUNDATION_VERIFIED`
- `PARTIAL: SOURCE_INVENTORY_COMPLETE_RUNTIME_GAP_DOCUMENTED` — samo pod uslovima iz roditeljskog taska
- `BLOCKED: BASE_OR_REMOTE_STATE_CHANGED`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `FAIL: FIXTURE_INTEGRITY_OR_CLEANUP_FAILED`
- `FAIL: PII_OR_NON_TASK_MUTATION_DETECTED`

Ako implementacioni ili test gate padne, prvo ga ispravi i ponovi relevantne provere. Nemoj običan popravljiv razvojni kvar pretvarati u BLOCKED.

## Izveštaj

Konačni izveštaj mora ispuniti sva polja iz `tasks/2.71.5.md` i jasno navesti:

- finalni reason code;
- base/final/remote SHA;
- implementirane fajlove i interfejs;
- inventarisane skupove bez vrednosti;
- fixture količine i seed;
- oba importa, idempotenciju, injected failure, verify i cleanup;
- pre/post fingerprint rezultat;
- PII/secret i non-task zaštite;
- staging SSH/bootstrap/lock/mutation/transport brojače;
- Deploy: NO;
- Production access: 0;
- Production touched: NO.

Posle potvrđenog push-a feature grane i objave izveštaja — STOP. Ne pokreći 2.71.6.
