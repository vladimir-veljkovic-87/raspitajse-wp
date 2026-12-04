# Zadatak 2.71.5.5 — Razreši preflight i izvrši završni read-only schema attestation

Status: READY
Supersedes partial outcome: 2.71.5.4 — `BLOCKED: SERVER_PREFLIGHT_MISMATCH`
Parent specifications: `tasks/2.71.5.md` do `tasks/2.71.5.4.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.5-production-data-readiness`
Feature HEAD: `7d036ed1f27e5f28dc2cf412940e564814e075e8`
Expected deployed staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj

Zatvori poslednji operativni gap oblasti 2.71.5. Ne razvijaj ponovo inventar, fixture sistem ni schema attestor. Lokalna implementacija na feature HEAD-u `7d036ed1…` i njeni offline/fresh-checkout testovi su prihvaćeni kao PASS.

Prethodni pokušaj je stao pre attestor-a jer je controller spojio više bezbednosnih uslova u jedan `SERVER_PREFLIGHT_MISMATCH`. Ovaj zadatak mora:

1. bez otkrivanja tajni izneti rezultat svakog preflight predikata;
2. razlikovati stvarni safety blocker od već poznatog vendor parity handoff-a;
3. kada nema safety blocker-a, u istoj SSH transakciji pokrenuti postojeći read-only schema attestor;
4. objaviti konačni rezultat.

Traženi PASS ostaje:

`PASS: PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED`

Samo taj PASS zatvara 2.71.5 i dozvoljava objedinjeni 2.71.6.

## Prihvaćeni dokaz

Pročitaj izveštaje:

- 2.71.5.1 `dd62191935fdfa3a11644832360110d60267ccb4`;
- 2.71.5.3 `350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3`;
- 2.71.5.4 `e3178ccfd4d36ad20c3e8bef8430220b8f3c20ae`;
- 2.71.4.1 `6abc8138afc9075989390c5450c199927e18bddc`.

Prihvati lokalne rezultate 2.71.5.4: schema attestor, svih 17 ugovora, SQL allowlist/rejection, sanitizer, realni izolovani MariaDB test, fixture regresije i fresh-checkout suite su PASS. Ne ponavljaj punu suite; pokreni samo lint/syntax/parser/controller simulacije potrebne za izmenjeni wrapper.

Feature HEAD `7d036ed1…` je udaljeno potvrđen i čist. Repo-owned source menjaj samo ako controller/parser ima stvarni nedostatak. U suprotnom feature HEAD mora ostati isti.

## Obavezna korekcija preflight dokaza

Lokalno pripremi novu verziju jednog foreground controller-a. Pre bilo kakvog SSH-a mora proći `bash -n`, LF provera, JSON/parser test i simulacije svakog predikata i cleanup puta.

Controller mora u jednoj sanitizovanoj JSON evidenciji imati sledeće zasebne statuse:

- `staging_realpath_match`;
- `marker_regular`;
- `marker_match`;
- `server_head_match`;
- `server_tree_clean`;
- `concurrent_process_absent`;
- `mu_inventory_match`;
- `dropin_inventory_match`;
- `protection_fingerprint_match`;
- `known_deployed_source_revalidated`;
- `unknown_component_absent`;
- `locks_acquired`;
- `attestor_started`;
- `attestor_count`;
- `task_private_removed`;
- `locks_released`.

Dozvoljeni su samo boolean, reason code, count i SHA-256. Ne prikazuj apsolutne putanje, procese/argumente, konfiguraciju, korisnička imena, URL/IP, SQL, DB prefix, poslovne vrednosti ili tajne.

Zbirni `SERVER_PREFLIGHT_MISMATCH` bez pojedinačnog failing predicate-a više nije dozvoljen.

## Razlikovanje safety blockera i parity handoff-a

Odmah STOP/BLOCKED zahtevaju:

- pogrešan realpath;
- marker nije regularan ili nije očekivani marker;
- server HEAD ne odgovara markeru ili tree nije čist;
- lock busy;
- konkurentni Git/rsync/WP/PHP proces;
- nepoznat MU/drop-in/protection fajl;
- promenjen hash staging zaštite u odnosu na prihvaćeni dokaz;
- nevalidan ili nesanitizovan evidence zapis.

Sledeće nije safety blocker za 2.71.5 i mora biti `PARITY_HANDOFF_2_71_6`, pod uslovom da su relativni component ID i hash bezbedno potvrđeni:

- već poznate candidate/deployed razlike za Action Scheduler;
- WooCommerce operational/orders/registration source razlike;
- HPOS authority ili WPForms edition koji nisu dokazivi bez vendor bootstrap-a;
- prethodni `UNRESOLVED_WRITE_ATTEMPT` iz MU bootstrap-a.

Nemoj zahtevati byte jednakost candidate i deployed vendor fajlova kao preduslov za read-only fizičku schema proveru. Nemoj menjati, instalirati ili aktivirati vendor kod.

Ako je 2.71.5.4 preflight pogrešno tretirao poznati parity mismatch kao safety mismatch, ispravi samo task-private controller. Ako repo-owned controller/parser sadrži isto pogrešno pravilo, ispravi minimalno u `tools/data-readiness/`, pokreni relevantne testove, commituj i pushuj istu feature granu.

## Jedna SSH transakcija

Posle lokalnih provera pokreni tačno jednu foreground invokaciju:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

U istom procesu:

1. jednom nonblocking preuzmi cron-runner lock, zatim runtime lock;
2. izračunaj i emituj pojedinačne preflight statuse;
3. ako postoji safety blocker, ne pokreći attestor i vrati tačan reason code/predicate;
4. ako postoje samo poznate parity razlike, zabeleži handoff i nastavi;
5. kreiraj task-private direktorijum 0700/fajlove 0600;
6. pokreni tačno jednom postojeći minimalni read-only schema attestor sa feature HEAD-a;
7. zahtevaj tačno jedan sanitizovani evidence zapis;
8. potvrdi marker, Git, protection/source fingerprint i DB read-only invarijante pre/posle;
9. ukloni sve task-private fajlove;
10. otpusti runtime, zatim cron-runner lock.

Nema druge SSH veze, background procesa, retry konekcije, full WordPress/MU/vendor bootstrap-a, deploya, snapshot/restore-a, checkouta, cron/queue runner-a, fixture importa/cleanup-a na stagingu, mail/HTTP/payment poziva ili produkcijskog pristupa.

## Završni schema dokaz

Postojeći attestor mora potvrditi svih 17 modela. Za svaki navedi:

- candidate source status;
- tekući deployed source status;
- table/column/index/relation observaciju ili dokazani `NOT_APPLICABLE`;
- data-readiness status;
- parity disposition.

PASS zahteva:

- nijedan launch-relevantan model nije `UNVERIFIED_DATA_READINESS`;
- mutating SQL 0 i unknown SQL 0;
- task HTTP/mail/scheduler/payment 0;
- tačno jedan validan evidence zapis;
- pre/post marker, server Git, protection/source fingerprint i dostupne DB read-only invarijante nepromenjene;
- task-private cleanup i oba locka oslobođena obrnutim redosledom.

Poznati vendor mismatch sme ostati samo kao `DIFFERENT_HANDOFF_2_71_6`; to nije vendor parity PASS. HPOS/WPForms i blokirani MU write klasifikuj kao 2.71.6 handoff kada nisu fizički dokazivi read-only attestorom.

## Dozvoljeni ishodi

- `PASS: PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED`
- `PARTIAL: DATA_SCHEMA_GAP_REMAINS`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: PREFLIGHT_<PREDICATE>`
- `FAIL: READ_ONLY_ATTESTOR_MUTATION_ATTEMPT`
- `FAIL: READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT`
- `FAIL: EVIDENCE_SANITIZATION_FAILED`

Ne vraćaj generički `SERVER_PREFLIGHT_MISMATCH`. Ne završavaj posle lokalne pripreme ako nijedan eksplicitni blocker nije potvrđen.

## Git i publikacija

Ako nema repo-owned korekcije, ne pravi source commit i ostavi HEAD `7d036ed1…`. Ako je minimalna korekcija potrebna, menjaj samo `docs/data/` ili `tools/data-readiness/`, izvrši relevantne offline i fresh-checkout testove, commituj/pushuj istu feature granu i potvrdi remote HEAD/čist tree.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.5.5 — Razreši preflight i izvrši završni read-only schema attestation`

Izveštaj mora sadržati rezultat/reason code, feature HEAD pre/posle, pojedinačne preflight statuse, SSH/attestor count, lock redosled, svih 17 data/parity statusa, SQL/transport brojače, parity handoff listu, pre/post invarijante, `Deploy: NO`, `Production access: 0`, `Production touched: NO`.

Posle potvrđene objave izveštaja — STOP. Ne pokreći 2.71.6. Samo navedeni PASS zatvara 2.71.5.
