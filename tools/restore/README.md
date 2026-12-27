# 2.75.1 · Lokalna proba oporavka

Iz čistog korena repozitorijuma u PowerShellu 7 pokrenite jednu komandu.

```powershell
pwsh -NoProfile -File tools/restore/run.ps1
```

Potreban je lokalni Docker Linux sa već pripremljenom slikom raspitajse-data-readiness-2715 (Git, Bash, Python 3, PHP sa mysqli i MariaDB sa alatima za izvoz). Nema preuzimanja. Komanda ne prihvata putanje, baze ili spoljne izvore. Pomoćne skripte su samo za ove jednokratne kontejnere.

1. **Snimanje.** Prvi kontejner pravi čist checkout HEAD-a i zasebnu bazu preko lokalnog soketa. Koristi postojeće account i mobile pomoćne skripte. Lokalna konfiguracija i novi ključevi generišu se u kontejneru. WordPress, Superio child, WPJB, Paid Listings, WooCommerce u režimu posts, projektni MU dodaci i communications dolaze iz istog commita. Sintetički korisnici, prijava, oglas i Job Alert koriste stvarne tipove zapisa. CV je testni tekstualni prilog. Nepodmirena porudžbina povezana je s ručno dodeljenim paketom kroz vendor API. Simulirano je prethodno prihvatanje podsetnika. Nema naplate ni slanja.
2. **Konzistentnost.** CLI pisac završava pre izvoza. Nema veb servera na izvoru, cron i pozadinski izvršioci su blokirani. Porede se šema, brojevi redova i SHA-256 logičkog sadržaja svake tabele i obe datoteke pre i posle snimanja. Jednokratni volumen prima samo SQL, javnu sliku, privatni dokument i manifest sa verzijama, veličinama i otiscima. Kontrolni otisak manifesta prenosi se odvojeno u memoriji. Konfiguracije, logovi, keš datoteke i privremeni fajlovi se ne kopiraju. Izvoz čuva celu sintetičku bazu.
3. **Oporavak.** Posle uklanjanja izvora drugi kontejner dobija samo repozitorijum i kopiju za čitanje. Drugi checkout i baza su prazni od poslovnih podataka. Proveravaju se identitet cilja, praznina, integritet i 11 negativnih slučajeva pre uvoza. Pre prvog učitavanja WordPressa na cilju očekuje se nula razlika u šemi, redovima i datotekama. Razlikuju se instanca baze i sveže generisani ključevi. Nema ponovnog stvaranja poslovnih zapisa. Nova prijava menja samo stanje aktivnog testa posle poređenja.
4. **Provera.** Očekujte tri uspešne prijave preko lokalnog wp_signon i kolačića, sliku i dve dozvoljene kopije dokumenta identične manifestu, dva odgovora 403 i osam direktnih odbijanja 404. Proveravaju se vlasništvo, paket, stavka porudžbine, rasporedi i evidencija podsetnika. Brojači obuhvataju pokušaje wp_mail, zaštićene evaluatore i Action Scheduler, bez pokretanja dospelih poslova.
5. **Greška i čišćenje.** Svaki neuspeh prekida probu. Ne nastavljajte uvoz iz neuspešne kopije. Docker uklanja kontejnere po završetku i finally uklanja isključivo novokreirani volumen. Kod nasilnog prekida ili kvara Docker servisa proverite vlasništvo nad zaostalim resursom pre ručnog čišćenja. Bez grupnog brisanja.

Pre ponovnog uključivanja servisa u stvarnom oporavku uskladiti događaje nastale posle snimka sa evidencijama slanja, porudžbina, naplata i izvršenih akcija. Ne ponavljati automatski akcije nepoznatog ishoda. Ova proba ne potvrđuje hosting politiku, čuvanje van servera, enkripciju i upravljanje ključevima, HPOS, produkcijski RPO/RTO ili stvarni oporavak korisničkih podataka. Rezultati i trajanja su u datiranom izveštaju 2.75.1.
