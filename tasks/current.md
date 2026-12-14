# Zadatak 2.73.3 — Prva poruka kandidatu nakon prijave za posao

Status READY • Lokalna implementacija i browser testovi

Počni od 413e97fe94320f7fc7cf54f37997357d940da51d na feature/task-2.73.2-employer-applications. Pročitaj tools/mobile/README.md i reports/20261214T140047Z-zadatak-2_73_2.md na grani codex-reports. Napravi feature/task-2.73.3-first-contact ili nastavi postojeću ako sadrži početni commit. Sačuvaj istoriju i postojeće izmene.

## Cilj

U 2.73.2 potvrđen je odgovor unutar unapred napravljenog razgovora. Sada proveri prvi kontakt posle stvarne prijave. Započni sa novim sintetičkim kandidatom i poslodavcem bez prethodne prepiske. Utvrdi da li prijava sama otvara razgovor. Ne kreiraj razgovor niti poruke testnom pripremom.

1. Pregledaj samo relevantne provere prava WPJB, WP Private Message, projektnih dodataka i paketa. Razdvoji pravo na pregled prijave od prava na pokretanje razgovora. Dokumentuj postojeće uslove za dozvoljeni i odbijeni slučaj. Ne proširuj prava i ne menjaj pakete, kvote ili politiku kontakta.
2. U tools/mobile nastavi od prijave poslate kroz browser. Ovlašćenom poslodavcu omogući da iz detalja prijave dođe do postojećeg obrasca za poruku pravom kandidatu ili otvori odgovarajući razgovor. Iskoristi postojeću navigaciju ako je dovoljna. Ako nedostaje veza, dodaj pristupačnu akciju u projektni prikaz samo kada postojeća pravila dozvoljavaju kontakt. Server mora proveriti vezu poslodavca, oglasa, prijave i primaoca. Ne izlaži adresu e-pošte ili privatne podatke. Ako politika ne definiše dozvoljeni put, dokumentuj konkretnu potrebnu odluku i zadrži zabranu.
3. U odvojenim sesijama na 390 px dodirom i 1440 px tastaturom pošalji prvu poruku, potvrdi prijem kod kandidata i njegov odgovor kod poslodavca. Proveri da ponovno otvaranje i osvežavanje ne dupliraju poruke ili razgovore i da kvote prate postojeća pravila. Proveri još jednog kandidata na istom oglasu da isključiš pogrešnog primaoca. Na 360 i 768 px proveri dostupnost akcije, fokus, duga imena i prelivanje.
4. Za gosta, drugu firmu i nalog bez potrebnog prava potvrdi da preko tuđe prijave ne mogu da započnu razgovor ili vide prepisku. Proveri odbijanje na serveru i odsustvo novih zapisa i obaveštenja pri odbijanju. Ne uvodi novu funkciju slanja mimo postojećeg sistema poruka.

## Verifikacija i objava

Izolovani lokalni WordPress sa stvarnim šablonima, JavaScriptom i obradom poruka, privremena MariaDB, lokalno presretanje pošte i blokiran spoljni saobraćaj. Ponovi browser regresije 2.73.1 i 2.73.2, tools/account/run.sh, relevantni lint i git diff --check iz čistog checkouta. Sačuvaj uputstvo i sanitizovane snimke bez tokena, privatnih URL-ova i ličnih podataka. Bez izmena core i vendor koda, ponavljanja inventara, SSH-a, staginga, produkcije, merge-a i deploya.

Commituj i pushuj feature granu, proveri udaljeni SHA i objavi izveštaj 2.73.3 i reports/latest.md na codex-reports uz očuvanje istorije. Navedi početni i završni SHA, uslove pristupa, broj razgovora i poruka po koraku, rezultate po ulozi i širini, simulacije i linkove do dokaza. Lokalni PASS traži dokaz prvog kontakta od nula prethodnih razgovora, odgovora i zaštite pristupa. Za nedovršen tok prijavi PARTIAL i tačan razlog. Raniji otvoreni uslovi ostaju odvojeni.
