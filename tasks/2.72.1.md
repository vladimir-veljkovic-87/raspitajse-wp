# Zadatak 2.72.1 — Zaštita privatnosti u logovima pošte i oglasa

Status READY • Faza 2.72 — Security, Privacy & Account Lifecycle

## Cilj i polazna tačka

Ispravi oba nalaza iz 2.71.6.5, dokaži ispravke regresionim testovima i objavi kod i izveštaj u ovom zadatku.

- Polazna grana `feature/task-2.71.6-vendor-configuration-parity`, commit `4482fa676ed1039dc477fff242fc7346851eedf5`.
- Nova grana `feature/task-2.72.1-log-privacy`. Kreiraj je iz navedenog commita. Ako već postoji, proveri poreklo i nastavi bez gubitka izmena. Sačuvaj zatečeni rad i prethodnu granu.
- Pročitaj `docs/parity/debug-privacy-2.71.6.5.md`, `tools/parity/test-debug-privacy.php` i izveštaj `reports/latest.md` na commitu `e8fc386fd0e762ab0eade606709348170c809b70` grane codex-reports.

## Ispravke

1. U `wp-content/mu-plugins/raspitajse-staging-mail-safety.php` zameni beleženje primalaca i zaglavlja pri preusmeravanju fiksnom statusnom porukom. Ukloni samo podatke i promenljive koji su služili isključivo logovanju. Očuvaj prioritete filtera, blokadu bez bezbednog primaoca, preusmeravanje, obradu zaglavlja i naslova, telo i priloge.
2. U `wp-content/themes/superio-child/functions.php`, u `my_custom_page_callback`, ukloni dinamičke debug ispise u svim granama, uključujući slučaj bez poslodavca. Ukloni zastarele komentare o logovanju. Sačuvaj postojeću funkcionalnost, prikaz i podatke potrebne za rad stranice.
3. Ne premeštaj osetljive podatke u druge logove. Ne uvodi novi logger niti menjaj globalni PHP režim da bi test prošao.

## Dokaz prihvatanja

- Pokreni postojeću lokalnu probu sa sintetičkim podacima pre izmene. Dokumentuj nalaze bez sirovog sadržaja loga.
- Pretvori `tools/parity/test-debug-privacy.php` u regresioni test koji vraća neuspeh pri svakom nedozvoljenom ispisu. Zameni proveru koja sada očekuje ispis ID-a oglasa i ukloni oslanjanje na fiksne brojeve linija. Testiraj stvarni callback, bez kopiranja poslovne logike u test.
- Dokaži da se testirana grana zaista izvršila kroz očekivani rezultat preusmeravanja ili prikaza. Proveri oglas sa i bez poslodavca. Ne prihvataj neuspešan capture kao prazan log. Za preusmeravanje dozvoli samo fiksni status bez korisničkih vrednosti. Proveri da nema originalnih primalaca, zaglavlja, sadržaja poruke, identifikatora i podataka oglasa ili poslodavca u relevantnim dijagnostičkim ispisima.
- Dokaži da nove provere detektuju oba problema na starom kodu i prolaze sa ispravkama. Pokreni povezane postojeće provere mail zaštite, privatnih poruka i praćenja prijava, PHP lint i git diff --check. Ponovi relevantne provere iz čistog checkouta finalnog commita. Koristi privremene lokalne fajlove i sintetičke podatke bez mreže tokom testiranja. Bez stvarnog slanja pošte, WordPress bootstrapa ili pristupa stvarnim logovima, bazi i tajnama.

## Objava

Posle uspešnih provera pushuj novu feature granu i proveri udaljeni SHA. Objavi jedan izveštaj sa ID-em 2.72.1 na codex-reports postojećim workflow-om. Navedi početni i završni SHA, promenjene fajlove, rezultate pre i posle za oba nalaza, regresije i ograničenja. Vrati direktan link do izveštaja. Ako nešto nije prošlo, navedi konkretan razlog i stvarni status.

PASS važi za dve lokalno potvrđene ispravke. Faza 2.71 ostaje otvorena za lansiranje, uključujući odluku o politici logovanja i proveru serverskih kontrola. Ne menjaj istorijske dokaze ili zaštitne otiske da bi provere prošle. Evidentiraj potrebu za ponovnom proverom izmenjenog MU fajla pre budućeg deploya. Ne ponavljaj kompletan inventar. Bez SSH-a, staginga, produkcije, izmene hosting konfiguracije, merge-a ili deploya.
