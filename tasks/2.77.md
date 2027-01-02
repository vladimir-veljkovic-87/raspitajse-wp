# Zadatak 2.77 — Dobrovoljna prijava na oglas i odgovor poslodavca

Zatvaramo 2.76.11 prema PASS za privatni pristup u codex-reports na 4c3858c1f57c3a4198f3811ad070536e9f59850d. To pokriva pregled, pretragu i detalj, bez dokaza o prijavama na tom ograničenom paketu. Sada implementiraj i funkcionalno proveri ceo tok na lokalnom Raspitajse portalu. Ne izvršavaj DEPLOY.

## Polazište

Pročitaj AGENTS.md i relevantne delove 2.76, 2.76.4–7 na codex-tasks. Pregledaj samo postojeći tok prijava, vlasništva, poruka i prikaza oglasa. Utvrdi tačan udaljeni SHA sa funkcionalnim lokalnim portalom i modulima home i job-search. Uporedi sa privatnim paketom iz tools/private27610/README.md na a8ba2afecba1c551443961ad2676068563f5a095. Razlikuj verziju alata od izvora portala. Radi u zasebnom čistom worktree-u na feature/task-2.77-job-applications iz potvrđenog izvora portala. Sačuvaj lokalni rad vlasnika i postojeće podatke.

## Isporuka

1. Od početne preko Poslova i filtera do detalja aktivnog oglasa. Gost bira „Prijavi se”, prijavljuje se postojećim tokom i vraća na pravi oglas. Samo eksplicitna potvrda prijavljenog kandidata kreira prijavu. Prikaži poslodavca, naziv oglasa, podatke koji se dele i opcionalnu poruku. Podrži postojeći privatni CV ako je dostupan. Bez automatskog slanja posle prijave na nalog.
2. Kandidat vidi uspeh, datum i status u „Moje prijave”. Posle osvežavanja i ponovljenog klika ista važeća prijava ostaje jedinstvena. Istekao, zatvoren ili neobjavljen oglas odbija novu prijavu i pri direktnom zahtevu. Sačuvaj postojeća pravila povlačenja i ponovne prijave.
3. Poslodavac vidi prijavu među prijavama svog oglasa i može da odgovori. Kandidat vidi odgovor i uzvraća u istoj prepisci. Veži pristup za stvarnu dobrovoljnu prijavu i vlasništvo na serveru. Drugi poslodavac, nepovezani kandidat i gost nemaju pristup ni preko direktne putanje, API-ja ili priloga. Bez otvaranja baze kandidata i bez novih prava za kontakt van prijave.
4. Iskoristi postojeće module, podatke i komponente. Ako tok već radi, sačuvaj ga i dopuni samo nedostatke i automatizovane testove. Poslovna pravila u našem modulu nezavisnom od teme, WP koristi za identitet, prikaz, administraciju i potrebne adaptere. Bez novih obaveznih komercijalnih dodataka, paralelnih prijava i sistema poruka. Uskladi UI sa postojećom početnom i Poslovima, uključi jasne greške, prazna stanja, tastaturu i mobilni prikaz.

## Dokaz i objava

U izdvojenom lokalnom Dockeru sa sintetičkim podacima iz 2.76.4, bez spoljnog slanja, prođi novu prijavu od početka kroz stvarni browser u odvojenim sesijama na 1440 i 390 px. Proveri i zabrane, dupli zahtev, istek između prikaza i slanja, zaštitu od falsifikovanih zahteva, privatnost priloga i regresiju pretrage. Unapred upisani primeri sami nisu dokaz. Priloži sanitizovane snimke ključnih ekrana i ponovljiv test. Sačuvaj radni Docker i njegove volumene. Pripremi jednostavan lokalni pregled za vlasnika sa uputstvom i privatnim pristupom sintetičkim nalozima.

Objavi implementaciju i testove na feature grani, potvrdi SHA i čist checkout. Objavi izveštaj i reports/latest.md na codex-reports. Navedi lokalni URL ili preciznu komandu pokretanja, tok za vlasnika, rezultate i tačne razlike do privatnog staging paketa (moduli, rute, data model, prava i potrebne migracije). PASS samo za dokazani lokalni tok. Ako deo nedostaje, navedi konkretno ograničenje i PARTIAL. Bez SSH-a, udaljenog runtime-a, hPanela, deploya, produkcije, stvarnih podataka ili tajni. DEPLOY ostaje zaseban poziv.
