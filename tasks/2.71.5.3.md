# Zadatak 2.71.5.3 — Dijagnostikuj i zatvori staging runtime attestation

Status: READY
Supersedes partial outcome: 2.71.5.2 — `RUNTIME_ATTESTATION_GAP_REMAINS`
Parent specifications: `tasks/2.71.5.md`, `tasks/2.71.5.1.md`, `tasks/2.71.5.2.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.5-production-data-readiness`
Feature HEAD: `2b7aa5208a06270538c1ff237b92b2738bd8fa5b`
Deployed staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj

Završi preostali staging runtime dokaz oblasti 2.71.5. Nemoj ponavljati završene lokalne fixture testove. U jednom izvršenju prvo utvrdi tačnu, bezbedno klasifikovanu fazu neuspeha iz 2.71.5.2, zatim popravi task-private probe ili repo-owned inventar ako dokaz to zahteva i ponovi attestation u istoj SSH transakciji.

PASS je dozvoljen samo kao:

`PASS: PRODUCTION_DATA_READINESS_RUNTIME_ATTESTED`

Samo taj PASS zatvara 2.71.5 i dozvoljava 2.71.6.

## Prihvaćeni dokazi i poznati problem

Prihvati bez ponavljanja lokalne rezultate iz izveštaja 2.71.5.1 (`dd62191935fdfa3a11644832360110d60267ccb4`). Pročitaj izveštaj 2.71.5.2 (`f37fbda2170cac2081ba5adee596fc473a204d00`) i PASS izveštaj 2.71.4.1 (`6abc8138afc9075989390c5450c199927e18bddc`).

Poznate činjenice iz 2.71.5.2:

- jedna SSH transakcija i cleanup su završeni bez staging mutacije;
- Bootstrap A: WP-CLI exit 1, evidence zapisa 0, `UNKNOWN_STDERR`;
- stdout je prazan; stderr SHA-256 je `bcd57a0b752378ccbbeff3b15abe95aecc8801a27bd402abe1c8e6116d4f763b`;
- source identity poređenje nije prošlo za `action_scheduler`, `woocommerce_operational`, `woocommerce_orders` i dodatni CPT/taxonomy registration-source skup;
- marker, server Git, lockovi i task-private cleanup su završeni ispravno;
- feature HEAD nije promenjen.

Ne pretpostavljaj da je neuspeh WP-CLI-ja uzrokovan vendorom, guardom ili WordPressom dok to fazni dokaz ne potvrdi. Ne proglašavaj odsutnu ili hash-različitu komponentu neaktivnom bez dokaza.

## Lokalna priprema bez staging pristupa

Pripremi i testiraj jedan LF-only foreground SSH controller sa trap cleanup-om. On mora imati fazne probe i stabilne reason code-ove najmanje za:

1. pronalaženje izvršnog PHP/WP-CLI entrypointa;
2. PHP startup;
3. učitavanje task-private guard-a;
4. core bootstrap pre MU pluginova;
5. MU hook registraciju;
6. read-only schema attestor;
7. allowlisted regular-plugin registracije;
8. evidence serialization/parsing.

Pre SSH-a moraju proći `bash -n`, `php -l`, parser testovi i lokalne simulacije svih success/failure grana. Testiraj cleanup i obrnuti redosled oslobađanja lockova. Sintaksa ili simulacija nisu završetak zadatka.

Task-private probe sme da proizvede samo allowlisted strukturisani zapis: phase ID, reason code, exit code, evidence count, booleane, brojeve i hash-eve. Zabranjeni su raw SQL, DB konfiguracija/prefix, putanje, URL/IP/email, tokeni, secrets, poslovne vrednosti i vendor/licence vrednosti.

## Jedna SSH transakcija

Pokreni tačno jednu foreground komandu:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

Sve remote radnje moraju biti unutar tog jednog procesa. Nema dodatne SSH veze, background procesa, retry konekcije, deploya, snapshot/restore-a, checkouta, brisanja lock fajlova ili produkcijskog pristupa.

Redosled:

1. jednom nonblocking preuzmi cron-runner lock, pa runtime lock;
2. potvrdi staging realpath, regularan marker, tačan marker, clean server checkout i odsustvo konkurentnog procesa;
3. potvrdi prethodno allowlisted MU/drop-in hash-eve;
4. kreiraj private direktorijum 0700 i fajlove 0600;
5. izvrši faznu dijagnostiku i završni attestation prema budžetu ispod;
6. potvrdi nepromenjene marker/Git/persistent-state fingerprint-e;
7. ukloni sve task-private fajlove;
8. otpusti runtime, pa cron-runner lock.

## Budžet bootstrap-a i popravka u istom procesu

Dozvoljena su najviše tri read-only WordPress pokušaja u istoj SSH transakciji:

- D — minimalni fazni dijagnostički bootstrap koji mora suziti neuspeh na tačnu fazu/reason code;
- A — core + MU schema attestation;
- B — samo nakon A PASS, allowlisted relevantni regularni pluginovi za registracije koje A/source dokaz ne može potvrditi.

D nije dozvola za nasumično eksperimentisanje. Ako D pokaže task-private wrapper/guard/entrypoint grešku, ispravi je u memoriji/private direktorijumu i nastavi na A. Ako pokaže nepoznatu server/vendor grešku, završi fail-closed sa tačnom fazom i stabilnim fingerprintom; ne improvizuj mutaciju.

Za fatal/exception dijagnostiku instaliraj task-private error, exception i shutdown handlere pre svake rizične faze. Oni smeju emitovati samo: tip greške iz allowliste, fazu, numerički code/line bucket i hash normalizovane poruke nakon obaveznog secret/PII/path/URL scrub-a. Ne objavljuj poruku ni redacted excerpt. Time `UNKNOWN_STDERR` bez faze više nije prihvatljiv ishod.

## Source identity odstupanja

U istoj read-only transakciji razreši četiri neuspele source provere pomoću relativnih identifikatora, regular-file booleana i SHA-256; bez apsolutnih putanja i sadržaja.

Za svaki skup odredi tačno jedno:

- `DEPLOYED_SOURCE_MATCH`;
- `DEPLOYED_SOURCE_DIFFERENT` sa relativnim component ID-om i hash-em;
- `DEPLOYED_SOURCE_ABSENT`;
- `SOURCE_CHECK_INCORRECT` uz dokaz da je repo inventar koristio pogrešan path/anchor.

Ako je samo repo inventar netačan, ispravi isključivo `docs/data/` ili `tools/data-readiness/`, lokalno pokreni relevantne generator/parser/fresh-checkout testove, commituj i pushuj istu feature granu. Ako staging zaista nema ili ima drugu launch-relevantnu komponentu, ne instaliraj i ne usklađuj vendor kod u ovom zadatku; vrati precizan BLOCKED/PARTIAL dokaz.

## Fail-closed zaštite

Guard mora pre bootstrap-a blokirati i brojati:

- mutating i unknown SQL pre izvršenja;
- mail, external HTTP, WP-Cron spawn i Action Scheduler dispatch;
- payment/checkout pozive;
- automatic updates;
- persistent object-cache drop-in za task proces, bez menjanja fajla.

Dozvoljeni su samo nužni SELECT/SHOW/DESCRIBE/INFORMATION_SCHEMA upiti. Svaki pokušaj mutacije ili transporta odmah prekida dalji bootstrap i daje odgovarajući FAIL. Ne prikazuj SQL ili argumente.

## Obavezni završni dokaz

Evidence mora potvrditi:

- environment `staging`, WordPress 7.1.5 i DB 61833;
- aktivne mail, cron-recovery i Action Scheduler staging zaštite;
- external object cache false za task proces;
- fizičke tabele, kolone, relevantne indekse i logičke relacije;
- relevantne CPT/taxonomy registracije ili dokazano source-only NOT_APPLICABLE;
- WooCommerce HPOS authority i WPForms storage edition samo kao identifikatore;
- bucket-e `0`, `1–9`, `10–99`, `100+` za dozvoljene namespace-e, bez vrednosti;
- SQL/HTTP/mail/scheduler/payment brojače;
- status svih 17 skupova: `RUNTIME_CONFIRMED`, `SOURCE_CONFIRMED_RUNTIME_NOT_APPLICABLE` ili `UNVERIFIED_RUNTIME` sa razlogom.

PASS zahteva: nijedan launch-relevantan skup nije `UNVERIFIED_RUNTIME`; mutating/unknown SQL i svi transport/mutation brojači su 0; oba locka su pravilno oslobođena; task-private fajlovi su uklonjeni; marker, server Git i persistent-state fingerprint su identični pre/posle.

## Ishodi

Dozvoljeni finalni ishodi:

- `PASS: PRODUCTION_DATA_READINESS_RUNTIME_ATTESTED`
- `PARTIAL: RUNTIME_COMPONENT_PARITY_GAP`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: SERVER_PREFLIGHT_MISMATCH`
- `BLOCKED: DEPLOYED_SOURCE_IDENTITY_MISMATCH`
- `FAIL: RUNTIME_ATTESTATION_MUTATION_ATTEMPT`
- `FAIL: RUNTIME_ATTESTATION_TRANSPORT_ATTEMPT`
- `FAIL: RUNTIME_EVIDENCE_SANITIZATION_FAILED`
- `FAIL: RUNTIME_BOOTSTRAP_<PHASE>_<CLASS>`

Nije dozvoljen generički `UNKNOWN_STDERR`, `UNVERIFIED_RUNTIME_BOOTSTRAP` ili prekid posle lokalne pripreme ako preflight nije otkrio propisani blocker.

## Git, izveštaj i stop uslov

Ako repo-owned korekcija nije potrebna, feature HEAD ostaje `2b7aa5208a06270538c1ff237b92b2738bd8fa5b`. Ako je korekcija inventara potrebna, menjaj samo `docs/data/` ili `tools/data-readiness/`, izvrši relevantne offline/fresh-checkout testove, commituj i pushuj samo istu feature granu i potvrdi udaljeni HEAD/čist tree.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.5.3 — Dijagnostikuj i zatvori staging runtime attestation`

Izveštaj mora sadržati rezultat/reason code, feature HEAD pre/posle, SSH count 1, D/A/B count i rezultate, lock redosled, četiri source-identity ishoda, svih 17 statusa, dozvoljene runtime identifikatore i brojače, samo hash/fazu/klasu dijagnostike, marker/Git/persistent-state/task-private pre/post, `Deploy: NO`, `Production access: 0`, `Production touched: NO`.

Posle potvrđene objave izveštaja — STOP. Ne pokreći 2.71.6 i ne integriši feature granu. Samo `PASS: PRODUCTION_DATA_READINESS_RUNTIME_ATTESTED` zatvara 2.71.5.
