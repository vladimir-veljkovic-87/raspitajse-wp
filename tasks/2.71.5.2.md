# Zadatak 2.71.5.2 — Zatvori staging runtime schema attestation

Status: READY
Supersedes partial outcome: 2.71.5.1 — `SOURCE_INVENTORY_COMPLETE_RUNTIME_GAP_DOCUMENTED`
Parent specifications: `tasks/2.71.5.md`, `tasks/2.71.5.1.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.5-production-data-readiness`
Feature HEAD: `2b7aa5208a06270538c1ff237b92b2738bd8fa5b`
Deployed staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Remote `origin/staging` ref may remain: `f6093c11d71ddc175ebf83fc69453c20aaca5239`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj

Zatvori jedini preostali gap Zadatka 2.71.5: bezbedno pribavi sanitizovani staging runtime dokaz za podatkovni model i objavi konačni PASS ili tačan fail-closed rezultat.

Lokalna implementacija 2.71.5.1 je završena i prihvaćena kao dokaz:

- inventar i fixture alat su kompletni;
- dva realna WordPress/MariaDB prolaza su PASS;
- import, verify, idempotencija, failure rollback/resume i cleanup su PASS;
- pre/post fingerprint je jednak;
- PII/secret i non-task zaštite su PASS;
- fresh-checkout testovi su PASS;
- feature grana je čista i udaljeni HEAD je potvrđen.

Ne ponavljaj kompletan lokalni razvoj i ne menjaj fixture implementaciju bez konkretnog razloga. Ovaj zadatak se bavi samo staging runtime attestation gap-om `UNVERIFIED_RUNTIME_BOOTSTRAP`.

## Obavezni izvori

Pročitaj:

- `tasks/2.71.5.md`;
- `tasks/2.71.5.1.md`;
- završni izveštaj 2.71.5.1, commit `dd62191935fdfa3a11644832360110d60267ccb4`;
- završni PASS izveštaj 2.71.4.1, commit `6abc8138afc9075989390c5450c199927e18bddc`, posebno poznato-uspešan guarded bootstrap obrazac;
- inventar i runtime status svih 17 skupova na feature HEAD-u;
- staging safety/lock dokumentaciju.

Prihvati sve lokalne PASS rezultate 2.71.5.1. Nemoj ih ponavljati osim kratkog syntax/lint testa task-private probe-a.

## Tačan problem koji treba rešiti

Prethodna SSH transakcija je završila cleanup, ali WP-CLI nije proizveo tačno jedan sanitizovani evidence zapis. Razlog je ostao samo:

`UNVERIFIED_RUNTIME_BOOTSTRAP`

Raw stdout/stderr nije zadržan, pa se ne sme pretpostaviti uzrok. Novi pokušaj mora:

1. bezbedno klasifikovati bootstrap neuspeh bez objavljivanja raw izlaza;
2. razlikovati WP-CLI exit, nedostajući zapis, dupli zapis, benigni startup noise i neuspeh samog attestation gate-a;
3. kada je uzrok popravljiv task-private wrapperom/probe-om, ispraviti ga unutar iste SSH transakcije i izvršiti završni attestation;
4. uvek očistiti task-private fajlove i osloboditi lockove.

## Lokalna priprema — bez staging pristupa

Pre SSH-a napravi task-private controller, guard i attestor. Ne commituj ih osim ako otkriješ stvarni nedostatak u repo-owned 2.71.5 kodu koji zahteva trajnu korekciju.

Obavezno:

- LF-only stdin framing, bez PowerShell CR ostatka;
- `bash -n`, `php -l` i JSON parser test;
- lokalna simulacija parsera za: jedan PASS zapis, nedostajući zapis, dupli zapis, nonzero WP-CLI exit, benigni stderr i nepoznati stderr;
- stabilan prefiks jedne JSON linije, npr. `RS2715_RUNTIME_EVIDENCE=`;
- raw stdout/stderr samo u remote task-private direktorijumu sa mode 0700/0600;
- sanitizer mora pre bilo kakvog prikaza ukloniti email/IP/path/URL/token/authorization/payment/SQL-value obrasce;
- iz remote procesa smeju izaći samo reason code, exit code, broj evidence linija, allowlisted category i SHA-256 raw fajlova;
- raw sadržaj i sanitizovani detalji ne ulaze u izveštaj;
- task-private raw fajlovi se brišu pre oslobađanja lockova.

Poznati Hostinger startup `nexport` dijagnostički red može biti klasifikovan kao benigni samo ako se tačno podudara sa ranije dokumentovanim oblikom; sve drugo je fail-closed.

## Jedna SSH transakcija

Posle lokalnih provera pokreni tačno jednu foreground invokaciju:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

sa controllerom na stdin.

Zabranjeno:

- druga SSH veza;
- background/nohup/tmux/screen;
- retry kroz novu konekciju;
- kill ili brisanje lock fajlova;
- deploy, snapshot, restore ili checkout druge grane;
- staging business mutation;
- produkcijski pristup.

U istom remote procesu:

1. preuzmi `flock -n` cron-runner lock jednom;
2. preuzmi `flock -n` runtime lock jednom;
3. potvrdi staging realpath, regularan marker, marker `8bba193a…`, clean server checkout na istom HEAD-u i odsustvo konkurentnog procesa;
4. potvrdi allowlisted MU/drop-in inventar i hash-eve iz 2.71.5.1;
5. kreiraj task-private guard/attestor/raw direktorijum;
6. izvrši najviše dva guarded WordPress bootstrapa;
7. proizvedi završni sanitizovani evidence zapis ili tačan reason code;
8. potvrdi marker i Git pre/post identičnost;
9. ukloni sve task-private fajlove;
10. otpusti runtime pa cron-runner lock.

## Bootstrap strategija

Prvi bootstrap mora koristiti dokazano uspešan 2.71.4.1 obrazac kao osnovu, pa mu dodati ograničenu schema attestation logiku. Nemoj ponovo koristiti neuspešni 2.71.5.1 obrazac bez poređenja.

Dozvoljena su najviše dva bootstrap-a u istoj SSH transakciji:

- Bootstrap A: core + MU, regularni pluginovi/tema preskočeni. Potvrđuje environment, WP/DB verziju, zaštite, object-cache stanje, fizičku šemu i task mutation/transport brojače.
- Bootstrap B: samo ako je A PASS. Učitaj isključivo allowlisted relevantne regularne pluginove potrebne za runtime registracije, dok svi ostali ostaju preskočeni. Potvrđuje CPT/taxonomy/HPOS/edition-dependent registracije. Ako je registracija dokaziva iz fizičke šeme i source evidence-a bez B, B može biti preskočen uz eksplicitni razlog.

Pre drugog bootstrap-a proveri da prvi nije promenio persistent state. Ako bilo koji bootstrap pokuša mutaciju ili transport, odmah FAIL; nema drugog pokušaja.

## Fail-closed guard

Guard mora biti aktivan pre WordPress bootstrap-a i mora:

- hard-fail ako environment nije staging;
- privremeno onemogućiti persistent object-cache drop-in za task proces bez menjanja fajla;
- blokirati automatic updates, WP-Cron spawn i Action Scheduler dispatch;
- blokirati external HTTP, mail i payment pozive;
- odbiti svaki mutating ili unknown SQL pre izvršenja;
- dozvoliti samo strogo potrebne SELECT/SHOW/DESCRIBE/INFORMATION_SCHEMA upite;
- ne prikazivati SQL tekst, DB konfiguraciju, prefix, vrednosti ili cron argumente;
- zadržati brojače read/mutating/unknown SQL i svih transport pokušaja;
- zahtevati mutating SQL 0, unknown SQL 0 i mail/HTTP/scheduler/payment 0.

Ako regularni plugin pri bootstrap-u pokuša upis, rezultat je `FAIL: RUNTIME_ATTESTATION_MUTATION_ATTEMPT`; ne dozvoljavaj upis radi dovršavanja provere.

## Obavezni runtime dokaz

Evidence JSON mora sadržati samo identifikatore, booleane, brojeve i hash-eve — bez poslovnih vrednosti.

Potvrdi:

- environment `staging`;
- WordPress 7.1.5 i DB 61833;
- aktivne mail, cron-recovery i Action Scheduler staging zaštite;
- external object cache false za task proces;
- relevantne fizičke tabele prisutne/odsutne prema inventaru;
- potrebne kolone, primarne/unique indekse i logičke FK veze gde fizički postoje;
- registrovane relevantne CPT/taxonomy identifikatore ili bezbedno dokazano source-only poreklo;
- WooCommerce order storage/HPOS authority kao identifikator režima, bez order podataka;
- storage edition za WPForms/contact podatke kao identifikator, bez unosa;
- za allowlisted meta/option namespace-e samo aggregate bucket `0`, `1–9`, `10–99`, `100+`, nikada vrednosti;
- za svih 17 manifest skupova status:
  - `RUNTIME_CONFIRMED`,
  - `SOURCE_CONFIRMED_RUNTIME_NOT_APPLICABLE`, ili
  - `UNVERIFIED_RUNTIME` sa razlogom.

PASS zahteva da nijedan launch-relevantan skup ne ostane `UNVERIFIED_RUNTIME`. Operativni skup može biti NOT_APPLICABLE samo kada su source evidence i odsustvo relevantne aktivne komponente dokazani.

## Dozvoljeni ishodi

- `PASS: PRODUCTION_DATA_READINESS_RUNTIME_ATTESTED`
- `PARTIAL: RUNTIME_ATTESTATION_GAP_REMAINS`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: SERVER_PREFLIGHT_MISMATCH`
- `FAIL: RUNTIME_ATTESTATION_MUTATION_ATTEMPT`
- `FAIL: RUNTIME_ATTESTATION_TRANSPORT_ATTEMPT`
- `FAIL: RUNTIME_EVIDENCE_SANITIZATION_FAILED`

Parser/wrapper grešku ispravi pre SSH-a. Popravljiv task-private bootstrap problem reši u dozvoljenom drugom bootstrap-u iste konekcije. Nemoj završiti samo sa `UNVERIFIED_RUNTIME_BOOTSTRAP` bez užeg sanitizovanog reason code-a.

## Git i publikacija

Ako repo-owned source nije potrebno menjati, feature HEAD mora ostati:
`2b7aa5208a06270538c1ff237b92b2738bd8fa5b`.

Ako je trajna korekcija nužna:

- menjaj samo `docs/data/` ili `tools/data-readiness/`;
- pokreni relevantne lokalne/fresh-checkout testove;
- commituj i pushuj samo istu feature granu;
- potvrdi novi remote HEAD i čist working tree.

Ne integriši granu, ne menjaj staging/main i ne pokreći 2.71.6.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.5.2 — Zatvori staging runtime schema attestation`

Izveštaj mora navesti:

- rezultat i reason code;
- feature HEAD pre/posle;
- SSH i bootstrap count;
- lock acquisition/release redosled;
- bootstrap A/B rezultat ili razlog preskakanja B;
- svih 17 statusa bez poslovnih vrednosti;
- WP/DB, protection, schema/registration i HPOS/WPForms identifikatore;
- SQL/HTTP/mail/scheduler/payment brojače;
- raw stdout/stderr hash-eve i sanitizovanu kategoriju, bez raw sadržaja;
- marker/Git/task-private cleanup pre/post;
- Deploy: NO;
- Production access: 0;
- Production touched: NO.

Posle potvrđene objave izveštaja — STOP. Samo PASS zatvara 2.71.5 i dozvoljava sledeći zadatak 2.71.6.
