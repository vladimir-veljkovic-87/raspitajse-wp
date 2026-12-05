# Zadatak 2.71.5.6 — Klasifikuj dodatni MU plugin i završi izolovani schema attestation

Status: READY — REVISION 1
Specification correction: `wp-settings.php` is allowed only as the verified core SHORTINIT entry path; the isolation boundary forbids MU, regular plugins, themes and drop-ins, not `wp-settings.php` itself.
Supersedes partial outcome: 2.71.5.5 — `BLOCKED: PREFLIGHT_MU_INVENTORY_MATCH`
Parent specifications: `tasks/2.71.5.md` do `tasks/2.71.5.5.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.5-production-data-readiness`
Feature HEAD: `1cc54f8f4786923a132391c15ce60f433ca6f46e`
Expected deployed marker/server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj

Read-only identifikuj i klasifikuj dodatni top-level staging MU plugin koji je zaustavio 2.71.5.5. Zatim, ako je fajl bezbedan za izolaciju i dokazano nije učitan u schema procesu, pokreni već završeni minimalni read-only schema attestor i zatvori 2.71.5.

Ne učitavaj nepoznati MU plugin, ne menjaj ga, ne briši ga i ne dodaj ga trajno u protection allowlist. Njegova verzija, svrha, aktivacija i konačna odluka pripadaju objedinjeno oblasti 2.71.6.

Traženi PASS:

`PASS: PRODUCTION_DATA_READINESS_ATTESTED_MU_PARITY_HANDOFF_RECORDED`

Taj PASS zatvara 2.71.5 i dozvoljava 2.71.6, ali ne predstavlja vendor/MU/configuration parity PASS.

## Prihvaćeni dokazi

Pročitaj roditeljske taskove i izveštaje:

- 2.71.5.1 `dd62191935fdfa3a11644832360110d60267ccb4`;
- 2.71.5.3 `350efb87a0b6dc2e2d6782aebb8c180bfcf7d2d3`;
- 2.71.5.4 `e3178ccfd4d36ad20c3e8bef8430220b8f3c20ae`;
- 2.71.5.5 `e5af546f14bc45d9ed57329dad0d92e9daf7505d`;
- 2.71.4.1 `6abc8138afc9075989390c5450c199927e18bddc`.

Prihvati lokalni razvoj i testove 2.71.5.4/2.71.5.5. Ne ponavljaj punu fixture/regresionu suite. Obavezni su samo testovi izmenjenog controller-a, MU klasifikatora, izolacije, parsera, sanitizer-a, cleanup-a i fresh-checkout relevantne suite.

Poznati remote predikati iz 2.71.5.5: realpath, marker, server HEAD, clean tree, procesi i lockovi su prošli; `mu_inventory_match=false`, `unknown_component_absent=false`; ostalo nije evaluirano. Ne pretpostavljaj ime ili svrhu dodatnog fajla.

## Korekcija granice data-readiness/parity

Nepoznat MU fajl jeste obavezni parity nalaz, ali nije automatski blocker za fizičku DB schema proveru kada su istovremeno dokazani svi sledeći uslovi:

- regularan je top-level `.php` fajl, nije symlink;
- nije world/group writable i vlasničko/permission stanje odgovara drugim MU fajlovima;
- veličina je u razumnom unapred definisanom limitu;
- static token/header skener ne nalazi inline secrets, credentials, privatne ključeve, visoko-entropijske vrednosti ili direktno čitanje production lokacija;
- klasifikator može izneti samo relativni component ID, SHA-256, size bucket, permission class, tracked/ignored status, deklarisani plugin header ID i registrovane hook/function identifikatore;
- schema attestor sme da uključi tačno allowlisted core fajlove iz prihvaćenog SHORTINIT manifesta, uključujući `wp-settings.php`, ali mora dokazati da je `SHORTINIT` aktivan i da se izvršavanje zaustavilo pre učitavanja MU pluginova, regularnih pluginova, teme i drop-inova;
- attestor koristi minimalni SHORTINIT/config+wpdb put i strogu SQL allowlist iz 2.71.5.4.

Ako bilo koji uslov ne prolazi, STOP sa preciznim `BLOCKED: UNKNOWN_MU_<PREDICATE>`. Ako svi prolaze, zabeleži `UNKNOWN_MU_HANDOFF_2_71_6` i nastavi schema attestation bez učitavanja fajla.

Ova korekcija ne prihvata plugin kao bezbedan za normalan WordPress runtime; samo dokazuje da je izolovan od ovog read-only procesa.

## Lokalna priprema

Minimalno koriguj `tools/data-readiness/schema-transaction.py` i/ili task-private wrapper tako da:

- ne zahteva potpuno odsustvo dodatnog MU fajla kao uslov za izolovani attestor;
- bezbedno klasifikuje svaki dodatni top-level MU component;
- hard-failuje na symlink, direktorijum, ne-PHP, loše dozvole, prevelik fajl, sanitizer/token failure ili promenu između pre/post provere;
- zahteva da su svi ranije allowlisted protection MU fajlovi i dalje prisutni sa tačnim hash-evima;
- zahteva nula uključenih MU pluginova, regularnih pluginova, tema i drop-inova u attestor procesu; `wp-settings.php` je dozvoljen samo kada njegov hash odgovara trenutnom core-u, nalazi se u allowlisted SHORTINIT core manifestu i nema učitanih fajlova posle SHORTINIT granice;
- emituje zasebno `mu_known_inventory_match`, `mu_extra_count`, `mu_extra_classification`, `attestor_isolation_match` i `mu_inventory_unchanged`.

Ako je korekcija repo-owned, menjaj samo `tools/data-readiness/` i po potrebi `docs/data/`. Testiraj: nijedan extra MU; jedan bezbedno izolovan extra MU; više bezbednih extras; symlink; writable; oversized; secret/token nalaz; invalid header; TOCTOU promena; attestor slučajno uključuje MU; cleanup/unlock failure. Pokreni lint, `git diff --check`, relevantnu offline suite bez mreže i fresh-checkout ponavljanje.

## Obavezno tumačenje SHORTINIT izolacije

`wp-settings.php` nije isolation breach sam po sebi. Prihvaćeni attestor ulazi kroz `wp-load.php`/`wp-config.php`, a `wp-config.php` učitava `wp-settings.php`; definisan `SHORTINIT` zatim prekida `wp-settings.php` na njegovoj ranoj granici. PASS izolacije zahteva tačan core hash/manifest, aktivan `SHORTINIT`, odsustvo MU/plugin/theme/drop-in fajlova u `get_included_files()` i odsustvo hook/bootstrap faza koje nastaju posle SHORTINIT granice. Nemoj menjati prihvaćeni bootstrap samo da bi uklonio `wp-settings.php`.

Konflikt iz prethodne revizije je ispravka task specifikacije. Ne objavljuj `BLOCKED: PREFLIGHT_ATTESTOR_ISOLATION_CONTRACT` samo zbog prisustva allowlisted `wp-settings.php`; nastavi isti zadatak posle lokalne provere revidiranog pravila.

## Jedna SSH transakcija

Posle lokalnog PASS-a pokreni tačno jednu foreground invokaciju:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

U istom procesu:

1. jednom nonblocking preuzmi cron-runner lock, zatim runtime lock;
2. potvrdi realpath, marker, server HEAD, clean tree i odsustvo konkurentnog procesa;
3. potvrdi sve poznate protection MU/drop-in hash-eve;
4. read-only inventariši dodatne top-level MU fajlove i izvrši ograničeni klasifikator;
5. ako postoji pravi safety blocker, vrati tačan predicate i ne pokreći attestor;
6. ako su extras samo izolovani parity handoff, kreiraj task-private direktorijum 0700/fajlove 0600;
7. pokreni tačno jednom postojeći minimalni schema attestor;
8. zahtevaj tačno jedan sanitizovani schema evidence zapis i `attestor_isolation_match=true`;
9. ponovi MU/protection/source fingerprint i potvrdi sve pre/post invarijante;
10. ukloni task-private fajlove;
11. otpusti runtime, zatim cron-runner lock.

Nema druge SSH veze, retry konekcije, background procesa, full WordPress/MU/vendor bootstrap-a, prikaza raw sadržaja, deploya, snapshot/restore-a, checkouta, cron/queue runner-a, staging fixture mutacije, mail/HTTP/payment poziva ili produkcijskog pristupa.

## Dozvoljeni MU dokaz

Za svaki dodatni fajl iz remote procesa smeju izaći samo:

- relativni component ID;
- SHA-256;
- size bucket;
- permission/owner equivalence boolean;
- Git tracked/ignored/untracked klasifikacija;
- plugin header ID/version samo ako su literalni i sanitizer ih prihvati;
- hook/function identifikatori iz token parsera;
- static risk booleans.

Ne prikazuj source sadržaj, komentare, apsolutne putanje, URL/IP, email, credentials, tokene, konfiguraciju ili visoko-entropijske literalne vrednosti. Raw sken ostaje task-private i briše se pre unlock-a.

## Završni schema dokaz i PASS kriterijum

Za svih 17 modela potvrdi candidate source, tekući deployed source, fizičku table/column/index/relation observaciju, data-readiness status i parity disposition.

PASS zahteva:

- nijedan launch-relevantan model nije `UNVERIFIED_DATA_READINESS`;
- poznati WooCommerce/Action Scheduler mismatch ostaje samo `DIFFERENT_HANDOFF_2_71_6`;
- dodatni MU ostaje samo `UNKNOWN_MU_HANDOFF_2_71_6` i nije učitan;
- HPOS/WPForms/raniji MU write ostaju eksplicitni 2.71.6 handoff-i kada nisu dokazivi fizičkom šemom;
- mutating SQL 0, unknown SQL 0, HTTP/mail/scheduler/payment 0;
- tačno jedan validan schema evidence zapis;
- attestor isolation true;
- marker, Git, known protection hashes, MU inventory i dostupni DB read-only fingerprint/bucket-i nepromenjeni;
- task-private cleanup i reverse unlock završeni.

## Dozvoljeni ishodi

- `PASS: PRODUCTION_DATA_READINESS_ATTESTED_MU_PARITY_HANDOFF_RECORDED`
- `PARTIAL: DATA_SCHEMA_GAP_REMAINS`
- `BLOCKED: STAGING_LOCK_BUSY`
- `BLOCKED: PREFLIGHT_<PREDICATE>`
- `BLOCKED: UNKNOWN_MU_<PREDICATE>`
- `FAIL: ATTESTOR_ISOLATION_BREACH`
- `FAIL: READ_ONLY_ATTESTOR_MUTATION_ATTEMPT`
- `FAIL: READ_ONLY_ATTESTOR_TRANSPORT_ATTEMPT`
- `FAIL: EVIDENCE_SANITIZATION_FAILED`

Ne vraćaj generički MU mismatch ako je moguće navesti failing predicate. Ne proglašavaj extra MU runtime-safe niti ga dodaj u trajni allowlist.

## Git i publikacija

Ako menjaš repo-owned controller/klasifikator, commituj i pushuj samo istu feature granu nakon relevantnih offline/fresh-checkout testova. Potvrdi udaljeni HEAD i čist tree. Ne integriši granu i ne menjaj staging/main.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.5.6 — Klasifikuj dodatni MU plugin i završi izolovani schema attestation`

Izveštaj mora navesti rezultat/reason code, feature HEAD pre/posle, promenjene fajlove/testove, SSH/attestor count, lock redosled, pojedinačne preflight/isolation statuse, sanitizovani extra-MU dokaz, svih 17 data/parity statusa, SQL/transport brojače, parity handoff listu, pre/post invarijante, `Deploy: NO`, `Production access: 0`, `Production touched: NO`.

Posle potvrđene objave izveštaja — STOP. Ne pokreći 2.71.6. Samo navedeni PASS zatvara 2.71.5.
