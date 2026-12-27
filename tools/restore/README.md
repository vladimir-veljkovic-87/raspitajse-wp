# 2.75.1 · Lokalna proba oporavka

Iz čistog korena repozitorijuma u PowerShellu 7 pokrenite jednu komandu.

```powershell
pwsh -NoProfile -File tools/restore/run.ps1
```

Potreban je lokalni Docker Linux sa već pripremljenom slikom raspitajse-data-readiness-2715 (Git, Bash, Python 3, PHP sa mysqli i MariaDB sa alatima za izvoz). Nema preuzimanja. Komanda ne prihvata putanje, baze ili spoljne izvore. Pomoćne skripte su samo za ove jednokratne kontejnere.

1. **Snimanje.** Prvi kontejner pravi čist checkout HEAD-a i zasebnu bazu preko lokalnog soketa. Koristi postojeće account i mobile pomoćne skripte. Lokalna konfiguracija i novi ključevi generišu se u kontejneru. WordPress, Superio child, WPJB, Paid Listings, WooCommerce u dva odvojena režima (HPOS pa posts), projektni MU dodaci i communications dolaze iz istog commita. Sintetički korisnici, prijava, oglas i Job Alert koriste stvarne tipove zapisa. CV je testni tekstualni prilog. Prva od dve nepodmirene porudžbine povezana je s ručno dodeljenim paketom kroz vendor API. Simulirano je prethodno prihvatanje podsetnika. Nema naplate ni slanja.
2. **Konzistentnost.** CLI pisac završava pre izvoza. Nema veb servera na izvoru, cron i pozadinski izvršioci su blokirani. Porede se šema, brojevi redova i SHA-256 logičkog sadržaja svake tabele i obe datoteke pre i posle snimanja. Jednokratni volumen prima samo SQL, javnu sliku, privatni dokument i manifest sa verzijama, veličinama i otiscima. Kontrolni otisak manifesta prenosi se odvojeno u memoriji. Konfiguracije, logovi, keš datoteke i privremeni fajlovi se ne kopiraju. Izvoz čuva celu sintetičku bazu.
3. **Oporavak.** Posle uklanjanja izvora drugi kontejner dobija samo repozitorijum i kopiju za čitanje. Drugi checkout i baza su prazni od poslovnih podataka. Proveravaju se identitet cilja, praznina, integritet i 11 negativnih slučajeva pre uvoza. Pre prvog učitavanja WordPressa na cilju očekuje se nula razlika u šemi, redovima i datotekama. Razlikuju se instanca baze i sveže generisani ključevi. Nema ponovnog stvaranja poslovnih zapisa. Nova prijava menja samo stanje aktivnog testa posle poređenja.
4. **Provera.** Očekujte tri uspešne prijave preko lokalnog wp_signon i kolačića, sliku i dve dozvoljene kopije dokumenta identične manifestu, dva odgovora 403 i osam direktnih odbijanja 404. Proveravaju se vlasništvo, paket, stavka porudžbine, rasporedi i evidencija podsetnika. Brojači obuhvataju pokušaje wp_mail, zaštićene evaluatore i Action Scheduler, bez pokretanja dospelih poslova.
5. **Greška i čišćenje.** Svaki neuspeh prekida probu. Ne nastavljajte uvoz iz neuspešne kopije. Docker uklanja kontejnere po završetku i finally uklanja isključivo novokreirani volumen. Kod nasilnog prekida ili kvara Docker servisa proverite vlasništvo nad zaostalim resursom pre ručnog čišćenja. Bez grupnog brisanja.

Pre ponovnog uključivanja servisa u stvarnom oporavku uskladiti događaje nastale posle snimka sa evidencijama slanja, porudžbina, naplata i izvršenih akcija. Ne ponavljati automatski akcije nepoznatog ishoda. Ova proba ne potvrđuje hosting politiku, čuvanje van servera, enkripciju i upravljanje ključevima, produkcijski RPO/RTO ili stvarni oporavak korisničkih podataka. Rezultati i trajanja su u datiranom izveštaju 2.75.2.

## 2.75.2 · WooCommerce 9.5.4

Ista komanda pokreće četiri kontejnera, po dva za svaki režim. Na praznom izvoru se čuvaju postavke, a WooCommerce DataSynchronizer kreira HPOS šemu pre porudžbina. Na cilju nema kreiranja tabela dodatka, promene režima ili popravke. OrderUtil i WC_Data_Store moraju potvrditi isti očekivani režim i odbiti suprotni. Proveravaju se i stvarni redovi. Sinhronizacija u realnom vremenu i pozadini isključena je u oba slučaja.

| Lokalni dokaz | HPOS | posts |
|---|---|---|
| Primarno skladište | OrdersTableDataStore | WC_Order_Data_Store_CPT |
| Pune porudžbine u posts | 0 | 2 |
| Placeholder umesto pune kopije | 2 | 0 |
| Šema, sadržaj i datoteke pre pokretanja | 50 tabela, 588 redova, bez razlika | 50 tabela, 624 reda, bez razlika |
| Prijave / ovlašćena čitanja / zabrane 403 i 404 | 3 / 2 / 2 i 8 | 3 / 2 / 2 i 8 |

Brojevi redova iz lokalne probe mogu varirati zbog tehničkog stanja. Presudna je jednakost izvora i cilja za svaki par. Proveravaju se dve različite stavke i vlasnici, pending i on-hold, iznosi i valute, sintetička adresna polja i dodatni metapodaci. Samo pri pripremi izvora isključen je WooCommerce dispatch transakcionih obaveštenja. Čuvari beleže i prekidaju pokušaje wp_mail, checkout/payment hookova i nadziranih pozadinskih akcija. Nema stvarne naplate. Paket se ručno dodeljuje prvom poslodavcu posle potvrde da niko nema prava. Automatska dodela nakon kupovine nije testirana.

Uz 11 odbijanja po režimu, u dve izdvojene probne baze proverava se i semantika kopija sa ponovo izračunatim otiscima, bez zahtevane adresne tabele odnosno sa izgubljenom vezom stavke. Pogrešan režim odbija se i pre WordPressa i kroz aktivni API. Nijedna negativna kopija ne popravlja niti menja glavni cilj.

## Preduslovi za odluku o prvom staging deployu

| Stavka | Dokaz i najmanji sledeći korak |
|---|---|
| Identitet i režim | Istorijski R3 je zabeležio marker 8bba193a i HPOS_CONFIGURED. Trenutno neprovereno. Posebno odobrenom proverom potvrditi regularan marker, stvarni SHA, OrderUtil, skladište i sinhronizaciju. Zaustaviti se pri neslaganju. |
| Obuhvat | Lokalno prema origin/staging f6093c11 promenjene su 353 datoteke, uključujući core, MU, dodatke, child temu i deployment. Uporediti konačni kandidat i sa stvarnim markerom, pregledati brisanja i probni izlaz alata pre odobrenja. |
| Okidači | Nema korenskih GitHub Actions workflow datoteka u pregledanim granama staging i feature. Hosting webhookovi i druge automatizacije nisu provereni. Pre merge-a proveriti povezane grane i onemogućiti nenamerno objavljivanje uz odobrenje. |
| Podaci i povratak | Lokalno oba režima prolaze. Pre izmene zaustaviti pisce, napraviti i proveriti svežu konzistentnu kopiju staging baze i javnih i privatnih datoteka. Vezati snapshot-release za prethodni SHA. Potvrditi dostupnost restore-release za kod i zasebnog povratka baze i datoteka na istu tačku. Pri neuspehu zaustaviti rad, vratiti oba sloja i ponoviti provere pre otključavanja. |
| Izolacija | Lokalni blokatori ne potvrđuju hosting. Pre izmene dokazati staging okruženje, mail zaštitu, blokadu cron i Action Scheduler izvršilaca, plaćanja i spoljnih integracija. |
| Otvoreno 2.71 | Istorijski 2.71.6 ima 39 klasifikacija, odluke PENDING i 12 otvorenih launch uslova. To nije odobrenje lansiranja. Izdvojiti razlike primenljive na ovaj staging kandidat, potvrditi konfiguraciju i dostupnost potrebnih vendor komponenti, zatvoriti relevantne prepreke. Za 2.71.6.3 i 2.71.6.5 posebno proveriti izolaciju bootstrap-a i privatnost dijagnostike pre rada sa stvarnim podacima. |

Lokalni rezultat ne odobrava deploy. Nema nove provere hostinga.
