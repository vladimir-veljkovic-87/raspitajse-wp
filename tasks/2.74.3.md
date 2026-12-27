# Zadatak 2.74.3 — Automatski istek oglasa i zaštita profila kandidata

U repozitorijumu vladimir-veljkovic-87/raspitajse-wp potvrdi polazište feature/task-2.74.2-job-alerts na f51c92c33012d20052bac8ab7c7dd9c2ce7ed786. Radi na feature/task-2.74.3-job-expiry. Sačuvaj postojeći rad i istoriju.

## Cilj

Proveri ceo tok zakazanog isteka oglasa i njegov uticaj na Job Alerts. Dodaj ponovljiv integracioni test i ciljano ispravi potvrđene greške u projektnom kodu. Sačuvaj poslovna pravila, postojeće zabrane slanja i isključeno vremensko isticanje profila kandidata.

## Izvršenje

Koristi izolovano okruženje tools/mail sa stvarnim WordPressom, WPJB, temom, raspitajse-communications, privremenom MariaDB i lokalnim STARTTLS prijemnikom bez spoljne mreže. Samo sintetički podaci.

1. Proveri Raspitajse_Communications_Job_Listing_Expiry, postojeće testove i pravila. Posle više init ciklusa potvrdi jedan satni raspored raspitajse_job_listing_expiry_evaluator i uklanjanje odgovarajućih starih WPJB callbackova. Pokreni samo ciljane događaje kroz lokalni wp-cron.php i proveri naredni termin. Navedi gde je vreme simulirano.
2. Proveri jučerašnji, današnji i sutrašnji rok u vremenskoj zoni sajta, uključujući razliku lokalnog i UTC datuma. Oglas ostaje aktivan do kraja svog datuma isteka. Proveri nedostajući i nevažeći datum, nacrt, već istekli i obnovljeni oglas. Potvrdi statuse pre i posle, bez izmene nepovezanih zapisa i profila kandidata sa starim rokovima.
3. Sa 51 dospelim objavljenim oglasom dokaži obradu 50 pa 1 u dva prolaza i 0 promena pri ponavljanju. Proveri stvarno preklapanje dva PHP procesa, oslobađanje zaključavanja, oporavak posle zastarelog zaključavanja i zaštitu novog vlasnika od starog procesa. Proveri obnovu roka između izbora oglasa i ponovne provere.
4. U istom okruženju potvrdi da istekli oglas izostaje iz narednog Job Alert mejla i da odgovarajući aktivan oglas stiže pravom kandidatu. Razdvoji broj poziva wp_mail, SMTP pokušaja i prihvaćenih poruka po događaju. Proveri da se stara isključena obaveštenja ne šalju. Bez uvođenja novih mejlova ili menjanja pravila ponavljanja.

## Dokaz i objava

Iz čistog checkouta završnog SHA ponovi nove testove, regresije 2.74.1 i 2.74.2, relevantne provere komunikacija i privatnosti, lint i git diff --check. Dokumentuj komande, očekivane i izmerene rezultate, ograničenja i eventualne popravke. Bez adresa, sadržaja poruka, tajni, tokena i sirovih logova. Lokalni PASS zahteva sve navedene dokaze. Za nedovršeno prijavi PARTIAL i razlog.

Commituj i pushuj feature granu, potvrdi udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.74.3 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije.

Bez kompletnog inventara, SSH-a, staginga, produkcije, spoljnog slanja, promena serverskog rasporeda, core ili vendor koda, merge-a i deploya. Lokalna provera ne potvrđuje hosting cron ili stvarnu isporučivost.
