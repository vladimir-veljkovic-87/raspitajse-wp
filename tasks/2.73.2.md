# Zadatak 2.73.2 — Poslodavac u browseru pregleda prijavu, preuzima CV i odgovara kandidatu

Status READY • Lokalna implementacija i browser testovi

Kreni od 48daa1bef6bee55a3804b48876008aae3a7b658a na feature/task-2.73.1-mobile-job-application. Pročitaj tools/mobile/README.md i izveštaj reports/20261214T123913Z-zadatak-2_73_1.md na codex-reports. Napravi feature/task-2.73.2-employer-applications ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju i postojeće izmene.

## Cilj

Nastavi tamo gde se završava test 2.73.1. Koristi prijavu sa privatnim PDF-om koju je kandidat poslao kroz browser. U zasebnom kontekstu poslodavca otvori kontrolnu tablu, pronađi prijavu za odgovarajući oglas i preuzmi priloženi CV. Proveri komunikaciju sa kandidatom kroz postojeći podržani tok poruka.

1. Proširi tools/mobile koristeći stvarni lokalni WordPress, Superio child, WP Job Board Pro, dodatak za poruke i projektne provere pristupa. Koristi privremenu MariaDB i sintetičke podatke. Prikaži stvarne šablone i izvrši JavaScript. Test ne sme zameniti obradu aplikacije simuliranim uspehom. Koristi odvojene sesije kandidata, poslodavca i druge firme.
2. Na širinama 360, 390, 768 i 1440 CSS px proveri navigaciju, listu, detalje prijave, duge naslove i imena, vidljivost kontrola, prelivanje i rad tastaturom. Na 390 i 1440 dovrši ceo tok. Na 390 uključi emulaciju dodira i koristi tap za glavne akcije. Proveri vraćanje fokusa posle dijaloga i čitljive poruke greške. Ispravi reprodukovane probleme u child temi ili projektnim dodacima, uz očuvanje dizajna i prevoda.
3. Preuzmi CV preko linka iz prijave. Uporedi SHA-256 sa poslatim PDF-om. Potvrdi da gost i nepovezana firma nemaju pristup istoj prijavi ili dokumentu. Sačuvaj postojeća pravila paketa i kvota. Razdvoji prava na prilog konkretne prijave od pregleda baze kandidata.
4. Kroz postojeći interfejs otvori razgovor sa odgovarajućim kandidatom. Ako prijava nema direktnu akciju, koristi postojeću navigaciju za poruke. Pošalji odgovor sa zasebnim sintetičkim PDF-om, zatim tekst bez priloga. Potvrdi u kandidatovoj sesiji prijem obe poruke po jednom, preuzimanje ispravnog priloga i odsustvo ponovljenog priloga u drugoj poruci. Proveri da treće lice nema pristup. Ne uvodi nova prava ni novi kanal komunikacije. Dokumentuj eventualno ograničenje postojećeg toka.

## Verifikacija i objava

Ponovi prošireni browser test iz čistog checkouta, regresije 2.73.1 i tools/account/run.sh, relevantni lint i git diff --check. Sačuvaj ponovljivo uputstvo i sanitizovane snimke ključnih koraka, uključujući prikaz pre i posle popravki. Izostavi tokene, privatne URL-ove, sadržaj dokumenata, kolačiće i stvarne podatke. Prijavi rezultate po širini i ulozi, verziju browsera, izmene, simulacije i ograničenja. Lokalni PASS traži dokazan tok obe strane, proveru priloga i odbijanje neovlašćenog pristupa. Ako nešto nedostaje, prijavi PARTIAL sa konkretnim razlogom.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i objavi izveštaj 2.73.2 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA i linkove do dokaza. Samo izolovani lokalni servisi uz presretanje pošte i blokiran spoljni saobraćaj tokom testova. Bez ponavljanja inventara, promena core i vendor koda, SSH-a, staginga, produkcije, merge-a i deploya. Raniji otvoreni uslovi ostaju odvojeni.
