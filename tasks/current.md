# Zadatak 2.75.1 — Rezervna kopija i probni oporavak sajta u izolovanom okruženju

U vladimir-veljkovic-87/raspitajse-wp potvrdi polazište feature/task-2.74.6-scheduler-health na b4f608ec03111ea879f04b8dd5c41df111623040. Radi na feature/task-2.75.1-backup-restore. Sačuvaj postojeći rad i istoriju.

## Cilj

Implementiraj ponovljivu lokalnu probu koja pravi konzistentnu kopiju sintetičkog sajta i stvarno je vraća u drugu praznu instancu. Dokaži očuvanje poslovnih veza, privatnosti dokumenata i stanja komunikacija. Iskoristi postojeće alate i testove iz repozitorijuma gde odgovaraju.

## Izvršenje

1. Pokreni dve odvojene privremene instance u Dockeru bez spoljne mreže, sa odvojenim MariaDB bazama, skladištima i lokalno generisanim konfiguracijama. Koristi stvarni WordPress, temu, projektne dodatke, WPJB i WooCommerce u podržanom režimu. Pre prvog pokretanja blokiraj slanje, spoljne integracije, automatski cron i pozadinske izvršioce. Koristi isključivo sintetičke podatke. Alat sme da piše samo u resurse koje je napravio za tekuću probu. Odbij izvor kao cilj, nepoznat ili neprazan cilj pre upisa.
2. Pripremi kandidata, dva poslodavca, oglas, prijavu sa privatnim CV-jem, javnu sliku, paket i povezanu test porudžbinu bez plaćanja, Job Alert i evidenciju već poslatog podsetnika. Koristi stvarne modele i zabeleži simulacije. Zaustavi pisce tokom snimanja baze i datoteka. Napravi logički izvoz baze, kopiju javnih i privatnih datoteka prema stvarnim lokacijama i manifest sa verzijama, Git SHA, veličinama i SHA-256. Izostavi konfiguracije sa tajnama, keš, logove i privremene fajlove. Dokumentuj odakle se obnavljaju kod i zavisnosti.
3. Proveri integritet pre uvoza. Vrati izvoz i fajlove na prazan cilj sa čistim checkoutom istog SHA i novom lokalnom konfiguracijom. Cilj ne sme čitati izvorne volumene ili bazu. Ne kreiraj ponovo testne zapise na cilju. Pre pokretanja aplikacije uporedi šemu, broj redova po tabelama, sadržaj ključnih zapisa i otiske datoteka. Dokumentuj svaku očekivanu razliku.
4. Posle oporavka kroz aplikaciju proveri prijavu na nalog, vlasništvo oglasa i prijave, porudžbinu i prava paketa, prikaz slike i ovlašćeni pristup CV-ju. Dokaži odbijanje gosta i nepovezanog poslodavca, uključujući pokušaj direktnog pristupa privatnom fajlu. Proveri očuvanje rasporeda i evidencije slanja, bez pokretanja dospelih poslova. Izmeri pokušaje slanja i pozadinskog izvršavanja. Dokumentuj rizik ponavljanja radnji nastalih posle snimka pre ponovnog uključivanja servisa.
5. Negativnim testovima dokaži odbijanje oštećenog izvoza, izostavljenog dokumenta, nepodudarnog manifesta, nesigurnih putanja i linkova, istog izvora i cilja i nepraznog cilja. Proveri da izvor ostaje netaknut. Ukloni samo privremene resurse ove probe.

## Prihvatanje i objava

Dodaj jednu ponovljivu komandu i kratak vodič za snimanje, proveru, oporavak, zaustavljanje kod greške i čišćenje. Izmeri lokalna trajanja i veličine. Razdvoji lokalne rezultate od neproverene politike hostinga, čuvanja kopija van servera, ključeva i produkcijskih ciljeva oporavka.

Iz čistog checkouta završnog SHA ponovi probu, negativne testove, relevantne regresije privatnosti, naloga i komunikacija, lint i git diff --check. Lokalni PASS zahteva dokaz stvarnog oporavka i svih navedenih provera. Za nedovršeno prijavi PARTIAL sa razlogom. Objavi samo kod, vodič i sanitizovane zbirne dokaze. Bez arhiva, dumpova, privatnih putanja, dokumenata, kredencijala i sirovih logova u Gitu ili izveštaju.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.75.1 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije. Bez kompletnog inventara, SSH-a, stvarnih rezervnih kopija korisnika, staginga, produkcije, spoljnih poziva servisa, promena core/vendor koda, merge-a i deploya.
