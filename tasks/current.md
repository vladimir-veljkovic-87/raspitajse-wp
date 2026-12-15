# Zadatak 2.73.6 — Brzina i stabilnost mobilne pretrage i detalja oglasa

Status READY • Lokalna implementacija i browser testovi

Počni od 8768939fa959820dad569b43b379658eff6be800 na feature/task-2.73.4-r2-applicant-contact. Kreiraj feature/task-2.73.6-mobile-performance ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju. Pročitaj tools/mobile/README.md i na codex-reports izveštaje reports/20261214T123913Z-zadatak-2_73_1.md i reports/20261215T082021Z-zadatak-2_73_4.md.

## Cilj

Utvrdi šta usporava listu i detalj oglasa ili pomera sadržaj dok se stranica učitava. Otkloni potvrđene uzroke bez promene dizajna, dostupnosti filtera, prijave sa CV-jem, SEO izlaza ili odobrenih prava komunikacije.

1. Proširi tools/mobile u izolovanom lokalnom WordPressu sa Superio child, WPJB, relevantnim dodacima, privremenom MariaDB i ponovljivim sintetičkim oglasima sa lokalnim slikama i dugim naslovima. Koristi stvarni HTML, CSS i JavaScript. Presretni poštu i blokiraj spoljni saobraćaj tokom testa.
2. Na početnom i završnom kodu izmeri listu i detalj u istom Chrome-u na 390 × 844 px. Definiši ponovljiv mobilni profil sa usporenjem CPU 4×, latencijom 150 ms i protokom 1,6 Mbps preuzimanje i 750 kbps slanje. Primeni ograničenja pre navigacije i proveri da deluju. Koristi pet novih konteksta bez keša po stranici i verziji, isti zagrejan server i isti sadržaj. Prikaži uzorke i medijane LCP, CLS, TTFB, broja zahteva i prenetih bajtova. Odvojeno izmeri vreme od primene filtera do prikaza rezultata. Ne predstavljaj ga kao terenski INP. Ranija merenja bez usporenja nisu uporediva.
3. Identifikuj LCP element, izvore pomeranja i najskuplje resurse. Prioritet daj najvećem izmerenom problemu. Proveri dimenzije i učitavanje slika, blokirajuće stilove i skripte i nepotrebne resurse samo na ovim prikazima. Zadrži izmene koje donose ponovljivo poboljšanje bez funkcionalne ili značajne merljive regresije. Ako nema opravdane izmene, sačuvaj testove i dokaze. Bez globalnog isključivanja dodataka, uklanjanja funkcija, menjanja core ili vendor koda ili podešavanja hostinga.
4. Na 360, 390, 768 i 1440 px proveri prikaz, filtere, tastaturu i prijavu prema postojećim scenarijima. Ponovi relevantne browser regresije za privatne priloge, kontakt iz prijave i SEO 2.73.5. Proveri konzolu i neuspele lokalne zahteve. Sačuvaj sanitizovane snimke i tabelu pre i posle. Izostavi tajne, privatne URL-ove i sirove mrežne zapise.

## Verifikacija i objava

Iz čistog checkouta ponovi merenja i regresije, lint izmenjenih fajlova i git diff --check. Dokumentuj komandu, verzije, ograničenja i razloge za prihvatanje ili odbacivanje izmena. Lokalni PASS zahteva ponovljive rezultate za obe stranice i prolaz regresija. Nepotpune dokaze označi PARTIAL. Ne pripisuj lokalne rezultate produkciji.

Commituj i pushuj feature granu, potvrdi udaljeni SHA. Na codex-reports objavi izveštaj 2.73.6 i reports/latest.md uz očuvanje istorije. Navedi početni i završni SHA i linkove do dokaza. Bez ponavljanja inventara, SSH-a, staginga, produkcije, merge-a i deploya. Potvrda stvarnog kataloga i Diamond ugovora ostaje odvojena.
