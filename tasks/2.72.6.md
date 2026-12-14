# Zadatak 2.72.6 — Uklanjanje zaposlenog iz firme uz očuvanje naloga

Status READY • Lokalna implementacija i integracioni testovi

Počni od ec053349f2a505b6482005bb6322333e46183bd8 na feature/task-2.72.5-account-privacy. Pročitaj codex-reports/reports/20261214T081215Z-zadatak-2_72_5.md (grana codex-reports, putanja reports/20261214T081215Z-zadatak-2_72_5.md). Napravi feature/task-2.72.6-employee-access ili nastavi tu granu ako sadrži početni commit. Sačuvaj istoriju i postojeći rad.

## Ishod

Ovlašćeni poslodavac može da ukine zaposlenom pristup svojoj firmi kroz postojeći interfejs. Nalog zaposlenog ostaje aktivan sa nezavisnim pravima. Stari WPJB postupak koji briše korisnika mora ostati nedostupan.

1. Ciljano proveri model članstva, pozivnice, provere prava i ulaze povezane sa wjbp_ajax_wp_job_board_pro_ajax_employer_remove_employee i raspitajse-account-privacy.php. Utvrdi da li projekat podržava timove i kako su omogućeni. Ne uključuj isključenu funkciju na sajtu. Ako je funkcija izričito isključena projektnom odlukom, zadrži blokadu, proveri da nema ponuđene neupotrebljive akcije i dokumentuj dokaz za N/A. Samo odsustvo opcije u testnoj bazi nije dokaz.
2. Za podržan tok poveži postojeću kontrolu sa bezbednom projektnom obradom i jasnom potvrdom uklanjanja iz firme. Proveri aktivnu sesiju, nonce, ovlašćenje, firmu i trenutno članstvo na serveru. Zaštiti vlasnika i privilegovane naloge. Ne menjaj core ili vendor. Ne pozivaj brisanje korisnika, zatvaranje naloga iz 2.72.5 niti globalno uklanjanje uloga.
3. Ukloni samo izabranu vezu i izvedena prava. Spreči povratak pristupa preko stare pozivnice ili keširanog ovlašćenja. Proveri pristup iz postojeće sesije zaposlenog već na sledećem zahtevu, uključujući privatne dokumente dostupne preko firme. Sačuvaj nezavisna prava, oglase, prijave, prepisku, pakete i finansijske veze. Ne dodeljuj nova prava. Dvosmisleno vlasništvo mora zaustaviti promenu. Obradi ponavljanje i prekid bez lažne potvrde i bez uklanjanja naknadno obnovljenog članstva.

## Dokazi i objava

Koristi samo izolovani lokalni WordPress, privremenu MariaDB i sintetičke naloge. Kroz prikazanu kontrolu i stvarnu HTTP obradu proveri uspešno uklanjanje, prijavu zaposlenog posle uklanjanja, gubitak prava stečenih članstvom, očuvanje nezavisnih prava i pristup drugog zaposlenog. Proveri gosta, drugu firmu, neovlašćenog člana, nevažeći nonce, vlasnika, ponavljanje, prekid i stari direktni ulaz. Uporedi relevantno stanje pre i posle. Za N/A traži dokaz politike, odsustva kontrole i odbijanja direktnog zahteva bez promene podataka.

Pokreni tools/account/run.sh, ciljane regresije 2.72.4 i 2.72.5, lint i git diff --check iz čistog checkouta. Bez kompletnog inventara, stvarnih podataka, spoljne pošte, SSH-a, staginga, produkcije, merge-a i deploya. Ne menjaj rokove čuvanja ni politiku trajnog brisanja.

Commituj i pushuj feature granu, potvrdi udaljeni SHA. Objavi izveštaj 2.72.6 i reports/latest.md na codex-reports uz očuvanje prethodnih izveštaja. Navedi početni i završni SHA, dokaze po ulozi, simulacije, ograničenja i link. PASS samo uz dokazan podržani tok. Za nepotpun dokaz prijavi PARTIAL sa konkretnim razlogom.
