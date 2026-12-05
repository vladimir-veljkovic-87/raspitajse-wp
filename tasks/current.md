# Zadatak 2.71.6.1 — Završi runtime parity evidence i klasifikuj remediation

Status: READY — REVISION 1
Supersedes partial outcome: 2.71.6 — `BLOCKED: UNKNOWN_COMPONENT_REMAINS`
Parent task: `tasks/2.71.6.md`
Required outcome: END_TO_END_THIS_EXECUTION
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Feature HEAD: `e54227f697c55c76a6d3e4d66fe06df00de45fb6`
Expected staging marker/server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Staging deploy: FORBIDDEN
Production access: FORBIDDEN

## Revision 1 — PHP parent gate: precizan dokaz pre izvršenja

Ova revizija nastavlja isti 2.71.6.1 nakon izveštaja
`01dba82b97da66521c0e204b4fdb86dbcefc18d4`.
Prethodni pokušaj ostaje PARTIAL; ne prepisuj njegov dokaz kao PASS.
Prihvati offline/fresh-checkout rezultate i source HEAD `e54227f697c55c76a6d3e4d66fe06df00de45fb6`.
Ne ponavljaj inventar ili full fixture suite.

Prethodni resolver je odbio roditelja PHP putanje bez pojedinačnog razloga.
To nije dokaz nebezbednog PHP targeta, ali nije ni dozvola da se roditeljska
zaštita ukloni. Ova revizija je autoritativna u odnosu na neprecizne delove ispod.

### Obavezna lokalna izmena i simulacije

U `tools/parity/resolver.py` uvedi strukturisane odbijenice:
`PARENT_NOT_DIRECTORY`, `PARENT_OWNER_NOT_ALLOWED`,
`PARENT_GROUP_WRITABLE`, `PARENT_WORLD_WRITABLE`, `PATH_UNAVAILABLE`,
`TARGET_UNSAFE`, `OUTSIDE_ALLOWLIST`, `LINK_LOOP`, `IDENTITY_CHANGED`.
Razlog se određuje pre exception-a i bez teksta iz sistemske greške.
Iznesi samo path-class ID, component depth/index, owner class
(ROOT/CURRENT_ACCOUNT/OTHER), type, octal permission bits, sticky boolean,
link count i target hash kada je bezbedno dostupan.
Nema apsolutnih putanja, numeričkih UID/GID, naloga ili sadržaja fajlova.

Odvoji metadata-only discovery od izvršenja: metadata discovery sme da
prikaže klasifikaciju odbijenog elementa; nikada ne sme pokrenuti njegov target.
Za svaku odbijenicu proveri da je specifičan predicate prisutan u konačnoj evidenciji.

Ne dodaj automatski CURRENT_ACCOUNT/OTHER u trusted owners.
Ne uklanjaj parent permission/ownership proveru, ne proširuj prefikse na osnovu
samo neuspelog pokušaja, ne prihvataj writable/sticky direktorijum kao samostalan
dokaz sigurnosti. Zadrži/poboljšaj symlink, descriptor identity, hash i TOCTOU zaštite.

Ako prvi PHP kandidat ne prolazi, dozvoljeno je metadata-only proveriti najviše
tri već instalirana standardna PHP kandidata u postojećim resolver allowlisted
prefiksima. Nema instalacije, kopiranja binarnog fajla, izmene linkova/dozvola,
nasumičnog filesystem skena ili korišćenja neproverenog targeta.
Izvrši samo kandidat koji potpuno prolazi postojeću sigurnosnu politiku.
Sve to je u istoj autorizovanoj vezi; nijedan WordPress bootstrap nije potreban za discovery.

Lokalno pokrij svaki parent predicate zasebno, root-owned safe parent,
nepoznat owner, writable parent, sticky case, symlink/TOCTOU i izbor drugog
bezbednog kandidata. Relevantni offline/fresh-checkout testovi pre SSH-a su obavezni.
Ne uvodi nove proizvoljne hosting uslove bez dijagnostike.

### Nova ograničena autorizacija

Dozvoljena je tačno jedna NOVA foreground SSH transakcija za ovu reviziju;
prethodna iskorišćena veza se ne računa kao raspoloživa.
Unutar nje najpre lock/preflight, zatim metadata discovery i izbor safe PHP-a.
Ako postoji kandidat koji prolazi, nastavi postojeću nezavisnu schema/config
proveru u istoj vezi. WP-CLI failure sam po sebi ne preskače direktni PHP collector.
Nema retry konekcije. Ako nijedan kandidat ne prolazi, završi sa
`BLOCKED: PHP_EXECUTABLE_TRUST_UNRESOLVED` i pojedinačnim bezbednim
metapodacima svih najviše tri kandidata. To je stvarna granica ovlašćenja:
dalja promena trust politike zahteva zasebnu odluku, ne novi slepi pokušaj.

### Scope i istinitost runtime dokaza

SHORTINIT dokazuje konfiguraciju/DB šemu koju stvarno pročita, ne normalno
izvršene callbackove pluginova. Odvojeno označi configured activation,
source registration i observed runtime hook evidence. Ne zamenjuj
`NOT_OBSERVED` etiketom koja lažno tvrdi potvrdu.
Ako callback/scheduler/provider/entitlement dokaz nije moguće bezbedno prikupiti,
upiši precizan gate i owner; PARTIAL ostaje PARTIAL.
Nemoj emitovati PASS samo zato što postoji remediation lista.
Zahtev za literalno odsustvo UNKNOWN ispod ne znači izmišljanje podataka.

Dozvoljeno je dopuniti prethodni izveštaj novim konačnim revizijskim izveštajem
sa punim Task ID 2.71.6.1, oznakom REVISION 1 i vezom na prethodni izveštaj.
Ne briši, ne prepisuj i ne force-pushuj prethodnu evidenciju.

## Cilj

Ne ponavljaj kompletan 2.71.6 inventar. Iskoristi već objavljene component/parity manifeste i završi samo preostale runtime dokaze:

1. bezbedno razreši canonical WP-CLI entrypoint umesto pogrešnog zahteva da sama `command -v` putanja bude regularan non-symlink fajl;
2. potpuno odvoji optional diagnostic/write-classification proces od nezavisnog SHORTINIT schema/config collector-a;
3. prikupi aktivaciju, konfiguraciju i fizičku šemu koji su ostali `NOT_OBSERVED`;
4. klasifikuj raniji blokirani write bez izvršenja;
5. ponovo pokreni drift detector i objavi PASS ili potpuno klasifikovan remediation rezultat.

Dozvoljeni uspešan ishod:

`PASS: VENDOR_CONFIGURATION_PARITY_READY`

Ako su tehnički dokazi kompletni, ali su potrebne odobrene promene (preview MU, deployed tests payload, license/update entitlement ili vendor version odluka), dozvoljen je:

`PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED`

Takav PARTIAL mora sadržati konačnu, numerisanu remediation listu; ne sme ostati `UNKNOWN`, `NOT_OBSERVED`, generički preflight blocker ili neodređen sledeći korak.

## Prihvaćeni dokazi

Pročitaj parent task i izveštaj 2.71.6 na `codex-reports` commitu `52138b6eaf6b9b0f8f6221972e8b89878b72333c`.

Prihvati bez ponavljanja:

- 2.71.5 administrative closeout;
- component inventory od 39 zapisa (ispravljen prethodni count error);
- candidate/deployed tree hash-eve i pinned safety hash-eve;
- klasifikaciju `hostinger-preview-domain.php` kao `REMEDIATE_BEFORE_LAUNCH`;
- `hostinger-auto-updates.php` kao host-managed komponentu čija aktivacija tek treba runtime dokaz;
- `mu/tests` kao deployed payload za posebnu review/remove odluku;
- PHP 8.2.36 capabilities;
- sve lokalne/offline/fresh-checkout testove i drift detector implementaciju;
- feature HEAD `b46be81…` kao clean/pushovan.

Ne prenosi privatni source iz prethodnog pokušaja i ne prikazuj decoded literale. Nema potrebe za novim preuzimanjem MU source-a osim ako se hash promenio; u tom slučaju STOP sa `BLOCKED: COMPONENT_DRIFT`.

## Minimalna lokalna korekcija

Ispravi samo relevantne parity controller/verification fajlove.

### Canonical WP-CLI resolver

`command -v wp` sme biti symlink. Resolver mora:

- lstat-ovati svaki link u lancu;
- ograničiti broj linkova i odbiti petlju;
- canonicalizovati finalni target;
- zahtevati da je finalni target regularan, izvršan, nije group/world writable i ima očekivanu owner/permission klasu;
- zahtevati da finalni target ostaje unutar unapred allowlisted sistemskog/hosting path prefiksa;
- zabeležiti samo path-class ID, broj linkova i SHA-256 finalnog targeta — bez apsolutne putanje;
- ponoviti lstat/fstat/hash proveru pre i posle upotrebe;
- odbiti target drift, unsafe permissions, non-regular target ili neallowlisted path.

Ne menjaj symlink niti WP-CLI instalaciju.

### Nezavisnost procesa

Schema/config collector ne sme zavisiti od uspeha WP-CLI diagnostic gate-a. Mora se pokrenuti direktnim allowlisted PHP executable-om i prihvaćenim SHORTINIT bootstrap-om.

- diagnostic proces služi samo za klasifikaciju ranijeg blokiranog write-a;
- schema/config proces je nezavisan read-only proces;
- failure jednog ne sme automatski preskočiti drugi, osim stvarnog shared safety blockera (marker, lock, component drift, sanitizer ili mutation/transport attempt);
- oba procesa imaju zasebne evidence recorde, counters i cleanup.

Lokalno testiraj: direct regular WP-CLI, jedan i više symlinkova, petlju, relativni link, unsafe target, target izvan allowliste, TOCTOU drift; diagnostic fail + schema success; schema fail + diagnostic evidence; oba success; parser/sanitizer/cleanup/unlock grane. Pokreni relevantnu offline suite i fresh-checkout test bez mreže.

## Jedna finalna SSH transakcija

Dozvoljena je tačno jedna nova foreground SSH transakcija. Nema inventory transakcije, retry konekcije ili dodatnog SSH-a.

U istom procesu:

1. nonblocking preuzmi cron-runner pa runtime lock;
2. potvrdi realpath, marker, server HEAD, clean tree, odsustvo konkurentnog procesa i nepromenjen kompletan component/protection fingerprint iz 2.71.6;
3. bezbedno razreši canonical WP-CLI entrypoint prema pravilima iznad;
4. izvrši guarded diagnostic samo ako je potreban za write klasifikaciju; svaki mutating SQL blokiraj pre izvršenja;
5. nezavisno pokreni tačno jedan direktni PHP SHORTINIT schema/config collector;
6. potvrdi attestor isolation: allowlisted core do SHORTINIT granice, bez MU/plugin/theme/drop-in uključivanja;
7. prikupi tačno jedan sanitizovani diagnostic zapis i tačno jedan schema/config zapis, ili precizan reason za odsustvo diagnostic zapisa uz uspešan schema/config dokaz;
8. pokreni drift detector nad kompletiranim evidence paketom;
9. ponovi component/protection/marker/Git fingerprint i DB read-only invarijante;
10. ukloni sve task-private fajlove;
11. otpusti runtime pa cron-runner lock.

Zabranjeni su deploy, snapshot/restore, checkout, update, cron/queue runner, vendor instalacija, licence promene, nepoznati source execution, staging business mutation, mail/HTTP/payment transport i produkcijski pristup.

## Obavezni runtime/configuration dokaz

Popuni prethodno `NOT_OBSERVED` stavke bez tajni:

- environment, WP/DB runtime version;
- active/network plugins i active parent/child theme kao component ID-jeve;
- DB engine/version/charset/collation/sql-mode capability;
- cache/drop-in/external-cache režim;
- WP-Cron, owned runner i Action Scheduler wiring/status;
- mail-safety callback/wiring status bez adresa/credentials;
- outbound HTTP blocking/allowlist capability;
- debug/logging/monitoring status;
- uploads/filesystem capability;
- secret presence/wiring booleane, nikada vrednosti;
- HPOS authority i WPForms edition/storage režim;
- svih 17 fizičkih schema modela, kolone/indeksi/relacije i data-readiness status;
- SQL read/mutating/unknown i HTTP/mail/scheduler/payment counters.

Normalna runtime konfiguracija mora biti odvojena od flagova koje probe privremeno forsiraju radi izolacije.

## Write klasifikacija

Raniji MU write mora završiti kao jedno od:

- `BOOTSTRAP_METADATA_WRITE`;
- `CACHE_OR_CRON_WRITE`;
- `VENDOR_SCHEMA_MIGRATION_WRITE`;
- `BUSINESS_DATA_WRITE`;
- `UNRESOLVED_WRITE`.

Evidence sme sadržati samo operation class, target table class, relative component/callsite ID i normalized-statement hash bez vrednosti. Upit se nikada ne izvršava niti emulira.

`UNRESOLVED_WRITE` nije dozvoljen za PASS. Ako diagnostic ne može bezbedno da ga klasifikuje, rezultat može biti `PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED` samo ako je konkretna remediation stavka: zabraniti normalan runtime/deploy dok poseban approved diagnostic/change ne zatvori taj tačno definisani gate.

## Operator/license/vendor odluke

Ne izmišljaj entitlement. Za svaku komponentu bez dokaza licence/update podrške postavi:

- owner;
- `OPERATOR_CONFIRMATION_REQUIRED`;
- tačno šta treba potvrditi;
- pre-launch rok;
- rollback/disable postupak.

Version drift nije automatski FAIL. Mora imati compatibility status i odluku: approved difference ili konkretna remediation. `UNKNOWN` nije dozvoljen završni status.

Obavezno numeriši najmanje:

- preview-domain MU review/disable;
- deployed `mu/tests` review/remove;
- premium/vendor entitlement potvrde;
- veliki WooCommerce/Elementor/LiteSpeed i ostali version drift;
- HPOS/WPForms odluku;
- raniji MU write;
- eventualni schema/config gap.

## Završni kriterijumi

PASS zahteva:

- canonical WP-CLI resolver safety PASS;
- schema/config collector PASS nezavisno od diagnostic gate-a;
- nema `NOT_OBSERVED`, `BLOCKED_UNKNOWN` ili `UNKNOWN_DIFFERENCE`;
- svih 17 schema modela potvrđeno;
- runtime activation/config fields potvrđeni;
- write klasifikovan i bezbedno zatvoren;
- drift detector exit 0;
- svaki vendor/license gap je odobrena i vremenski ograničena operator odluka, ne nepoznanica;
- marker/Git/component/protection/DB read-only invarijante nepromenjene;
- cleanup i reverse unlock završeni;
- Deploy: NO; Production access: 0; Production touched: NO.

Ako su svi tehnički dokazi kompletni, ali konkretne izmene/odobrenja ostaju, objavi `PARTIAL: CLASSIFIED_REMEDIATION_REQUIRED` sa numerisanom zatvorenom listom. Posle toga sledeći task sme biti samo izvršenje te liste, bez novog inventara.

## Git i publikacija

Menjaj samo `docs/parity/` i `tools/parity/`. Commituj i pushuj istu feature granu posle relevantnih offline/fresh-checkout testova. Potvrdi remote HEAD i clean tree.

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.6.1 — Završi runtime parity evidence i klasifikuj remediation`

Izveštaj mora sadržati rezultat/reason; feature HEAD pre/posle; canonical WP-CLI dokaz; diagnostic i schema/config rezultate; svih 17 modela; popunjenu configuration matricu; write klasifikaciju; numerisanu remediation listu; drift rezultat; SSH/lock/cleanup/pre-post invarijante; `Deploy: NO`; `Production access: 0`; `Production touched: NO`.

Posle objave — STOP. Ne pokreći remediation, 2.71.7 ili deploy.
