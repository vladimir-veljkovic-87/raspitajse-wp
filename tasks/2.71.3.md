# Zadatak 2.71.3 — Osveži release na WordPress 7.1.5 i dodaj deterministički postdeploy verifier

Status: READY
Base branch: feature/task-2.70-transactional-staging-rollback
Base HEAD: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Staging marker / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Previous execution: 2.71.2 — FAIL: STALE_TASK_REVISION_EXECUTION, rollback verified
Production: FORBIDDEN
Risk class: AUTONOMOUS_SAFE
Mutation class: REPOSITORY_ONLY_RELEASE_REFRESH_AND_VERIFIER
Deployment: FORBIDDEN
Time budget: 75 minutes

## Cilj

Ne ponavljaj staging deploy sa postojećeg HEAD-a. Izveštaj 2.71.2 je dokazao da staging prestate koristi WordPress `7.1.5`, dok aktuelni release HEAD sadrži `7.1.2`. Ponovni deploy postojećeg HEAD-a bio bi core downgrade.

Napravi novu release granu koja:

1. osvežava kanonski WordPress core u repozitorijumu na zvanični paket `7.1.5`, byte-identično;
2. čuva sve prihvaćene product i rollback izmene;
3. dodaje repository-owned, deterministički, potpuno read-only postdeploy verifier;
4. offline regresijom zatvara dve greške iz 2.71.2: literalni `\n` u Communications manifest proveri i neispravno brojanje NUL-delimited changed fajlova.

Uspešan rezultat:

`PASS: WP_7_1_5_RELEASE_AND_POSTDEPLOY_VERIFIER_READY`

Ovaj zadatak je repository-only. SSH, staging filesystem, WordPress bootstrap, snapshot, deploy, restore, DB/cache i produkcija su zabranjeni.

## Obavezni kontekst

Pročitaj u celosti:

- `AGENTS.md`;
- `CODEX_WORKFLOW.md`;
- `CODEX_HOST_RESILIENCE.md`;
- `STAGING_MUTATION_POLICY.md`;
- `STAGING_DEFINITION_OF_DONE.md`;
- izveštaje 2.68.2, 2.69.2, 2.70, 2.71 i konačni 2.71.2 izveštaj na commitu `ba5bc67d535cb125afaef88e3d1b07d8d1f40ac6`;
- `deployment/deploy-staging.sh`;
- postojeće package i transactional rollback harness-e;
- `.gitattributes` i raniji official-core import postupak.

Potvrdi pre rada:

- remote base HEAD je tačno `2c0c70123af61fc539f61d3349fff369fe1cd9d5`;
- remote `staging` je `f6093c11d71ddc175ebf83fc69453c20aaca5239`;
- base working tree je čist;
- izveštaj 2.71.2 potvrđuje restore PASS za svih 33 ledger path-a, finalni marker PREVIOUS_SHA, slobodna oba locka i produkcijski pristup 0;
- immutable snapshot `f6093c11d71ddc175ebf83fc69453c20aaca5239--2c0c70123af61fc539f61d3349fff369fe1cd9d5` ostaje sačuvan i ne sme se koristiti, menjati ili brisati u ovom zadatku.

## Grana

Kreiraj:

`feature/task-2.71.3-wp-7.1.5-postdeploy-verifier`

tačno iz:

`2c0c70123af61fc539f61d3349fff369fe1cd9d5`

Ako grana već postoji lokalno ili remote, ne resetuj je i ne prepisuj. Pregledaj je i zaustavi se na neočekivanom sadržaju.

## Zvanični WordPress 7.1.5 paket

Koristi isključivo zvanični WordPress izvor i isti fail-closed postupak koji je uspešno korišćen u 2.68.2.

Dozvoljeno je mrežno preuzimanje samo potrebnih javnih WordPress release/checksum resursa. Ne koristi mirror, staging kao izvor bajtova niti vendor cache kao autoritet.

Pre importa:

- potvrdi da zvanični release `7.1.5` postoji;
- preuzmi zvaničnu arhivu kontrolisano i sačuvaj je do završetka svih dokaza;
- potvrdi dostupne zvanične checksum podatke;
- izračunaj i prijavi MD5, SHA-1 i SHA-256 arhive;
- potvrdi `$wp_version` i `$wp_db_version` direktno iz sadržaja arhive;
- odbij arhivu ako sadržaj, top-level struktura ili checksum ne odgovara zvaničnom izvoru.

Ne hardkoduj DB verziju iz pretpostavke. Autoritet je zvanični 7.1.5 sadržaj; u izveštaju uporedi je sa read-only dokazom iz 2.71.2 da je staging DB option bio `61833`.

Ne briši arhivu dok nisu završene working tree, index, commit i fresh-checkout byte-parity provere.

## Core import scope

Importuj kanonski core iz arhive u postojeći release scope:

- kompletan `wp-admin`;
- kompletan `wp-includes`;
- svih 15 kanonskih WordPress root fajlova koje koristi deploy skripta.

Ne importuj ili menjaj:

- `wp-config.php` ili konfiguraciju;
- `wp-content` iz zvaničnog paketa;
- user uploads, cache ili server-control fajlove;
- product/plugin/theme kod koji nije deo kanonskog core scope-a.

Ukloni iz kanonskih tree rootova fajlove koji ne postoje u zvaničnom 7.1.5 inventaru i dodaj nove koji postoje. Import mora biti byte-identičan arhivi, uključujući line endings.

`.gitattributes` menjaj samo ako je neophodno da Git sačuva zvanične bajtove. Svaki novi atribut mora biti minimalan, path-specific i dokazan fresh-checkout poređenjem.

Dokumentuj tačan delta 7.1.2 → 7.1.5: added, modified i deleted kanonske fajlove. Ne oslanjaj se samo na broj fajlova.

## Repository-owned postdeploy verifier

Dodaj fokusirani executable verifier, preferirano:

`deployment/verify-staging-release.sh`

i njegov offline harness pod:

`deployment/tests/verify-staging-release-harness.sh`

Verifier mora biti potpuno read-only. Ne sme menjati runtime, marker, manifest, Git checkout, DB, cache ili snapshot. Ne sme bootstrapovati WordPress i ne sme otvarati mrežni transport.

Interfejs mora biti eksplicitan i dokumentovan. Mora primati ili bezbedno izvesti tačne:

- release branch;
- PREVIOUS_SHA;
- HEAD_SHA;
- repository root;
- staging target root;
- marker;
- Communications manifest.

Mora fail-closed potvrditi najmanje:

1. expected staging target realpath i zabranu symlinkova;
2. clean repository checkout na exact HEAD_SHA i remote branch parity;
3. marker je regularan non-symlink i sadrži HEAD_SHA;
4. Communications source/runtime tree hash parity;
5. Communications manifest ima tačno tri LF-terminated linije: `format=1`, exact commit i exact tree SHA-256;
6. sva tri package tree root-a su byte/inventory-identična source HEAD-u, uključujući missing i extra fajlove;
7. svih 15 core root fajlova je byte-identično source HEAD-u;
8. source i runtime core verzija odgovaraju zvaničnom 7.1.5 release-u;
9. WPForms tree odgovara exact HEAD-u;
10. svaki changed/deleted owned allowlisted path iz PREVIOUS_SHA..HEAD_SHA ima očekivano runtime stanje;
11. retired-plugin pravila odgovaraju deploy planu;
12. verifier nije promenio nijedan proveravani fajl.

Verifier mora emitovati jednoznačan machine-readable ili stabilan line-oriented rezultat i na uspehu završiti porukom oblika:

`PASS verify-staging-release <PREVIOUS_SHA>--<HEAD_SHA>`

## Obavezna ispravka dve lažne provere

Communications očekivani sadržaj konstruiši stvarnim LF bajtovima, na primer bezbednim `printf`/byte poređenjem. Literalni backslash + `n` mora biti negativan test i mora pasti.

Changed/deleted Git diff parsiraj NUL-safe. Ne pretvaraj NUL-delimited tok u shell string i ne broji ga običnim line parserom. Koristi `-z` uz NUL-aware čitanje ili ekvivalentnu proverenu implementaciju.

Harness mora eksplicitno dokazati:

- validan troredni LF manifest prolazi;
- literalni `\n` manifest pada;
- nedostajući završni newline pada ako format zahteva završni LF;
- promenjeni fajlovi daju tačan nenulti count;
- putanje sa razmacima, tabom i newline znakom ne kvare parser;
- deleted path se proverava kao odsutan;
- empty diff daje tačno nulu bez parser greške.

## Offline harness i negativni testovi

Koristi samo task-private fixture rootove. Ne pominji ili pristupaj realnom staging putu tokom testa.

Pokreni verifier harness najmanje dva puta iz svežih fixture rootova i dokaži:

- happy path;
- wrong marker;
- unsafe/symlink target, marker ili manifest;
- wrong manifest commit/hash/format;
- literalni `\n` regression;
- Communications source/runtime mismatch;
- package missing/extra/changed file;
- core root mismatch;
- wrong core version;
- WPForms mismatch;
- changed owned file mismatch;
- deleted path ponovo prisutan;
- retired root mismatch;
- dirty/wrong checkout;
- verifier read-only fingerprint pre/post identičan;
- task-private cleanup.

Testovi ne smeju koristiti mrežu nakon pripreme zvanične arhive/zavisnosti. Docker je dozvoljen uz isključenu mrežu za test fazu.

## Regresije

Obavezno pokreni:

- `git diff --check`;
- `bash -n` za svaki promenjeni shell fajl;
- `shellcheck` samo ako je već instaliran;
- novi verifier harness dva puta;
- immutable package snapshot harness dva puta;
- transactional release rollback harness dva puta;
- stacked 2.67 product journey harness dva puta;
- fokusirane 2.63–2.66 product harness-e;
- PHP lint svih cumulative product PHP fajlova i svih promenjenih/importovanih core PHP fajlova.

Potvrdi da su svi fajlovi van dozvoljenog scope-a byte-identični base HEAD-u.

## Byte-parity gate

Pre commita i posle commita dokaži za ceo kanonski core inventar:

- arhiva = working tree;
- arhiva = index;
- arhiva = commit;
- arhiva = fresh checkout exact final commita;
- nema missing ili extra kanonskog fajla;
- line endings i raw bytes su identični.

Verifier i harness moraju takođe biti prisutni i testirani iz fresh checkouta finalnog commita.

## Dozvoljeni repository scope

U odnosu na base HEAD smeju se menjati samo:

- kanonski WordPress core scope definisan iznad;
- `.gitattributes`, samo ako je dokazano neophodno;
- `deployment/verify-staging-release.sh`;
- `deployment/tests/verify-staging-release-harness.sh`;
- minimalne fokusirane izmene postojećih deployment test helpera samo ako su neophodne za deljenje read-only verifier logike.

Ne menjaj product ponašanje, Communications, Commerce, MU zaštite, temu, vendor pluginove, deploy/restore semantiku ili postojeći immutable snapshot format.

## Commit i push

Tek kada svi gate-ovi prođu:

- napravi fokusiran commit ili jasno mali niz fokusiranih commitova;
- pushuj samo `feature/task-2.71.3-wp-7.1.5-postdeploy-verifier`;
- bez force-pusha;
- potvrdi remote HEAD jednak lokalnom;
- potvrdi base HEAD je predak;
- potvrdi finalni scope tačno odgovara ovom zadatku;
- potvrdi working tree čist.

Ne menjaj, mergeuj ili pomeraj `staging`, `main`, prethodne release grane ili `codex-tasks`.

## Nulta staging mutacija

Zadatak mora završiti sa:

- SSH invocations: `0`;
- WordPress bootstraps: `0`;
- snapshot invocations: `0`;
- deploy invocations: `0`;
- restore invocations: `0`;
- staging filesystem/DB/cache changes: `0`;
- production access: `0`.

Postojeći 2.71.2 snapshot ostaje netaknut. Ne briši ga, ne preimenuj ga i ne pokušavaj reuse.

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.3 — Osveži release na WordPress 7.1.5 i dodaj deterministički postdeploy verifier`

Izveštaj mora sadržati:

- branch i exact remote HEAD;
- base HEAD i ancestor dokaz;
- zvanični download/checksum izvor;
- MD5, SHA-1 i SHA-256 arhive;
- verziju i DB verziju iz zvaničnog sadržaja;
- tačan added/modified/deleted core delta;
- kompletan byte-parity dokaz kroz archive/working tree/index/commit/fresh checkout;
- verifier interfejs i read-only scope;
- rezultate oba harness prolaza, posebno LF i NUL parser regresije;
- sve snapshot/product/PHP regresije;
- nulta staging mutacija;
- Deploy: `NO`;
- Production access: `0`;
- `Production touched: NO`.

## Sledeći zadatak — samo definisati

Samo ako 2.71.3 završi PASS, preporuči:

`Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy`

2.71.4 mora koristiti novi HEAD, novi immutable PREVIOUS_SHA--HEAD_SHA snapshot ključ, jedan neprekinut SSH proces za oba locka i celu transakciju, novi repository-owned verifier i rollback na bilo koji neuspeh. Stari 2.71.2 snapshot ostaje netaknut.

Ne izvršavaj 2.71.4 sada. Posle potvrđene objave konačnog izveštaja — STOP.
