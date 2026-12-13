# Zadatak 2.71.6.5 — DEBUG_PRIVACY: lokalni predlog politike i provera repo logovanja

Status: READY
Parent: 2.71.6 — Vendor pluginovi i configuration parity
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Accepted base HEAD: `11b82b5ffbf1de76bde042302383335abd87b533`
Scope: lokalni source pregled, predlog politike, postojeće sanitizer/logger provere i objava.
SSH / staging pristup / deploy / production access: FORBIDDEN.

## Cilj

Pripremi konkretan, reviewable lokalni rezultat za postojeći DEBUG_PRIVACY uslov:
predlog staging debug/log politike sa pristupom, retention granicama i
sentinel-redaction dokazima nad postojećim repo-owned loggerima.
Ne gradi novi logging sistem i ne audituj sve vendor/hosting zavisnosti.
Predlog nije odobrena niti primenjena serverska politika.

## Prihvaćen prethodni rad

TEST_EXPORT lokalno prolazi na accepted base HEAD-u.
Izveštaj na codex-reports commit 8e87979fc48a8c48d653e6fb7e1ebbea871929fb,
reports/latest.md u tom commitu. Report koristi parent ID 2.71.6;
sadržajno je rezultat zadatka 2.71.6.4. Ne prepisuj stari report.
Iz paketa izostaje samo MU test harness; pet runtime MU fajlova ostaje.
Postojeći serverski testovi nisu uklonjeni. Ne ponavljaj implementaciju.

Klasifikacija 39/39 i arhivirani R3 schema 17/17 ostaju prihvaćeni u njihovom
opsegu. Parent i operator/launch uslovi ostaju otvoreni.

## Izvori i početak

Pročitaj tasks/2.71.6.md, tasks/2.71.6.2.md sa codex-tasks i postojeće
docs/parity/release-plan-2.71.6.2.md, operator-decisions.md i DEBUG_PRIVACY
zapis. Koristi arhivirana sanitizovana debug opažanja; ne proglašavaj ih svežim.

Potvrdi HEAD i ancestor baseline-a. Sačuvaj zatečene izmene bez reset/rebase/amend.
Pregledaj postojeće logging/privacy smernice i repo-owned log/sanitizer
putanje kroz ciljanu lokalnu source pretragu. Ne čitaj wp-config.php, .env,
stvarne logove, credentials ili podatke korisnika.

## Rad

1. Utvrdi samo relevantne repo-owned log putanje: šta beleže, koji postojeći
   sanitizer koriste i koje lokalne provere već postoje. Ne skeniraj kompletan
   inventar pluginova. Razdvoji aplikacioni logger od PHP/WP debug/error izlaza:
   test sanitizera ne dokazuje sanitizaciju proizvoljnih PHP/vendor grešaka.

2. Napiši jedan jasan predlog politike sa preporučenim konkretnim granicama:
   - WP_DEBUG, WP_DEBUG_DISPLAY i WP_DEBUG_LOG ponašanje za staging;
   - odvojena produkciona politika (bez primene na produkciju);
   - privatno odredište van javnog web root-a, ovlašćeni pristup i potrebne dozvole;
   - predloženi maksimalni retention, veličina i rotacija, sa ownerom;
   - bez request/response payload-a, tokena, lozinki, SQL vrednosti i PII;
   - bezbedno ponašanje ako privatni log target nije dostupan;
   - konkretna buduća provera pristupa/retention-a i rollback,
     bez izvršavanja server komandi u ovom zadatku.
   Vrednosti koje nisu ranije odobrene jasno označi PROPOSED.
   Ne tvrdi da je hosting podrška za ove kontrole potvrđena.

3. Upotrebi postojeće relevantne logger/sanitizer testove sa sintetičkim
   sentinelima za tajne, email, telefon, authorization/cookie i payload vrednosti.
   Dopuni ih samo tamo gde nedostaje meaningful coverage stvarnog postojećeg puta.
   Proveri stvarni emitovani izlaz, ne samo tekst pravila.
   Ako otkriješ konkretan propust u repo-owned loggeru, dokumentuj tačan
   source/callsite i minimalan predlog ispravke; runtime source ne menjaj u
   ovom zadatku. Nepostojeći logger ne konstruiši radi testa.
   Ako odgovarajući put nije lokalno testabilan, navedi NOT_VERIFIED i razlog,
   bez zamene simulacije dokazom stvarnog logovanja.

4. Sažmi šta je dokazano lokalno, šta traži operatorovu odluku i šta zahteva
   buduću staging proveru. Ne menjaj arhivirane odluke/evidence da bi gate prošao.
   DEBUG_PRIVACY ostaje otvoren dok politika nije prihvaćena i potrebne kontrole
   nisu proverene. Ne uvodi nove nezavisne launch uslove.

## Provere, objava i STOP

Pokreni relevantne postojeće/dopunjene lokalne testove i syntax/diff provere.
Relevantne testove potvrdi iz svežeg checkouta finalnog commita, bez mreže,
DB/cache konekcija i WordPress bootstrapa. Ne ponavljaj export/fixture/full
parity suite bez promene koja to zahteva.

Dozvoljene izmene: povezana dokumentacija i direktni testovi postojećih
logger/sanitizer putanja. Bez novog deploy hook-a, cron/logrotate instalacije,
server konfiguracije, host/vendor audita ili SQL guard proširenja.

Commit/push na istoj feature grani. Potvrdi remote SHA i working tree.
Objavi tačno jedan izveštaj na codex-reports:
`Zadatak 2.71.6.5 — DEBUG_PRIVACY: lokalni predlog i provere`.
Koristi ovaj task ID; ako reporting helper traži prilagodbu dotted ID-a,
primeni postojeći task-private postupak bez nepotrebne izmene helpera.

Navedi baseline/final SHA, changed files, stvarne rezultate testova, predložene
granice politike, eventualne nalaze i preostale odluke. Ne prijavljuj kao
PASS neproverenu zaštitu. Lokalni pregled može biti završen uz precizno
otvorene uslove; parent 2.71.6 ostaje PARTIAL.
SSH 0. Staging access 0. Deploy NO. Production access 0.
Posle izveštaja i potvrde objave — STOP.
