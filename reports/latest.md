# Codex Execution Report

- Task: Zadatak 2.72.5 — Izvoz podataka, brisanje naloga i anonimizacija
- Task ID: 2.72.5
- Result: PASS
- Recorded at (UTC): 2026-12-14T08:12:15Z
- Source branch: feature/task-2.72.5-account-privacy
- Source HEAD: ec053349f2a505b6482005bb6322333e46183bd8
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.72.5](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261214T081215Z-zadatak-2_72_5.md)

## Rezultat
Lokalni PASS za potvrđeni izvoz i kontrolisano zatvaranje oba tipa naloga prema codex-tasks 7e9bc864ef4130387eff9657c92e6054bcc19288. Zatvaranje je logičko uklanjanje iz aktivne upotrebe uz delimičnu pseudonimizaciju. Trajno brisanje identiteta i povezanih zapisa ostaje zaustavljeno prema granicama iz docs/data/production-data-inventory.md.
Grana feature/task-2.72.5-account-privacy od 625e16d4594cab501e0e522285a45b987a7c8ce6. [Potvrđen udaljeni commit ec053349f2a505b6482005bb6322333e46183bd8](https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/ec053349f2a505b6482005bb6322333e46183bd8).

## Izmene
- wp-content/mu-plugins/raspitajse-account-privacy.php zamenjuje izlaz WPJB shortcode-a za brisanje. Blokira staro direktno AJAX brisanje i WPJB uklanjanje zaposlenog koje direktno briše korisnika. Taj ulaz ostaje nedostupan dok se odvajanje zaposlenog od brisanja identiteta zasebno ne uredi.
- tools/account/http.php, http.sh, http-test.py i privacy-http.php pokrivaju HTTP zahteve, lokalnu poštu, prekid i nastavak. Bez izmena core i vendor paketa.

## Matrica
| Grupa | Izvoz | Potvrđeno zatvaranje |
|---|---|---|
| Nalog i profil | Odabrana lična polja, uloga, datum, naslov i telefon | Opoziv sesija i lozinki aplikacija, zabrana prijave i oporavka, povlačenje profila, zamena prikazanog imena, nadimka, naslova i sluga. Interni korisnik, login, adresa i izvorna privatna polja ostaju za usaglašavanje. |
| CV i prilozi | Datum, namena i MIME tip sopstvenih vezanih dokumenata, bez binarnih kopija i putanja | Pristup zatvorenog naloga ukinut. Privatne kopije ostaju zbog mogućih veza i nerešenog roka. |
| Oglasi | Naslov i datum za vlasnika | Sopstveni aktivni oglasi prelaze u nacrt. Nesaglasno vlasništvo zaustavlja uspešan završetak. |
| Prijave | Kandidatova veza i sopstvena poruka | Zadržavanje veze i prava druge strane |
| Prepiska | Samo sopstveni unosi u razgovorima učesnika | Zadržavanje za drugog učesnika. Blokirane nove poruke zatvorenom nalogu i odgovori u zatvorenom razgovoru. |
| Alarmi i obaveštenja | Naslovi i datumi alarma | Nacrti, blokada WPJB upisa novih obaveštenja i direktne WP pošte zatvorenom nalogu |
| Paketi i narudžbine | Sopstveni tip paketa i osnovni podaci narudžbine preko WooCommerce API ili CPT veze | Bez izmene prava, istorije, iznosa ili veza |

## Dokazi iz čistog klona
Docker bez mreže, privremena MariaDB, sintetički nalozi, testni HTTP server na loopback-u. WordPress sesije, nonce, zahtev i heš ključa, kod iz lokalno presretnute poruke. Provera korisnika, adrese, vrste radnje i profila pre jednokratnog uslovnog preuzimanja zahteva. Izvoz je JSON odgovor private/no-store iz memorije. Nema trajnog URL-a ni privremene datoteke za naknadno čišćenje. Test potvrđuje nepromenjen spisak javnih datoteka, istek po WordPress filteru, obnovu i nevažnost starog koda.

| Provera | Kandidat | Poslodavac |
|---|---|---|
| Zahtev, potvrda i izvoz kroz stranice od 20 zapisa | PASS 23 alarma | PASS 23 alarma |
| Gost, pogrešan nalog, pogrešna radnja, nonce i kod, istek i ponavljanje | PASS | PASS |
| Simulirani neuspeh povlačenja alarma, HTTP 503, nastavak samo za administratora, odbijeno ponavljanje | PASS | PASS |
| Profil objavljen pa nacrt, 23 aktivna alarma pa 0, jedna sesija pa 0, zabrana pošte i novih WPJB obaveštenja | PASS | PASS |
| Stari linkovi prijave i poruke | Prvo 200 pa 403, isto za CV | Prvo 200 pa 403, pristup očuvan dok je zatvoren samo kandidat |
| Oglas | Tuđ ostao objavljen | Sopstveni povučen |
| Otisak kontrolnih naloga, paketa i finansijskih zapisa | Nepromenjen | Nepromenjen |

PASS za odbijanje administratorskog samouslužnog zahteva i starih ulaza. PASS za tools/account/run.sh, prethodna 34 scenarija, pristup, dokumente, multipart HTTP, kvote, test-debug-privacy.php, praćenje prijava i obaveštenja, PHP lint, bash -n i git diff --check. Čist checkout pre i posle.

## Ograničenja i odluke
Testni ruter šalje zahteve stvarnim WordPress hookovima bez kompletnog administratorskog interfejsa. Presretanje pošte, konfiguracija formi i opcija, CAPTCHA, prekid upisa i vreme isteka su lokalne simulacije. Finansijski dokazi su sintetički CPT zapisi. Živi WooCommerce, HPOS, spoljni transporti, stvarno plaćanje i prikaz u browseru nisu provereni. Izvoz je ograničen na opisana polja. Zasebno odobriti obim i rokove fizičkog uklanjanja identiteta, ličnih polja, dokumenata, prijava, prepiske i finansijskih veza pre trajne anonimizacije. Hosting, stari javni URL-ovi i 2.71 ostaju otvoreni.
Bez ponavljanja inventara, masovnog čišćenja, SSH-a, staginga, produkcije, merge-a i deploya. Privremena kopija codex-report.sh prilagođena lokalnoj putanji, trodelnom ID-u i linku izveštaja.
Production touched: NO
