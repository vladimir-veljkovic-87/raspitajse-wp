# Codex Execution Report

- Task: Zadatak 2.73.6 — Brzina i stabilnost mobilne pretrage i detalja oglasa
- Task ID: 2.73.6
- Result: PASS
- Recorded at (UTC): 2026-12-15T08:55:41Z
- Source branch: feature/task-2.73.6-mobile-performance
- Source HEAD: 5f2981755a1ad3c5d95706bdc4163673b77d8d9d
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.73.6](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261215T085541Z-zadatak-2_73_6.md)

## Lokalni PASS

- Zadatak sa codex-tasks 1b6d26bca0dcee069421a573de812bbb02d414f6. Početak 8768939fa959820dad569b43b379658eff6be800. Testirani kod f132453fa6d9e451760c292665abfe079ed81ecf.
- feature/task-2.73.6-mobile-performance, čist checkout i potvrđen udaljeni HEAD 5f2981755a1ad3c5d95706bdc4163673b77d8d9d. Poslednji commit dodaje samo dokumentaciju i snimke.
- [Uzorci, medijane, komande i odluke](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/5f2981755a1ad3c5d95706bdc4163673b77d8d9d/tools/mobile/PERFORMANCE.md) · [Četiri snimka](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/5f2981755a1ad3c5d95706bdc4163673b77d8d9d/tools/mobile/evidence/performance)
- Superio child style.css rezerviše prostor za filter i sortiranje. functions.php ranije učitava podrazumevanu sliku javnog v1 zaglavlja. U tools/mobile izmenjeni browser.cjs, site.php, start.sh, run.ps1 i README.md, dodati profile.cjs, version.sh i dokazi.

## Merenja

Dve nezavisne serije u čistim Docker klonovima bez mreže, lokalni Chrome 159.0.8154.58, 390 × 844, 4× CPU, 150 ms, 1,6 Mbps i 750 kbps. Po pet hladnih konteksta po prikazu i verziji uz isti zagrejan server unutar serije. Kalibracije PASS. Odbačeni probni prolazi zbog keširanja cilja simboličkog linka i pogrešne provere privremenog prostora posle umetanja dugmeta. Ispravljeno i ponovljeno.

| Medijane pre → posle | A | B |
|---|---|---|
| CLS liste | 0,061038 → 0,000080 | 0,061038 → 0,000080 |
| LCP liste ms | 2320 → 2436 | 2332 → 2412 |
| LCP detalja ms | 2884 → 2316 | 2904 → 2276 |
| CLS detalja | 0,000111 → 0,000111 | 0,000111 → 0,000111 |
| Filter do rezultata ms | 4175 → 4166 | 4162 → 4158 |

Lista je stabilnija uz porast medijane LCP od 3,4–5%. Četiri završna TTFB uzorka liste iznad 200 ms. Uzrok varijacije ostaje otvoren. Zadržano zbog uklanjanja oba pomeranja, istih 65 zahteva i manje od 200 dodatnih bajtova. Detalj je brži uz ista 64 zahteva. Filter nije terenski INP. Proveriti na reprezentativnim uređajima pre lansiranja.

## Provere i granice

- PASS za 40 merenih navigacija i 20 primena filtera bez lokalnih HTTP ili JS grešaka. Spoljni resursi blokirani, pošta presretnuta.
- PASS za treći čisti klon, Basic, 360/390/768/1440 px, filtere, tastaturu i prikaz. Na 390 i 1440 px prijava, CV, privatni prilozi, otisci, zabrane pristupa, kontakt iz prijave i odgovori. Samostalni kontakt odbijen za Basic. SEO 2.73.5 svih sedam koraka PASS.
- PHP lint, bash -n, node --check, PowerShell izvršenje i git diff --check PASS. Ostali paketi nisu ponavljani. Stvarni katalog i Diamond ugovor ostaju odvojeni.
- Privremena kopija codex-report.sh prilagođena lokalnoj putanji, višedelnoj oznaci i linku. Bez izmene repozitorijumskog helpera.
- Bez kompletnog inventara, SSH-a, staginga, merge-a i deploya. Rollback nije bio potreban. Lokalni rezultati ne opisuju produkciju.
- Production touched: NO
