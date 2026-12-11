# Zadatak 2.71.6.3 — Ograničena dijagnostika prvog bootstrap SQL upisa

Status: READY — USER_APPROVED_NARROW_STAGING_DIAGNOSTIC
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Accepted base HEAD: `b0e3201cdde0fc83c733ad2ca6703f3fbf7b3332`
Expected staging marker/server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
SSH alias: `raspitajse-hostinger`
Budget: 1 foreground SSH transaction, at most 1 guarded diagnostic bootstrap.
Deploy / production / persistent staging application-config-DB mutation: FORBIDDEN.

## Odobrenje i cilj

Korisnik je izričito odobrio jednu ograničenu staging dijagnostiku:
prekid pre prvog SQL upisa, bez izvršavanja upisa, slanja poruka,
pokretanja queue-a ili deploya.

Odredi da li se u bezbedno ograničenom core+MU bootstrap putu ponovo pojavljuje
mutating SQL pokušaj i, ako se pojavi, zabeleži operation/table class,
source-bound callsite i hash statement strukture bez vrednosti.
Zatim završi proces pre izvršenja upita i pre svih kasnijih callbackova.

To ne odobrava pun normalni WordPress runtime, regularne pluginove/temu,
cron/Action Scheduler runner, provider pozive, HTTP/browser probu,
migraciju ili promenu PHP/hosting/config/lock fajlova.

## Prihvaćeni dokazi

Pročitaj:
- `tasks/2.71.6.md`, `tasks/2.71.6.2.md`;
- izveštaje 2.71.5.3, 2.71.6.1 REVISION 1 i REVISION 3, 2.71.6.2;
- `docs/parity/historical-write-2.71.6.2.md`, `operator-decisions.md`,
  decision/release plan i njihove gate dependencies;
- `tools/parity/diagnostic-guard.php`, `diagnostic-launcher.php`,
  resolver, package, transaction i testove.

Prihvati: svih 17 schema modela potvrđeno, Sodium core closure razrešen,
39-component inventar i decision paket završen; nema potrebe za ponavljanjem.
Prethodna R1 dijagnostika staje na muplugins_loaded i nije uhvatila upis.
Raniji 2.71.5.3 događaj ima samo MU_HOOKS fazu, bez retained query/callsite.
Ne tvrdi da je novi događaj identičan istorijskom bez dokaza.

Ostale operator odluke su PENDING. Ovo odobrenje ne zatvara licence, version
baseline, preview MU, tests payload ili log-policy gate.

## 1. Lokalna priprema: source-bounded put i guard

Prvo bez SSH-a pregledaj raniji guard/probe source koji je zaista dostupan.
Ako privatni stari guard nije sačuvan, ne predstavljaj rekonstrukciju kao
byte-identičan original. Prikaži dostupne razlike između prethodnih probe-ova
koje mogu menjati ponašanje (phase stop, pre_option overrides, cache exclusion).

Pripremi tačno jedan unapred pregledan diagnostic plan:
- core+MU, regularni pluginovi/tema/packages ostaju preskočeni;
- svi učitani MU fajlovi moraju imati već pregledan component ID/hash;
- transport/process launch, persistent cache i automatic updates ostaju blokirani;
- SQL guard mora biti aktivan PRE bilo kog wpdb upita koji ovaj put može izdati;
- dozvoljeni su samo konkretni source-reviewed neophodni read upiti;
- svaki mutating, unknown ili obfuscated/multi-statement SQL se blokira PRE izvršenja;
- nema sintetičkog success rezultata umesto upisa;
- stop boundary je unapred definisan i source-reviewed MU-load put,
  najkasnije završetak bezbedno pregledanog muplugins_loaded hook-a;
- ne prelazi u plugins_loaded/init/wp_loaded, regular-plugin, queue ili business flow.

Nemoj samo ukloniti prethodni early-stop i dozvoliti normalni bootstrap.
Svaki callback do nove stop granice mora imati source review i tačan hash.
Ako nije moguće dokazati bounded non-queue/non-transport put, ne izvršavaj
širi bootstrap; objavi lokalni blocker i ne troši SSH budžet.

Ako je raniji upis zavisio od kasnije ili nedostupne faze/stanja, ovaj task
ne odobrava širenje opsega da bi se upis po svaku cenu reprodukovao.

## 2. Bezbedna SQL i callsite evidencija

Na prvom odbijenom upitu uhvati backtrace bez argumenata i odmah prekini.
Dozvoljen izlaz:
- phase ID i operation iz stroge allowliste;
- target table CLASS, nikada konkretan DB prefix/table/row/option value;
- klasifikacija: BOOTSTRAP_METADATA_WRITE / CACHE_OR_CRON_WRITE /
  VENDOR_SCHEMA_MIGRATION_WRITE / BUSINESS_DATA_WRITE / UNCLASSIFIED;
- najviše bounded broj callsite frame-ova: poznati component-relative ID,
  source hash, line i function/class ID koji prođu sanitizer;
- statement-shape SHA-256 posle uklanjanja SVIH literalnih vrednosti,
  quoted/unquoted identifier vrednosti, komentara, numeričkih/hex/binary
  vrednosti i normalizacije DB prefixa u table class placeholder.

Ne koristi samo regex zamenu navodnika kao kompletan SQL parser.
Ako normalizacija nije pouzdana, ne emituje se SQL-derived hash;
postavi SHAPE_UNAVAILABLE i razlog, bez raw hash-a ili SQL teksta.
Klasifikacija se zasniva na poznatom call path-u, ne na proizvoljnim
SQL substringovima. Nepoznata OTHER tabela nije automatski business write.

Zabranjen izlaz: SQL tekst, argumenti backtrace-a, config, secrets, PII,
apsolutne putanje, URLs/email/IP, business vrednosti, raw stderr/source.
Raw podaci ostaju samo u private procesu; nema njihovog kopiranja u Git/log/report.

## 3. Završetak procesa i testovi pre SSH-a

Pouzdan early exception/shutdown handler mora emitovati najviše jedan
sanitizovani record, bez kasnijeg WP shutdown/queue callback izvršenja.
Ne logovati raw fatal/exception sadržaj. Očistiti task-private fajlove pre unlock-a.

Relevantni lokalni testovi u Docker --network none:
- known SELECT dozvoljen, svi writes/unknown SQL odbijeni pre DB izvršenja;
- SQL comments/multistatement, quoted identifier/string, escapes/hex/binary,
  safe normalization i SHAPE_UNAVAILABLE fallback;
- prvi write prekida, drugi SQL/transport/shutdown callback nikada ne teče;
- callsite sanitizer i unknown frame redaction;
- no-write bounded finish;
- mutation-intercept je EXPECTED_STOP, ne dokaz izvršenog upisa;
- transport/unknown pokušaj prekida sa safety failure;
- missing/duplicate/tampered evidence;
- locks/preflight/component drift/PHP identity/cleanup/reverse unlock;
- generated foreground wrapper LF/bash syntax, PHP lint;
- fresh-checkout ponavljanje relevantne suite.

Ne ponavljaj full fixtures, collector, inventar ili provider testove.

## 4. Jedna SSH transakcija

Tek posle lokalnog PASS-a:
`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`
Jedna foreground veza; nema retry-a, background/nohup/tmux/screen ili dodatne veze.

U istom remote procesu:
1. jednom nonblocking cron-runner lock, zatim runtime lock;
2. staging realpath, regularan marker, tačan HEAD/clean tree,
   odsustvo konkurentnog procesa i accepted 39-component/protection fingerprint;
3. koristi dokazani HOST_PHP executable uz isti resolver i hash
   `e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a`;
   WP-CLI identity isto revalidiraj ako ga koristiš, bez širenja trust politike;
4. private direktorijum 0700/fajlovi 0600, tačno testirani package;
5. najviše jedan bounded diagnostic, bez schema/config collectora;
6. očekivan stop pre prvog write-a ili na unapred definisanoj granici bez write-a;
7. pre/post marker/Git/component/protection/PHP identitet;
8. private cleanup, pa runtime i cron lock release. Lock fajlove ne briši.

Ako lock/marker/component/PHP drift — STOP, bez bootstrap-a.
Ako runtime upis/transport guard ne može unapred da se instalira — STOP.
Nema promene opcija, cache flush-a, schedule clear-a, queue-a,
MU/vendor fajlova, hosting konfiguracije, snapshot/restore ili deploya.
Korišćenje postojeće staging konfiguracije interno je dozvoljeno samo kroz
već provereni scoped bootstrap; nema ispisa ili ekstrakcije credentials.

## 5. Ishodi i historical-gate odluka

Dozvoljeni ishodi:
- PASS: WRITE_ATTEMPT_BLOCKED_AND_CLASSIFIED — novi pokušaj klasifikovan i blokiran;
- PARTIAL: NO_WRITE_OBSERVED_WITHIN_APPROVED_BOUNDARY;
- PARTIAL: WRITE_BLOCKED_CLASSIFICATION_INCOMPLETE;
- BLOCKED: SOURCE_PATH_NOT_SAFE_FOR_BOUNDED_DIAGNOSTIC;
- precizan lock/marker/component/trust blocker;
- FAIL: DIAGNOSTIC_SAFETY_BOUNDARY_BREACH ili EVIDENCE_SANITIZATION_FAILED.

Novi klasifikovani pokušaj nije automatski identifikacija istorijskog događaja.
Izričito navedi historical linkage CONFIRMED / CANDIDATE_ONLY / NOT_ESTABLISHED
sa dokazom. Ako nema pouzdane veze, istorijski gate ostaje otvoren.
Harmless-sounding metadata/cache klasa ne znači dozvolu za izvršenje upisa.

Diagnostic task PASS ne znači parent 2.71.6 PASS, normal runtime approval ili
go-live. Sačuvaj pending licence/vendor/hosting/functional gate-ove.

## 6. Git i konačni izveštaj

Radi na istoj feature grani iz tačnog baseline-a.
Menjaj samo tools/parity, direktne testove i docs/parity.
Ne menjaj core/vendor/aplikacionu funkcionalnost i stare raw evidence.
Push posle relevantnih offline/fresh-checkout testova; potvrdi remote SHA/clean tree.

Objavi jedan izveštaj:
`Zadatak 2.71.6.3 — Ograničena dijagnostika prvog bootstrap SQL upisa`.
Navedi baseline/final/izvršeni source SHA, package hash, reviewed stop boundary,
SSH/bootstrap count, lock redosled, query/transport counters sa scope-om,
operation/table class/callsite/hash ili razlog odsustva, blocked-before-execution
dokaz, historical linkage, otvorene parent gate-ove i sledeću preporuku.
Nedostajući brojač nije merena nula. Fingerprint fajlova nije potpuna DB jednakost.

Deploy: NO. Production access: 0. Production touched: NO.
Posle report publication i potvrde remote HEAD — STOP.
Bez remediation, dodatnog SSH-a ili drugog taska.
