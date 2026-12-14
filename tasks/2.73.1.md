# Zadatak 2.73.1 — Mobilna pretraga oglasa i prijava za posao u browseru

Status READY • Prvi lokalni zadatak faze 2.73

Kreni od 258b05a8755c57c54b22f72f5ed5b996f580455d na feature/task-2.72.6-employee-access. Na grani codex-reports pročitaj reports/20261214T082609Z-zadatak-2_72_6.md i reports/20261214T073914Z-zadatak-2_72_4.md. Napravi feature/task-2.73.1-mobile-job-application ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju i postojeće izmene.

## Cilj

Kandidat na telefonu pronalazi oglas, filtrira rezultate, otvara detalje i šalje internu prijavu sa CV-jem. Proveri ceo tok u stvarnom lokalnom browseru i otkloni pronađene probleme u projektnom kodu.

1. Koristi izolovani lokalni WordPress, Superio i child temu, WP Job Board Pro, privremenu MariaDB, sintetičke oglase i naloge. Lokalno presretni poštu i isključi spoljni saobraćaj. Iskoristi postojeće tools/account pripreme gde odgovaraju. Za browser učitaj stvarne stranice, šablone, CSS i JavaScript. Ne zamenjuj prikaz statičnom kopijom niti obradu uspešnim testnim odgovorom.
2. Automatizuj kroz Playwright ili ekvivalent. Proveri širine 360, 390, 768 i 1440 CSS piksela. Pokrij pretragu, otvaranje i zatvaranje filtera, izbor lokacije, reset i prazne rezultate, detalj oglasa i dostupnost dugmeta za prijavu. Proveri gosta prema postojećem pravilu prijave na nalog. Na 390 i 1440 završi tok prijavljenog kandidata sa sintetičkim PDF-om i proveri grešku za nevažeći fajl. Potvrdi jednu sačuvanu prijavu sa ispravnom vezom kandidata, oglasa i privatnog priloga, bez javne kopije ili duplikata.
3. Proveri horizontalno prelivanje, prekrivene kontrole, skrolovanje posle zatvaranja filtera, dugačke naslove, prikaz grešaka, rad tastaturom, vidljiv fokus, nazive polja i vraćanje fokusa posle zatvaranja dijaloga. Snimi relevantne prikaze pre i posle korekcija. Ispravi utvrđene probleme u child temi ili projektnim dodacima uz očuvanje dizajna i prevoda. Bez izmena core i vendor koda ili slabljenja postojećih prava pristupa.
4. Za listu i detalj oglasa izmeri početne lokalne LCP i CLS vrednosti pri širini 390 kroz tri hladna učitavanja po stranici. Navedi medijanu i uslove merenja. Nedostupnu metriku označi NOT_MEASURED. Lokalni rezultati služe kao osnova za optimizaciju.

## Verifikacija i objava

Ponovi testove iz čistog checkouta, relevantne regresije prijava i privatnih dokumenata, lint i git diff --check. Dodaj ponovljiv način pokretanja. U izveštaju navedi SHA, verziju browsera, matricu po širinama, nalaze i ispravke, putanje do sanitizovanih dokaza, simulacije i ograničenja. Bez tokena, kolačića i stvarnih podataka. Lokalni PASS zahteva dokaz browser toka i ispravne prijave. Za nedovršene provere navedi PARTIAL i konkretan razlog. Ako nema grešaka, sačuvaj testove i merenja bez nepotrebnih izmena dizajna.

Pushuj feature granu, potvrdi udaljeni SHA i objavi izveštaj 2.73.1 i reports/latest.md na codex-reports uz očuvanje istorije. Bez ponavljanja inventara, SSH-a, staginga, produkcije, merge-a i deploya. Otvoreni uslovi 2.71 i 2.72 za hosting, privatne URL-ove, politiku čuvanja i preostale integracije ostaju odvojeni.
