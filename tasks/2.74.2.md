# Zadatak 2.74.2 — Zakazana obaveštenja kandidatima o novim oglasima

Repozitorijum vladimir-veljkovic-87/raspitajse-wp. Kreni od feature/task-2.74.1-mail-transport na f993df4efd571da3a89637c538aff7f157658b89. Potvrdi polazište i nastavi na feature/task-2.74.2-job-alerts. Sačuvaj postojeći rad i istoriju.

## Cilj

Dokaži da kandidat sa aktivnim Job Alert podešavanjem dobija odgovarajuće nove oglase u pravom periodu i da ponovljena obrada ne šalje duplikate. Dodaj ponovljiv integracioni test i ispravi potvrđene greške u projektnom kodu. Koristi postojeća pravila učestalosti, perioda, zaključavanja i obrade neuspeha iz raspitajse-communications. Ne menjaj poslovnu politiku.

## Izvršenje

1. Proširi izolovano okruženje tools/mail iz 2.74.1 sa stvarnim lokalnim WordPressom, WPJB, temom, dodatkom, privremenom MariaDB i lokalnim STARTTLS prijemnikom bez spoljne mreže. Koristi sintetičke podatke i kontrolisane vremenske granice.
2. Proveri registraciju raspitajse_candidate_job_alert_evaluator nakon ponovljenog init i izvrši dospeli događaj kroz lokalni WP-Cron. Dokaži sledeći termin, odsustvo paralelnog slanja kroz stari WPJB daily hook i prolazak kroz raspitajse_candidate_job_alert_evaluator_continue kada broj zapisa pređe limit serije. Pokreći samo ciljne događaje. Razdvoji stvarno izvršenje od simuliranog vremena.
3. Za sve trenutno podržane učestalosti proveri dospelo i prerano izvršenje, prvi i naredni period, granicu vremenskog prozora i prazne rezultate. Uključi dva različita kandidata, nepodudarne, neobjavljene i istekle oglase, kao i uklonjeno obaveštenje. Proveri stvarnog primaoca, skup oglasa, pošiljaoca i odsustvo tuđih podataka u prihvaćenoj poruci.
4. Ponovi isti period i proveri preklapanje dva radnika nad istim obaveštenjem. Izmeri broj prihvaćenih poruka i stanje obrade. Izazovi lokalno SMTP odbijanje i proveri sledeći prolaz prema postojećim pravilima. Greška ne sme biti označena kao uspešna isporuka. Posebno navedi ograničenja ako je ishod SMTP slanja nepoznat. Bez novih automatskih ponavljanja na svoju ruku.

## Prihvatanje i objava

Iz čistog checkouta pokreni nove testove, regresije 2.74.1, relevantne testove komunikacija i privatnosti, lint i git diff --check. Dokumentuj komandu i tabelu očekivanih i izmerenih brojeva po slučaju, stanje pre i posle, duplikate i ograničenja. Bez adresa, sadržaja poruka, tokena, tajni i sirovih logova. Lokalni PASS zahteva prolaz svih navedenih scenarija. Za nedokazane stavke prijavi PARTIAL i tačan razlog.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.74.2 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije.

Bez kompletnog inventara, SSH-a, staginga, produkcije, spoljnih mejlova, izmene serverskog rasporeda, core ili vendor koda, merge-a i deploya. Stvarni hosting cron, isporučivost i monitoring ostaju zasebne provere.
