# Raspitajse production-readiness roadmap — oblasti 2.71–2.78

Status: AUTHORITATIVE_SCOPE  
Production access before 2.77: FORBIDDEN  
Current active task remains: `tasks/current.md`

## Pravilo obuhvata i završetka

Brojevi 2.71–2.78 predstavljaju cele oblasti rada, a ne pojedinačne uske taskove.

- Svaka oblast se deli na mali broj sadržajnih, end-to-end podzadataka.
- Jedan podzadatak treba da isporuči zaokružen rezultat, a ne samo jednu tehničku proveru.
- Pod-podzadaci, na primer `2.72.2.1`, uvode se samo za korekciju stvarnog BLOCKED/PARTIAL/FAIL rezultata ili za bezbedan recovery.
- Roditeljska oblast nije završena dok svi obavezni ishodi nisu dokazani i njen završni acceptance gate ne prođe.
- PASS jednog podzadatka ne znači PASS cele oblasti.
- Sledeća oblast počinje tek posle `2.xx COMPLETE: PASS`, osim read-only planiranja bez runtime mutacija.
- Svaki task mora navesti scope, zavisnosti, dozvoljene mutacije, lock/rollback/cleanup, testove, dokaze, rezultat i sledeći korak.
- Task treba napisati tako da Codex može da ga završi u jednom izvršenju kada ne postoji stvarni spoljašnji blocker.
- Produkcija je zabranjena do eksplicitnog 2.77 go-live zadatka.

## 2.71 — Produkcijski podaci, vendor pluginovi i konfiguracioni parity

Cilj: dokazati da release kandidat radi sa produkcijski realnim podatkovnim modelom, podržanim vendor komponentama i konfiguracijom koja odgovara budućoj produkciji, bez tajni i bez pristupa produkciji.

Dosadašnji podzadaci 2.71.1–2.71.4.1 pokrivaju staging release infrastrukturu, snapshot/rollback, WordPress refresh, verifier i transakcioni staging deploy. Oni su preduslov, ali ne zatvaraju celu oblast.

### 2.71.5 — Production-data readiness

Jedan zaokružen paket obuhvata:

- inventar WordPress, plugin i custom tabela, važnih option/meta ključeva i fajlova;
- klasifikaciju PII/sensitive, retention, vlasništvo i izvor podataka;
- obavezne, opcione, izvedene i regenerabilne skupove;
- referencijalni integritet, orphan rizike i razlike postojećih fixture podataka;
- deterministički sintetički ili propisno sanitizovani production-like dataset bez produkcijskih tajni;
- reprezentativan obim, edge-case naloge i relacije;
- import/migracionu probu, idempotenciju, cleanup i ponovljivost;
- data-integrity i ključne product regresije;
- izveštaj o poznatim ograničenjima dataset-a.

### 2.71.6 — Vendor i configuration parity

Jedan zaokružen paket obuhvata:

- inventar vendor pluginova, tema, drop-inova i MU pluginova;
- vlasnika, izvor, verziju, licencu, update kanal, podršku i rollback za svaku komponentu;
- kompatibilnost sa WordPress/PHP verzijama i release kandidatom;
- uklanjanje ili eksplicitno opravdanje nepoznatih, napuštenih i dupliranih komponenti;
- parity WordPress/PHP/web/DB/cache/cron/mail/HTTP/storage/logging postavki;
- samo prisustvo i pravilno ožičenje tajni, nikada njihove vrednosti;
- environment-only razlike kao dokumentovane allowlist izuzetke;
- mašinski čitljiv drift detector za kritične fajlove, verzije, manifeste i runtime capability-je;
- čist parity izveštaj ili zatvoren spisak odobrenih razlika;
- offline i staging-safe testove sa rollbackom za sve dozvoljene mutacije.

### 2.71.7 — Integrisana proba i zatvaranje oblasti 2.71

- izvršiti objedinjenu staging proveru production-like podataka, vendor komponenti i konfiguracije;
- potvrditi release marker, snapshot/rollback, integritet podataka i ključne tokove;
- dokazati odsustvo neodobrenog drifta i tajni u izveštajima;
- popisati sve rezultate 2.71.x, otvorene rizike i cleanup stanje;
- objaviti `2.71 COMPLETE: PASS` ili `2.71 INCOMPLETE`;
- predložiti 2.72 samo ako je oblast 2.71 kompletna.

## 2.72 — Security, privacy i account-lifecycle hardening

Cilj: zatvoriti bezbednosne i privatnosne rizike kroz kompletan životni ciklus kandidata, poslodavca i administratora.

### 2.72.1 — Security architecture, authentication i authorization

- threat model, trust boundaries, asset/role/capability matrica i abuse cases;
- login, reset, verifikacija, enumeracija naloga, rate limiting i brute-force zaštita;
- session/cookie/nonce/CSRF hardening i bezbedna promena emaila/lozinke;
- least privilege, horizontalna i vertikalna autorizacija;
- ownership/tenant/object isolation za profile, oglase, prijave, poruke i fajlove;
- zaštita REST/AJAX/CLI/admin ruta i security regression testovi.

### 2.72.2 — Account lifecycle i privacy

- registracija, aktivacija, suspenzija, reaktivacija, deaktivacija i brisanje;
- pravila za povezana lica, prijave, oglase, poruke i kupljene pakete;
- retention/anonymization politike i audit trail;
- consent/cookie/privacy tekstovi i data minimization;
- export/access/correction/deletion zahtevi sa dokazom identiteta;
- zabrana PII i tajni u logovima, izveštajima, cache-u i emailovima;
- testovi celog životnog ciklusa za sve uloge.

### 2.72.3 — Input, upload, dependency i abuse hardening

- validacija, escaping, sanitization i output encoding;
- upload MIME/ekstenzija/veličina, direktan pristup, izvršavanje i malware rizici;
- spam/CAPTCHA/rate-limit zaštita na javnim formama i porukama;
- SSRF, redirect, webhook i outbound HTTP ograničenja;
- dependency/plugin/core scan i trijaža poznatih ranjivosti;
- uklanjanje debug curenja i bezbednosno opravdanje svakog izuzetka;
- regresije za sve ispravljene nalaze.

### 2.72.4 — Integrisana security/privacy acceptance

- objediniti rezultate svih 2.72 podzadataka;
- izvršiti negativne testove uloga, objekata, lifecycle-a i privatnosti;
- potvrditi da nema otvorenih Critical/High nalaza;
- dokumentovati prihvaćene preostale rizike, vlasnike i rokove;
- objaviti `2.72 COMPLETE: PASS` ili `2.72 INCOMPLETE`.

## 2.73 — Performance, mobile, accessibility i SEO provera

Cilj: dokazati upotrebljiv, brz, pristupačan i pretraživački ispravan proizvod na realnim uređajima i reprezentativnim podacima.

### 2.73.1 — Performance baseline i optimizacija

- dogovoreni budžeti za ključne javne, kandidat, poslodavac i admin stranice;
- merenja hladnog/toplog cache-a i reprezentativnih dataset-a;
- server latency, spori upiti, N+1, indeksiranje, cache i scheduler uticaj;
- CSS/JS/font/image težina, lazy loading i third-party zahtevi;
- optimizacije bez lomljenja funkcionalnosti i before/after dokazi;
- regression pragovi za buduće release-ove.

### 2.73.2 — Mobile, accessibility, cross-browser i SEO

- ključni tokovi na 320/360/390 px i desktopu, touch i tastatura;
- navigacija, forme, tabele, modali, poruke i upload bez overflow-a;
- WCAG 2.2 AA: semantika, fokus, kontrast, label/error/status i screen-reader smoke;
- Chrome, Firefox, Edge i Safari/WebKit reprezentativna provera;
- title/meta/canonical/robots/sitemap/OpenGraph/schema i status kodovi;
- noindex za privatne/staging površine i kontrola duplikata;
- crawl i link provera sa ispravkama kritičnih nalaza.

### 2.73.3 — Integrisana quality acceptance

- ponoviti performance, mobile, accessibility i SEO suite na finalnom kandidatu;
- potvrditi budžete ili eksplicitno odobrene izuzetke;
- zatvoriti Critical/High nalaze i dokumentovati ostale;
- objaviti `2.73 COMPLETE: PASS` ili `2.73 INCOMPLETE`.

## 2.74 — Email deliverability, scheduler i monitoring

Cilj: dokazati da komunikacije i pozadinski poslovi rade pouzdano, bez duplikata i sa operativnom vidljivošću.

### 2.74.1 — Email correctness i deliverability

- inventar svih transactional i notification emailova, okidača, primaoca i vlasnika;
- From/Reply-To, linkovi, tokeni, lokalizacija, HTML/text i PII redakcija;
- SPF, DKIM, DMARC alignment, TLS i provider konfiguracija bez izlaganja tajni;
- bounce/complaint/suppression obrada, rate limits i retry/backoff;
- idempotencija i zaštita od duplog slanja;
- staging mail safety i kontrolisani deliverability testovi.

### 2.74.2 — Scheduler, monitoring i operativna otpornost

- inventar WP-Cron/Action Scheduler/custom poslova i očekivane frekvencije;
- single-runner/lock, retry/backoff, timeout i dead-letter ponašanje;
- detekcija stuck/late/duplicate poslova i kontrolisani recovery;
- health endpointi za web, DB, cache, scheduler, mail i ključne integracije;
- strukturisani logovi, redakcija tajni, metrike i pragovi alarma;
- incident runbook, vlasnik, eskalacija i dokaz da signal stiže do operatera.

### 2.74.3 — Integrisana communications/operations acceptance

- end-to-end proba emaila, scheduler-a, retry-a, failure-a i recovery-ja;
- potvrditi monitoring i alarmiranje bez neodobrenih spoljašnjih poruka;
- dokumentovati backlog, rizike i operativne procedure;
- objaviti `2.74 COMPLETE: PASS` ili `2.74 INCOMPLETE`.

## 2.75 — Backup/restore i rollback generalna proba

Cilj: dokazati obnovljivost podataka i aplikacije u definisanom RPO/RTO okviru.

### 2.75.1 — Backup assurance

- inventar DB-a, uploads-a, koda, konfiguracije i eksternih zavisnosti;
- raspored, retention, enkripcija, off-site kopije, pristup i vlasništvo;
- automatizacija, monitoring neuspeha i redovna provera čitljivosti;
- merljivi RPO/RTO ciljevi i mapiranje svake komponente na backup izvor;
- dokaz konzistentnosti bez izlaganja podataka ili tajni.

### 2.75.2 — Full restore, release rollback i disaster-recovery proba

- restore baze, fajlova i konfiguracije u izolovano okruženje;
- provera broja zapisa, checksum-a, login-a i ključnih tokova;
- rollback aplikacije, migracija, markera i komunikacionih manifesta;
- simulacija gubitka release-a ili infrastrukture uz recovery runbook;
- merenje RPO/RTO, failure injection, cleanup i potvrda da produkcija nije menjana.

### 2.75.3 — Recovery acceptance

- uporediti rezultate sa ciljnim RPO/RTO;
- zatvoriti nedostatke ili ih označiti kao launch blocker;
- potvrditi vlasnike, kontakte, lokacije kopija i runbook;
- objaviti `2.75 COMPLETE: PASS` ili `2.75 INCOMPLETE`.

## 2.76 — Finalni UAT i launch acceptance

Cilj: poslovno i tehnički potvrditi finalni release kandidat pre produkcije.

### 2.76.1 — UAT paket i kompletni korisnički tokovi

- zamrznut release kandidat, test podaci, uloge i acceptance matrica;
- kandidat: nalog, profil/CV, pretraga, prijava, statusi, poruke i obaveštenja;
- poslodavac: nalog, kompanija, paketi, oglas, kandidati, poruke i isteci;
- admin/operacije: moderacija, podrška, audit, recovery i monitoring;
- cross-role negativni testovi i cleanup pravila;
- traceability od zahteva do dokaza.

### 2.76.2 — UAT izvršenje, defect closure i finalna regresija

- izvršiti kompletan UAT na finalnom kandidatu;
- trijaža Severity 1–4 i launch-blocker pravila;
- popravka, ciljani retest i kompletna regresija nakon poslednje izmene;
- nema otvorenih Sev-1/Sev-2 niti nedokumentovanih kritičnih odstupanja;
- potpisani rezultati poslovnih i tehničkih vlasnika.

### 2.76.3 — Launch acceptance i GO/NO-GO paket

- objediniti PASS dokaze 2.71–2.76;
- finalni commit/tag, deploy i rollback plan;
- change window, vlasnici, komunikacioni plan i monitoring;
- poznati rizici i eksplicitno prihvatanje;
- objaviti `2.76 COMPLETE: PASS — GO CANDIDATE` ili `NO-GO`;
- ovaj rezultat ne odobrava sam produkcijski deploy bez posebnog 2.77 zadatka.

## 2.77 — Kontrolisani production deploy — GO-LIVE

Cilj: izvršiti produkcijski deploy samo posle eksplicitnog ljudskog GO odobrenja.

### 2.77.1 — Production preflight, change freeze i GO autorizacija

- potvrditi 2.76 PASS, tačan release commit/tag i čist artifact;
- backup/snapshot, lock, rollback kriterijumi i odgovorne osobe;
- change freeze, health/kapacitet, scheduler/mail safety i komunikacioni prozor;
- finalni read-only preflight bez tajni;
- zabeležiti eksplicitno GO ili NO-GO odobrenje.

### 2.77.2 — Atomski production deploy, smoke i go-live acceptance

- jedna kontrolisana foreground transakcija sa lockovima i rollback trap-om;
- deploy samo odobrenog artefakta, bez usputnih izmena;
- migracije isključivo po odobrenom planu;
- marker/checksum/runtime health i ključni anonimni/auth smoke tokovi;
- trenutni rollback pri definisanom failure kriterijumu;
- zabeležiti sve produkcijske mutacije i konačno stanje;
- objaviti `2.77 GO-LIVE: PASS`, `ROLLED BACK` ili `FAILED`.

## 2.78 — Post-launch monitoring i stabilizacija

Cilj: pratiti realno ponašanje sistema, brzo reagovati i zatvoriti launch tek kada je platforma stabilna.

### 2.78.1 — Prvih 24 sata

- pojačan nadzor prvih 1–2 sata, zatim definisani intervali do 24 sata;
- uptime, error rate, latency, resursi, auth, mail, scheduler i ključni tokovi;
- queue/backlog, deliverability, DB/cache/disk i vendor greške;
- support signal i poslovni KPI sanity check;
- incident triage i rapid rollback/hotfix samo kroz kontrolisan postupak.

### 2.78.2 — 72 sata i 7 dana stabilizacije

- trendovi stabilnosti, performance-a i error budget-a;
- scheduler/mail/backup kontinuitet;
- security/privacy incident review;
- prioriteti post-launch defect backlog-a;
- uklanjanje ili produženje privremenih zaštita sa obrazloženjem.

### 2.78.3 — Stabilization closeout

- svi incidenti zatvoreni ili imaju vlasnika i rok;
- privremeni test podaci i task-owned zaštite očišćeni;
- dokumentacija i runbook ažurirani;
- finalni production baseline/tag/report;
- retrospektiva i prelazak u redovno održavanje;
- objaviti `2.78 COMPLETE: PASS` ili `2.78 INCOMPLETE`.

## Obavezni parent acceptance format

Poslednji podzadatak svake oblasti mora objaviti:

- listu svih podzadataka i rezultate;
- tačne branch/commit/deploy markere;
- test i evidence linkove;
- otvorene rizike po ozbiljnosti;
- produkcijski pristup i mutacije;
- rollback i cleanup stanje;
- eksplicitno `2.xx COMPLETE: PASS` ili `2.xx INCOMPLETE`;
- preporuku sledeće roditeljske oblasti samo kada je trenutna COMPLETE.
