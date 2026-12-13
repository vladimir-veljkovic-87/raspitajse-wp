# Zadatak 2.72.4 — Privatnost CV dokumenata, priloga i privatnih poruka

Status READY • Faza 2.72 — Security, Privacy & Account Lifecycle

Kreiraj granu `feature/task-2.72.4-private-files-messages` iz commita `d70f8faefe0f8181585fc3cfcdf88feb94ce4225` na `feature/task-2.72.3-account-access`. Ako već postoji, proveri poreklo i sačuvaj zatečeni rad. Prethodni izveštaj je u `reports/20261213T140629Z-zadatak-2_72_3.md` na commitu `0e0a70b5dbe913a4314768981ba16bd2c3ee2dc0` grane codex-reports.

## Cilj

U jednom zadatku implementiraj i lokalno proveri zaštitu privatnih dokumenata kandidata, priloga uz prijave i poruke, kao i sadržaja privatnih razgovora. Koristi projektni kod, postojeće WordPress i WPJB veze i pravila iz 2.72.3. Sačuvaj postojeće poslovne uslove, prevode i javne slike. Ne menjaj vendor ili core.

1. Za prikaz i preuzimanje CV-a proveri identitet i pravo na konkretan dokument. Razlikuj vlasnika, poslodavca koji prima prijavu na svoj oglas i korisnika baze kandidata. Pravo na bazu samo po sebi ne daje pristup svim privatnim prilozima ili porukama. Zadrži postojeća pravila vidljivosti, isteka i kvota. Administratorski pristup ograniči na postojeće namenske radnje sa odgovarajućim ovlašćenjem.
2. Za privatne poruke primeni proveru učešća u konkretnom razgovoru pre liste, pregleda, odgovora i izmena statusa. Veži prilog za odgovarajuću poruku ili prijavu i proveri pravo pre izdavanja sadržaja. Odbijene radnje ne smeju otkriti sadržaj, naziv privatnog dokumenta ili putanju niti izazvati promenu stanja ili obaveštenje. Očuvaj postojeća pravila za započinjanje razgovora.
3. Obezbedi da novi privatni dokumenti nemaju javno dostupnu statičku kopiju. Koristi privatno skladište i kontrolisano preuzimanje uz odgovarajuću zaštitu od javnog keširanja. Sačuvaj ograničenja tipa i veličine pri unosu. Ako privatno skladište nije dostupno, vrati jasnu grešku bez javnog fallback-a. Za postojeće dokumente opiši potrebnu migraciju i povratak, bez promene stvarnih fajlova. Ne proglašavaj stare URL-ove zaštićenim bez dokaza.
4. Zadrži zaštitu logova i pošte. U obaveštenja ne uvodi nezaštićene linkove do privatnih fajlova. Ne menjaj cene, pakete ili pravila zadržavanja podataka.

## Lokalna provera i objava

Koristi izolovani lokalni WordPress, privremenu MariaDB i sintetičke fajlove i naloge po uzoru na tools/account/run.sh. Lokalno presretni poštu. Proveri dozvoljene i odbijene tokove za gosta, dva kandidata, dva poslodavca i relevantne administratorske radnje. Obuhvati prijavu na sopstveni i tuđi oglas, važeće i isteklo pravo na bazu, učesnika i neučesnika razgovora, kao i vezu priloga sa odgovarajućim objektom. Proveri ispravan sadržaj pri preuzimanju, odsustvo privatnih podataka i promene stanja pri odbijanju, nedostupnost javne kopije u lokalnom okruženju i očuvanje javnih slika.

Pokreni relevantne prethodne regresije za naloge, pristup, privatnost logova i obaveštenja, lint i git diff --check. Ponovi ciljane provere iz čistog checkouta završnog commita. Razdvoji stvarne lokalne integracije, simulacije i neproverene serverske uslove. Ako ključni tok ostaje nezaštićen ili neproveren, prijavi PARTIAL i konkretan preostali posao.

Pushuj novu feature granu i potvrdi udaljeni SHA. Objavi jedan sanitizovan izveštaj na codex-reports sa ID-em 2.72.4, početnim i završnim SHA, izmenama, rezultatima po ulozi i radnji, ograničenjima i direktnim linkom. Bez stvarnih podataka, spoljne pošte, SSH-a, staginga, produkcije, merge-a ili deploya. Ne ponavljaj kompletan inventar. Otvoreni uslovi 2.71 ostaju za lansiranje.
