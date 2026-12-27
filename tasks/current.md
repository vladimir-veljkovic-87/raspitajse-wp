# Zadatak 2.73.8 — Dostupnost filtera pri prvom prikazu oglasa

Status READY • Lokalna implementacija i browser testovi

Počni od 257106a1fcfc9562d01bcddfc95ea36c057da5c8 na feature/task-2.73.7-filter-performance. Kreiraj feature/task-2.73.8-filter-accessibility ili nastavi postojeću ako sadrži početni commit. Pročitaj tools/mobile/FILTER-PERFORMANCE.md i reports/20261227T022946Z-zadatak-2_73_7.md na codex-reports. Sačuvaj istoriju.

## Cilj

Korisnik treba da može da otvori i koristi filtere čim vidi rezultate. U 2.73.7 rezultat se video nakon oko 2,08 s od slanja, dok je profile.cjs beležio prisustvo .rs-filter-open oko 4 s od navigacije. Izmeri oba događaja od istog početka i skrati čekanje na upotrebljiv filter.

1. Na početnoj i filtriranoj listi odvojeno beleži prvi vidljiv rezultat, pojavu kontrole, prvi uspešan korisnički unos i otvaranje dostupnog obrasca sa fokusom. Proveri šta odlaže interakciju u Superio child, assets/js/job-ui.js i redosledu učitavanja. Proveri i prikaz gde tema već nudi svoj filter. Prisustvo u DOM-u nije dovoljno. Ne koristi forsirani klik, programsko otvaranje ili proizvoljne pauze. Odvoji probe interakcije od pasivnih LCP i CLS merenja.
2. Ispravi potvrđeni uzrok u projektnom kodu. Razmotri rano prikazanu standardnu GET formu sa postepenim JS poboljšanjem ako je prikladna. Očuvaj vrednosti unete pre završetka inicijalizacije, nativne kontrole teme, jedan aktivan obrazac po prikazu, deljive URL-ove, sortiranje, paginaciju i istoriju. Izbegni duple zahteve i preskakanje fokusa. Bez globalnog menjanja učitavanja vendor skripti.
3. Na 390 px proveri dodir tokom učitavanja i ponovnu promenu filtera. Na 360, 768 i 1440 px proveri tastaturu, vidljiv fokus, dostupne nazive polja, redosled tabulatora, zatvaranje dijaloga tasterom Escape i povratak fokusa gde je primenljivo. Proveri izbor lokacije, pretragu, prazne rezultate, reset i tačne skupove oglasa. Pri usporenoj inicijalizaciji ne smeju se gubiti unosi.
4. Ponovi profil 2.73.7 u dve serije po pet hladnih uzoraka po verziji na 390 × 844. Koristi CPU 4×, 150 ms, 1,6 Mbps i 750 kbps. Navedi uzorke, medijane i vreme između vidljivog rezultata i uspešnog otvaranja filtera. Proveri vreme do rezultata, LCP i CLS bez interakcije. Zadrži dokazano poboljšanje bez značajne regresije prikaza ili funkcionalnosti.

## Provere i objava

Koristi izolovani lokalni WordPress sa stvarnim šablonima, privremenom MariaDB, sintetičkim podacima, presretnutom poštom i blokiranim spoljnim saobraćajem tokom testova. Iz čistog checkouta ponovi relevantne tools/mobile regresije, SEO, prijavu, privatne priloge i komunikaciju, lint i git diff --check. Dodaj ponovljivu komandu, sanitizovane snimke i tabelu pre i posle. Lokalni PASS zahteva raniju uspešnu interakciju u obe serije na filtriranoj listi i prolaz regresija. Ako poboljšanje nije potvrđeno, prijavi PARTIAL sa uzrokom i ograničenjima.

Commituj i pushuj feature granu, proveri udaljeni SHA i objavi izveštaj 2.73.8 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA i linkove do dokaza. Bez ponavljanja inventara, promena poslovnih prava, izmena core ili vendor koda, SSH-a, staginga, produkcije, merge-a ili deploya.
