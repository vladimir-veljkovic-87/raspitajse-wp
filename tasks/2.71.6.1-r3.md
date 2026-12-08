# Zadatak 2.71.6.1 — Runtime parity evidence — REVISION 3

Status: READY — REVISION 3
Supersedes: previous execution contracts of 2.71.6.1, not their immutable evidence.
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Accepted feature HEAD: `ba9a2d475bd255518641c94d5492ad5b2e0cf44b`
Expected staging marker/server HEAD: `8bba193a0c81813dc9d4c022f0fbe2b05f9640da`
Authorized SSH alias: `raspitajse-hostinger`
Deploy / production access / staging business or configuration mutations: FORBIDDEN.

## Cilj i dokazi

Razreši tačno dokazani `ISOLATION_CORE_SET_EXTRA` bez slepog proširenja allowliste,
zatim izvrši nezavisni read-only schema/config collector.

Pročitaj parent `tasks/2.71.6.md`, prethodne revizije kroz Git istoriju i REVISION 2
izveštaj na codex-reports. Poslednji izveštaj navodi feature HEAD iznad,
13 opaque core extras, bez DB konekcije i SQL 0/0/0.
Pročitaj `docs/parity/revision2-isolation-analysis.md`,
`tools/data-readiness/schema-isolation.php` i postojeći generator manifesta.

Prihvati bez ponavljanja:
- 39-component inventory i ranije klasifikacije;
- PHP trust resolver i dokazane MU hook registracije iz REVISION 1;
- postojeće lokalne fixture/schema/regresione rezultate;
- PARTIAL status roditeljskog parity zadatka.

Manifest od 45 core fajlova potiče iz jednog lokalnog SHORTINIT pokretanja.
Source analiza potvrđuje uslovne core putanje; to nije dokaz identiteta
13 remote extras. Ne tvrdi da je uzrok sodium, multisite ili druga komponenta
dok source/hash/call-path dokaz to ne potvrdi.

## Plan: discovery, lokalna source provera, finalni collector

Dozvoljene su najviše DVE NOVE foreground SSH transakcije:
A — bounded core-identity discovery bez DB konekcije;
B — finalni collector tek posle uspešne lokalne source provere i testova.
Nema drugih SSH veza, retry-a ili background držača lockova.
Svaka veza zasebno uzima i oslobađa oba locka; nema držanja lockova tokom
lokalne analize između veza. Ako se state između A i B promeni, B staje.

### Pre A: lokalna priprema

Dodaj identity-only režim postojećem collector-u:
- ista SHORTINIT/deferred-DB izolacija, transport zabrane i lifecycle provere;
- nema DB konekcije, SQL-a ili konfiguracionih vrednosti;
- za svaki extra dozvoljen je samo kanonski repo-relative ID iz već poznatog
  candidate core inventara, regular/non-symlink boolean i raw/LF SHA-256;
- naziv mora biti tačno član lokalno generisanog source identity kataloga,
  ne samo odgovarati regex-u wp-includes;
- za nepoznat ID, config/task/outside-root putanje samo opaque ID/kategorija/count;
- raw sadržaj, apsolutne putanje, URLs, PII i tajne ne smeju izaći;
- sve included core set razlike moraju biti deterministički iznete;
- uključenje MU/plugin/theme/drop-in ili post-SHORTINIT faze ostaje FAIL.

Source identity katalog nije execution allowlist. Mora biti generisan iz
prihvaćenog, version-bound core source-a na feature HEAD-u i sadržati
relativne ID-jeve i hash-eve. Ne dodaj arbitrary filesystem fajlove.
Discovery evidencija ne predstavlja isolation PASS niti schema PASS.

Testiraj sanitizaciju i negativne slučajeve, odsustvo DB konekcije,
poznat-but-not-approved core, nepoznat fajl, symlink, hash mismatch,
forbidden component i lifecycle breach. Relevantna offline suite mora proći.

### SSH A — core identity discovery

Jedna foreground invokacija kroz autorizovani alias.
Nonblocking cron-runner pa runtime lock.
Potvrdi realpath, regularan marker, tačan server HEAD/clean tree,
odsustvo konkurentnih procesa, ranije pinned protection/core/component hash-eve.
Koristi prethodno dokazani HOST_PHP target:
SHA-256 `e2515b44d580fcd159b33e009cafbeaec744b25d89add2be3130f48e2928728a`,
uz resolver proveru pre/posle. Nema novog PHP candidate skena.

Izvrši tačno jedan identity-only SHORTINIT pokušaj, bez SQL-a.
Zabeleži svih 13 extras ili dokazano drugačiji broj, known-ID/hash/status.
Postcheck marker/Git/component/protection/PHP identitet; cleanup task-private
0700/0600 direktorijuma; otpusti runtime pa cron lock. Lock fajlove ne briši.
Ako discovery ne može izneti identitete bezbedno, STOP sa preciznim razlogom.

### Lokalna provera posle A

Za SVAKI extra:
1. dokaži relative ID i hash protiv prihvaćenog core source-a;
2. identifikuj source include/call-path do SHORTINIT granice;
3. objasni uslov koji ga uključuje, ako se može dokazati;
4. proveri da nije drop-in/plugin/theme, post-boundary fajl ili izmenjen source;
5. napravi determinističan, source-anchored manifest i test.

Ne preuzimaj novu WordPress arhivu, ne menjaj core i ne prihvataj nepoznate
bajtove. Ako fajl nema odgovarajući prihvaćeni source ili je posle granice,
STOP/BLOCKED; ne širi allowlistu. Ne uključuj pun core katalog u execution allowlist.

Koriguj model manifesta samo na osnovu ovih dokaza:
- dozvoljeni core ID/hash;
- obavezni minimalni included set;
- eksplicitno opravdani uslovni core ID/hash.
Svaki stvarno učitan fajl mora imati odobreni hash; obavezni skup mora biti
prisutan, uslovni mogu biti odsutni samo prema dokumentovanoj politici.
Zabrana unknown included fajlova i lifecycle/protection provere ostaje.
Nije dovoljan kriterijum da fajl ima wp-includes prefiks.

Relevantni offline/fresh-checkout testovi: obe dokazive core putanje,
missing required, allowed optional absence, unexpected extra, changed bytes,
symlink, forbidden component, schema/query guard i realni izolovani MariaDB.
Ne ponavljaj ceo fixture lifecycle suite bez potrebe.

### SSH B — finalni collector

Dozvoljena samo kada su svih 13 identiteta i source-path dokazi zatvoreni.
Isti lock/preflight/PHP protokol; zahtevaj state identičan SSH A.
Kreiraj private package iz tačno testiranog commita.
Jedan direktni-PHP schema/config collector pokušaj:
- isolation check pre DB konekcije;
- allowlisted core wp-settings.php do SHORTINIT granice je dozvoljen;
- nema MU/plugin/theme/drop-in uključivanja;
- read-only exact SQL allowlist, mutating/unknown SQL odbijeni pre izvršenja;
- bez mail/HTTP/scheduler/payment transporta;
- tačno jedan sanitizovani evidence zapis;
- fizička šema svih 17 modela i samo bezbedno posmatrana konfiguracija;
- pre/post invarijante, cleanup i reverse unlock.

Nema on-server korekcije manifesta ili ponovnog pokušaja posle failure-a.
Drift detector se izvršava lokalno nad konačnim sanitizovanim dokazima.

## Obim i iskren status

Ne ponavljaj WP-CLI/MU diagnostic bootstrap. Historical write ostaje
UNRESOLVED_WRITE dok zaseban dokaz ne zatvori tu stavku.
SHORTINIT configured activation nije isto što i normalno runtime izvršavanje
pluginova/provider/queue funkcionalnosti. Ne izmišljaj nedostajuće statuse.

Uspešan collector znači `COLLECTOR_PASS_PARITY_OPEN`, ne automatski parent PASS.
License/entitlement, vendor verzije, preview MU, deployed tests payload,
historical write i operativni provider gate-ovi ostaju numerisani i otvoreni
ako nisu dokazano zatvoreni. Ne pokreći remediation ili deployment.

Dozvoljeni završeci revizije:
- `PARTIAL: COLLECTOR_PASS_PARITY_OPEN`;
- `BLOCKED: CORE_IDENTITY_OR_PROVENANCE_UNRESOLVED`;
- `BLOCKED: ISOLATION_<EXACT_PREDICATE>`;
- precizan lock/marker/component/PHP trust blocker;
- FAIL za isolation component, mutation/transport ili sanitizer breach.

## Git i izveštaj

Menjaj samo relevantne tools/parity, tools/data-readiness, njihove testove i
docs/parity/docs/data. Ne menjaj aplikacioni/vendor/core kod ili stare dokaze.
Pushuj istu feature granu posle relevantnih offline/fresh-checkout testova;
potvrdi remote HEAD i čist tree.

Objavi jedan novi konačni izveštaj:
`Zadatak 2.71.6.1 — REVISION 3`.
Navedi baseline/final SHA, izvršene source/package identitete, source dokaz za
svaki extra, manifest-policy diff, A/B counts i rezultate, svih 17 modela,
stvarno posmatranu konfiguraciju, brojače i njihove granice, drift rezultat,
otvorene parent gate-ove, pre/post invarijante, cleanup i lock redosled.
Deploy: NO. Production access: 0. Production touched: NO.
Prethodni izveštaji ostaju nepromenjeni. Posle objave STOP.
