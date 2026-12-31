# 2.76.11 — Faza A, fiksni staging koren

**Lokalna simulacija je prošla. Ukupno PARTIAL.** Nema dozvole za pristup serveru ili promenu stanja. Specifikacija 27fb7d2fa770c58a4489bc1cae91e7ad5fab2c80, osnova fc1edfb54c24fb7240ef904d1fb888a2e8744614. Koriste se istorijski izveštaji 2.76.2, 2.76.9 i 2.76.10. Statički pregled je otkazan. Poslednji poznati marker 4340255ac3909ee3f3f83de864244e881c87f09c i zabrana 27512 danas nisu proveravani.

## Identitet i razlike

Potvrđeno je 3342 jedinstvena zapisa privatnog laboratorijskog manifesta SHA-256 `0fbc36ca43f475dba3f3a9bef6d32a010d7239971542845faec37bbe0fe5eff6`. Provereni su manifest i raspored putanja, bez ponovnog građenja izdanja ili pokretanja WP-a.

- Kandidat za pregled prenosivosti ima 3341 putanju. WP 7.1.5 obuhvata 593 fajla wp-admin, 2729 wp-includes i pet ulaza odnosno bootstrap fajlova u korenu. U wp-content su četiri fajla raspitajse-home, šest raspitajse-job-search, dve MU zaštite i dva fajla teme demo. Tačna lista izvora i mapiranje su u ../private27610/run.sh. Ne kopirati ceo direktorijum alata. Za stvarni prenos tek napraviti nov odobreni manifest i proveriti bajtove.
- Izdvojen je laboratorijski wp-config.php. Ne prenositi settings.inc, Docker profile, Python TLS kapiju, most za Chrome, seed i testne skripte kao web sadržaj, privremene naloge, ključeve, sesije, logove, baze ili priloge. Nema pripremljene hosting konfiguracije za neposredno pokretanje. Posebno proveriti guard.php i sve pretpostavke pre prvog PHP-a. Zabrana servera mora delovati i kada aplikacija ne radi.
- U odnosu na radni lokalni portal obim je početna, Poslovi, aktivni detalj, login, kontrolna tabla i odjava. Prethodni dokazi za 50 sintetičkih oglasa i administratora ne pokrivaju Superio, profile, prijave, prepisku, pakete, WooCommerce, plaćanja ili punu administraciju. Radni portal i raniji testovi nisu menjani niti pokretani.
- U lokalnom PATH-u i raspoloživim projektnim Docker slikama nije pronađen PHP 8.2. Ciljana proba 8.2 SKIPPED. Dokaz na PHP 8.3.37 ostaje iz 2.76.10. Pre prvog pokretanja tražiti usaglašen web i CLI profil 8.2 i ciljanu izolovanu probu na toj verziji, uključujući mysqli/mysqlnd, mbstring, podršku za UTF-8, JSON, hash, OpenSSL, prava privatnog temp/session skladišta i ograničenja funkcija iz common.py. Ne menjati zajednički PHP profil. Ako izdvojeni profil nije moguć, STOP do odluke o posledicama. Lokalni TLS sertifikat i emulacija HTTPS nisu prenosivi. Proveriti stvarni TLS i kanonske URL-ove bez poverenja u proizvoljna prosleđena zaglavlja.
- Nova prazna baza i korisnik bez prava na stare baze. Za instalaciju samo nužna prava nad novom bazom, posle nje proveriti ograničenje na SELECT/INSERT/UPDATE/DELETE za dati obim. Novi privatni ključevi, sesije i cookies samo za staging, zasebni operator i skladište priloga 0700 izvan weba. Posebno pregledan jednokratan postupak za sintetičke podatke iz details764, bez stvarnih identiteta. Proveriti nove ID-eve pocetna i poslovi, WP staging, HTTPS, RS_PRIVATE_PREVIEW, RS_PREVIEW_HOME_ID i RS_PREVIEW_JOBS_ID. Nema preuzimanja ID-eva iz radnog portala. Direktni javni pristup prilozima zabranjen.

## Izolovana proba

Iz korena grane u PowerShell-u postaviti $m na apsolutnu putanju privatnog SHA-256 manifesta 2.76.10. Potreban je lokalni Docker Desktop. Ne pokretati na hostingu.

```powershell
docker --context desktop-linux run --rm --pull never --network none --read-only --user 65534:65534 --cap-drop ALL --tmpfs /tmp:rw,noexec,nosuid,size=128m -v "$m`:/manifest:ro" -v "$PWD/tools/private27611/proof.py:/proof.py:ro" sha256:e997c5c37898ade0a2389ffee5e9e6f295ffedc2a1dd78e138043524a374b851 python3 /proof.py
```

proof.py radi u svežem tmpfs-u bez mreže, bez stvarnih web stabala i bez DB konekcije. Model koristi otiske kao sintetički sadržaj, šest starih i osam novih stavki prvog nivoa. Posebni kontrolni fajlovi predstavljaju dve nedodirljive baze. Ovo nije proba obnove stvarne baze.

1. Fiksni direktorijum i njegov regularan, jednostruko povezan .htaccess nikad se ne pomeraju. Sadržaj zabrane je sintetički. Proveravaju se identitet, prava, vlasništvo, vreme izmene i hash zaštite, identitet roditelja i njegov kontrolni fajl. Spoljna oznaka zatvorenog stanja u modelu nije web server.
2. Pre promene potreban je ekskluzivan pristup bez konkurentnih pisaca, prazno privatno odredište i pripremljeni kandidat izvan weba na istom filesystemu. Za stvarni postupak pre prve promene sačuvati privatni trajni zapis očekivanih identiteta i otisaka, plan operacija i stanje zabrane. Stare skrivene stavke uključiti samo po odobrenoj listi. Izdvojiti ugnježdena pravila servera, linkove, posebne fajlove i nepoznate putanje za pregled. Bez automatskog premeštanja ako postoji odstupanje.
3. Pomerati samo pripadajuće neposredne stavke po jednoj. Koristiti proverene deskriptore direktorijuma, renameat2 sa RENAME_NOREPLACE i fsync. Dok stara kopija nije kompletna u privatnom skladištu i u korenu nije ostala samo zabrana, nema unosa novog stabla. Nema privremenih web direktorijuma, spajanja ili zamene celog korena. Ako primitive nisu podržane ili je odredište na drugom filesystemu, STOP. Nema zamene sa prazninom.
4. Posle prekida prvo zatvoriti pristup i potvrditi identitete i jedinstvenu lokaciju svake stavke. Ako išta odstupa, ostati zatvoren i tražiti pregled. Inače novo prvo potpuno povući van weba. Tek zatim vratiti stare stavke i proveriti integritet, marker i zabranu bez PHP-a. Ne ponavljati prenos niti automatski vraćati cron. Ne prepisivati baze.
5. Prošla četiri testa. Redovan ciklus i 29 tačaka prekida (početak i svaki od 28 poteza u oba smera), ponovno zatvaranje, odbijanje promene unutar stabla pre pomeranja i tokom oporavka, pogrešni identiteti, kolizije, linkovi, nestandardna imena i ugnježdene konfiguracije. Roditeljski proces preživljava prekid deteta i čuva početni plan u memoriji. Nisu dokazani oporavak posle potpunog gubitka hosta, ponašanje LiteSpeed-a, odsustvo spoljnih pisaca ili delotvornost prave 27512. Pre stvarnog prenosa potrebna je zasebna proba trajnog dnevnika i oporavka na odobrenom okruženju.

## Odluke i radnje vlasnika

| Faza | Odluka sada | Potrebni uslovi |
|---|---|---|
| A | GO lokalno, završena | Bez promene servera |
| B | Čeka posebno odobrenje | Samo read-only staging identitet, koren, marker, zabrana, prostor, procesi, cron, zaštite i raspoloživost resursa. Bez PHP zahteva, WP-CLI, čitanja privatnog sadržaja, upisa ili otvaranja. |
| C prenos | NO-GO | Posle B odobriti zasebno obim obrade podataka, šifrovani privatni backup i proverenu izdvojenu obnovu stvarnog stanja, pa odobriti tačne putanje, manifest, termin, operatora i povratak. Potrebno zaustaviti stare izvršioce uključujući owned-cron-27512, dokazati prostor, zaključavanje i zabranu čak i za alternativne ulaze. |
| C prvi PHP | NO-GO | Posebna odluka posle pripreme odvojenih resursa i verzijskog testa. Zadržati web zabranu. Razrešiti isporuke, automatizaciju, cache i regeneraciju drop-in fajlova pre MU, prihvatljivost deljenog naloga i rezidualnih rizika. Lokalna mrežna izolacija ne važi na Business hostingu. |
| C privatno otvaranje | NO-GO | Posebna dozvola. Najpre bezazlena privatna proba pod neprekidnom zaštitom. Potvrditi odbijanje pre PHP-a i cache-a na svim ulazima, TLS, medije, direktne fajlove, svež anonimni kontekst pre i posle sesije, proveru vlasnika i povratak na potpunu zabranu. Bez javnog otvaranja radi testa. |

Za B vlasnik u hPanelu samo pregleda staging izbor, mapiranje korena, SSL i Password Protect Directories, LiteSpeed/CDN, WordPress auto-update, Cron Jobs i raspoložive staging-only baze i prostor. Dostavlja sažetak ili redigovane dokaze bez tajni i privatnog sadržaja. Ne uključivati zaštitu, ne stvarati bazu i ne kliknuti Run now. Prikaz / sam ne dokazuje fizičko mapiranje. Za roditeljski domen potreban je dokaz vlasnika ili podrške bez pristupa produkciji.

**Jedno pitanje podršci ako nedostaje dokaz** — Možete li bez izmena za postojeći stage.raspitajse.com dokumentovati kako obezbediti privatnu HTTPS autentifikaciju pre PHP-a i svih cache slojeva za sve direktne putanje, medije i alternativne URL-ove uključujući dostupnost kroz roditeljski domen, staging-only isključenje cache-a bez deljenog uticaja i siguran povratak na postojeću potpunu zabranu bez trenutka javne dostupnosti?

Ako ijedan ulaz može zaobići zabranu ili vratiti keširan sadržaj, postoji rizik izlaganja stare kopije tokom zamene. Ako ne možemo pouzdano sprečiti konkurentne izmene, nema garancije konzistentnog povratka. U oba slučaja ostati zatvoren. Ne kontaktirati podršku u ime vlasnika.
