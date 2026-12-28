# Codex Execution Report

- Task: Zadatak 2.75.7 — Provera 22 putanje na aktivnom stagingu i uslova za rezervnu kopiju
- Task ID: 2.75.7
- Result: PARTIAL
- Recorded at (UTC): 2026-12-28T12:18:56Z
- Source branch: feature/task-2.75.6-recovery-locks
- Source HEAD: 7c313dae65cfa702afce54ac3ea2476bf316f539
- Source working tree clean: YES
- Staging deploy marker: 8bba193a0c81813dc9d4c022f0fbe2b05f9640da
- Staging environment: unavailable

[Izveštaj 2.75.7](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261228T121856Z-zadatak-2_75_7.md)

## Odluka
Poređenje PASS 22/22. Nula sadržajnih konflikata i nula kolizija novih imena. Dve razlike u dozvolama zahtevaju očuvanje. Izolacija NOT READY. Backup NOT READY. Deploy NEODOBREN. Ukupno PARTIAL zbog nepotvrđenih operativnih uslova.

Specifikacija 9a599c6b6704d421377a4d0c6ab99b849a4f8256. Prethodni dokazi [2.75.3](20261228T012736Z-zadatak-2_75_3.md) i [2.75.6](20261228T115350Z-zadatak-2_75_6.md). Potvrđeni udaljeni kandidat 4340255ac3909ee3f3f83de864244e881c87f09c i pomoćnik 7c313dae65cfa702afce54ac3ea2476bf316f539. Polazište 8bba193a0c81813dc9d4c022f0fbe2b05f9640da. GitHub staging f6093c11d71ddc175ebf83fc69453c20aaca5239 nije polazište.

## Changed
Git diff bez prepoznavanja preimenovanja i pravila kandidata daju 17 A, 5 M, 0 D. Van prenosa 4 deployment, 58 docs i 170 tools. Nema drugih promenjenih korena, MU tests ili paketnog usklađivanja. SHA-256 sirovih blobova preko git cat-file. Sve prisutne Git stavke su regularne 100644. Staging kolona daje režim i broj veza za regularne fajlove vlasnika naloga. Svi postojeći roditelji su direktorijumi 0755 bez symlinkova. Nema čitanja kolizija.

| # | Relativna putanja | Očekivano pre / SHA-256 | Zatečeno | Kandidat SHA-256 |
|---|---|---|---|---|
| 1 | wp-content/mu-plugins/raspitajse-account-access.php | absent | odsutno | 8ac3fd6807cdb7d589096fcb48cd3a54754a4a6ef39e66a67502dfa30ae48ad0 |
| 2 | wp-content/mu-plugins/raspitajse-account-auth.php | absent | odsutno | 55eb3c03526c76a805985904d00a630cf48997d6890ad257126740186e47a549 |
| 3 | wp-content/mu-plugins/raspitajse-account-privacy.php | absent | odsutno | d8c8aded053a93410f0b4dfa29818499bb945eb9692ee39a0d958a8030ad74b2 |
| 4 | wp-content/mu-plugins/raspitajse-applicant-view.php | absent | odsutno | c29ef61fcae085eb10038fedc4feb98bffbe8542f4c0d1f840b348a5ad850712 |
| 5 | wp-content/mu-plugins/raspitajse-first-contact.php | absent | odsutno | e356be45b615b9d89e1e0b142c55d4285dbbaad8db3be6924a36e12b2a6a0275 |
| 6 | wp-content/mu-plugins/raspitajse-job-seo.php | absent | odsutno | 9f05271fa0551d1bd47e67570b15fabe88d363181b2436ddba7dea3dd85e2df8 |
| 7 | wp-content/mu-plugins/raspitajse-private-forms.php | absent | odsutno | 10d47fd22a325f5018947a07679cf91b6a691eabef3cb30c592e77f686497392 |
| 8 | wp-content/mu-plugins/raspitajse-private.php | absent | odsutno | fa1350a17f9a0703fa6d94569382941f85fca6e28075879f215457c204b09cde |
| 9 | wp-content/mu-plugins/raspitajse-staging-mail-safety.php | cf1acae6dbbeb69adb5d3bb3a06bb14d7f45631d543d8d1df49f36088290d5c0 | 644:1 = stari | 4191b4cc894638d2bcd553ff34eaef7cbea679cc7695f5ba64507e08b2eb49ff |
| 10 | wp-content/mu-plugins/raspitajse-team.php | absent | odsutno | 030facf6e22d7b97f651e949882efa3720483011ec8774e37cdf8c85335e066b |
| 11 | wp-content/mu-plugins/rs-private-reply.js | absent | odsutno | 728e380cd8c940a6b6d8acac4419e74a6b3b5db0a795054d63fcefd38090598d |
| 12 | wp-content/plugins/raspitajse-communications/includes/class-candidate-application-tracking.php | 582e4ceeede2b9df2b0928968f10c11578db661ed35a76def10f2862d0ff1d0b | 644:1 = stari | 088058798dcd23c30608bebe37ccced4b1c89bf1bd3cb7033ffe5ce40f4ee77a |
| 13 | wp-content/plugins/raspitajse-communications/includes/class-scheduler-health.php | absent | odsutno | 82206fb0f3c95e0e7092f44f35879bfe4275715c5e177eb9b724edd152ab7f30 |
| 14 | wp-content/plugins/raspitajse-communications/raspitajse-communications.php | 086d5af3824d35ea21be7ce36ff080136eef9c31db0cc7490558bb0f1f40cd3d | 644:1 = stari | 893790d00050524f7d45beeceb357098ae9d57e74fbde629c1147826cb1ca3f1 |
| 15 | wp-content/themes/superio-child/assets/js/job-filters.js | absent | odsutno | 77150e9f1f1be9e15e8efcf48f9998857b0bf3e3d2ec449fe75f7e1e45d4c1b6 |
| 16 | wp-content/themes/superio-child/assets/js/job-ui.js | absent | odsutno | 01b858d65d3c0b9a57fd6e6b58040360b967fc9c8a9df8ea193cf04e3b79cb8f |
| 17 | wp-content/themes/superio-child/assets/js/review.js | absent | odsutno | 2c43b96f9e2119c27154491415185f3d9eaa6ffea842c15d130931e7c19421a6 |
| 18 | wp-content/themes/superio-child/functions.php | 3f3eb58fdb9ea00f255308719dcf7c7c3d6aa22507b00a5f2dd213bac4aa580a | 600:1 = stari | 9de6b9cd8dce21cc36a36684a46cf7067e5c16a8d8e407cda9a8df0be26d9fec |
| 19 | wp-content/themes/superio-child/style.css | d44b17bbedc8ff3f84c90e66b3d1ee2b9f308e49802ef885ec950810c04b871c | 600:1 = stari | 37d02453a48bf0bfc068a05112b194c56bd308fe0d17958ac749f71a2b4614b0 |
| 20 | wp-content/themes/superio-child/template-jobs/employees-styles/inner-list-team.php | absent | odsutan template-jobs | 0a1413e5b97c295c64089c1e02ba5922cb0a69280ecc3daaa49b0a6b5f551533 |
| 21 | wp-content/themes/superio-child/wp-private-message/reply-item.php | absent | odsutan wp-private-message | 4dbfc924853f6635ba07e8c35380a2aa3ed8382437dadd3585a9d23e87444aa6 |
| 22 | wp-content/themes/superio-child/wp-private-message/reply-message-form.php | absent | odsutan wp-private-message | b357b845a2e90baf84178d21a7e96bada89a425e382e58414872c3e6a4c37d45 |

Svih pet otisaka odgovara starom SHA i razlikuje se od kandidata. Za 18 i 19 Git ne beleži stvarne restriktivnije dozvole. rsync -aR prenosi režim izvora, pa ne pretpostavljati da će 0600 ostati niti da je stvarni izvor 0644. Za oba fajla sačuvati prethodne bajtove i 0600, zahtevati izvor sa potvrđenih 0600 i proveriti rezultat ili zaustaviti prenos do posebne odluke o promeni dozvola. Za 20–22 evidentirati odsustvo i roditelja radi povratka. Svaku novu koliziju ili razliku zaustaviti pre prepisivanja.

## Statičke kontrole
2026-12-28 UTC potvrđeni SSH profil, poznati ključ, nalog, kanonski koreni i regularan marker. Prva provera 12:17:37 stala sa 127 zbog nedostupnog dd. U 12:17:48 ponovljena potvrda identiteta. Kompletna provera od 12:17:56 izlaz 0. Provera symlinkova po komponentama, poređenje uređaja i inode-a otvorenog deskriptora pre heširanja i metapodataka pre i posle. Marker i HEAD pre i posle jednaki polazištu. Trenutni presek bez zaključavanja, bez garancije budućeg stanja.

Stari Git objekat dostupan, kandidat nedostupan bez serverskog fetch-a. Runner regularan bez symlinka, zauzeće UNKNOWN, runtime putanja odsutna. Bez otvaranja brava. df pokazao 6933779740 KiB dostupno za proveravane korene, nije potvrda kvote niti kapaciteta odredišta backupa. Bez vidljivog deploya, rsync ili Git pisca u proveri procesa. Cron UNKNOWN. GitHub API 0 repo webhookova, 0 workflows, 0 staging deployments. Nema potvrđenog hPanel pristupa. Mapiranje, automatski deploy, Apps, spoljni okidači i kontinuirano odsustvo pisaca ostaju nepoznati.

### Pitanja vlasniku
1. Koji repo, grana i cilj su povezani u hPanelu i ko može pauzirati auto-deploy, webhookove, Apps i spoljni CI?
2. Ko zaustavlja staging saobraćaj, administratore, ručne prenose, cron, redove, integracije i automatske izmene tokom kog termina?
3. Ko odobrava čuvanje 0600, privatno odredište, kvotu, zadržavanje, probni povratak i postupanje sa događajima posle preseka?

## Redosled za posebno odobren termin
1. Operator odobrava termin, granice pristupa, plan povratka i pauzira okidače. Codex tek uz dozvolu obezbeđuje tačan kandidat u izdvojenom Git prostoru bez izmene aktivnog checkout-a i proverava oba objekta i otiske alata izvan web prostora. Pripremiti i testirati stvarni nadzor. deployment/tests je samo simulacija.
2. Operator blokira upise, saobraćaj, pozadinske pisce i spoljne efekte. Potvrditi da nema tekućih poslova. Codex proverava identitet, vlasnika, jednu vezu i inode runnera, ekskluzivno obezbeđuje odsutni runtime bez praćenja linka samo uz dozvolu. Jedan nadzor drži nonblocking runner pa runtime neprekidno do završne provere ili potvrđenog povratka. Pri zauzeću stati. Ponoviti HEAD, marker, 22 putanje, režime i prostor.
3. Uz posebno odobren runtime i DB pristup potvrditi staging okruženje i identitet staging baze, aktivne zaštite maila, cron-a, Action Schedulera, plaćanja i mreže. Utvrditi autoritativno skladište porudžbina, HPOS sinhronizaciju i zaostatke. Istorijski R3 i sintetičke probe ne dokazuju sadašnje stanje.
4. Dok traje zabrana upisa vezati isti presek za nepromenljiv snimak stvarnog koda, grane, HEAD-a, markera, manifesta, odsustava i dozvola, konzistentnu kopiju svih staging tabela uključujući oba skladišta porudžbina, javne fajlove i privatne priloge. Proveriti konzistentnost i netransakcionih tabela. Čuvati zaštićeno izvan web prostora, proveriti veličine, SHA-256 i nezavisno sačuvan manifest.
5. U izolovanom odredištu proveriti povratak istog preseka, integritet baze, HPOS, veze priloga i datoteka, prethodni Git identitet i zaštite. Neuspešna kopija blokira dalje korake. Ako je potrebno vraćanje nakon promene, zadržati izolaciju, uskladiti kasnije događaje i vratiti sve slojeve na isti presek. Tek posle potvrde otpustiti runtime pa runner i kontrolisano vratiti servise.
6. Tek za deploy treba nova odluka, potvrda verzije stvarno pokrenute skripte, checkout-a i tracking reference, pregled plana i dozvola, spreman povratak i završne provere. Ako je izolacija prestala, ponovo uspostaviti presek. Proba 2.75.6 ne rešava integraciju aktivnog nadzora.

Samo izveštaj putem lokalno prilagođenog helpera za putanju i numeraciju sa isključenim runtime proverama. Bez serverskih upisa, privremenih fajlova, aktivnih lockova, ponavljanja inventara ili probe, PHP-a, WP-CLI, HTTP proba sajta, konfiguracije, baze, logova, privatnih dokumenata i korisničkih podataka. Backup NO. Merge NO. Deploy NO. Production touched: NO
