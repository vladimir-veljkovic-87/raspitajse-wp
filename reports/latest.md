# Codex Execution Report

- Task: Zadatak 2.75.11 — Priprema staging deploya bez punog backupa
- Task ID: 2.75.11
- Result: PASS
- Recorded at (UTC): 2026-12-28T21:10:24Z
- Source branch: feature/task-2.75.11-staging-code-rollback
- Source HEAD: 857f14857bc202229345afa5b0017ad9166a9d9f
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.75.11](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261228T211024Z-zadatak-2_75_11.md)

## Odluka
PASS samo za lokalnu pripremu. Pun backup staginga i izdvojena proba vraćanja stvarnih podataka imaju status WAIVED_BY_OWNER. Nisu izvršeni. Nema odobrenja za brisanje podataka, postavljanje alata ili deploy.

Revidirana specifikacija 8a38d9bef8f165971ca575aeaf27d25bf6d8911d zamenjuje 8cc28eb3. Polazište bf00de9681479558daf05e035d6f7383bb9b7616 i [izveštaj 2.75.10](20261228T161116Z-zadatak-2_75_10.md). Potvrđena udaljena pomoćna grana feature/task-2.75.11-staging-code-rollback na 857f14857bc202229345afa5b0017ad9166a9d9f. Fiksni par 8bba193a0c81813dc9d4c022f0fbe2b05f9640da → 4340255ac3909ee3f3f83de864244e881c87f09c.

## Alat
[deployment/release-supervisor-27511.sh](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/857f14857bc202229345afa5b0017ad9166a9d9f/deployment/release-supervisor-27511.sh) SHA-256 3728e9e9ff05cb846e59c474bfd91f7f16b7a14f02367cf0c8fe43e30a6571a4. Originalni supervisor, uputstvo i pomoćnici nepromenjeni. Dodato [uputstvo za vlasnika](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/857f14857bc202229345afa5b0017ad9166a9d9f/deployment/SUPERVISOR-27511.md) i proširena deployment/tests/supervisor-2758.sh.

Nova skripta prihvata samo eksplicitni argument --approve-isolated-staging-deploy-without-full-backup. Zadržava fiksni staging profil, identitet, redosled runner pa runtime, provere nasleđenih deskriptora, otiske plana i stanja, 22 putanje i 0600 za functions.php i style.css. Ograničeni snimak čuva kod, prisustvo roditelja, marker i manifest. Ne vraća bazu, uploads ni privatne priloge.

## Provere
Svež checkout u Dockeru bez mreže, privremene kopije, stvarni Git objekti, bez /dev/fd. PASS git diff --check, bash -n i čist checkout. Prva proba otkrila je referencu na staro ime pri proveri fajla. Ispravljeno u završnom commitu, uz proveru izlaza 71 za zauzete brave i 73 za pogrešnu tracking referencu.

- PASS nova varijanta odbija poziv bez odobrenja, stari argument, symlink umesto cilja, pogrešan SHA i zauzeće svake brave.
- PASS oba profila odbijaju koliziju, potvrđuju 22/22 i vraćaju kod posle prekida na 9, pogrešne dozvole izvora i neuspešne provere posle 22. Provereni Git identitet, prethodna odsustva, sadržaj, dozvole, marker i manifest.
- PASS oba profila zahtevaju intervenciju i očuvanje spoljne izolacije pri zameni inode-a brave ili neočekivanoj izmeni. Završni izlaz 0.

## Granice i naredne odluke
Vlasnik posebno odobrava prenos novog alata i posebno izolovani staging deploy bez punog backupa. Mora imenovati operatora, potvrditi odvojenost od produkcije, blokirati sve pisce i spoljne efekte, potvrditi bazu i HPOS bez migracija ili pokretanja WordPressa. Pri neizvesnom integritetu održati izolaciju. Ponovno otvaranje samo posle potvrde integriteta i zaštita uz odluku vlasnika.

Lokalno prilagođen report helper za putanju i numeraciju bez serverskih provera. Bez SSH, hPanela, stvarnih podataka, inventara, serverskih izmena, merge-a ili deploya. Production touched: NO
