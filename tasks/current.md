# Zadatak 2.71.6.2 — Uskladi parity odluke i pripremi izvršiv release plan

Status: READY
Scope: COMPLETE_LOCAL_PARITY_DECISION_AND_REMEDIATION_PACKAGE
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Accepted base HEAD: `a52e1e856572f88cb61eca221b90a5935aa5782e`
Parent: `tasks/2.71.6.md`
Accepted collector contract: `tasks/2.71.6.1-r3.md`
SSH, staging access, deploy, production access: FORBIDDEN for this task.

## Cilj

Collector je završen. Ne praviti novu runtime probu, novi inventar ili novi 2.71.5.x.
Iskoristi postojeći source i sanitizovani REVISION 3 evidence da:
1. uskladiš svih 39 component decisions, activation i configuration odluke sa stvarnim dokazima;
2. trajno sačuvaš zatvoren SCHEMA_GAP za svih 17 modela bez lažnog parent PASS-a;
3. razdvojiš mehanički proverljive nalaze od operator/license i functional-runtime odluka;
4. implementiraš offline provere konzistentnosti i determinističan remediation/release plan;
5. pripremiš kratku listu stvarnih odluka za korisnika i precizan staging change plan,
   ali ništa od tih promena ne izvršavaš.

Uspeh ovog zadatka:
`PASS: PARITY_DECISION_PACKAGE_COMPLETE_LAUNCH_GATES_OPEN`.
Ovo je PASS lokalnog decision/release paketa, NE PASS 2.71.6, NE GO-LIVE.
Parent drift detector mora ostati nonzero dok stvarni gate-ovi nisu zatvoreni.

## Prihvaćeni dokazi

Pročitaj parent task i izveštaj 2.71.6.1 REVISION 3 na codex-reports,
`docs/parity/runtime-2.71.6.1-r3-*.json`, core source proof,
postojeći candidate/decisions/component matrix i deployment/rollback dokumentaciju.

Prihvati:
- svih 17 modela DATA_READINESS_CONFIRMED;
- 144 schema + 9 configuration read SQL, mutating/unknown 0;
- environment staging, WP 7.1.5, DB option 61833;
- 25 configured active plugin IDs, Superio child/parent;
- HPOS_CONFIGURED i WPFORMS LITE_ACTIVE sa ograničenjima iz dokaza;
- manifest policy dokaz za native Sodium i compatibility fallback;
- nepromenjen marker/component/protection state i uredan cleanup.

Ne ponavljaj offline full fixture suite osim ako menjaš njen funkcionalni source.
Ne pristupaj stagingu, ne preuzimaj privatni source, ne čitaj credentials.

## A. Evidence-backed decision matrica

Za svih 39 postojećih component zapisa razdvoji polja:
- installed source identity/version i candidate/deployed razliku;
- configured activation;
- observed runtime registration;
- funkcionalna kompatibilnost: TESTED / NOT_TESTED;
- provenance/use rights i update/support entitlement, odvojeno;
- deployment ownership: SITE / HOST_MANAGED;
- release disposition i konkretan gate.

Zameni zastarele UNKNOWN activation labele samo kada R3 dokaz stvarno potvrđuje
configured stanje. MU/drop-in EXCLUDED_FROM_SHORTINIT nije INACTIVE.
Nemoj odsutnu commercial potvrdu pretvoriti u odobrenje.
Repo-owned plugin bez License headera ne zahteva automatski premium kupovinu:
klasifikuj poreklo i jasno odvoji nedostajući metadata header od stvarno
nedokazanog prava korišćenja treće strane.

Nema blanket approval-a, svi approval zahtevi su pending.
Dozvoljene disposition vrednosti:
- EVIDENCE_CONFIRMED_NO_CHANGE;
- EXPECTED_ENVIRONMENT_DIFFERENCE (samo dokumentovana pravila, bez nove approval tvrdnje);
- OPERATOR_DECISION_PENDING;
- COMPATIBILITY_TEST_REQUIRED;
- STAGING_CHANGE_PROPOSED;
- FUNCTIONAL_RUNTIME_VERIFICATION_REQUIRED.

Svako polje ima evidence reference, scope i freshness/source commit.
Sačuvaj stare raw evidence i prethodne odluke kao istoriju.

## B. Configuration gap normalizacija

Popuni opažene vrednosti iz R3 i odvoji:
- observed normal constants/configured DB values;
- process-forced isolation flagove;
- source/hook evidence;
- funkcionalnu/provider proveru koja nije urađena.

Razreši svih 5 unclassified configuration fields u tipu/scope-u decision modela
bez izmišljanja njihovih vrednosti. CRONTAB_UNAVAILABLE ostaje nedokazani
schedule, ne disabled cron. Undefined cron/HTTP/update constants pre MU nisu
dokaz odsustva normalnih zaštita. Probe cache false nije normalni cache status.
Debug/log konfiguraciju evidentiraj kao konkretan pre-launch review gate.

## C. Historical write — offline analiza bez tvrdnje o starom događaju

Pregledaj samo već raspoloživ repo-owned source i guard faze.
Ako možeš napraviti determinističan lokalni reproducer u disposable DB,
dodaj ga sa query interceptorom koji blokira pre upisa.
Emituje samo operation/table class/callsite ID, bez SQL vrednosti.
Testiraj safety granice i source-path dokaz.

Lokalna reprodukcija može dati CANDIDATE_CAUSE, ali ne potvrđuje identitet
ranijeg staging događaja. Ako nema dovoljno dokaza, ostavi
UNRESOLVED_WRITE sa jednom tačno opisanom potrebnom future dijagnostikom.
Ovaj task ne uključuje SSH niti dozvolu da se write izvrši/emulira na stagingu.

## D. Izvršiv, ali neizvršen remediation plan

Napravi machine-readable plan sa stabilnim gate ID-jevima, zavisnostima,
target component/hash, evidence ref, owner, rizikom, needed approval,
acceptance check i rollback radnjom. Svaki korak jasno navodi:
LOCAL_CODE / STAGING_FILE_CHANGE / STAGING_RUNTIME_TEST /
HOSTING_PANEL_ACTION / USER_ENTITLEMENT_CONFIRMATION.

Obavezno obuhvati:
- preview-domain MU: preporuka retain/disable sa konkretnim razlogom i reversibility;
- nested MU tests payload: tačan scope i predlog da se deployment izvozom isključi test payload,
  bez brisanja runtime fajlova ili menjanja vendor source-a;
- candidate/deployed WooCommerce, Elementor, LiteSpeed i sve evidentirane version razlike:
  ne preporučuj slepi downgrade staginga na stariji candidate;
  dokumentuj predloženi version baseline i potrebne kompatibilnost testove;
- licencu/use rights/update support samo gde dokaz zaista nedostaje;
- historical write;
- HPOS/WPForms decision bez migracije ili prebacivanja authority-ja;
- normalne cron/AS/mail/cache/update/monitoring i HTTPS functional gate-ove;
- debug/log review i log privacy/retention granice;
- budući staging acceptance sa tačnim lock, immutable snapshot i rollback protokolom.

Plan ne sme sadržati credentials, PII, full config values, broad delete/cleanup,
bulk queue execution, production putanje ili komande za production.

Napravi kratki `operator-decisions.md` sa najviše 5 grupisanih pitanja:
šta korisnik treba da odluči/potvrdi, preporuka i posledica.
Ne traži od korisnika da ručno odobrava već dokazano mehaničko stanje.
Ne blokiraj lokalni završetak dok čekaš te odgovore: ostavi pending gate-ove.

## E. Alati i testovi

Uredi drift/decision alate tako da odvojeno izlaze:
- evidence completeness;
- decision-package completeness;
- release/launch acceptance.

Testovi moraju dokazati:
- schema PASS ostaje zatvoren kada postoje otvoreni license/runtime gate-ovi;
- configured activation nije normal runtime;
- unknown field/component i nedostajući dokaz ostaju fail-closed;
- operator pending nikada ne daje launch PASS;
- remediation plan je determinističan i ima owner/rollback/dependencies;
- nijedan gate ne nestaje samo preimenovanjem u approved;
- sanitized output i stale/duplicate/tampered evidence se odbijaju.

Pokreni relevantne offline testove u Docker --network none, lint/diff check,
determinističnu regeneraciju i fresh-checkout ponavljanje.
Ne ponavljaj inventory prikupljanje ili staging collector.

## Git, rezultat i publikacija

Menjaj samo docs/parity, tools/parity i direktno potrebne lokalne testove.
Ne menjaj vendor/core/staging/aplikacionu funkcionalnost.
Radi na istoj feature grani iz tačnog baseline-a.
Push posle testova, potvrdi remote SHA i clean tree.

Konačni izveštaj:
`Zadatak 2.71.6.2 — Uskladi parity odluke i pripremi izvršiv release plan`.
Navedi:
- PASS/PARTIAL za ovaj lokalni paket, zaseban parent release status;
- base/final SHA, changed files i testove;
- evidence-backed promene decision matrice;
- tačan broj gate-ova po tipu/owneru, bez inflacije duplikatima;
- najviše 5 grupisanih operator odluka;
- preporučeni sledeći izvršni korak i tačan scope potrebnog odobrenja;
- SSH count 0; staging access 0; Deploy NO; Production access 0.

PASS lokalnog paketa dozvoljen samo ako svi artefakti/testovi postoje i nijedan
missing runtime/operator dokaz nije lažno zatvoren.
Parent 2.71.6 i cela 2.71 ostaju otvoreni. Ne počinji 2.72, remediation ili deploy.
Posle objave izveštaja STOP.
