# Zadatak 2.72.5 — Izvoz podataka, brisanje naloga i anonimizacija

Status READY • Lokalna implementacija i integracioni testovi

Kreni od potvrđenog commita 625e16d4594cab501e0e522285a45b987a7c8ce6 na feature/task-2.72.4-private-files-messages. Pročitaj reports/20261214T073914Z-zadatak-2_72_4.md na codex-reports. Napravi feature/task-2.72.5-account-privacy od tog commita ili nastavi postojeću granu ako ga sadrži. Sačuvaj tuđe izmene i istoriju. Bez ponavljanja kompletnog inventara.

## Cilj

Omogući potvrđen izvoz sopstvenih podataka i kontrolisano uklanjanje naloga kandidata i poslodavca. Koristi postojeće WordPress privacy mehanizme i projektne hookove. Pregledaj samo relevantne tokove, uključujući postojeća dugmad za brisanje i alternativne ulaze. Bez izmena core i vendor koda.

1. Za profil, CV, oglase, prijave, poruke i priloge, alarme, pakete i narudžbine zabeleži šta se izvozi, uklanja, anonimizuje ili zadržava. Prati postojeću politiku projekta. Ne izmišljaj rokove. Sačuvaj finansijske evidencije i prava drugih učesnika. Za nerazjašnjene slučajeve zaustavi spornu radnju pre gubitka podataka i jasno navedi potrebnu odluku.
2. Implementiraj izvoz sa proverom identiteta, vlasništva i potvrde zahteva. Pokrij više stranica rezultata. Izostavi tuđe privatne podatke, tajne i interne putanje. Zaštiti pristup rezultatu i proveri istek i uklanjanje privremene kopije.
3. Veži brisanje za potvrđen zahtev i tačan nalog. Zaštiti privilegovane naloge. Spreči zaobilaženje potvrde kroz postojeće korisničke tokove. Opozovi sesije i pristup dokumentima, zaustavi alarme i buduća obaveštenja, ukloni javni profil i povuci aktivne oglase prema pravilima projekta. Obradi privatne fajlove i zajedničke zapise bez oštećenja tuđih podataka. Obezbedi bezbedan nastavak posle delimičnog neuspeha i ponovljenog zahteva. Ne prikazuj lažan uspeh.

## Dokaz i objava

U izolovanom lokalnom WordPressu sa privremenom MariaDB i sintetičkim podacima testiraj oba tipa naloga kroz stvarne ulaze za zahtev, potvrdu, izvoz i brisanje. Poštu presretni lokalno. Dokaži stanje pre i posle, uključujući pristup starim linkovima iz 2.72.4, očuvanje drugog naloga i finansijskih zapisa. Pokrij gosta, tuđ zahtev, nevažeću i ponovljenu potvrdu, prekid i nastavak. Pokreni relevantne tools/account regresije, lint i git diff --check iz čistog checkouta. Ne objavljuj sadržaj izvoza, tokene ili lične podatke.

Samo privremeni lokalni testni podaci. Bez SSH-a, staginga, produkcije, spoljne pošte, stvarnih plaćanja, merge-a i deploya. Ne aktiviraj masovno brisanje ili zakazano čišćenje na stvarnim sistemima.

Commituj i pushuj feature granu, proveri udaljeni SHA i objavi novi izveštaj 2.72.5 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA, matricu postupanja, dokaze po ulozi, simulacije, ograničenja i link. Lokalni PASS zahteva oba potvrđena toka za obe uloge i prolaz negativnih testova. Za nedovršene tokove prijavi PARTIAL sa konkretnim razlogom. Ranije provere za hosting, stare javne URL-ove, browser i 2.71 ostaju odvojene.
