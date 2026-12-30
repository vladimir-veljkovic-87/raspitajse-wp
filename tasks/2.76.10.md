# Zadatak 2.76.10 — Priprema funkcionalnog privatnog WordPress staginga

Cilj je pripremiti i lokalno proveriti izdanje za postojeći https://stage.raspitajse.com/ na Hostinger Business. Vlasnik treba da može da pregleda početnu, Poslove, detalje i WP administraciju sa sintetičkim podacima. Lokalni Docker ostaje razvojno okruženje. Bez statičkog pregleda, novog poddomena ili VPS-a.

Ovaj zadatak dozvoljava samo lokalnu pripremu i objavu koda i sanitizovanih dokaza na GitHubu. Bez SSH-a, DNS-a, kontakta sa živim sajtovima, izmene hPanela, deploya, udaljenog PHP-a, otvaranja ili merge-a. Odluka o preostalim rizicima deljenog hostinga još nije doneta. 2.76.2 ostaje PARTIAL.

## Polazište

Pročitaj izveštaje 2.75.12, 2.76.2 i 2.76.7–9. Radi u zasebnom worktree-u na feature/task-2.76.10-private-wp iz 7cb856c71ec6a49b0528b2310ed9ba81db6129e4. Koristi postojeće lokalne alate i stvarne module, bez ponavljanja inventara. Sačuvaj radnu lokalnu instalaciju, prečice i volumene. Poslednji poznati serverski marker je 4340255ac3909ee3f3f83de864244e881c87f09c pod blokadom 27512. Ne pretpostavljaj da je stanje i dalje isto.

## Implementacija u izdvojenom Docker okruženju

1. Pripremi ponovljiv postupak izgradnje iz eksplicitne liste potrebnih WP fajlova, tema, dodataka i zaštita. Sačuvaj manifest verzija i SHA-256. Bez kopiranja stare staging instalacije, privatnih podataka, lokalnih volumena, testnih ruta, stvarnih ključeva ili lozinki. Koristi novu sintetičku bazu, zasebnog korisnika ograničenog na nju, nove ključeve i sesije, izdvojene priloge i sintetičke naloge. Bez objave tajni ili generisanog paketa na GitHubu.
2. Poveži stvarne raspitajse-home i raspitajse-job-search sa staging konfiguracijom iz 2.76.8 i stvarnim WordPressom. Postavi odgovarajuće stranice i ID-eve iz nove baze. Koristi demo podatke iz 2.76.4 prilagođene čistoj kopiji. Zadrži provere domena i HTTPS-a. Odbij pristup pre PHP-a ako zaštita ili očekivani kontekst nedostaju. Sam izbor prikaza kroz Preview.php nije kontrola pristupa.
3. Pripremi privatni pristup preko HTTPS za ceo sajt, resurse i direktne putanje pre PHP-a, uz zasebnu prijavu u WP admin. Bez deljenog cache-a, LiteSpeed dodatka i drop-in fajlova. Isključi stvarne isporuke, SMTP, plaćanja, webhookove, pokretanje redova, automatska ažuriranja, instaliranje dodataka i menjanje koda iz WP-a. Pregledaj direktne transporte aktivnih komponenti. Odvoji učinak aplikacionih kontrola od Docker mrežne izolacije. Ne koristi stvarne spoljne servise za test.
4. U izolovanoj lokalnoj simulaciji bez javnog DNS-a proveri anonimni pristup pre i posle prijavljenog korisnika, pogrešan host, duboke linkove, statičke resurse, privatne priloge i povratak na potpunu zabranu. Proveri početnu, pretragu, detalj, prijavu administratora, kontrolnu tablu i odjavu u browseru. Zabeleži neuspele pokušaje isporuka i stanje redova. Proveri PHP 8.2 ako je dostupan i prijavi razlike. Dokaze jasno označi kao lokalne.

## Postupak za buduću odluku vlasnika

Pripremi konkretan postupak za postojeći fiksni staging koren unutar produkcijskog public_html. Ne zahtevaj proizvoljno premapiranje domena. U lokalnoj probi simuliraj odvojeno rezervno čuvanje stare kopije van web prostora, prelazak na čistu instalaciju pod neprekidnom zabranom i povratak na prethodno zatvoreno stanje, uključujući prekid. Ne mešaj stabla i baze. Ne diraj roditeljsku konfiguraciju. Obradi privatni backup i proveru vraćanja, alternativne URL-ove, stare cron putanje, zaštitu od cache-a i regeneracije, kao i dokaz da produkcija ostaje nepromenjena. Ako se to na postojećem hostingu ne može dokazati, navedi konkretno ograničenje. Bez otvaranja radi probe.

Isporuči kratku tabelu dokazanih kontrola, onih koje se mogu proveriti tek na hostingu i rizika koje vlasnik tek treba da razmotri. Hostinger nema garantovanu sistemsku izolaciju po sajtu ili zaseban izlazni firewall. Ne proglašavaj ih potvrđenim niti rizik prihvaćenim. Za 2.76.11 predloži tačne radnje u hPanelu, faze, uslove za zaustavljanje i povratak. Izdvoji odluke za prenos, prvo pokretanje i privatno otvaranje.

Objavi kod, testove i postupak na feature grani, sanitizovan izveštaj i reports/latest.md na codex-reports. Proveri oba SHA. PASS samo za uspešnu lokalnu probu sa stvarnim WP-om i povratkom. Posebno navedi status izvodljivosti na hostingu i otvorene blokatore. Bez tvrdnje da je udaljeni sajt spreman ili dostupan.
