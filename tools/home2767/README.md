# 2.76.7 — Lokalna početna i Poslovi

[Početna](http://127.0.0.1:8080/) · [Poslovi](http://127.0.0.1:8080/?page_id=210) na proveravanoj instalaciji.
[Desktop](home-1440.png) · [Telefon](home-390.png) · [Rezultati desktop](jobs-1440.png) · [Rezultati telefon](jobs-390.png).

## Povratak i ponovno uključivanje

Iz korena ovog worktree-a u PowerShell-u, uz pokrenut lokalni rs2763 i bez uređivanja, pokrenuti samo željenu komandu. Za svaku koristiti novu sesiju jer skripte menjaju radni direktorijum.

- Povratak na 2.76.6 — `.\tools\home2767\apply.ps1 rs2763-web-1 disable`
- Ponovno uključivanje — `.\tools\home2767\apply.ps1 rs2763-web-1 enable`

Modul se samo deaktivira. Ranija statička stranica, navigacija u sadržaju i ID početne ostaju na mestu. Ne uklanjati prethodni dodatak. Bez njega nova početna nudi arhivu, a stranica Poslovi i dalje ima rezervni link iz 2.76.6. Skripta zahteva tačne otiske ili nov direktorijum. Kod konflikta ne zamenjivati fajlove.

## Granice

Ulazna tačka obrađuje samo lokalnu statičku početnu i stranicu koju identifikuje Search/localPage preko rs_jobs_local_page. URL se izvodi iz permalinkova. Nema menjanja sadržaja ili presretanja drugih stranica. Stari filter za nav ostaje u 2.76.6 samo za prethodnu početnu. U novim prikazima veza je eksplicitna. Kod stare teme fiksni sloj apus-page-loading iz superio/header.php zaklanjao je link (potvrđeno elementFromPoint). superio/js/functions.js uklanja ga kroz fadeOut. Novi prikazi ne uključuju taj šablon. Koriste wp_head, wp_body_open i wp_footer, zadržavaju traku i uklanjaju suvišne pakete samo na svojim rutama. Meni koristi details/summary, a forma GET. Nema sopstvenog JS.

Reader iz 2.76.6 ostaje jedini izvor liste i kriterijuma. Prvih šest stavki prolazi grupno punjenje keša postova i meta pre MU provere. Nema upita u petlji šablona. Trošak brojanja čitavog skupa ostaje. Navigacija koristi postojeće profile i ovlašćenja. Ne zamenjuje serversku kontrolu pristupa. Tipografski znak i autorska SVG ilustracija ne zahtevaju spoljni font ili servis.

## Provera

1. Proveriti instalaciju 2.76.3 sa demo podacima i 2.76.6. Pre radne primene proveriti target.ps1 i Confirm-Idle, napraviti privatni Backup.ps1 i izdvojenu obnovu kao u tools/jobs2766. Koristiti samo novi trial sa oznakom i /tmp/trial764, bez mreže.
2. Pokretati apply.ps1 sa imenom trial kontejnera umesto radnog. Za svaki režim koristiti `Get-Content -Raw tools/home2767/probe.py | docker exec -i $trial python3 - on`. Režim on proverava i prazno stanje i nedostupnu taksonomiju simulirane unutar posebnih WP CLI procesa bez promene podataka. Posle disable koristiti off. Ponovo uključiti, u probnoj kopiji isključiti jobs2766 preko njegove skripte i proveriti režim archive. Vratiti jobs2766, proveriti on. Ukloniti samo označenu probu kroz demo2764/remove-trial.ps1.
3. Pokrenuti `php tools/jobs2766/pure.php`. Nakon provere mirovanja i uključivanja na radnoj kopiji koristiti `node tools/home2767/browser.cjs` iz korena sa Chrome i playwright-core 1.55 u NODE_PATH. Test koristi isključivo sintetičke prijave i snima samo gostujuće prikaze. Pregledati snimke pre objavljivanja. Očekivani primeri važe dok su oglasi iz 2.76.4 aktivni. Posle Stop/Start ponoviti browser regresiju iz 2.76.6 iz privremenog direktorijuma radi očuvanja ranijih snimaka.

## Budući staging

Za staging je potrebna posebna odluka o izolaciji i ovlašćenju (2.76.2 PARTIAL), proverene stranice i njihove veze prema ulozi, pregled pravila naslova, tačne lokacije, rangiranja i paketa, merenje nad većim skupom, provera keša, admin trake i kompatibilnosti SEO i drugih hookova. Obe lokalne provere okruženja morale bi imati zasebno pregledanu konfiguraciju pre bilo kakve takve primene. Lokalni instalater se ne koristi na hostingu.
