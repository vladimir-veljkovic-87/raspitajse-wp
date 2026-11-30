# Zadatak 2.71.5 — Production-data readiness

Status: READY
Parent area: 2.71 — Produkcijski podaci, vendor pluginovi i konfiguracioni parity
Required outcome: END_TO_END_THIS_EXECUTION
Base/release HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
New branch: `feature/task-2.71.5-production-data-readiness`
Current staging marker: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Production access: FORBIDDEN

## Cilj

U jednom zadatku isporuči kompletnu osnovu za production-like podatke:

1. dokumentovan i mašinski čitljiv inventar podatkovnog modela;
2. klasifikaciju PII/sensitive, retention, vlasništva i obnovljivosti;
3. deterministički, potpuno sintetički dataset reprezentativnih korisničkih tokova;
4. repo-owned import, verify i cleanup alat koji je idempotentan i fail-closed;
5. izolovanu migracionu/import probu sa dva uzastopna importa, proverom integriteta i potpunim cleanup-om;
6. ograničenu read-only potvrdu staging šeme bez čitanja poslovnih vrednosti;
7. testove, dokumentaciju, push feature grane i konačni izveštaj.

Ovo je razvojni zadatak. Sam inventar, plan, read-only pregled ili nedovršen generator nisu završetak.

Ne traži dodatno korisničko odobrenje za rad izričito dozvoljen ovim dokumentom. Zaustavi se samo na konkretnom safety blockeru definisanom ispod.

## Obavezni izvori i prethodni dokaz

Pre implementacije pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_PROJECT_CONTEXT.md`;
- `CODEX_WORKFLOW.md`;
- `STAGING_MUTATION_POLICY.md`;
- `tasks/roadmap-2.71-2.78.md` sa grane `codex-tasks`;
- završni izveštaj 2.71.4.1 na `codex-reports`, commit `6abc8138afc9075989390c5450c199927e18bddc`;
- relevantni owned MU pluginovi i njihove postojeće testove;
- aktivne podatkovne modele u WP Job Board Pro, WP Private Message, WooCommerce i owned kodu.

Prihvati PASS zadatka 2.71.4.1. Ne ponavljaj staging deploy, snapshot ili verifier.

## Git i scope

1. Fetchuj `origin` i potvrdi da postoji tačan base commit.
2. Radni checkout mora biti čist.
3. Kreiraj novu granu isključivo iz:
   `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.
4. Ne menjaj `main`, `staging`, `stage`, ranije feature grane, `codex-tasks` ili `codex-reports`.
5. Dozvoljeni scope:
   - novi repo-owned alati i testovi za data readiness;
   - dokumentacija inventara i runbook;
   - minimalna izmena postojećeg owned test harnessa samo ako je nužna za integraciju.
6. Zabranjeno:
   - izmene WordPress core-a;
   - izmene vendor pluginova, vendor tema ili njihovih podataka;
   - deploy;
   - izmene staging baze, uploads-a, opcija, cache-a ili cron-a;
   - produkcijski pristup;
   - stvarni email, HTTP, payment ili scheduler transport.

## A. Inventar podatkovnog modela

Inventar nemoj zasnivati samo na imenima direktorijuma. Izvorno pregledaj registracije tabela, CPT-ova, taksonomija, user/post/order meta podataka, option ključeva, upload/file referenci i Action Scheduler/WooCommerce veza.

Kreiraj verzionisani dokument, preporučeno:

- `docs/data/production-data-inventory.md`;
- mašinski čitljiv manifest u istom direktorijumu, JSON bez komentara i sa stabilnim redosledom.

Za svaki relevantan skup navedi najmanje:

- kanonski identifikator;
- fizičko skladište: tabela, CPT/taksonomija, meta/option namespace ili fajl;
- owning komponentu;
- primarne i spoljne/logičke veze;
- lifecycle i source of truth;
- klasifikaciju: PUBLIC, INTERNAL, PII, SENSITIVE ili SECRET;
- retention/anonymization zahtev;
- da li je obavezan, opcioni, izveden ili regenerabilan;
- da li sme u sintetički fixture;
- cleanup redosled;
- rizik orphan zapisa.

Minimalno pokrij:

- WordPress users/usermeta, posts/postmeta, terms i options;
- candidate profile/CV/desired positions;
- employer/company profil;
- job listing lifecycle;
- application lifecycle;
- private-message thread/message/participant veze;
- packages, WooCommerce orders i entitlement veze;
- notifications i owned scheduler state;
- uploads/attachments i reference;
- WPForms/contact/spam podatke ako su deo runtime modela;
- Action Scheduler tabele kao operativne, ne poslovne fixture podatke.

Ne kopiraj vrednosti iz staginga ili produkcije. Ne upisuj nazive tajnih option ključeva ako bi to povećalo rizik; koristi bezbedan namespace/purpose opis.

## B. Deterministički sintetički dataset

Implementiraj repo-owned fixture paket. Tačan raspored fajlova izaberi prema postojećim konvencijama, ali mora postojati jedan stabilan CLI entry point sa komandama ekvivalentnim:

- `plan` — prikaži samo očekivane entitete i količine;
- `import` — kreiraj ili uskladi isključivo task-owned fixture podatke;
- `verify` — proveri inventar, veze, statuse, količine i PII zabrane;
- `cleanup` — ukloni isključivo task-owned fixture podatke obrnutim redosledom zavisnosti.

Obavezna svojstva:

- fiksan dataset ID i namespace, npr. `rs2715`;
- stabilni natural ključevi i deterministički rezultat;
- svi emailovi pod `example.invalid`;
- izmišljena imena, kompanije, telefoni, adrese i sadržaj;
- bez realnih domena, kredencijala, tokena, payment ID-jeva ili kopiranih medija;
- svi kreirani redovi/objekti moraju imati task-owned marker koji cleanup proverava;
- odbijanje rada ako environment nije eksplicitno dozvoljen test/local;
- staging režim mora biti read-only u ovom zadatku;
- produkcija mora biti hard-fail čak i uz pogrešan CLI argument;
- transakcije gde ih storage podržava i rollback na grešku;
- siguran nastavak posle prekinutog importa;
- cleanup nikada ne sme brisati zapis bez tačnog marker + namespace dokaza.

Dataset mora obuhvatiti reprezentativne relacije i edge cases, najmanje:

- candidate i employer naloge sa pripadajućim profilima;
- više desired-position kombinacija;
- oglase u draft/pending/published/expired stanju;
- prijave u svim podržanim statusima;
- private-message threadove sa obe uloge i više poruka;
- package/entitlement slučajeve koji ne zahtevaju stvarno plaćanje;
- minimalne attachment reference sa lokalnim benignim fixture fajlom ili eksplicitnim no-file slučajem;
- namerno odsutan opcioni podatak;
- jedan bezbedan granični Unicode/duži tekst slučaj.

Količine moraju biti dovoljno velike da otkriju pogrešne joinove i N+1 pretpostavke, ali male za brz offline test. Dokumentuj tačne količine; nemoj generisati nasumične vrednosti bez fiksnog seed-a.

## C. Integritet, PII i orphan provere

`verify` mora fail-closed proveriti najmanje:

- tačne količine po tipu/statusu;
- jedinstvenost natural ključeva;
- sve parent/child, author/owner i participant veze;
- application → job → employer i message → thread → participant veze;
- entitlement/package veze;
- odsustvo orphan task-owned meta/term/file zapisa;
- odsustvo realističnih tajni i zabranjenih domena;
- da nijedan red izvan task namespace-a nije promenjen;
- da cleanup vraća aggregate fingerprint pre importa.

Dodaj eksplicitni PII/secret linter za fixture izvore i generisani izvoz. Bar proveri privatne/public IP adrese, realne TLD emailove, authorization/token obrasce, payment/provider ID obrasce i neočekivane apsolutne putanje. Dozvoljene test vrednosti navedi uskom allowlistom.

## D. Izolovana import/migraciona proba

Izvrši u disposable lokalnom okruženju, po mogućnosti Docker kontejnerima:

1. podigni čist kompatibilan DB i WordPress test runtime;
2. instaliraj/učitaj potrebne repo komponente bez mrežnog transporta tokom testa;
3. snimi pre-import aggregate fingerprint svih tabela/fajlova koje alat može menjati;
4. pokreni `plan`;
5. pokreni prvi `import` i `verify`;
6. pokreni drugi `import` i dokaži idempotenciju: nema duplikata ni neočekivanih promena;
7. simuliraj jedan prekid usred importa i dokaži rollback ili bezbedan resume;
8. pokreni `cleanup`;
9. dokaži povratak aggregate fingerprinta na pre-import stanje;
10. ponovi ceo harness iz svežeg checkouta finalnog commita.

Test runtime ne sme imati mrežni izlaz dok se fixture izvršava. Mail, HTTP, scheduler i payment transport moraju biti stubovani/blokirani i broj stvarnih pokušaja mora ostati 0.

Ako Docker nije dostupan, napravi ekvivalentan disposable lokalni MySQL/MariaDB harness. Nedostatak jednog konkretnog alata nije razlog da se zadatak prekine pre pokušaja bezbedne ekvivalentne realizacije.

## E. Jedna read-only staging potvrda

Tek posle prolaska lokalnih testova dozvoljena je najviše jedna foreground SSH invokacija:

`ssh raspitajse-hostinger 'bash --noprofile --norc -s'`

Svrha je samo potvrda da dokumentovani fizički model odgovara staging šemi na markeru `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`.

Pravila:

- preuzmi `flock -n` prvo cron-runner, zatim runtime lock; otpusti obrnutim redosledom;
- potvrdi marker i environment staging;
- najviše jedan guarded WordPress bootstrap;
- regularne pluginove/teme ne učitavaj ako se potrebni nazivi mogu potvrditi bez njih;
- dozvoljeno je čitati samo: nazive/prefikse tabela, kolone/indekse/constraints gde postoje, registrovane type/taxonomy identifikatore i aggregate count opsege;
- ne čitaj niti prikazuj redove, user podatke, post sadržaj, email, telefon, adresu, meta/option vrednosti, cron argumente, SQL tekst, konfiguraciju ili tajne;
- ne piši u DB/cache/filesystem osim task-private privremenog probe fajla koji se briše u istoj sesiji;
- mutation SQL, mail, HTTP, scheduler i payment brojači moraju biti 0;
- bez browser testa;
- bez druge SSH veze ili retry-a.

Ako se relevantan model ne može bezbedno potvrditi bez čitanja vrednosti, označi ga `UNVERIFIED_RUNTIME` u inventaru i nastavi; to samo po sebi nije blocker ako je izvorni dokaz kompletan.

## F. Testovi i acceptance

Obavezno:

- `git diff --check`;
- sintaksna/lint provera svih novih Bash/PHP/JSON fajlova;
- validacija JSON šeme/manifesta i stabilnog sortiranja;
- fixture harness najmanje dva kompletna prolaza;
- duplicate import/idempotency;
- injected failure/resume ili rollback;
- corrupted/wrong namespace odbijanje;
- cleanup scope negativni test: ne sme obrisati non-task zapis;
- PII/secret linter pozitivni i negativni test;
- postojeće fokusirane regresije za candidate desired positions, employer job posting, applications i private messages;
- fresh-checkout ponavljanje finalnog harnessa;
- finalni working tree čist.

PASS zahteva:

- kompletan dokument i mašinski manifest;
- deterministički fixture alat sa `plan/import/verify/cleanup`;
- izolovani import + verify + drugi import + failure + cleanup dokaz;
- pre/post aggregate fingerprint jednak;
- stvarni transporti 0;
- staging mutacije 0;
- produkcijski pristup 0;
- push samo feature grane;
- javno dostupan konačni izveštaj.

## Dozvoljeni završni ishodi

- `PASS: PRODUCTION_DATA_READINESS_FOUNDATION_VERIFIED`
- `PARTIAL: SOURCE_INVENTORY_COMPLETE_RUNTIME_GAP_DOCUMENTED` samo ako ograničena staging provera bezbedno ne može potvrditi deo šeme, dok su implementacija i svi lokalni testovi prošli.
- `BLOCKED: BASE_OR_REMOTE_STATE_CHANGED`
- `BLOCKED: STAGING_MARKER_CHANGED`
- `BLOCKED: STAGING_LOCK_BUSY`
- `FAIL: FIXTURE_INTEGRITY_OR_CLEANUP_FAILED`
- `FAIL: PII_OR_NON_TASK_MUTATION_DETECTED`

Ne završavaj sa „plan pripremljen“, „inventar započet“, „potreban je sledeći task“ ili „Docker nije dostupan“ ako postoji bezbedna ekvivalentna lokalna realizacija.

## Commit, push i izveštaj

Ako svi obavezni lokalni gate-ovi prođu:

1. commituj rezultat na `feature/task-2.71.5-production-data-readiness`;
2. pushuj samo tu granu;
3. potvrdi remote HEAD i čist working tree;
4. objavi tačno jedan konačni izveštaj za:
   `Zadatak 2.71.5 — Production-data readiness`.

Izveštaj mora sadržati:

- rezultat i reason code;
- base i finalni commit;
- tačne promenjene fajlove;
- inventarisane skupove i klasifikacije bez vrednosti;
- dataset ID, seed, entitete i količine;
- rezultate prvog/drugog importa, failure testa, verify i cleanup-a;
- pre/post fingerprint rezultat bez osetljivih podataka;
- PII/secret linter rezultat;
- staging SSH/bootstrap/lock brojače i read-only potvrđene/UNVERIFIED_RUNTIME skupove;
- DB/file mutation i transport brojače;
- Deploy: NO;
- Production access: 0;
- Production touched: NO;
- link ka feature grani i izveštaju.

Ne integriši granu i ne pokreći 2.71.6. Posle objave izveštaja — STOP.
