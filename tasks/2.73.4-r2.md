# Zadatak 2.73.4 — Revizija 2 — Kontakt sa prijavljenim kandidatima

Odobrena poslovna odluka vlasnika od 15.12.2026. Izvršiti posle 2.73.5, bez prekidanja SEO rada.

| Pravo | Basic Free | Gold | Platinum | Diamond Custom |
|---|---|---|---|---|
| Pregled prijava na sopstveni oglas | Da | Da | Da | Da |
| Preuzimanje CV-ja priloženog toj prijavi | Da | Da | Da | Da |
| Prva poruka i razgovor sa kandidatom koji se dobrovoljno prijavio na taj oglas | Da | Da | Da | Da |
| Pretraga baze kandidata | Ne | Ne | Da | Po ugovoru |
| Kontakt sa kandidatima koji se nisu prijavili | Ne | Ne | Da | Po ugovoru |

## Implementacija

Pođi od potvrđenog završnog feature SHA iz izveštaja 2.73.5 uz proveru da sadrži 15d1a4d7934599ec5924270d0937a9025097e593. Koristi feature/task-2.73.4-r2-applicant-contact. Pročitaj reports/20261214T212558Z-zadatak-2_73_4.md na codex-reports i tools/mobile/PACKAGE-CONTACT.md. Sačuvaj prethodne izmene.

U raspitajse-first-contact.php i povezanoj obradi odvoji kontakt iz sopstvene prijave od Access::directory i kupovine prava na bazu ili posebnog kontakta. Pravo proizlazi iz važeće dobrovoljne prijave i ovlašćenja za taj oglas. Ne troši kvotu pretrage baze. Pri prikazu i slanju proveri sesiju, nonce pri slanju, ovlašćenje, vezu oglasa, prijave i primaoca, aktivnost naloga i postojeće zabrane komunikacije. Sačuvaj privatnost profila, zasebna prava na dokumente, proveru učesnika i zaštitu od duplikata. Ne uklanjaj provere globalno.

Za nezavisnu pretragu i kontakt primeni matricu kroz potvrđena prava proizvoda. Ne zaključuj prava iz naziva, cena ili proizvoljnih ID-jeva. Ne dodeljuj dodatna Diamond prava bez ugovora. Dokumentuj nedostajuću mapu proizvoda odvojeno od lokalnih provera. Ne menjaj cene, trajanja i limite.

## Provera i objava

Proširi tools/mobile testove na 390 i 1440 px i tools/account regresije. Za sva četiri paketa proveri prvi kontakt bez pripremljene prepiske, odgovor, CV i kvote. Pokrij Basic i Gold bez baze, Platinum i obe ugovorne varijante Diamond. Odvojeno proveri neprijavljenog kandidata, tuđ oglas, pogrešnog primaoca, gosta i zatvoren nalog. Potvrdi da odbijanja ne stvaraju poruke ili obaveštenja. Zadrži SEO regresije. Koristi izolovani lokalni WordPress, privremenu bazu, sintetičke podatke i presretnutu poštu. Bez stvarne naplate, spoljnog saobraćaja tokom provera, SSH-a, staginga, produkcije, merge-a ili deploya.

Iz čistog checkouta pokreni testove i lint. Pushuj feature granu i potvrdi SHA. Objavi nov izveštaj 2.73.4 Revizija 2 i reports/latest.md na codex-reports uz očuvanje istorije. Prikaži očekivano i izmereno po paketu. Odvoji lokalni rezultat od potvrde kataloga. Nepotvrđeno povezivanje proizvoda ostaje otvoreno.
