# Zadatak 2.74.1 — Provera slanja transakcionih mejlova bez duplikata

Status READY • Lokalna implementacija i integracioni testovi

Počni od 42d0204bfaa12552fb8c0743997e96049309c8db na feature/task-2.73.8-filter-accessibility. Kreiraj feature/task-2.74.1-mail-transport ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju i lokalne izmene. Pročitaj wp-content/plugins/raspitajse-communications/raspitajse-communications.php, relevantne delove Superio child functions.php i postojeće testove komunikacija. Ne ponavljaj kompletan inventar.

## Cilj

Utvrdi koji kod obrađuje mejlove kada je Raspitajse Communications uključen, isključen ili nedostupan. Proveri da se za svaki očekivani događaj šalje tačno predviđeni broj poruka pravim primaocima i da se greška ne prikazuje kao uspeh.

1. Prati registraciju i prioritete wp_mail, phpmailer_init, filtera pošiljaoca i rezervnog SMTP koda teme. Za svaki režim zabeleži aktivne callbackove, izabrani transport i ponašanje pri nedostajućoj konfiguraciji. Uporedi postojeće projektne zahteve sa kodom. Ne pretpostavljaj da dva registrovana callbacka znače dva slanja.
2. Koristi izolovani lokalni WordPress sa stvarnim projektnim dodacima i temom, privremenu MariaDB, sintetičke naloge i isključivo lokalni SMTP prijemnik. Blokiraj spoljni saobraćaj i sistemsku isporuku pre pokretanja. Koristi novu testnu konfiguraciju bez stvarnih tajni. Za uspešne probe prati stvarni wp_mail i PHPMailer do lokalnog prijemnika. Samo presretanje pre_wp_mail nije dovoljan dokaz transporta.
3. Proveri registraciju kandidata i poslodavca, oporavak lozinke i internu prijavu za posao sa privatnim CV-jem. Pokreni postojeće aplikativne događaje. Za svaki utvrdi očekivane poruke po ulozi prema postojećoj politici. Proveri broj pokušaja i primljenih poruka, From, Reply-To, primaoca, naslov, kodiranje srpskih slova, lokalne linkove i odsustvo nedozvoljenih priloga i privatnih putanja. Razdvoji različite legitimne poruke povodom iste prijave. Proveri i uzastopna slanja različitih tipova u istom procesu.
4. Simuliraj odbijanje SMTP prijemnika i nedostupnost transporta. Proveri povratni rezultat, obradu greške, odsustvo neželjenog rezervnog slanja i curenja sadržaja u logove. Ispravi potvrđene probleme u projektnom kodu uz ciljane regresije. Sačuvaj postojeće zabrane slanja, poslovna prava i pravila izbora pošiljaoca. Bez globalnog uklanjanja rezervnog transporta, promene provajdera ili uvođenja novog reda za slanje bez posebne odluke.

## Provere i objava

Iz čistog checkouta ponovi nove testove, relevantne regresije komunikacija, naloga, privatnosti logova i prijava, lint i git diff --check. Dodaj ponovljivu komandu i sanitizovanu tabelu očekivano/izmereno po događaju i režimu. Ne objavljuj poruke, adrese, kredencijale, tokene, linkove za oporavak ili sirove logove.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i objavi izveštaj 2.74.1 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA, izmene, simulacije i ograničenja. Lokalni PASS zahteva dokaz očekivanih isporuka lokalnom prijemniku, odbijanja i odsustva duplikata. Za nedovršene provere navedi PARTIAL sa razlogom. Stvarna isporučivost, SES, DNS, zakazivanje i monitoring ostaju odvojeni.

Bez stvarnih mejlova ili spoljnih SMTP poziva, SSH-a, staginga, produkcije, izmena DNS-a, core ili vendor koda, merge-a i deploya.
