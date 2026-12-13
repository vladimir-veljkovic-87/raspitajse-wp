# Zadatak 2.71.6.4 — TEST_EXPORT: izuzimanje MU testova iz deploy paketa

Status: READY
Parent: 2.71.6 — Vendor pluginovi i configuration parity
Feature branch: `feature/task-2.71.6-vendor-configuration-parity`
Accepted base HEAD: `3e58bdcf4f098b9b7563679b25c303a4f3aa6a6b`
Scope: lokalna implementacija, lokalne provere, commit/push i objava izveštaja.
SSH / staging pristup / WordPress bootstrap / deploy / production access: FORBIDDEN.

## Cilj i kontekst

Implementiraj TEST_EXPORT od početka do kraja. Na prihvaćenom baseline-u ova
izmena još nije implementirana; nema izgubljenog commita koji treba tražiti.
Prethodni nastavak je potvrdio 39/39 klasifikacija, ne i prihvatanje za lansiranje.
Izveštaj: codex-reports, reports/20261213T101321Z-zadatak-2_71_6.md,
commit a9ef84e9b1d273ab9780a011e72a4b77249dfb83.

Budući deploy paket treba da izostavlja samo testni poddirektorijum
`wp-content/mu-plugins/tests/`, uz zadržavanje testova u repozitorijumu
i potrebnih runtime MU fajlova u paketu. Postojeći serverski fajlovi
se ovim zadatkom ne brišu.

Ovaj zadatak zamenjuje stari current pointer 2.71.6.3 kao aktivnu instrukciju.
Ne nastavljaj historical-write dijagnostiku, SQL guard ili audit LiteSpeed/Hostinger
zavisnosti. Njihove otvorene stavke ostaju otvorene.

## Izvori i početak

Pročitaj original tasks/2.71.6.md i tasks/2.71.6.2.md sa codex-tasks,
postojeći docs/parity/release-plan-2.71.6.2.md, relevantne export/deployment
skripte, allowliste, snapshot/rollback ugovore i njihove testove na feature grani.
Prihvati postojeći inventar, R3 schema dokaze i klasifikaciju 39 komponenti.
Ne ponavljaj kompletan inventar, collector ili pune data fixture suite.

Potvrdi lokalni i udaljeni feature HEAD. Accepted base mora biti prisutan kao
predak. Sačuvaj zatečene izmene bez reset/rebase/amend ili prepisivanja istorije.
Ako već postoji implementacija ovog istog zadatka, proveri je i dovrši samo
nedostajući rad; ne pretpostavljaj njen nastanak na osnovu poruke „gotovo”.

## Implementacija

1. Utvrdi stvarni put kojim se formira deploy paket i manifest.
   Implementiraj najmanju izmenu na tom putu koja izostavlja navedeni
   direktorijum i njegove potomke. Ne izuzimaj sve MU fajlove, druge tests
   direktorijume niti slične prefikse.
2. Testne fajlove zadrži u Git-u. Runtime MU entrypoint-i ostaju u exportu.
   Ne menjaj core/vendor source, aplikacionu funkcionalnost, host komponente
   ili stare raw evidence pakete.
3. Pregledaj delete opcije i odnos source exclusion/destination protection.
   Izuzimanje ne sme uvesti brisanje postojećih serverskih test fajlova pri
   budućem deployu. Ako treba, dodaj usku zaštitu u postojeći postupak.
   Ne uklanjaj legitimne delete operacije van ovog opsega.
4. Proizvedi stvarni lokalni export/paket i manifest i uporedi sadržaj pre/posle.
   Razlika payload-a mora biti ograničena na ciljani testni direktorijum.
   Ako izvezeni deployment metapodaci takođe menjaju sadržaj zbog same izmene,
   eksplicitno ih navedi i obrazloži. Bez nenamernih izmena ostalog payload-a.
5. Ponašanje delete zaštite proveri nad disposable lokalnim destination-om,
   uključujući već prisutan testni fajl i runtime MU fajlove. Nijedna provera
   ne sme koristiti stvarni staging target ili SSH.

## Provere i prihvatanje

Pokreni ciljane provere stvarnog export puta i relevantne postojeće
export/deployment/snapshot regresije koje izmena dotiče. Koristi izolovane
lokalne fixture-e; ne pokreći produkcioni launcher.

Potvrdi:
- testni direktorijum i njegov sadržaj nisu u budućem paketu/manifestu;
- testovi ostaju u repozitorijumu;
- svi potrebni runtime MU fajlovi ostaju izvezeni;
- susedne putanje nisu nenamerno izuzete;
- postojeći destination testni fajlovi ostaju sačuvani pod novim pravilom;
- ostale postojeće delete/rollback garancije nisu oslabljene;
- relevantne syntax i diff provere prolaze.

Relevantne provere ponovi iz svežeg checkouta tačnog finalnog commita,
bez stvarne DB/cache konekcije ili WordPress bootstrapa. Ne dodaj testove
koji samo proveravaju tekst pravila umesto njegovog stvarnog ponašanja.

## Granice i izveštaj

Dozvoljene su lokalne izmene potrebnih export/deployment pravila, direktnih
testova i pripadajuće dokumentacije. Ne proširuj posao na druge launch uslove.
Ne čitaj tajne, wp-config.php, .env ili stvarne logove.
Bez SSH-a, staging pristupa ili mutacija, host panel promena, deploya,
produkcijskog pristupa ili slanja poruka.

Po prolazu provera commituj/pushuj postojeću feature granu.
Potvrdi remote SHA i stanje radnog stabla. Objavi tačno jedan konačni izveštaj
postojećim reporting workflow-om na codex-reports:

`Zadatak 2.71.6.4 — TEST_EXPORT: izuzimanje MU testova iz deploy paketa`

Izveštaj: baseline/final SHA, changed files, korišćeni export put, razlika
manifesta/payload-a, lokalni dokaz delete zaštite, stvarni rezultati provera,
status lokalnog TEST_EXPORT dela i preostale granice.
Ako helper ne podržava dotted ID, koristi već dokumentovanu task-private
prilagodbu numeracije/putanje bez nepotrebne promene tracked helpera.
Ne objavljuj tajne ili sirove privatne podatke.

Uspešan ishod: PASS: TEST_EXPORT_LOCAL_IMPLEMENTED_AND_VERIFIED.
To ne potvrđuje uklanjanje postojećih testova sa staginga, aktuelno stanje
servera, kompletan TEST_EXPORT launch uslov niti parent 2.71.6 PASS.
Sačuvaj otvorene uslove i istorijske evidence; ne pretvaraj ih u odobrenja.
SSH: 0. WordPress bootstrap: 0. Deploy: NO. Production access: 0.
Posle objave izveštaja i potvrde remote HEAD — STOP.
