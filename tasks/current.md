# Zadatak 2.73.4 — Prvi kontakt po paketu i prikaz prava poslodavcu

Status READY • Lokalna integracija i browser testovi

Kreni od b25e9b6d7683850e7b050fa799ce9e22e1d29b9f na feature/task-2.73.3-first-contact. Pročitaj tools/mobile/README.md i na codex-reports izveštaj reports/20261214T144827Z-zadatak-2_73_3.md. Kreiraj feature/task-2.73.4-package-contact ili nastavi postojeću ako sadrži početni commit.

## Cilj

U 2.73.3 korišćen je sintetički CV paket. U raspitajse-first-contact.php provera Access::directory prethodi proveri kontakta sa prijavljenim kandidatom. Utvrdi šta vlasnik oglasa može da uradi sa svakim stvarno definisanim paketom. U detalju prijave prikaži jasnu, dostupnu akciju ili tačno objašnjenje zašto kontakt nije dostupan.

1. Ciljano uporedi verzionisana pravila i konfiguraciju za Basic Free, Gold, Platinum i Diamond Custom sa proverama WPJB, Paid Listings i projektnim kodom. Za svaki paket posebno evidentiraj pregled sopstvene prijave, preuzimanje njenog CV-ja, prvu poruku, odgovor u postojećem razgovoru i nezavisni pristup bazi kandidata. Navedi izvor po pravilu. Ne izvodi prava iz cene ili naziva. Za prilagođene ili nedokumentovane uslove navedi šta se može dokazati i šta traži odluku vlasnika.
2. Koristi izolovani lokalni WordPress, privremenu MariaDB, lokalni WooCommerce i Paid Listings sa sintetičkim instancama dokumentovanih paketa kroz stvarne mehanizme dodele. Ne zamenjuj provere prava konstantama. Razdvoji dokaze stvarnog povezivanja proizvoda sa pravima od simulacije ako konfiguracija nedostaje. Bez stvarne kupovine ili naplate.
3. Na istoj vrsti prijave sa novim kandidatom bez prethodnog razgovora proveri svaki dostupan paket, odsustvo i istek paketa. Zabeleži na kojoj proveri se kontakt odbija i da li je pravo za sopstvene prijave odvojeno od baze kandidata. Izmeri promene kvota za svaku akciju. Ne menjaj komercijalna pravila, limite ili serversku autorizaciju. Ako izvori nisu saglasni, zadrži ograničenje i formuliši preciznu poslovnu odluku.
4. U projektnom prikazu detalja prijave ispravi nejasno odsustvo akcije. Koristi postojeće serverske odluke, prevodive poruke i pristupačne kontrole. Prikaži neutralno objašnjenje samo ovlašćenom poslodavcu, bez otkrivanja privatnih podataka i bez ponude kupovine koja nije dokazano rešenje. Sačuvaj pristup dozvoljenom prilogu. Ne menjaj core ili vendor.
5. Na 390 px dodirom i 1440 px tastaturom proveri dozvoljeni i odbijeni slučaj, pristup prilogu, slanje, ponovno otvaranje i izostanak poruka ili potrošnje pri odbijanju. Pokrij drugu firmu i kandidata koji se nije prijavio na dati oglas. Ponovi tools/mobile/run.ps1 i tools/account/run.sh iz čistog checkouta, relevantni lint i git diff --check.

## Objavljivanje

Sačuvaj ponovljive testove, matricu očekivano/izmereno po paketu, sanitizovane snimke i ograničenja. PASS samo za dokazane slučajeve. Ako nepoznata konfiguracija ili nesaglasna pravila sprečavaju zaključak za standardne pakete, prijavi PARTIAL i navedi tačno šta nedostaje. Ne izmišljaj jedinstvenu konfiguraciju za Diamond Custom.

Pushuj feature granu, potvrdi udaljeni SHA i objavi izveštaj 2.73.4 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA i linkove do dokaza. Samo sintetički podaci, lokalno presretanje pošte i blokiran spoljni saobraćaj tokom testova. Bez ponavljanja inventara, SSH-a, staginga, produkcije, merge-a i deploya.
