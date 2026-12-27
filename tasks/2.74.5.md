# Zadatak 2.74.5 — Podsetnik poslodavcu dan pre isteka oglasa

U vladimir-veljkovic-87/raspitajse-wp potvrdi polazište feature/task-2.74.4-expiry-race na 7e08247f4730c3ca8c693d68501fb9610decd70e. Radi na feature/task-2.74.5-expiry-notices. Sačuvaj istoriju i postojeći rad.

## Cilj

Dokaži da poslodavac dobija jedan podsetnik po oglasu i roku koji ističe sutra po kalendaru sajta. Iskoristi postojeće testove i dopuni samo nedostajuće dokaze. Ispravi potvrđene greške u projektnom dodatku bez promene poslovnih pravila.

## Lokalna implementacija i verifikacija

1. U izolovanom tools/mail okruženju sa WordPressom, WPJB, Superio child, raspitajse-communications, privremenom MariaDB i lokalnim STARTTLS prijemnikom proveri raspitajse_employer_job_expiry_notice_evaluator. Više init ciklusa mora ostaviti jedan satni termin. Pokreni samo ciljani događaj kroz lokalni wp-cron.php i potvrdi sledeći termin i odsustvo paralelnih starih WPJB obaveštenja.
2. Sa dva poslodavca proveri stvarne primaoce, pošiljaoca, sadržaj i vezu sa pravim oglasom, bez tuđih podataka ili poruka kandidatu. Pokrij sutrašnji rok, danas, juče, prekosutra, nedostajući i nevažeći datum, nacrt, istekli oglas i slučaj kada se lokalni datum razlikuje od UTC. Obnova pre obrade mora ukloniti stari povod, a novi rok omogućiti podsetnik kada dospe.
3. Ponovi obradu istog roka i preklopi dva PHP procesa sa nezavisnim konekcijama. Dokaži odsustvo duplikata pri potvrđenom uspehu. Sa 51 dospelim oglasom proveri da ranije isporučeni zapisi ne blokiraju poslednji oglas u narednom prolazu. Ako se problem potvrdi, sačuvaj ograničenu obradu po prolazu i dodaj regresiju.
4. Proveri eksplicitno SMTP odbijanje, prerani ponovni pokušaj, uspešan oporavak, najviše tri pokušaja i izlazak iz dozvoljenog perioda. Proveri stanje i zaključavanje po oglasu. Razdvoji nepoznat ishod slanja od potvrđenog odbijanja. Ne uvodi nova pravila ponavljanja.

## Prihvatanje

Iz čistog checkouta završnog SHA ponovi nove testove, regresije 2.74.1–2.74.4, relevantne provere komunikacija i privatnosti, lint i git diff --check. Dokumentuj komande, simulacije, stanja i očekivane i izmerene brojeve wp_mail poziva, SMTP pokušaja i prihvaćenih poruka. Lokalni PASS zahteva dokaze za sve navedene slučajeve. Za nedovršene provere prijavi PARTIAL sa razlogom.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.74.5 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije.

Samo sintetički podaci u Dockeru bez spoljne mreže. Ne objavljuj adrese, sadržaj mejlova, tajne ili sirove logove. Bez kompletnog inventara, SSH-a, staginga, produkcije, spoljnih mejlova, promene serverskog rasporeda, core/vendor izmena, merge-a i deploya.
