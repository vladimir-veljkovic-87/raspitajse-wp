# Zadatak 2.71.6 — Vendor pluginovi i configuration parity

Status: READY
Scope: COMPLETE_REMAINING_AREA_2_71_VENDOR_AND_CONFIGURATION_PARITY
Required outcome: END_TO_END_THIS_EXECUTION
Base feature branch: `feature/task-2.71.5-production-data-readiness`
Accepted base HEAD: `9945a782e73c412cd9424d232b02edcda52abfea`
New feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Expected deployed staging marker/server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Staging deploy: FORBIDDEN
Production access: FORBIDDEN

## Izvršna odluka i zatvaranje 2.71.5

Pre početka 2.71.6 evidentiraj sledeći administrativni closeout roditeljske oblasti:

`ACCEPTED: PRODUCTION_DATA_READINESS_IMPLEMENTED_PARITY_ITEMS_TRANSFERRED`

Ovim se 2.71.5 zatvara na osnovu dokaza koji već postoje:

- determinističan inventar svih 17 skupova;
- lifecycle, retention, anonymization i cleanup ugovori;
- sanitizovani production-like fixture-i;
- realni izolovani WordPress/MariaDB import, verify, idempotencija, failure rollback/resume i cleanup;
- pre/post fingerprint jednakost i non-task/sentinel zaštite;
- PII/secret sanitizer;
- fizički schema contract i minimalni read-only attestor;
- kompletni offline, regresioni i fresh-checkout testovi na HEAD-u `9945a782…`.

Closeout ne tvrdi da je fizička šema aktuelnog staginga potvrđena. Sledeće stavke se eksplicitno prenose u 2.71.6 i moraju ovde biti razrešene:

- dva dodatna top-level MU fajla, od kojih je statički skener zaustavljen na encoded-literal predikatu;
- candidate/deployed razlike u Action Scheduler i WooCommerce source-u;
- HPOS authority i WPForms storage edition;
- raniji blokirani MU bootstrap write `UNRESOLVED_WRITE_ATTEMPT`;
- završno vezivanje read-only staging schema dokaza za potvrđeni marker.

Ne objavljuj poseban 2.71.5 closeout izveštaj. U konačnom 2.71.6 izveštaju navedi ovu odluku i njene granice. Ne ponavljaj više 2.71.5.x zadatke.

## Cilj 2.71.6

Završi celu oblast vendor pluginova i konfiguracionog parity-ja u jednom objedininjenom zadatku:

1. potpuni inventar WordPress core-a, tema, regularnih pluginova, MU pluginova, drop-inova i relevantnih server komponenti;
2. poreklo, verzija, licenca, vlasništvo, support/update kanal i rollback put za svaku komponentu;
3. kompatibilnost release candidate-a sa WordPress 7.1.5, PHP 8.2.36 i aktuelnim staging okruženjem;
4. klasifikacija dva dodatna MU fajla i ranijeg blokiranog MU upisa;
5. parity za WordPress/PHP/web/DB/cache/cron/mail/HTTP/storage/logging konfiguraciju;
6. machine-readable drift detector i jasna allowlista opravdanih environment razlika;
7. završni read-only schema attestation za svih 17 data modela;
8. čist parity izveštaj ili zatvorena lista eksplicitno prihvaćenih razlika sa ownerom, rizikom i pre-launch radnjom.

Traženi uspešan ishod:

`PASS: VENDOR_CONFIGURATION_PARITY_READY`

PASS ne zahteva byte-identičnost staginga i candidate-a. Zahteva da nema neklasifikovane komponente, nepoznate aktivacije, neobjašnjene konfiguracione razlike ili launch-relevantnog schema gapa.

## Obavezni izvori

Pročitaj:

- `tasks/2.71.5.md` i arhivirane `tasks/2.71.5.1.md` do `tasks/2.71.5.6.md`;
- izveštaje 2.71.5.1 `dd621919…`, 2.71.5.3 `350efb87…`, 2.71.5.4 `e3178ccf…`, 2.71.5.5 `e5af546f…`, 2.71.5.6 `95ae3bd5…`;
- PASS izveštaj 2.71.4.1 `6abc8138…`;
- postojeću deployment, rollback, lock, mail, cron i Action Scheduler dokumentaciju;
- postojeće plugin/theme manifests, `.gitignore`, deployment allowlist i environment konfiguracione dokumente.

Prihvati završene 2.71.5 lokalne testove; ne ponavljaj punu fixture suite osim ako promena data-readiness source-a to zahteva.

## Git i grana

Potvrdi da je `feature/task-2.71.5-production-data-readiness` udaljeno na `9945a782e73c412cd9424d232b02edcda52abfea` i da je clean. Kreiraj novu granu:

`feature/task-2.71.6-vendor-configuration-parity`

tačno iz tog HEAD-a. Ne menjaj prethodnu feature granu. Sve trajne izmene, testovi i dokumentacija idu samo na novu granu.

## A. Potpuni vendor/component inventar

Generiši determinističan machine-readable inventar i čitljiv izveštaj za:

- WordPress core i DB version;
- aktivnu i instalirane teme, child/parent veze;
- sve regularne pluginove, aktivne/neaktivne/network status;
- sve top-level i nested MU komponente;
- drop-inove (`object-cache.php`, `advanced-cache.php`, `db.php`, `sunrise.php` i druge);
- WP-CLI/PHP/web server/DB/cache/cron/mail/runtime komponente koje utiču na aplikaciju;
- repo-owned Communications/data-readiness/deployment zaštite.

Za svaku komponentu evidentiraj bez tajni:

- stabilni component ID;
- candidate i deployed SHA-256/inventory fingerprint;
- verziju i izvor (repo, WordPress.org, vendor package, host-managed, custom);
- licencu i status dokaza licence bez prikaza ključa;
- owner/maintainer i support/update kanal;
- aktivacioni status ili `UNKNOWN` dok se ne dokaže;
- kompatibilnost sa WP/PHP;
- rollback/restore put;
- status: `MATCH`, `APPROVED_DIFFERENCE`, `REMEDIATE_BEFORE_LAUNCH`, `REMOVE_BEFORE_LAUNCH` ili `BLOCKED_UNKNOWN`.

Ne preuzimaj nove vendor pakete i ne menjaj licence. Ne prikazuj licence keys, update tokens, credentials ili provider payload-e.

## B. Dva dodatna MU fajla i encoded literal

Ovo je sada parity analiza, ne data-attestor preflight.

U read-only transakciji identifikuj oba dodatna top-level MU component ID-a, hash, veličinu, dozvole, tracked/ignored status i provenance. Dozvoljeno je lokalno analizirati kompletan source samo ako je:

- pre prenosa prošao server-side secret/PII/private-key/high-entropy scanner;
- prenet kroz task-private kanal i nikada objavljen u logu/izveštaju;
- čuvan samo privremeno i obrisan posle analize;
- pregledan kao tekst/tokeni, nikada require/include/eval/executed.

Dekodiraj hex/octal/Unicode escape sekvence isključivo u izolovanom offline parseru. Ponovo pokreni secret/production-location/entropy sken nad dekodiranim literalima. U izveštaj smeju samo component ID, hash, klasifikacija literala, hook/function identifikatori, rizik i odluka — bez literalnih vrednosti ili source sadržaja.

Za svaki dodatni MU fajl donesi jednu odluku:

- `HOST_MANAGED_APPROVED`;
- `CUSTOM_EXPECTED_APPROVED`;
- `REMEDIATE_BEFORE_LAUNCH`;
- `REMOVE_BEFORE_LAUNCH`;
- `BLOCKED_UNKNOWN`.

PASS nije dozvoljen sa `BLOCKED_UNKNOWN`.

## C. Blokirani MU bootstrap write

Bez dozvole da se upit izvrši, odredi njegovu klasu koristeći read-only source/call-path analizu i, samo ako je potrebno, jedan guarded diagnostic bootstrap koji blokira pre izvršenja i emituje isključivo operation class, target table class, relative component/callsite ID i hash normalizovane izjave bez vrednosti.

Klasifikuj kao:

- `BOOTSTRAP_METADATA_WRITE`;
- `CACHE_OR_CRON_WRITE`;
- `VENDOR_SCHEMA_MIGRATION_WRITE`;
- `BUSINESS_DATA_WRITE`;
- `UNRESOLVED_WRITE`.

Ako ostane `UNRESOLVED_WRITE` ili je business/vendor migration write neočekivan, rezultat nije PASS. Ne dozvoli, ne emuliraj i ne izvršavaj upis.

## D. Configuration parity

Napravi machine-readable candidate/deployed parity manifest za:

- WordPress environment/type, URLs samo kao environment ID/hash, debug/logging flags;
- PHP version, relevant extensions i safe ini capability/status bez vrednosti tajni;
- web server routing/HTTPS/header capabilities;
- DB engine/version/charset/collation/sql-mode/capabilities bez credentials;
- cache/drop-in/object-cache režim;
- WP-Cron, owned cron runner i Action Scheduler režim;
- mail safety/deliverability routing status bez adresa/credentials;
- outbound HTTP policy i allowlist identifikatore;
- filesystem/storage/upload permissions i public/private granice;
- log/monitoring/retention capabilities;
- secret presence/wiring booleane — nikada vrednosti.

Svaka razlika mora imati:

- stable difference ID;
- razlog;
- `EXPECTED_ENVIRONMENT_DIFFERENCE`, `APPROVED_TEMPORARY_DIFFERENCE` ili `REMEDIATE_BEFORE_LAUNCH`;
- owner;
- rok/faza;
- verifikacionu komandu;
- rollback/restore napomenu.

Ne sme ostati `UNKNOWN_DIFFERENCE` za PASS.

## E. Drift detector

Implementiraj repo-owned read-only alat koji poredi candidate manifest i sanitizovani staging evidence. Mora:

- biti determinističan;
- odbiti nepoznatu komponentu ili konfiguraciono polje;
- razlikovati safety hash od vendor parity hash-a;
- podržati eksplicitnu allowlistu environment razlika;
- ne čitati/ispisivati vrednosti tajni;
- generisati JSON i sažeti Markdown;
- vratiti nonzero za `BLOCKED_UNKNOWN`, neodobrenu razliku, neočekivanu aktivaciju ili schema gap.

Testiraj match, approved difference, changed vendor version, unknown MU/drop-in, missing protection, changed config capability, secret-value leakage, malformed/duplicate evidence i TOCTOU promenu.

## F. Staging read-only verifikacija

Dozvoljene su najviše dve foreground SSH transakcije, obe pod istim lock protokolom i bez staging mutacije:

1. inventory/classification transakcija;
2. final parity + schema verification transakcija, samo ako prva zahteva lokalnu implementaciju/analizu pre završne provere.

Ako sve može bezbedno u jednoj transakciji, koristi jednu. Ne koristi background/nohup/tmux/screen, dodatne ad-hoc SSH veze ili retry konekcije.

Svaka transakcija:

- nonblocking cron-runner pa runtime lock;
- potvrđen realpath, marker, server HEAD, clean tree i odsustvo konkurentnog procesa;
- task-private direktorijum 0700/fajlovi 0600;
- cleanup pre reverse unlock-a;
- pre/post marker/Git/protection/component fingerprint;
- bez deploya, snapshot/restore-a, checkouta, update-a, cron/queue runner-a ili business mutacije.

Finalna transakcija mora pokrenuti izolovani SHORTINIT schema attestor iz 2.71.5. Dozvoljen je allowlisted, hash-verified core `wp-settings.php` do SHORTINIT granice; MU/plugin/theme/drop-in fajlovi ne smeju biti učitani u schema procesu.

## G. Završni kriterijumi

PASS zahteva sve:

- 2.71.5 closeout odluka evidentirana bez lažne staging tvrdnje;
- nema `BLOCKED_UNKNOWN` komponente;
- oba dodatna MU fajla klasifikovana;
- blokirani MU write klasifikovan i bezbedno razrešen kao parity odluka;
- svi vendor/core/theme/MU/drop-in elementi imaju owner/source/license/update/rollback status;
- nema neodobrene konfiguracione razlike;
- svih 17 schema modela ima potvrđen staging data-readiness status;
- HPOS/WPForms režim je potvrđen ili zatvoren eksplicitnom pre-launch odlukom;
- drift detector prolazi nad konačnim evidence paketom;
- mutating/unknown SQL i HTTP/mail/scheduler/payment pokušaji su 0 u finalnom read-only procesu;
- svi lokalni, offline, fresh-checkout i parser/sanitizer testovi prolaze;
- feature remote HEAD potvrđen i tree čist;
- staging marker/Git/protection/component fingerprint nepromenjen;
- task-private cleanup i lock release potvrđeni;
- Deploy: NO; Production access: 0; Production touched: NO.

## Dozvoljeni ishodi

- `PASS: VENDOR_CONFIGURATION_PARITY_READY`
- `PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: UNKNOWN_COMPONENT_REMAINS`
- `FAIL: READ_ONLY_BOUNDARY_BREACH`
- `FAIL: MUTATION_OR_TRANSPORT_ATTEMPT`
- `FAIL: EVIDENCE_SANITIZATION_FAILED`

`PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED` je dozvoljen samo kada su svi nalazi poznati, imaju owner i tačnu korektivnu radnju, ali zahtevaju poseban deploy/change approval. Generički preflight ili encoded-literal blocker bez klasifikacije nije prihvatljiv završetak.

## Git i izveštaj

Menjaj samo dokumentaciju, manifest/drift alate i njihove testove koji pripadaju ovoj oblasti. Ne menjaj vendor/core fajlove, staging konfiguraciju ili tajne. Commituj/pushuj samo novu feature granu nakon svih lokalnih provera. Potvrdi remote HEAD i clean tree.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.6 — Vendor pluginovi i configuration parity`

Izveštaj mora sadržati: 2.71.5 closeout odluku i granice; rezultat/reason; feature base/final HEAD; changed files/testove; component matrix; oba dodatna MU nalaza; write klasifikaciju; configuration differences; schema status svih 17 modela; drift detector rezultat; SSH/lock/cleanup/pre-post invarijante; `Deploy: NO`; `Production access: 0`; `Production touched: NO`.

Posle objave — STOP. Ne pokreći 2.71.7 niti staging deploy. Samo PASS zatvara 2.71.6; PARTIAL zahteva jedan eksplicitni remediation task zasnovan na već klasifikovanim nalazima.
