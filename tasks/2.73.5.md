# Zadatak 2.73.5 — SEO oglasa i uklanjanje isteklih oglasa iz rezultata pretrage sajta

Status READY • Lokalna implementacija i testovi

Počni od 15d1a4d7934599ec5924270d0937a9025097e593 na feature/task-2.73.4-package-contact. Kreiraj feature/task-2.73.5-job-seo ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju. Pročitaj tools/mobile/README.md. Zadatak 2.73.4 ostaje PARTIAL do odluke o prvoj poruci i potvrde mape paketa. Ne menjaj prava kontakta, proizvode, kvote ni cene.

## Cilj

Javni aktivni oglas ima jednu kanonsku adresu i tačne strukturirane podatke JobPosting. Istekli, povučeni i privatni oglasi ne predstavljaju se kao otvorena radna mesta.

1. U izolovanom lokalnom WordPressu sa Superio child, WPJB i relevantnim dostupnim SEO dodacima proveri konačni HTML, HTTP status, robots, canonical, XML sitemap i postojeće izvore JobPosting. Zabeleži stanje pre popravki. Koristi postojeće filtere i šablone bez dupliranja SEO izlaza. Ne menjaj globalnu zabranu indeksiranja testnih okruženja.
2. Za javni aktivni oglas proveri naslov, opis, kanonsku adresu bez parametara praćenja i tačno jedan JobPosting u svim JSON-LD blokovima uključujući @graph. Uskladi naziv posla, opis, datume, poslodavca i lokaciju sa vidljivim podacima. Uključi samo proverene vrednosti za rok, platu, valutu, rad na daljinu i druge opcione podatke. Ne izmišljaj nedostajuće vrednosti. Za nepotpune obavezne podatke izostavi nevažeći zapis i dokumentuj razlog. Sačuvaj druge tipove strukturiranih podataka.
3. Proveri listu, filtere, paginaciju i detalj. Lista nema pojedinačni JobPosting. Testiraj prelaz istog oglasa iz aktivnog u istekli prema vremenskoj zoni sajta, povlačenje i ponovno objavljivanje. Proveri da nestane iz aktivne pretrage, mape aktivnih oglasa i JobPosting izlaza i da više ne prima prijave po postojećim pravilima. Sačuvaj postojeće pravo poslodavca na istoriju prijava. Za nacrt i privatni oglas potvrdi odsustvo javnog sadržaja i URL-a u sitemapu. Bez privatnih kontakata, dokumenata i tokena u javnim metapodacima.
4. Ispravi potvrđene probleme u projektnom kodu. Dodaj ponovljive HTTP i browser testove nad stvarnim stranicama i generisanim XML-om, sa sintetičkim podacima, privremenom MariaDB i lokalno presretnutom poštom. Proveri i prikaz aktivnog oglasa na 390 i 1440 px. U čistom checkoutu pokreni relevantne tools/mobile regresije, lint i git diff --check.

## Objava

Pushuj feature granu, potvrdi udaljeni SHA, objavi izveštaj 2.73.5 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA, matricu po statusu oglasa, sanitizovane dokaze pre i posle, aktivne dodatke i ograničenja. Lokalni PASS zahteva potvrđene rezultate za aktivni oglas i promene statusa. Ako nedostaju dokazi, prijavi PARTIAL sa razlogom. Ne tvrdi da su Google indeksiranje ili uklanjanje iz eksternih rezultata potvrđeni.

Bez ponavljanja kompletnog inventara, spoljnog saobraćaja tokom testova, slanja URL-ova pretraživačima, izmena core ili vendor koda, SSH-a, staginga, produkcije, merge-a i deploya.
