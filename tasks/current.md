# Zadatak 2.71.5.4 — Zatvori data-readiness bez mutirajućeg WordPress bootstrap-a

Status: READY
Supersedes failed outcome: 2.71.5.3 — `RUNTIME_ATTESTATION_MUTATION_ATTEMPT`
Parent specifications: `tasks/2.71.5.md`, `tasks/2.71.5.1.md`, `tasks/2.71.5.2.md`, `tasks/2.71.5.3.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.5-production-data-readiness`
Feature HEAD: `2b7aa5208a06270538c1ff237b92b2738bd8fa5b`
Deployed staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj i korekcija granice

Zatvori oblast 2.71.5 dokazom da su proizvodni skupovi podataka, veze, lifecycle, sanitizovani fixture-i i fizička staging šema spremni za narednu parity oblast — bez punog WordPress/MU/vendor bootstrap-a koji pokušava upis.

Zadatak 2.71.5.3 je dokazao dve važne činjenice:

1. core + MU bootstrap pokušava jedan mutirajući SQL upit u fazi `MU_HOOKS`; guard ga je blokirao pre izvršenja;
2. staging marker koristi drugačije WooCommerce/Action Scheduler source bajtove od release-candidate feature grane.

Ovo nije dozvola za upis niti za vendor usklađivanje. Vendor verzije, licence, aktivacija i konačni configuration parity pripadaju objedinjeno oblasti 2.71.6. U 2.71.5 treba dokazati podatkovni model i bezbedno preneti poznate vendor razlike kao obavezni ulaz 2.71.6.

Traženi uspešan ishod je:

`PASS: PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED`

Taj PASS zatvara 2.71.5 i dozvoljava 2.71.6. Ne sme tvrditi da je vendor/configuration parity već prošao.

## Obavezni izvori i prihvaćeni dokazi

Pročitaj roditeljske taskove i izveštaje:

- 2.71.5.1: `dd62191935fdfa3a11644832360110d60267ccb4`;
- 2.71.5.2: `f37fbda2170cac2081ba5adee596fc473a204d00`;
- 2.71.5.3: `350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3`;
- 2.71.4.1 PASS: `6abc8138afc9075989390c5450c199927e18bddc`.

Prihvati bez ponavljanja lokalni fixture/inventory/fresh-checkout dokaz 2.71.5.1. Prihvati runtime environment/WP/DB/protection dokaz 2.71.4.1 samo ako u novoj transakciji staging marker, server HEAD, clean state i svi relevantni protection/MU/drop-in hash-evi tačno odgovaraju dokazanim vrednostima. U suprotnom fail-closed.

Prihvati iz 2.71.5.3 da je pokušaj upisa blokiran i da nije izvršen. Ne pokreći isti full core+MU bootstrap ponovo.

## Lokalna implementacija

Pre SSH-a koriguj repo-owned data-readiness model tako da jasno razdvoji:

- `candidate_source_hash` — source na feature grani;
- `deployed_source_hash` — source na potvrđenom staging markeru;
- `runtime_schema_observation` — fizička read-only šema;
- `parity_status` — `MATCH`, `DIFFERENT_HANDOFF_2_71_6`, `ABSENT_HANDOFF_2_71_6` ili `NOT_APPLICABLE`;
- `data_readiness_status` — nezavisan od vendor byte parity-ja.

Za četiri poznata različita source skupa zabeleži `DIFFERENT_HANDOFF_2_71_6`; ne kopiraj vendor fajlove i ne menjaj njihov kod. Inventar mora objasniti da byte mismatch ne dokazuje ni aktivaciju ni nekompatibilnost, ali zahteva zatvaranje u 2.71.6.

Dodaj trajni, repo-owned read-only schema attestor koji:

- ne učitava teme, regularne pluginove ni MU pluginove;
- koristi minimalni WordPress/config DB bootstrap ili ekvivalentan postojeći read-only interfejs;
- izvršava samo eksplicitno generisane `SELECT`, `SHOW`, `DESCRIBE` i `INFORMATION_SCHEMA` upite;
- odbija svaki mutating, multi-statement, comment-obfuscated ili unknown SQL pre izvršenja;
- nikad ne prikazuje konekcione vrednosti, prefix, SQL tekst, poslovne vrednosti ili exact business-row counts;
- vraća samo model ID, prisustvo šeme, kolone/indekse/relacije, režimske identifikatore gde su fizički dokazivi, bucket-e i hash strukturisanog dokaza;
- može da radi sa candidate i deployed source manifestom bez zahteva da su hash-evi jednaki.

Dodaj offline testove za svih 17 skupova, uključujući: potpuna šema, odsutna tabela/kolona/index, candidate/deployed mismatch handoff, SQL allowlist/rejection, PII/secret sanitizer, determinističan JSON, neuspešan/dupli evidence zapis i čist cleanup.

Pokreni postojeće 2.71.5 fixture/regresione testove samo u meri potrebnoj da potvrdiš korekciju modela i attestor. Obavezni su lint/syntax, generator/inventory testovi, realni izolovani DB schema test i fresh-checkout ponavljanje nove suite. Nema mreže tokom testova.

## Jedna read-only staging transakcija

Tek posle lokalnog PASS-a pokreni tačno jednu foreground invokaciju:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

Jedan controller, jedna veza, bez background procesa i bez druge SSH veze. U istom procesu:

1. jednom nonblocking preuzmi cron-runner lock, pa runtime lock;
2. potvrdi staging realpath, regularan marker, tačan marker, clean server HEAD i odsustvo konkurentnog procesa;
3. potvrdi protection/MU/drop-in hash-eve potrebne da bi se ponovo koristio 2.71.4.1 dokaz;
4. potvrdi četiri poznata deployed source hash skupa relativnim component ID-jevima;
5. pokreni samo novi minimalni read-only schema attestor — bez punog WordPress/MU/vendor bootstrap-a;
6. proizvedi tačno jedan sanitizovani evidence zapis;
7. potvrdi pre/post marker, Git, protection/source fingerprint i DB read-only fingerprint gde je bezbedno moguće;
8. ukloni sve task-private fajlove;
9. otpusti runtime, pa cron-runner lock.

Zabranjeni su deploy, snapshot/restore, checkout, update, cron/queue runner, mail/HTTP/payment, fixture import/cleanup na stagingu, business mutation, brisanje lock fajlova i produkcijski pristup.

## Posebna dijagnostika blokiranog MU upisa

Bez pokretanja novog full bootstrap-a, lokalno analiziraj candidate/deployed source i prethodni strukturisani dokaz da odrediš najviše što se može dokazati o blokiranom pokušaju. Ako je za klasifikaciju potreban staging source, dozvoljeno je u istoj SSH transakciji read-only pretražiti samo relativne allowlisted MU/core fajlove i izneti component/function ID i source hash — bez sadržaja, putanja van relativnog repo ID-a ili poslovnih podataka.

Klasifikuj kao jedno od:

- `BOOTSTRAP_METADATA_WRITE_ATTEMPT`;
- `CACHE_OR_CRON_WRITE_ATTEMPT`;
- `VENDOR_SCHEMA_MIGRATION_ATTEMPT`;
- `BUSINESS_DATA_WRITE_ATTEMPT`;
- `UNRESOLVED_WRITE_ATTEMPT`.

Ova klasifikacija je obavezni handoff u 2.71.6. Nije uslov da se upit izvrši, emulira ili ponovi. Zabranjeno je dozvoliti ili sintetički vratiti rezultat mutirajućeg upita u ovom zadatku.

## Obavezni podatkovni dokaz

Za svih 17 skupova iz inventara izveštaj mora imati:

- candidate source status;
- deployed source status;
- fizičku table/column/index/relation observaciju ili dokazani `NOT_APPLICABLE`;
- lifecycle/retention/anonymization/cleanup status iz prihvaćenog lokalnog dokaza;
- data-readiness status;
- parity handoff status.

Launch-relevantni skup ne sme ostati `UNVERIFIED_DATA_READINESS` za PASS. `DIFFERENT_HANDOFF_2_71_6` je dozvoljen samo u parity koloni kada je fizička šema dovoljno dokazana za data-readiness; ne predstavlja vendor PASS.

Potvrdi bez poslovnih vrednosti:

- staging environment i WP/DB identitet preko nepromenjenog 2.71.4.1 dokaza plus tekuće marker/hash vezivanje;
- fizičke tabele, kolone, primarne/unique indekse i postojeće fizičke relacije;
- HPOS/WPForms storage režim samo ako je fizički dokaziv bez plugin bootstrap-a; inače precizan `PARITY_HANDOFF_2_71_6`, ne izmišljeni runtime status;
- namespace bucket-e `0`, `1–9`, `10–99`, `100+`, bez vrednosti;
- SQL read/mutating/unknown brojače; mutating i unknown moraju biti 0;
- HTTP/mail/scheduler/payment pozive 0 na nivou task procesa.

## Dozvoljeni ishodi

- `PASS: PRODUCTION_DATA_READINESS_ATTESTED_PARITY_HANDOFF_RECORDED`
- `PARTIAL: DATA_SCHEMA_GAP_REMAINS`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: SERVER_PREFLIGHT_MISMATCH`
- `FAIL: READ_ONLY_ATTESTOR_MUTATION_ATTEMPT`
- `FAIL: READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT`
- `FAIL: EVIDENCE_SANITIZATION_FAILED`

Nemoj vratiti generički bootstrap blocker: full WordPress/MU bootstrap je izričito van ovog korektivnog zadatka. Vendor/source razlika sama po sebi nije FAIL 2.71.5; mora biti zabeležen handoff 2.71.6.

## Git, publikacija i stop

Menjaj samo `docs/data/` i `tools/data-readiness/`. Commituj i pushuj istu feature granu tek kada lokalni i fresh-checkout testovi prođu. Potvrdi udaljeni HEAD i čist tree. Ne integriši granu i ne menjaj staging/main.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.5.4 — Zatvori data-readiness bez mutirajućeg WordPress bootstrap-a`

Izveštaj mora navesti rezultat/reason code, feature HEAD pre/posle, tačne promenjene fajlove, lokalne/fresh-checkout testove, SSH count 1, lock redosled, marker/hash vezivanje prihvaćenog 2.71.4.1 dokaza, klasifikaciju blokiranog MU upisa, svih 17 data/parity statusa, SQL/transport brojače, source handoff listu, pre/post invarijante, `Deploy: NO`, `Production access: 0`, `Production touched: NO`.

Posle potvrđene objave izveštaja — STOP. Samo navedeni PASS zatvara 2.71.5 i dozvoljava objedinjeni Zadatak 2.71.6.
