# Codex Execution Report

- Task: Zadatak 2.76.4 — Demonstracioni podaci za lokalni Raspitajse
- Task ID: 2.76.4
- Result: PASS
- Recorded at (UTC): 2026-12-30T09:34:58Z
- Source branch: feature/task-2.76.4-demo-data
- Source HEAD: ac045b1ef1ad1728d3cfe81205be85ff3e49514d
- Source working tree clean: YES
- Staging deploy marker: not checked (local only)
- Staging environment: unavailable

[Izveštaj 2.76.4](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261230T093458Z-zadatak-2_76_4.md)

## Rezultat
PASS za lokalnu demonstraciju. Specifikacija 654146a4f4ff75aa642dfb4b743fc89323b519e0. [Prethodni izveštaj](20261230T071954Z-zadatak-2_76_3.md). Čist izdvojeni worktree iz fde367c247a7311a9741e0c5bebd1e64f839e0f8. [Alati i uputstvo](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/ac045b1ef1ad1728d3cfe81205be85ff3e49514d/tools/demo2764) na potvrđenom udaljenom feature/task-2.76.4-demo-data ac045b1ef1ad1728d3cfe81205be85ff3e49514d. Samo tools/demo2764. Git diff --check PASS. Aplikacija ostaje 4340255ac3909ee3f3f83de864244e881c87f09c, lokalni manifest 22/22.

## Proba
- Odvojena obnova šifrovane kopije 2.76.3, privremena MariaDB i sajt bez mreže. Prva proba otkrila je dva dodatna profila zbog automatskog kreiranja pri registraciji. Ispravljen uvoz da koristi već kreiran profil odgovarajućeg vlasnika. Za objavu se najpre čuva nacrt i vezuju potrebni termini. Poslovna pravila nisu menjana.
- U čistoj ponovljenoj probi nastavak posle prekida na 11 naloga završio je tačno 20 poslodavaca, 100 kandidata, 50 oglasa, dve prijave i dve dvosmerne prepiske. Ponovni unos nije izmenio zbirni otisak korisnika, korisničkih metapodataka, postova, meta, termina i veza. Nema duplikata. Probno uklonjen samo jedan neizmenjen sopstveni oglas. Izmenjeni oglas i onaj sa novom referencom ostali su, ponovna kontrola prijavila izmenu i stala. Nema opšteg automatskog brisanja. Probni kontejneri i volumeni uklonjeni.

## Radna lokalna kopija
- Pregled bez upisa, bez aktivnih veza za uređivanje i svežih edit brava na kontrolnim tačkama. Potvrđeni identiteti servisa i slika, postojeći limiti 3256 MiB i 2 CPU, web i DB bez mreže, gateway na internoj mreži, samo loopback listeneri. Svež privatni backup 158225931 bajt i zasebna obnova potvrđeni pre unosa. Gateway privremeno zaustavljen za unos. Prethodni skup proveren otiscima pre i posle, uključujući stare naloge i njihove metapodatke, postove, postmeta, veze, ključeve i prethodne uploads. Bez zamene radnih volumena. Backup prethodi novom skupu.
- Tačno 120 novih naloga i 120 povezanih profila, 170 jedinstvenih oznaka postova uključujući oglase, 62 označena termina. 20 poslodavaca, 100 kandidata, 50 objavljenih oglasa sa 50 različitih opisa u 20 gradova na četiri tržišta. Početni oglas ostaje, ukupno 51. Tekstualni inicijali, fiktivni kontakti i rezervisani domeni. Rokovi, kategorije, tipovi i lokacije u podržanim poljima. Plate u EUR date u opisu i demo metapodatku zbog podrazumevanog simbola valute, bez menjanja globalnih podešavanja.
- Dve sintetičke prijave sa dva privatna PDF dokumenta preko stvarnih HTTP formi, vezane za sopstveni oglas svakog od dva poslodavca. Po jedna poruka i odgovor u oba razgovora. Ostalih 48 demo oglasa nema prijave. Stabilni identifikatori i veze u lokalnoj evidenciji. Ponovni poziv na radnom projektu odbio novi upis. Očuvani prvobitni nalozi. Lokalni pristup odvojen preko prečica. Bez lozinki u izveštaju i Git-u.

## Posle Stop i Start
- Ponovna provera brojeva i manifesta PASS. Chrome 159.0.8154.58 sa Playwright Core 1.55.0 u odvojenim kontekstima. Lista 10 na prvoj strani. Pretraga Recepcioner daje dva rezultata, lokacija Split tri. Otvoren detalj prvog oglasa preko liste. Vlasnik iz Prijava otvara odgovarajući razgovor, oba učesnika vide dve poruke u istom razgovoru. Drugi poslodavac ne vidi ulaz u tu prijavu, naslov prvog razgovora ili obrazac za odgovor tom razgovoru. Ima sopstvenu zasebnu prepisku sa sličnim tekstom. Provera privatnosti je kroz browser, bez izlaganja privatnih fajlova.
- Početna ima prijavu i korisničke stranice, ali nema direktan link do cele liste. U pregledanom prikazu nema vidljivog polja za pretragu po naslovu. Filteri su provereni preko URL parametara, ne kroz vidžet. Lokalni linkovi i prečice predati vlasniku direktno.
- Nula aktivnih ili završenih AS poslova u uzorku. Bez obrade redova, stvarnih isporuka, naplate, SSH-a, hostinga, merge-a i deploya. Radni servisi ostavljeni pokrenuti. Početna, lista, detalj i sanduče vratili 200. Production touched: NO
