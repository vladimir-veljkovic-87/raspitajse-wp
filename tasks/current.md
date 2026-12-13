# Zadatak 2.72.3 — Prava pristupa kandidata, poslodavaca i administratora

Status READY • Faza 2.72 — Security, Privacy & Account Lifecycle

Kreiraj `feature/task-2.72.3-account-access` iz commita `537bae94603caba0d5c961a1f7f1fb0833b95084` na `feature/task-2.72.2-account-auth`. Ako grana postoji, proveri poreklo i nastavi uz očuvanje izmena. Izveštaj 2.72.2 je na codex-reports u `reports/latest.md` na commitu `0ad997802ecb62433a9926901453879c1fec012a`.

## Cilj

U jednom zadatku uskladi serverske provere pristupa i prikaz opcija u korisničkom panelu. Implementiraj potrebne izmene u projektnom kodu i dokaži ponašanje lokalnim testovima. Koristi postojeće WordPress mogućnosti, WP Job Board Pro veze naloga sa profilom i postojeće provere paketa. Ne menjaj core, vendor kod, cene ili sadržaj paketa.

1. Iz postojećih projektnih pravila i koda izdvoji kratku tabelu prava za gosta, kandidata, poslodavca bez i sa odgovarajućim pravom iz paketa i ovlašćenog administratora. Obuhvati korisnički panel, prikaz i uređivanje sopstvenog profila, upravljanje oglasima i prijavama, kao i pristup bazi kandidata. Razlikuj javni prikaz oglasa od privatnih radnji. Ne uvodi nova poslovna prava na osnovu naziva paketa.
2. Primeni provere na serveru pre prikaza privatnih podataka ili izmene stanja u relevantnim projektnim obradama. Koristi identitet trenutnog naloga, odgovarajuće ovlašćenje, vlasništvo ili postojeću vezu sa oglasom i važeće pravo iz paketa gde se zahteva. Sačuvaj postojeće namenske administratorske tokove. Provera nonce-a za izmene dopunjuje proveru prava.
3. Uskladi navigaciju i preusmerenja sa istim pravilima. Proveri postojeće ponašanje menija 2186 i povratak na /user-dashboard/ bez petlje. Sačuvaj legitimni pristup poslodavca prijavama na sopstveni oglas u skladu s pravilima projekta, odvojeno od pristupa celoj bazi kandidata. Ako su poslovna pravila protivrečna, navedi konkretan konflikt i dovrši nezavisne izmene.
4. Očuvaj registraciju, prijavu, oporavak lozinke i privatnost logova iz 2.72.1–2.72.2. Posebna obrada CV fajlova, priloga i privatnih poruka ostaje za 2.72.4.

## Provere i objava

Koristi izolovani lokalni WordPress i privremenu MariaDB po uzoru na tools/account/run.sh. Koristi samo sintetičke podatke, po dva naloga kandidata i poslodavaca, gosta i administratora. Proveri dozvoljene i odbijene radnje iz tabele kroz postojeće obrade, uključujući tuđi profil, oglas i prijavu, kao i aktivno, odsutno i isteklo pravo na bazu kandidata prema postojećem modelu. Za odbijene radnje potvrdi odsustvo privatnih podataka u odgovoru i nepromenjeno poslovno stanje. Za dozvoljene potvrdi rezultat i tačan obuhvat promene. Testiraj serverska pravila nezavisno od vidljivosti menija.

Pokreni relevantne regresije iz 2.72.1 i 2.72.2, PHP lint i git diff --check. Ponovi ciljane provere iz čistog checkouta finalnog commita. Razdvoji stvarne integracije od zamenskih implementacija. Prijavi PARTIAL ako ključna prava nisu proverena. Bez stvarne pošte, plaćanja, tajni, SSH-a, staginga, produkcije, merge-a ili deploya. Ne ponavljaj kompletan inventar.

Pushuj novu feature granu i potvrdi udaljeni SHA. Na codex-reports objavi jedan sanitizovan izveštaj sa ID-em 2.72.3, početnim i završnim SHA, izmenama, rezultatima po ulozi i radnji, ograničenjima i direktnim linkom. Otvoreni uslovi 2.71 ostaju za lansiranje.
