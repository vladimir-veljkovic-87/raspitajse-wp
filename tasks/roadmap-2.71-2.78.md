# Raspitajse production-readiness roadmap — oblasti 2.71–2.78

Status: AUTHORITATIVE_SCOPE
Production access before 2.77: FORBIDDEN
Current active task remains: `tasks/current.md`

## Pravilo numeracije i završetka

Brojevi 2.71–2.78 predstavljaju cele oblasti rada, a ne pojedinačne uske taskove.

- Svaka oblast se deli na podzadatke `2.xx.1`, `2.xx.2`, `2.xx.3` itd.
- Podzadaci se mogu dodatno deliti, na primer `2.72.3.1`, kada je potreban bezbedan recovery ili fokusirana korekcija.
- Roditeljska oblast nije završena dok svi obavezni podzadaci nemaju prihvatljiv dokaz i dok završni acceptance gate oblasti ne prođe.
- Tehnički PASS jednog podzadatka ne znači PASS cele oblasti.
- BLOCKED/PARTIAL/FAIL nikada se ne preskače; dobija korektivni podzadatak u istoj oblasti.
- Sledeća roditeljska oblast počinje tek posle završnog PASS-a prethodne, osim read-only planiranja koje ne menja runtime.
- Svaki task mora navesti tačan scope, zavisnosti, dozvoljene mutacije, rollback/cleanup, testove, rezultat i sledeći korak.
- Produkcija je zabranjena do eksplicitnog 2.77 go-live zadatka.

## 2.71 — Produkcijski podaci, vendor pluginovi i konfiguracioni parity

Cilj oblasti: dokazati da kandidat za release radi sa produkcijski realnim podatkovnim modelom, podržanim vendor komponentama i konfiguracijom koja odgovara budućoj produkciji, bez tajni i bez pristupa produkciji.

Već korišćeni podzadaci 2.71.1–2.71.4.1 pokrivaju staging release infrastrukturu, snapshot/rollback, WordPress 7.1.5 refresh, verifier i transakcioni staging deploy. Oni su preduslov, ali ne zatvaraju celu oblast 2.71.

Preostali plan:

### 2.71.5 — Inventar i klasifikacija produkcijskih podataka

- mapiranje svih WordPress/core/plugin/custom tabela i važnih option/meta ključeva;
- vlasnik, izvor, PII/sensitive klasifikacija i retention za svaki skup;
- obavezni, opcioni, izvedeni i regenerabilni podaci;
- referencijalni integritet i orphan rizici;
- razlike staging fixture podataka prema realnom produkcijskom modelu;
- bez čitanja ili kopiranja produkcijskih vrednosti.

### 2.71.6 — Sanitizovani production-like dataset i migraciona proba

- deterministički sintetički/sanitizovani dataset reprezentativnog obima;
- zabrana PII i produkcijskih tajni;
- migracioni/import/export postupak;
- idempotency, collision, duplicate i rollback testovi;
- brojčana i referencijalna reconciliacija pre/posle;
- cleanup svih task-owned podataka.

### 2.71.7 — Vendor plugin inventar, licence i kompatibilnost

- kompletan inventar tema, vendor pluginova, drop-inova i MU pluginova;
- verzija, izvor, licenca/subscription, update kanal i vlasnik;
- kompatibilnost sa WordPress 7.1.5 i aktivnim PHP/MySQL okruženjem;
- poznate ranjivosti i abandoned-plugin rizik;
- aktivacija/deaktivacija, update i rollback proba na stagingu;
- potvrda da deploy ne prepisuje netaknute vendor rootove;
- plan zamene za nepodržane komponente.

### 2.71.8 — Konfiguracioni parity

- WordPress environment, URL/cookie/session konfiguracija;
- PHP verzija, ekstenzije, limiti i error/log policy;
- web server, TLS/proxy, filesystem dozvole i upload limiti;
- DB charset/collation/sql-mode/timezone i connection policy;
- object cache, page cache i invalidation ponašanje;
- cron/Action Scheduler režim;
- mail transport safety na stagingu i budući production transport contract;
- external HTTP allowlist/denylist;
- storage, backup i logging putanje;
- secrets samo kao redigovani presence/type dokaz.

### 2.71.9 — Drift detector i parity report

- automatizovan read-only parity checker;
- allowlisted očekivane razlike staging/production;
- fail-closed za neočekivani drift;
- machine-readable rezultat i ljudski sažetak;
- testovi za missing/extra/wrong-type/symlink/config drift;
- bez prikazivanja vrednosti tajni.

### 2.71.10 — Završni 2.71 acceptance gate

- svi podzadaci PASS;
- staging release stabilan i marker/verifier tačni;
- data reconciliation PASS;
- vendor compatibility PASS ili eksplicitno odobren mitigation;
- konfiguracioni parity PASS;
- otvoreni rizici, vlasnici i launch blokatori popisani;
- odluka `2.71 COMPLETE` ili povratak na korektivni podzadatak.

## 2.72 — Security, privacy i account-lifecycle hardening

Cilj oblasti: sistematski zatvoriti sigurnosne, privatnosne i lifecycle rizike za sve uloge i naloge.

### 2.72.1 — Threat model i security baseline

- assets, trust boundaries, uloge i napadačke površine;
- auth, admin, upload, forme, REST/AJAX, cron, email i payment boundaries;
- OWASP-style threat inventory;
- security headers, TLS, cookie i session baseline;
- secrets, filesystem i logging policy.

### 2.72.2 — Authentication i session hardening

- registracija, login/logout i email verification;
- password reset/change i session invalidation;
- brute-force/rate-limit/lockout zaštita;
- CSRF/nonces, fixation, remember-me i concurrent sessions;
- admin/MFA politika gde je primenljivo;
- user enumeration i error-message leakage.

### 2.72.3 — Authorization i tenant/object isolation

- capabilities za kandidata, poslodavca i administraciju;
- horizontal/vertical privilege escalation testovi;
- IDOR za poruke, prijave, oglase, profile i fajlove;
- REST/AJAX/admin-post permission matrica;
- direct URL i forged request negativni testovi.

### 2.72.4 — Account lifecycle

- kreiranje, aktivacija, suspenzija, reaktivacija i zabrana;
- promena emaila/uloge/organizacije;
- zatvaranje i brisanje naloga;
- orphan ownership, transfer i retention pravila;
- anonimization vs deletion;
- aktivne sesije, tokeni, poruke, prijave i oglasi pri promeni statusa.

### 2.72.5 — Privacy i data-subject prava

- consent i privacy notice;
- data minimization i purpose limitation;
- export/access/correction/deletion tokovi;
- retention i legal-hold izuzeci;
- audit bez PII leakage-a;
- third-party processors i transfer inventory;
- cookie/tracking provera.

### 2.72.6 — Input, upload i abuse hardening

- sanitization/escaping/validation;
- XSS, SQLi, SSRF, path traversal i command injection;
- upload MIME/content/size/filename i malware policy;
- spam/bot/CAPTCHA/rate-limit ponašanje;
- email/header/template injection;
- log forging i unsafe serialization.

### 2.72.7 — Dependency i vulnerability remediation

- WordPress core, teme, pluginovi i frontend biblioteke;
- CVE/advisory inventar;
- supported-version i update policy;
- uklanjanje mrtvih/disabled komponenti;
- patch, regression i rollback dokaz.

### 2.72.8 — Security/privacy regression suite i acceptance

- automatizovani pozitivni i negativni testovi;
- role/capability matrica;
- no-secret/no-PII log dokaz;
- account-lifecycle E2E;
- privacy export/delete dokaz;
- završni `2.72 COMPLETE` gate.

## 2.73 — Performance, mobile, accessibility i SEO provera

### 2.73.1 — Performance baseline i budžeti

- TTFB/LCP/INP/CLS i server metričke osnove;
- realistični cold/warm cache scenariji;
- page/query/request budžeti;
- najsporije rute i upiti.

### 2.73.2 — Backend, DB, cache i asset optimizacija

- query/N+1/index pregled;
- cache hit/miss i invalidation;
- cron/background uticaj;
- slike, CSS/JS/fontovi i compression;
- regresioni performance gate.

### 2.73.3 — Mobile i responsive QA

- ključne širine i stvarni touch tokovi;
- navigacija, forme, tabele, modal i upload;
- tastatura, viewport, zoom i orientation;
- kandidat/poslodavac/admin putanje.

### 2.73.4 — Accessibility

- WCAG 2.2 AA cilj;
- keyboard-only i focus management;
- screen-reader semantics i landmarks;
- labels/errors/status poruke;
- contrast, zoom/reflow i reduced motion;
- automatizovani i ručni dokaz.

### 2.73.5 — Technical SEO i discoverability

- robots/sitemap/canonical/noindex;
- title/meta/Open Graph;
- schema/structured data;
- redirects, 404/410 i pagination;
- duplicate/thin content;
- staging zabrana indeksiranja i production activation plan.

### 2.73.6 — Cross-browser i završni 2.73 gate

- podržani desktop/mobile browseri;
- Core Web Vitals/budžeti;
- mobile, accessibility i SEO PASS;
- dokumentovani izuzeci i vlasnici;
- `2.73 COMPLETE`.

## 2.74 — Email deliverability, scheduler i monitoring

### 2.74.1 — Email inventory i template correctness

- sve transactional/admin poruke i okidači;
- sender/reply-to, locale, linkovi i escaping;
- duplicate/idempotency i preference/unsubscribe pravila;
- no-PII leakage i preview testovi.

### 2.74.2 — Deliverability konfiguracija

- SPF, DKIM, DMARC i alignment;
- bounce/complaint/suppression tokovi;
- provider rate limit i retry policy;
- staging sink/capture i production activation plan;
- mailbox placement test plan.

### 2.74.3 — Scheduler i Action Scheduler pouzdanost

- kompletan job inventar i vlasnik;
- frequency, timezone, concurrency i lockovi;
- idempotency, retry/backoff i dead-letter postupak;
- missed/duplicate/stuck job recovery;
- bez legacy konkurentnih schedulera.

### 2.74.4 — Monitoring, health i alerting

- uptime, HTTP, PHP, DB, cache, disk i queue health;
- email/scheduler failure metriке;
- log rotation, retention i redaction;
- pragovi, kanali, de-dup i eskalacija;
- synthetic probes bez poslovne mutacije.

### 2.74.5 — Incident runbooks i acceptance

- mail outage, scheduler backlog, disk/db/cache incident;
- ownership i response procedure;
- test alarma i recovery dokaz;
- `2.74 COMPLETE`.

## 2.75 — Backup/restore i rollback generalna proba

### 2.75.1 — Backup politika i inventar

- DB, WordPress fajlovi, uploads, config references i deploy state;
- frequency, retention, encryption i offsite kopija;
- access control i tajne;
- RPO/RTO ciljevi.

### 2.75.2 — Backup integritet i automatizacija

- checksum, completeness i age monitoring;
- failed/partial backup alert;
- restore metadata i version compatibility;
- redigovani dokaz bez sadržaja podataka.

### 2.75.3 — Izolovani full restore test

- nova izolovana destinacija;
- DB + filesystem + uploads + konfiguracioni contract;
- referencijalna i funkcionalna verifikacija;
- meren RPO/RTO;
- cleanup izolovanog restore-a.

### 2.75.4 — Application/release rollback proba

- code/core/vendor/config/data compatibility;
- partial deploy i failed migration scenariji;
- marker/manifest/snapshot konzistentnost;
- forward-fix vs rollback decision gate.

### 2.75.5 — Disaster-recovery generalna proba

- simulacija gubitka primarne instance;
- DNS/TLS/storage/DB koraci bez produkcijske promene;
- runbook i ownership;
- dokaz da RPO/RTO ciljevi mogu biti ispunjeni;
- `2.75 COMPLETE`.

## 2.76 — Finalni UAT i launch acceptance

### 2.76.1 — UAT plan, podaci i matrica uloga

- kandidat, poslodavac, administrator i anonimni korisnik;
- task-owned/sintetički fixture podaci;
- acceptance kriterijumi i cleanup;
- browser/device matrica.

### 2.76.2 — Kandidatski end-to-end tokovi

- registracija/profil/pozicije/pretraga;
- prijava i status praćenje;
- poruke/notifikacije;
- privacy/account lifecycle slučajevi.

### 2.76.3 — Poslodavački end-to-end tokovi

- registracija/profil/paket ili free policy;
- kreiranje/objava/izmena/zatvaranje oglasa;
- pregled kandidata i komunikacija;
- expiry/quota/approval tokovi.

### 2.76.4 — Admin i operativni tokovi

- moderacija, support i audit;
- scheduler/mail/monitoring vidljivost;
- recovery i rollback operativna spremnost;
- least-privilege dokaz.

### 2.76.5 — Regression, defect triage i re-test

- svi P0/P1/P2 nalazi;
- vlasnik, rok i launch blokator status;
- korektivni taskovi i ponovljeni UAT;
- nema prećutno prihvaćenih kritičnih nalaza.

### 2.76.6 — Launch acceptance i GO/NO-GO paket

- svi prethodni parent gate-ovi COMPLETE;
- finalna release/checksum/inventory potvrda;
- backup/rollback/runbook/on-call spremnost;
- poslovni i tehnički sign-off;
- eksplicitna GO ili NO-GO odluka;
- `2.76 COMPLETE`.

## 2.77 — Kontrolisani production deploy — GO-LIVE

Ova oblast se kreira i izvršava samo posle eksplicitnog GO iz 2.76.

### 2.77.1 — Production preflight i change freeze

- tačan release SHA i immutable artifact;
- maintenance/change window;
- poslednji backup i restore-readiness;
- monitoring/on-call/rollback ownership;
- config/secrets presence dokaz bez vrednosti.

### 2.77.2 — Kontrolisani production deploy

- propisani lockovi i jedan deployment owner;
- detaljan mutation plan;
- automatizovani gate-ovi;
- rollback triggeri;
- bez ad-hoc ručnih izmena.

### 2.77.3 — Immediate production smoke

- read-only zdravlje i ključni anonimni/auth tokovi;
- DB/cache/scheduler/mail bez neželjene mutacije;
- error/log/monitoring pregled;
- rollback ako bilo koji critical gate ne prođe.

### 2.77.4 — Go-live acceptance

- marker/release/config parity;
- product owner/technical owner potvrda;
- otvoreni nalazi i monitoring plan;
- `GO-LIVE COMPLETE` ili potvrđen rollback.

## 2.78 — Post-launch monitoring i stabilizacija

### 2.78.1 — Prvih 1–2 sata

- uptime/error/latency/resource monitoring;
- auth, mail, scheduler i ključni tokovi;
- incident triage i rapid rollback kriterijumi.

### 2.78.2 — Prvih 24 sata

- trendovi, queue/backlog, email deliverability;
- DB/cache/disk i plugin greške;
- support signal i poslovni KPI sanity check;
- korektivni hotfix samo kroz kontrolisan postupak.

### 2.78.3 — 72 sata i 7 dana

- stabilnost, performance i error budget;
- scheduler/mail/backup kontinuitet;
- security/privacy incident review;
- post-launch defect backlog i prioriteti.

### 2.78.4 — Stabilization closeout

- svi incidenti zatvoreni ili imaju vlasnika/rok;
- privremene zaštite i task-owned podaci očišćeni;
- dokumentacija/runbook ažurirani;
- finalni production baseline/tag/report;
- retrospektiva i prelazak u redovno održavanje;
- `2.78 COMPLETE`.

## Obavezni parent acceptance format

Poslednji podzadatak svake oblasti mora objaviti:

- listu svih podzadataka i rezultate;
- tačne branch/commit/deploy markere;
- test i evidence linkove;
- otvorene rizike po ozbiljnosti;
- produkcijski pristup/mutacije;
- rollback/cleanup stanje;
- eksplicitno `2.xx COMPLETE: PASS` ili `2.xx INCOMPLETE`;
- preporuku sledeće roditeljske oblasti samo kada je trenutna COMPLETE.
