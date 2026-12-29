# Codex Execution Report

- Task: Zadatak 2.76 — Prva funkcionalna provera posle deploya
- Task ID: 2.76
- Result: PASS
- Recorded at (UTC): 2026-12-29T20:21:26Z
- Source branch: feature/task-2.76-local-smoke
- Source HEAD: c713fd1c8943166dc2bf99fed1c041a1572074fd
- Source working tree clean: YES
- Staging deploy marker: not checked (local only)
- Staging environment: unavailable

[Izveštaj 2.76](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261229T202126Z-zadatak-2_76.md)

## Ishod i poreklo
PASS samo za lokalni funkcionalni tok. Specifikacija codex-tasks 13338b7b6a800483291f88f6df0f1488c5fdae0d. [Prethodni izveštaj](20261229T200635Z-zadatak-2_75_12.md) potvrđuje kandidat feature/task-2.75.2-hpos-restore na 4340255ac3909ee3f3f83de864244e881c87f09c. Čisto polazište. Nije korišćena pomoćna grana 521f5abb kao izvor aplikacije.

[Objavljeni testovi](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/c713fd1c8943166dc2bf99fed1c041a1572074fd/tools/smoke276) na feature/task-2.76-local-smoke, udaljeni SHA c713fd1c8943166dc2bf99fed1c041a1572074fd potvrđen. Dodati samo run.sh, start.sh, config.php, router.php i test.py u tools/smoke276. Reprodukcija iz korena te grane komandom bash tools/smoke276/run.sh uz postojeću lokalnu sliku raspitajse-data-readiness-2715.

## Izolacija i identitet
- Docker --network none, samo lo, 0 montiranih direktorijuma, bez objavljenih portova ili preuzimanja slike. Sve HTTP probe išle su na loopback. Sveža MariaDB preko zasebnog soketa bez TCP-a. Sintetički nalozi i podaci, nova konfiguracija, lokalno brojanje presretnute pošte, sendmail isključen. Bez deljenog cache-a. WP HTTP blokiran, WP-Cron i auto-update isključeni, zakazivanje WP događaja odbijeno, asinhroni runner onemogućen. Bez plaćanja ili spoljnih isporuka.
- Provera sirovih Git blobova prema opsegu prethodnog prenosa 22/22. SHA-256 communications 2202c43389ed53fb9708f7e9bdd5dfb31998246c40dd32ffe65137edc152fa7f odgovara objavljenom manifestu. Kopirani MU fajlovi poređeni po bajtovima. Učitavanje provereno za Superio i superio-child, funkciju rs_contact_recipient i ulazne datoteke CMB2, WooCommerce, WP Job Board Pro, WC Paid Listings, WP Private Message, Raspitajse Communications i Commerce.
- PHP 8.3.37 CLI server umesto prijavljenog 8.2 na hostingu. Izabrane lokalne MU komponente, bez hosting dodataka, stvarnih opcija, podataka, cache servisa i mrežnih integracija. Sintetičke sesije preko wp_set_auth_cookie, lokalna taksonomija i podešavanja polja. Nisu testirani prijavljivanje lozinkom, JavaScript u browseru ni stvarni SMTP.

## Očekivani i stvarni rezultati
| Korak | Očekivanje | Zabeleženo |
|---|---|---|
| WordPress početna | 200 i naslov test sajta | PASS 200 i Smoke276 |
| Administrator | Autentifikovana kontrolna tabla | PASS inicijalni WooCommerce ekran 200, zatim Dashboard sa widgetima i admin trakom 200 |
| Poslodavac | Iz praznog skupa kroz formu i pregled objaviti oglas | PASS oba POST 200, publish i vlasnik potvrđeni u bazi |
| Kandidat | Učitati naslov i opis oglasa i dobrovoljno poslati prijavu | PASS 200, multipart sa sintetičkim PDF-om, WJBP AJAX status true, prijava vezana za autora i oglas |
| Drugi poslodavac | Bez obrasca za tu prijavu i bez prava slanja | PASS nema obrasca, admin-ajax 403 pre nastanka prepiske čak i uz nonce vrednosti za njegovu sopstvenu sesiju |
| Vlasnik | Poslati kroz obrazac prikazan uz prijavu | PASS admin-ajax 200 i status true |
| Primalac | Videti poslatu poruku | PASS sanduče 200, tačan naslov i tekst, jedina poruka odgovara ID-u razgovora |
| Drugi poslodavac | Bez čitanja razgovora | PASS stranica 200 bez naslova i teksta, izbor istog razgovora preko AJAX-a 403 |
| Sporedni efekti odbijanja | Bez poruka ili zakazanih isporuka | PASS pre i posle oba negativna slučaja identični zapisi poruka, otisci obaveštenja i cron opcije, ID i statusi Action Scheduler poslova i lokalni brojač pošte |
| Greške | Bez fatalnih grešaka | PASS provera dnevnika HTTP servera, završni izlaz 0 |

Glavni tok koristi HTTP zahteve sa sesijama, stvarne forme, nonce vrednosti i WordPress ulazne tačke. Pomoćna putanja za negativni test izdaje nonce drugog poslodavca samo u izolovanoj kopiji. Ne poziva kontroler direktno. Zasebno je tools/account/run.sh završio sa 82 PASS oznake uključujući pomoćne testove i HTTP regresije. Oni nisu dokaz glavnog toka. git diff --check, bash -n i PHP lint novih skripti prošli.

## Zapažanja i čišćenje
Tokom pripreme razdvojeni privremeni direktorijumi regresija. Prva proba administracije vratila je 404 jer lokalni ruter nije dozvoljavao preusmerenje na admin.php za WooCommerce. Ispravljen samo testni ruter. Ponovljen kompletan tok u svežem kontejneru iz objavljenog test commita. MariaDB upozorenje o nedostupnoj MAC adresi u izolaciji nije sprečilo instalaciju. Privremeni kontejneri, baze, konfiguracije i dokumenti uklonjeni.

Bez SSH-a, kontakta sa stagingom ili produkcijom, novog inventara, deploya, merge-a i izvršavanja poslova. Izolacija staginga nije menjana. Izuzetak 2.75.12 je potrošen. Staging runtime, zaštita podataka i otvaranje zahtevaju posebne odluke vlasnika. Production touched: NO
