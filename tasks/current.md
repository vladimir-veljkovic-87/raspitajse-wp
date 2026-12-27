# Zadatak 2.74.6 — Nadzor zakazanih poslova u WordPress administraciji

U vladimir-veljkovic-87/raspitajse-wp potvrdi polazište feature/task-2.74.5-expiry-notices na 3199a490af5075866e1c3815d9e61e18573ef843. Radi na feature/task-2.74.6-scheduler-health. Sačuvaj postojeći rad i istoriju.

## Cilj

Administrator treba na jednom mestu da vidi da li rade Job Alerts, podsetnici poslodavcima i automatski istek oglasa. Iskoristi postojeću projektnu dijagnostiku ako postoji. Dopuni je u dodatku, nezavisno od Child teme. Ne ponavljaj kompletan inventar.

## Implementacija

1. Pregledaj postojeće potrošače i format podataka sa raspitajse_candidate_job_alert_evaluator_observation, raspitajse_employer_job_expiry_notice_evaluator_observation i raspitajse_job_listing_expiry_evaluator_observation. Poveži ih sa stvarnim WP-Cron terminima. Razlikuj redovni Job Alert prolaz od nastavka serije.
2. Dodaj pregled samo za čitanje u postojećoj administraciji ili Tools meniju uz proveru manage_options pri registraciji i svakom pristupu. Po poslu prikaži sledeći termin, poslednje zabeleženo izvršenje i poslednji uspešan prolaz, relevantne zbirne brojače i razumljiv razlog upozorenja. Razlikuj nedostajući raspored, kašnjenje, odsustvo dokaza, uspešan prazan prolaz, preskok zbog zaključavanja i greške. Budući termin sam ne dokazuje uspešno izvršenje. Dokumentuj prag kašnjenja prema satnom rasporedu. Prikaži zonu sajta.
3. Čuvaj samo ograničen zbirni zapis po poslu, bez automatskog učitavanja, bez istorije koja raste. Dozvoli samo poznate brojače, vremena i šifre. Bez ID-jeva korisnika i oglasa, adresa, sadržaja poruka, tokena, sirovih grešaka ili proizvoljnih podataka iz hookova. Greška nadzora ne sme prekinuti posao ili promeniti njegov ishod. Prikaz ne sme pokretati obradu, popravljati raspored ili slati poruke. Bez novih cron poslova, javnih ruta ili ručnog retry dugmeta.
4. Napiši kratak vodič za administratora za svako upozorenje. Odvoji prihvatanje SMTP poruke od stvarne isporuke i nepoznatog ishoda. Ne menjaj pravila slanja, rasporede ili postojeća zaključavanja.

## Provere i objava

U izolovanom lokalnom Dockeru bez spoljne mreže sa sintetičkim podacima, privremenom MariaDB i lokalnim SMTP prijemnikom proveri stvarne prolaze sva tri posla i nastavak Job Alerts. Testiraj nedostajući i zakasneli termin, prvi prikaz bez dokaza, prazan prolaz, zaključavanje, grešku i oporavak, konkurentne zapise, ograničenu veličinu i odbacivanje privatnih podataka. Proveri administratorski prikaz i direktno odbijanje pristupa kandidatu, poslodavcu i gostu. Dokaži da sam prikaz ne pokreće obradu.

Iz čistog checkouta završnog SHA ponovi relevantne regresije 2.74.1–2.74.5, privatnost, lint i git diff --check. Dokumentuj komande i sanitizovanu tabelu očekivano/izmereno. Lokalni PASS zahteva dokaze navedenih provera. Za nedovršeno prijavi PARTIAL i razlog. Sažmi šta je lokalno potvrđeno u 2.74 i šta ostaje za hosting i realnu isporučivost.

Commituj i pushuj feature granu, proveri udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.74.6 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije. Bez SSH-a, staginga, produkcije, spoljnih poruka, izmena core/vendor koda, merge-a i deploya.
