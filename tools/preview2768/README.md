# 2.76.8 — Privatni pregled na postojećem Business hostingu

**Preporuka vlasniku za 2.76.9** — odobriti samo statički demo iz jednog verifikovanog manifesta, uz posebnu proveru izolovanog korena i autentifikacije pre prenosa. Ako hPanel ne može da odvoji prostor od stare kopije bez promene roditeljskog direktorijuma, zadržati lokalni pregled. Nema automatskog prelaska na dinamički režim.

| Stavka | Rezultat |
|---|---|
| Lokalna priprema | PASS za izolovanu probu |
| Statički demo | PASS lokalno, privatni pristup simuliran |
| Udaljeni WP | BLOCKED |
| Prenos i otvaranje | Nisu odobreni ni izvršeni |

### Šta bi vlasnik video

Trenutno nema novog udaljenog URL-a. Cilj tek nakon zasebnog odobrenja je `https://stage.raspitajse.com/` iza autentifikacije servera. Koren prikazuje početnu sa šest najnovijih primera. `poslovi.html` pretražuje 12 potpuno sintetičkih oglasa, po deset na strani. `oglas-1.html` do `oglas-12.html` prikazuju demo opis i povratak na listu. Nazad u browseru čuva filtere. Za filtriranje je potreban JavaScript. Bez njega su dostupni svi primeri. Server ne prima prijave za posao. Nema naloga, WP administracije, slanja poruka, stvarnih firmi, naplate ili povezanosti sa bazom. Ne unositi lične podatke u pretragu jer URL može biti zabeležen u logu. Svako sa pristupom može sačuvati sve primere. Oznaka demo i noindex nisu kontrola pristupa.

## Izgradnja na Windows računaru

Koristiti čist checkout ove grane, lokalni Docker Desktop Linux i već postojeću sliku rs2763-php:8.3.37-gd čiji je ID vezan u skripti. Potrebni su Node, Chrome i playwright-core 1.55.0 na NODE_PATH. Ne pokretati skripte iz paketa za radnu instalaciju. Iz korena u PowerShell-u pokrenuti

```powershell
.\tools\preview2768\build.ps1
# Ime novog foldera iz poslednje linije izgradnje
$dir = Join-Path $env:LOCALAPPDATA 'rs-preview-<id>'
node tools/preview2768/browser.cjs $dir
Get-FileHash (Join-Path $dir SHA256SUMS) -Algorithm SHA256
```

- build.ps1 uzima samo core iz 4c2b2189 i ograničene read-only izvore. Kontejner bez mreže i radnih volumena pravi novu MariaDB na Unix socketu, prolaznu WP instalaciju, sveže stranice, korisnika i oglase. Nema preuzimanja ili prikaza konfiguracije instaliranog sajta. Nema slanja pošte ili cron obrade. Izolovana proba koristi stvarne WP hookove, adapter, MU vidljivost i šablone. Minimalna registracija tipa oglasa i taksonomije zamenjuje komercijalni paket u probi. Nije provera celog vendor okruženja. CLI simulira kanonske URL-ove bez DNS-a. PHP 8.3.37, 8.2 nije pronađen za test.
- build.py izdvaja header, glavni sadržaj, kartice i katalog iz stvarnih prikaza. Odbacuje WP head i footer, prepisuje veze u relativne, generiše posebne statičke detalje iz istih primera i proverava oznake i reference. filter.js filtrira samo isporučene kartice, po normalizovanom doslovnom naslovu i tačnoj lokaciji. Redosled potiče od JobReader-a. Provereni su isti primeri rezultata 2/3/1. Nema garancije potpune Unicode ekvivalencije JS i PHP za druge skupove.
- **Samo lokalno** ostaju novi folder, podfolder `out` sa 17 fajlova i zaseban `SHA256SUMS` sa SHA-256 svakog fajla. Dozvoljeni su samo index.html, poslovi.html, dvanaest oglas-N.html, home.css, coast.svg i filter.js. SVG sadrži standardni XML identifikator prostora imena i samo interne reference, bez mrežnih resursa. Manifest ne ide u web prostor. Proveriti identičan spisak i svaki hash pre prenosa i nakon kopiranja. Dve izgradnje su dale SHA-256 manifesta `0904496cfb8687df6b40ac77bfa595a3cee647a8a5ec5e871a7376a70849c7b0`. Svaka promena zahteva novu proveru.
- browser.cjs proverava skup i bajtove, zatim Chrome preko presretnutih ruta na virtuelnom domenu bez otvaranja porta. Dozvola se simulira zasebnim browser kontekstom. Prvo zabrana, zatim privatni prolaz i zabrana gostu, potom ponovna zabrana oboma. Obuhvaćeni koren, svi fajlovi, duboki link sa parametrima i nepoznata putanja. Provereni CSS, JS, slika, navigacija, presek, reset, dijakritika, ćirilica, literalni % i _, detalj i povratak na 1440/390/320. Ovo nije implementacija servera, proba lozinki, dokaz TLS-a ili LiteSpeed pravila.

## Granica dva dodatka

Pre 2.76.8 Search/localPage čita rs_jobs_local_page samo na local. To ostaje isto za stari filter navigacije i samostalni renderer Poslova. Home je imao samo lokalni template_redirect, searchId, odredišta uloga i rezervni link. Sada na local i dalje koristi taj put. Na stagingu samo zajednički prikaz sa oba dodatka može koristiti Search/previewPage. Ne uključivati na kopiji produkcije. Bez dozvole nema novog prikaza, ali WP može nastaviti u stari šablon. **To nije zabrana web pristupa.**

Buduća pouzdana konfiguracija izvan weba morala bi eksplicitno zadati boolean RS_PRIVATE_PREVIEW true, WP_ENVIRONMENT_TYPE staging, WP_HOME i WP_SITEURL tačno `https://stage.raspitajse.com`, kao i dva različita pozitivna celobrojna RS_PREVIEW_HOME_ID i RS_PREVIEW_JOBS_ID. Obe stranice moraju biti potvrđene objavljene korenske stranice pocetna i poslovi bez lozinke, prva izabrana kao statička početna. Provera uključuje efektivne URL-ove, HTTPS, Host i permalinkove. Nema uključivanja kroz upit, Host ili lokalnu opciju. Logo, detalji i arhiva koriste home_url, forma permalink i dinamički page_id za obične veze. Privatni staging prikaz ne nudi navigaciju naloga. Pogrešni ID-evi, pogrešan domen, HTTP, produkcija, nedostajući i pogrešno tipiziran prekidač, drugi slug, lozinka i odsustvo bilo kog dodatka odbijeni su u izolovanoj probi.

## 2.76.9 — samo plan za hPanel i operatora

1. Pre odluke proveriti mogućnosti u hPanelu za tačan staging vhost. Zapis iz 2.75.12 o markeru 4340255ac3909ee3f3f83de864244e881c87f09c i izolaciji 27512 je istorijski. Nema nove provere. Izuzetak za prenos je potrošen. Zadržati zabranu na staroj kopiji, bez izmene postojećeg .htaccess, roditeljskog public_html, produkcije ili DNS-a.
2. U hPanelu ili uz pisanu potvrdu podrške utvrditi da li se samo staging vhost može vezati za nov prazan, fizički odvojen direktorijum izvan oba postojeća web stabla, bez aliasa, symlinkova i nasleđenog WP fallback-a. Potvrditi tačan realpath i mapiranje. Sam prikaz direktorijuma / nije dokaz. Bez potvrde STOP. Ne praviti poddirektorijum u starom WP-u i ne menjati zajedničke postavke.
3. Pre bilo kog sadržaja zahtevati podrazumevanu zabranu, TLS, zasebnu zaštitu direktorijuma pre PHP-a i pre posluživanja svih fajlova, privatne pristupne podatke izvan web prostora, isključen PHP/CGI i listing, bez rewrite-a ka WP-u. Dozvoliti samo GET/HEAD poznatih statičkih putanja. U hPanelu potvrditi staging-only isključenje LiteSpeed/CDN keša, bez javno keširanih kopija ili deljenog cache-a. Zahtevati private,no-store, nosniff, no-referrer i CSP ograničen na sopstvene slike, stilove, skriptu i formu, bez ugradnje u okvir. Nema lozinki u Git-u, URL-u ili razgovoru.
4. Pre promene mapiranja zahtevati odvojeno proverljiv privatni test novog korena uz zatvorenu staru kopiju. Samo nakon odobrenja koristiti bezazlene probne resurse. Bez prijave i sa pogrešnim pristupom očekivati 401/403 bez sadržaja i za HTML, direktne detalje, CSS, SVG, JS, medije i PHP putanje. Proveriti varijante sa i bez završne kose crte, direktan index, upite, GET i HEAD, HTTP/HTTPS, dostupne privremene hosting URL-ove i aliase isključivo staginga. Nijedan HTTP zahtev ne sme tražiti lozinku u čistom tekstu. Ako je alternativa vezana za produkciju, ne posećivati je već zahtevati potvrdu izolacije od podrške. Bez zaštićene probne rute STOP.
5. Tek posle potvrđene izolacije i posebne dozvole preneti strogo pregledani skup u svež zaštićeni direktorijum i uporediti svih 17 hash vrednosti. Ponoviti provere zabrane i privatnog prikaza, uključujući svež anonimni klijent posle uspešnog pristupa zbog keširanja. Ne izlagati ni privremeno javni pregled. Ne menjati zaštitu starog stabla.
6. Pri neuspehu odmah vratiti deny-all na novom vhostu, opozvati pristup, proveriti anonimno i ranije odobreno čitanje, zaustaviti ako nije jasno stanje. Vratiti prethodno mapiranje samo ako je zabrana na starom korenu prethodno potvrđena i vraćanje izričito odobreno. Proveriti da ostaje zatvoreno. Sačuvati dokaze bez tajni. Bez brisanja stare kopije ili zajedničkog purge-a.

### Zašto dinamički pregled ostaje blokiran

Pre prvog udaljenog PHP-a potrebni su zasebno čisto stablo, namenski prazan DB i korisnik bez drugih privilegija, novi ključevi i sesije, odvojeni fajlovi, privremeno skladište i isključivo sintetički podaci. Nikada ne prenositi lokalne volumene, naloge, kolačiće, SMTP podatke ili privatne priloge. Zahtevati kontrolu i upisa sa drugih sajtova, odvojenu autentifikaciju svih putanja pre PHP-a, zabranu deljenog object/page cache-a i regeneracije drop-in fajlova. Neophodno je sprečiti spoljne HTTP i direktne socket veze, SMTP, lokalni mail, webhooks, plaćanja, WP-Cron, Action Scheduler, hosting poslove i automatska ažuriranja u web, CLI i cron kontekstu. Prema prosleđenom odgovoru Hostingera nema pojedinačnog izlaznog firewall-a ni garancije protiv regeneracije drop-in fajla. Aplikacioni filteri to ne dokazuju. 2.76.2 ostaje PARTIAL. Bez potrebnih dokaza nema udaljenog WP pokretanja.
