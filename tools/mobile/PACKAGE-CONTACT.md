# 2.73.4 — Prava za kontakt

## Komercijalni paketi

U pregledanim verzionisanim izvorima na b25e9b6d nema veze naziva sa WooCommerce proizvodom, sastavom dodeljenih prava i uslovima isteka. Ciljana pretraga obuhvatila je projektne dodatke, child temu, Markdown dokumentaciju, codex-tasks i ranije izveštaje. Nazivi iz specifikacije nisu dokaz konfiguracije.

| Paket | Svoja prijava [1] | Priloženi CV [2] | Prva poruka [3] | Odgovor [4] | Baza [5] | Merenje po nazivu |
|---|---|---|---|---|---|---|
| Basic Free | uz vlasništvo | uz vezu dokumenta | nepoznato | učesnik | nepoznato | nema mape |
| Gold | uz vlasništvo | uz vezu dokumenta | nepoznato | učesnik | nepoznato | nema mape |
| Platinum | uz vlasništvo | uz vezu dokumenta | nepoznato | učesnik | nepoznato | nema mape |
| Diamond Custom | uz vlasništvo | uz vezu dokumenta | prema ugovoru, nepotvrđeno | učesnik | prema ugovoru, nepotvrđeno | potreban konkretan ugovor |

Ovo su uslovi iz koda za postojeću objavljenu prijavu i aktivne povezane naloge. Ne tvrde da je određeni proizvod kupljen ili dodeljen. Besplatni režim projekta sa limitom tri aktivna oglasa sam po sebi ne dokazuje konfiguraciju proizvoda Basic Free.

## Tehnička matrica

Očekivano prema [1–6] i izmereno u lokalnoj konfiguraciji. DA i NE označavaju poklapanje sa očekivanjem. Baza je rezultat serverske provere directory(), bez otvaranja profila iz baze. Odgovor je poslat kroz Poruke nakon promene paketa u već postojećem razgovoru.

| Aktivna dodela | Prijava | CV prijave | Prva poruka | Odgovor | Baza | Promena kvota |
|---|---|---|---|---|---|---|
| Bez paketa | DA | DA | NE | DA | NE | 0 |
| job_package | DA | DA | NE | DA | NE | 0 |
| contact_package | DA | DA | NE | DA | NE | 0 |
| cv_package istekao | DA | DA | NE | DA | NE | 0 |
| cv_package važeći | DA | DA | DA | DA | DA | 0 |

[1] raspitajse-applicant-view.php i Candidate_Application_Tracking::actor_can_manage proveravaju upravljanje prijavom, objavljenu prijavu i pripadnost kandidata.

[2] raspitajse-private.php, Raspitajse_Private::application proverava poslodavca i vezu priloga sa konkretnom prijavom. SHA-256 se poredi sa poslatim PDF-om.

[3] raspitajse-first-contact.php, rs_contact_recipient zahteva i directory za konkretnog kandidata pre WPJB provera detalja, kontakta, dostupnosti adrese i Paid Listings check_user_can_contact_candidate. U sva četiri odbijena slučaja nedostaje već directory. Važeći paket kontakta sam ne zadovoljava taj uslov.

[4] raspitajse-private.php, guard_message i participant, raspitajse-account-privacy.php i WP Private Message process_reply_message proveravaju učesnike i status naloga. Nema uslova novog CV paketa za odgovor. Posle isteka paketa put je preko Poruka.

[5] raspitajse-account-access.php, directory za običnog poslodavca zahteva potvrđen profil i get_cv_packages_by_user sa proverom važenja. Paid Listings inc/class-mixes.php razdvaja job_package, cv_package i contact_package. Dodela koristi create_user_package, create_user_cv_package i create_user_contact_package sa sintetičkim WooCommerce proizvodima i bez porudžbine.

[6] class-raspitajse-free-job-access-policy.php, activate i normalize_candidate_privacy_option prevode kontakt sa register_employer_contact_with_package na register_employer. Ovo je izmereno u CLI proveri. U zasebnom režimu Paid Listings inc/class-contact-package.php ima kandidatov applicant fallback, ali on ne uklanja raniji projektni uslov [3].

## Granice dokaza

Pokrenuti [uputstvo](README.md) iz čistog checkouta. [Snimci](evidence/package-contact/) prikazuju sintetičke slučajeve. Privremena baza, stvarni lokalni WooCommerce i Paid Listings, bez kupovine. Testni proizvodi imaju tri oglasa ili dva pregleda, rok pet dana za CV i kontakt, a istekli CV je star deset dana. To su testne vrednosti. Oglasi su pripremljeni pre aktiviranja politike besplatnog režima. Test ne proverava objavu oglasa, porudžbinu ni naplatu.

Za oba prikaza kandidati se prijavljuju kroz browser. Prava se menjaju nad istom prijavom pre prvog kontakta. Merenje prati nenulte vrednosti package_count, cv_viewed_count, cv_viewed_count_nb i contact_viewed_count na svim dodelama. Polazna vrednost i svako provereno stanje su nula. Odbijeni POST koristi ranije otvoreni obrazac. Porede se i brojevi poruka, razgovora, WPJB obaveštenja i presretnutih mejlova.

Za zatvaranje je potrebna verzionisana mapa svakog standardnog proizvoda na tipove prava, rokove i limite. Vlasnik treba da potvrdi da li prva poruka sopstvenom prijavljenom kandidatu zahteva nezavisni pristup bazi. Ako treba da bude dostupna bez njega, potrebna je posebna odluka o promeni serverske politike. Diamond se proverava po ugovoru.
