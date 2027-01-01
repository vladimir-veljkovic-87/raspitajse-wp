# Codex Execution Report

- Task: Zadatak 2.76.11 — C1 privatni backup i izolovana obnova
- Task ID: 2.76.11
- Result: PARTIAL
- Recorded at (UTC): 2027-01-01T16:24:10Z
- Source branch: feature/task-2.76.11-private-staging
- Source HEAD: a1d08a56c8118a6d189e9959d0c48bc552fbe18d
- Source working tree clean: YES
- Staging deploy marker: 4340255ac3909ee3f3f83de864244e881c87f09c
- Staging environment: not checked

## Task report

## C1 — privatna kopija i izdvojena obnova uspešne

C1 PASS za zatečeno staging stablo i njegovu bazu u trenutku kopiranja. Zadatak 2.76.11 ostaje PARTIAL. Nema odobrenja za C2, prenos instalacije, prvi PHP ili privatno otvaranje.

- Specifikacija 27fb7d2fa770c58a4489bc1cae91e7ad5fab2c80. Plan fd671e8b3a39d72f9da09c8dcce8a86f1e2e6c96. Odobrenje vlasnika 01.01.2027. od 16:50:17 do 18:50:17 Europe/Belgrade. Stvarni početak 16:50:17, zapis šifrata 17:19:56–17:21:15, poslednja serverska provera završena 17:23:15. Operator dostupan u razgovoru.
- Vlasnik potvrdio uklanjanje staging cron stavke. Nije vraćena. Svež staging hPanel prikazuje No updates za jezgro, teme i dodatke. Bez Save ili Update. To je dokaz podešavanja. Nije potvrđena potpuna izolacija nezavisnih procesa hostinga.
- Ciljana provera pre i posle potvrdila fiksni koren, marker 4340255ac3909ee3f3f83de864244e881c87f09c i SHA-256 zabrane 27512 de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18. Identiteti i prava korena i zabrane očuvani. Vidljivi ciljani izvršioci 0 na proverama. Postojeće brave runner pa runtime nonblocking, bez skraćivanja. Provereni identiteti, oslobađanje obrnutim redom i završno ponovno preuzimanje i otpuštanje.
- U 17:01:21 izmereno 4386 direktorijuma. Pre snimanja, u 17:15:14, promenjeni metapodaci tri direktorijuma u uploads. Dva dodatna direktorijuma bez dodatnih fajlova. Uzrok nije utvrđen. Kopija obuhvata stanje nakon te promene. Otisci metapodataka, fajlova i SQL izvoza isti na granicama samog kopiranja. Nije opravdano tvrditi da je hosting bio nepromenjen tokom celog termina.

### Provere i oporavak

- Lokalno proveren prenosivi age 1.4.0 prema WinGet SHA-256, privatne dozvole, zaštićen ključ Windows korisnika i kriptografska proba. Sintetički Docker test bez mreže prošao posle ispravke lokalnog socket korisnika. Odbijeni pogrešan ključ i skraćen šifrat.
- Prva metoda prosleđivanja opcija MariaDB nije podržana. Korišćen anonimni standardni ulaz bez kredencijala u argumentima i bez udaljenih pomoćnih fajlova. Dva pokušaja zaustavljena pre izvoza zbog lokalne greške u prenosu PID izraza pri proveri brava. Prazni probni šifrati potvrđeni i uklonjeni. Uspešan tok koristi ispravan PID i proveru oba inode-a.
- Direktan SSH tok u lokalni age šifrat van repozitorijuma. Format C1v1 posle dešifrovanja i gzip dekompresije sadrži zaglavlje sa markerom i SHA-256 metapodataka, zbirnog popisa otisaka i SQL-a, zatim četiri zasebna base64 reda za brojeve redova, SQL, metapodatke i otiske, GNU tar stabla i završnu potvrdu C1_SOURCE_VERIFIED. Očuvan sadržaj markera kao vrednost. Konfiguracija i prilozi u stablu su deo kopije. Nema tvrdnje o zasebnim spoljnim skladištima. Šifrat 562142045 bajtova, SHA-256 83b7ac9cc6a479e266c5fe226b4557a4e27aa192fe14e197505bb2bd7bd9acdc ponovo potvrđen posle obnove. Ključ zavisi od postojećeg Windows profila. Nema potvrđene nezavisne kopije ključa.
- PASS stvarna obnova iz šifrata u svežem lokalnom Docker tmpfs bez mreže, portova i radnih volumena. Početna kontrola istorijskog broja direktorijuma zaustavila je proveru. Zatim proveren pun skup stvarnog manifesta, bez izuzimanja stavki. Tačno 31263 regularna fajla i 4388 direktorijuma uključujući koren. Proverene jedinstvene relativne putanje, tipovi, veličine i SHA-256 svakog fajla, UID/GID i dozvole, vremena u tar zaglavljima i zabrana.
- PASS proveren identitet staging baze, 88 InnoDB tabela, bez pogleda, okidača, rutina i događaja u pregledu. Konzistentan single-transaction izvoz bez zaključavanja tabela. Izolovan uvoz na odgovarajućoj MariaDB 12.3.4 bez mreže, samo lokalni socket, event scheduler isključen. Brojevi redova odgovaraju za 88/88 tabela. Ponovni deterministički izvoz cele šeme i podataka identičan po SHA-256, 9275775 bajtova. Privremene obnove uklonjene automatski sa kontejnerima. Stari podaci nisu brisani.
- Pre bilo kakve buduće zamene proveriti odstupanja od kopije i izvor promena u uploads. Ne oslanjati se na stare brojeve ili na laboratorijske garancije. Sačuvati šifrat i obezbediti odvojeni oporavak ključa pre oslanjanja na kopiju posle gubitka računara.
- Bez promene cache-a, DNS-a, kreiranja hosting baze, WordPress bootstrapa, izvršavanja poslova, otvaranja sajta, deploya, rollbacka ili izmene aplikacionog koda. Izveštaj i latest.md jedine Git izmene. Production touched: NO
