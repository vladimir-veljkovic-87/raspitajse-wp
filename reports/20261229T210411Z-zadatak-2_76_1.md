# Codex Execution Report

- Task: Zadatak 2.76.1 — Prijava lozinkom i dvosmerna prepiska u browseru
- Task ID: 2.76.1
- Result: PASS
- Recorded at (UTC): 2026-12-29T21:04:11Z
- Source branch: feature/task-2.76.1-browser-messaging
- Source HEAD: 3cd2b10ad156fb45610663104e04c9fa347a7235
- Source working tree clean: YES
- Staging deploy marker: not checked (local only)
- Staging environment: unavailable

[Izveštaj 2.76.1](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261229T210411Z-zadatak-2_76_1.md)

## Rezultat
PASS za lokalni browser tok i nezavisnu regresiju 2.76. Specifikacija 18399074c44f543d673985fbc66e76e28c9f7b66. [Prethodni izveštaj](20261229T202126Z-zadatak-2_76.md). Čisto polazište c713fd1c8943166dc2bf99fed1c041a1572074fd. Aplikacija iz 4340255ac3909ee3f3f83de864244e881c87f09c. Oba pokretanja potvrdila 22/22 i otisak communications iz prethodnog testa.

[Testovi](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/3cd2b10ad156fb45610663104e04c9fa347a7235/tools/smoke276) na feature/task-2.76.1-browser-messaging. Commit 759d3651311c076a0e6a64f74961dfb198b7468b menja samo browser.cjs, run.sh, start.sh, router.php i test.py u tools/smoke276. Udaljeni HEAD 3cd2b10ad156fb45610663104e04c9fa347a7235 potvrđen sa [sedam pregledanih snimaka](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/3cd2b10ad156fb45610663104e04c9fa347a7235/tools/smoke276/evidence) bez lozinki, tokena i kolačića.

## Metod
WordPress 7.1.5, Superio i child, PHP 8.3.37, lokalna slika raspitajse-data-readiness-2715. Chrome 159.0.8154.58 sa JavaScriptom, Node 24.22.3 i Playwright Core 1.55.0 iz lokalnog npm cache-a. Tri odvojena konteksta 1280×900. Docker bez mreže ili mountova, privremena MariaDB preko soketa, samo loopback kroz docker exec. Playwright odbija druge izvore, servisni radnici blokirani. Lokalno presretanje pošte, blokirani odlazni WP HTTP, automatski poslovi i ažuriranja. Lokalna konfiguracija i sintetički podaci.

Priprema preko HTTP dela 2.76 kreirala je oglas i dobrovoljnu prijavu sa PDF-om. Pre browser faze potvrđeno nula pripremnih sesija i privatnih poruka. Pomoćne putanje zatvorene. Chrome koristi vidljive kontrole stvarnog obrasca Superio i WPJB, bez ubacivanja kolačića, direktnih poziva kontrolera ili kreiranja sesija testnim putem. Navigacija do stranica je preko lokalnih URL-ova. Link Odjava je deo testne navigacije i vodi na standardni shortcode za odjavu.

## Očekivanja i dokazi
| Provera | Očekivano | Dobijeno |
|---|---|---|
| Pogrešna lozinka | Odbijanje, bez pristupa prijavama | Poruka o grešci, nema prijavljene sesije, zaštićeni dokument 403 |
| Ispravne lozinke | Tri odvojena naloga | 3/3 prijavljena kroz obrazac |
| Vlasnik oglasa | Slanje iz pregleda prijave | Vidljivo dugme, potvrda slanja i prijem kod kandidata, compose.png i received.png |
| Kandidat | Otvaranje i odgovor | Izbor razgovora i slanje kroz obrazac, reply.png |
| Vlasnik | Vidi odgovor u istom razgovoru | Isti ID, original pa odgovor, po jedna kopija, owner.png |
| Drugi poslodavac | Nema prijave, sadržaja ili mogućnosti odgovora | Nema kontrole prijave, naslova, teksta, stavke ni forme za odgovor ni nakon osvežavanja direktne adrese, denied.png |
| Odjava oba učesnika | Ponovno učitavanje ne otkriva razgovor | 2/2 bez prijavljene sesije, sadržaja i obrasca |
| Nova prijava oba učesnika | Isti razgovor bez duplikata | 2/2 isti ID, obe poruke po jednom ispravnim redom, reopened-0.png i reopened-1.png |
| Regresija 2.76 | Nezavisan uspešan tok | Izlaz 0, početna, administracija, oglas, prijava, sanduče, dva odbijanja 403 bez promena poruka, isporuka i redova |

Zabrana odgovora testirana je kroz odsustvo kontrole u browseru. Nije slat ručno konstruisan zahtev za odgovor. Browser izlaz 0, nula neobrađenih JS izuzetaka. Nema PHP fatalnih grešaka, upozorenja, grešaka parsiranja ili baze u proveravanom HTTP dnevniku. Slika sintetičkog kandidata nije prikazana kod vlasnika. MariaDB je pri regresiji prijavila upozorenje za nedostupnu MAC adresu bez uticaja na rad.

## Reprodukcija i čišćenje
Uz lokalni Chrome i playwright-core dostupan Node-u, iz korena grane pokrenuti bash tools/smoke276/run.sh browser /tmp/rs2761-screens sa novim izlaznim direktorijumom, a zatim bash tools/smoke276/run.sh. Prvobitni test je stao na izboru razgovora jer .message-item bira i poruku i razgovor. Selektor .message-item[data-id] izdvaja razgovor. Ceo tok je zatim prošao iz nove baze. Bash sintaksa, PHP lint i git diff --check prošli.

Privremeni kontejneri, baze, profili i izdvojena kopija Playwright-a uklonjeni. Bez poslovnih izmena, SSH-a, staging pristupa, inventara, deploya, merge-a ili stvarnih isporuka. Staging izolacija nepromenjena. Rezultat ne odobrava staging runtime niti ponovno otvaranje. Production touched: NO
