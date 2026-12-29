# Zadatak 2.75.12 — Kontrolisani deploy koda na stage.raspitajse.com

Obavezno primeni sve uslove iz deployment/SUPERVISOR-27511.md na 857f14857bc202229345afa5b0017ad9166a9d9f i pročitaj izveštaje 2.75.10 i 2.75.11 na codex-reports. Pun backup i proba vraćanja WAIVED_BY_OWNER. Hostinger snapshot prijavljen, vraćanje neprovereno. Bez novog backupa, kompletnog inventara, merge-a, produkcije i deljenih resursa. Objava i „gotovo” nisu odobrenja.

## A — postavljanje alata

Tek uz izričito odobrenje A proveri poznati SSH profil i ključ, nalog, staging korene, HEAD i marker iz B. Postavi samo sirovi deployment/release-supervisor-27511.sh iz navedenog commita u $HOME/deploy-tools/2758/ pod istim imenom. SHA-256 3728e9e9ff05cb846e59c474bfd91f7f16b7a14f02367cf0c8fe43e30a6571a4 pre i posle. Bez prepisivanja. Zatečeni identičan fajl prihvati samo uz potvrđene vlasnika, tip, nlink 1, 0600, direktorijume 0700 bez linkova i otiske pomoćnika iz 2.75.10. Bez izvršenja u A.

Javi rezultat A. U istoj sesiji objedini preostala pitanja za B i daj operatoru konkretne korake za izolaciju. Sačekaj zasebno odobrenje bez novog zadatka.

## B — izolovani staging deploy bez punog backupa

Pre B pribavi izričitu odluku vlasnika za fiksni par, termin od–do Europe/Belgrade, operatora, hitni kontakt i odgovornost pri prekidu, dozvoljene privremene kontrole, read-only staging DB/HPOS provere, runner lock i ekskluzivno kreiranje runtime locka ako nedostaje, snimak i automatski rollback koda.

1. Potvrdi zasebne staging resurse i početne zaštite. Sa operatorom obezbedi spoljnu izolaciju svih pisaca i spoljnih efekata prema uputstvu tokom prenosa, provera i oporavka, uključujući period nakon otpuštanja brava. Ne briši cron. Potvrdi završetak aktivnih poslova, identitet baze, HPOS autoritet, sinhronizaciju i zaostatke. Bez PHP-a, WP-CLI, WordPress bootstrapa, migracija ili izmene podataka. Pri nepoznatom uslovu stani pre prenosa koda.
2. Pod izolacijom proveri čist početni checkout i granu iz 2.75.10, HEAD i marker 8bba193a0c81813dc9d4c022f0fbe2b05f9640da, obe reference feature/task-2.75.2-hpos-restore na 4340255ac3909ee3f3f83de864244e881c87f09c, otiske alata, hookove, filtere, kolizije, prostor, runner inode i slobodan recovery slot. Nikad ne deployuj pomoćnu granu. Iz čistog pouzdanog okruženja pokreni jednom samo novi supervisor apsolutnom putanjom sa --approve-isolated-staging-deploy-without-full-backup. Neka sam preuzme runner pa runtime.
3. Nezavisno zabeleži seal. Potvrdi izlaz 0, 22/22, 0600 za functions.php i style.css, Git, marker, manifest i oslobođene brave. Pri neuspehu proveri povratak prethodnog stanja. Izlaz 70, prekid veze, istek, neočekivani upisi ili neizvesnost zahtevaju očuvanje izolacije i odmah obaveštavanje operatora. Bez ponavljanja ili brisanja snimka.
4. Odmah javi vlasniku stanje. Ne otvaraj sajt automatski. Runtime i zaštita podataka zahtevaju posebno odobrenje pre provere, ponovno otvaranje odluku vlasnika. Ne puštaj zaostatke. Objavi sanitizovan izveštaj i reports/latest.md na codex-reports i proveri objavu. Razdvoji instalaciju, deploy koda, rollback, izolaciju, runtime i ponovno otvaranje. PASS samo za potvrđen prenos koda.
