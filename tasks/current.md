# Zadatak 2.71.3.1 — Dozvoli kontrolisanu PHP test sliku i završi release 2.71.3

Status: READY
Supersedes blocked execution: 2.71.3 — PARTIAL: REQUIRED_OFFLINE_PHP_UNAVAILABLE_WITHIN_NETWORK_ALLOWLIST
Base branch: feature/task-2.70-transactional-staging-rollback
Base HEAD: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Staging marker / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Production: FORBIDDEN
Risk class: AUTONOMOUS_SAFE
Mutation class: REPOSITORY_ONLY_RELEASE_REFRESH_WITH_CONTROLLED_DEPENDENCY_PREPARATION
Deployment: FORBIDDEN
Time budget: 90 minutes

## Cilj

Otkloni jedinu blokadu iz prethodnog pokušaja: pripremi jednokratno, kontrolisano PHP CLI test okruženje iz zvaničnih izvora, zatim sa isključenom mrežom izvrši ceo Zadatak 2.71.3.

Uspešan rezultat ostaje:

`PASS: WP_7_1_5_RELEASE_AND_POSTDEPLOY_VERIFIER_READY`

Ovaj dokument menja samo dependency/network allowlist iz 2.71.3. Svi ostali zahtevi, scope, branch, byte-parity gate-ovi, verifier, harness-i, commit/push i reporting pravila iz `tasks/2.71.3.md` ostaju obavezni.

## Obavezni kontekst

Pročitaj u celosti:

- `tasks/2.71.3.md`;
- konačni PARTIAL izveštaj `reports/20261129T142242Z-zadatak-2_71_3.md`;
- sva dokumenta i ranije izveštaje koje zahteva 2.71.3.

Potvrdi da:

- nema lokalne ili remote grane `feature/task-2.71.3-wp-7.1.5-postdeploy-verifier` sa nepotvrđenim sadržajem;
- base HEAD i remote staging odgovaraju 2.71.3;
- base working tree je čist;
- prethodni pokušaj nije preuzeo arhivu, napravio implementaciju, commit, push, SSH poziv ili staging mutaciju.

Ako se stanje razlikuje, završi `BLOCKED: STATE_CHANGED_SINCE_2_71_3`.

## Izričito dozvoljeni izvori

Za pripremu disposable test okruženja izričito su dozvoljeni samo:

1. zvanična Docker Hub slika `docker.io/library/php:8.3-cli-bookworm`;
2. standardni Debian Bookworm repozitorijumi koje ta zvanična slika već koristi, ograničeni na `deb.debian.org` i `security.debian.org`;
3. zvanični WordPress release/checksum resursi pod `wordpress.org` i `api.wordpress.org` koje zahteva 2.71.3.

Zabranjeni su mirror-i, third-party PHP slike, Composer/Packagist, nasumični binary download, curl-pipe-shell, GitHub release binariji i instalacija paketa na Windows/WSL host.

## Kontrolisana priprema PHP okruženja

Koristi task-private direktorijum van repozitorijuma za privremeni Dockerfile i build context.

1. Pulluj `php:8.3-cli-bookworm` iz zvaničnog Docker Hub namespace-a.
2. Zabeleži resolved immutable RepoDigest, image ID i `php --version`.
3. Napravi lokalnu derived test sliku samo ako su dodatni alati potrebni.
4. U derived slici preko standardnog `apt-get` instaliraj samo minimalni skup:
   - `git`;
   - `rsync`;
   - `python3`;
   - `unzip`;
   - `ca-certificates`.
5. Ne instaliraj web server, bazu, Composer, Node, cron servis ili dodatne PHP ekstenzije osim ako već postoje u zvaničnoj CLI slici.
6. Zabeleži tačne verzije PHP-a, Git-a, rsync-a i Python-a.
7. Ne menjaj host package manager, PATH, sistemski PHP ili Docker daemon konfiguraciju.

Ako minimalni alat nedostaje tokom testova, ne proširuj paket listu samostalno. Završni rezultat je `BLOCKED: ADDITIONAL_TEST_DEPENDENCY_REQUIRED` uz naziv alata, bez instalacije.

## Mrežna izolacija

Mreža je dozvoljena samo tokom:

- pull-a zvanične PHP slike;
- `apt-get update/install` minimalnog odobrenog skupa u disposable build fazi;
- zvaničnog WordPress 7.1.5 archive/checksum preuzimanja.

Posle pripreme:

- pokreni svaki test container sa `--network none`, ili ekvivalentno dokazano bez mrežnog interfejsa;
- pre prvog testa dokaži da container nema default route i da kontrolisani DNS/HTTP probe ne uspeva;
- ne uključuj mrežu ponovo za test, lint, byte-parity ili fresh-checkout fazu;
- testovi ne smeju koristiti staging, produkciju ili spoljne servise.

Svi source/archive materijali potrebni testovima moraju biti pripremljeni pre isključenja mreže.

## Integritet zvanične slike i paketa

U izveštaju navedi:

- puni RepoDigest zvanične PHP slike;
- image ID derived slike;
- bazni Debian release;
- minimalni instalirani package inventory i verzije;
- činjenicu da host nije menjan;
- dokaz da su svi obavezni testovi izvršeni sa `--network none`.

Ne objavljuj kompletan environment dump, tokene, Docker kredencijale ili druge tajne.

## Izvršenje originalnog zadatka

Posle pripreme izvrši ceo `tasks/2.71.3.md` od početka, bez preskakanja:

- kreiraj propisanu feature granu tačno iz base HEAD-a;
- preuzmi i verifikuj zvanični WordPress 7.1.5 paket;
- importuj kompletan kanonski core scope byte-identično;
- dodaj repository-owned read-only postdeploy verifier;
- dodaj harness koji zatvara stvarni-LF/literalni-`\n` i NUL-parser regresije;
- pokreni sve propisane snapshot, rollback, product, lint i fresh-checkout testove;
- dokaži archive/working-tree/index/commit/fresh-checkout parity;
- pushuj samo propisanu feature granu;
- objavi tačno jedan konačni izveštaj.

Prethodni PARTIAL izveštaj ostaje istorijski dokaz i ne menja se.

## Cleanup

Na kraju:

- ukloni sve test containere;
- ukloni task-private build context i privremene checkout-e;
- ukloni WordPress arhivu tek posle svih byte-parity dokaza;
- derived/cache image može ostati samo kao lokalni Docker cache, bez pokrenutog containera;
- potvrdi čist repository working tree na finalnom commitu.

Ne diraj postojeći staging immutable snapshot iz 2.71.2.

## Nulta staging mutacija

Zadatak mora završiti sa:

- SSH invocations: `0`;
- WordPress bootstraps: `0`;
- snapshot/deploy/restore invocations: `0/0/0`;
- staging filesystem/DB/cache changes: `0`;
- production access: `0`.

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.3.1 — Dozvoli kontrolisanu PHP test sliku i završi release 2.71.3`

Izveštaj mora sadržati sve stavke iz 2.71.3, plus:

- official PHP image RepoDigest i derived image ID;
- minimalni package inventory i verzije;
- offline/no-default-route dokaz;
- potvrdu da host nije menjan;
- rezultate svih testova iz network-disabled containera;
- remote feature HEAD i clean tree;
- Deploy: `NO`;
- Production access: `0`;
- `Production touched: NO`.

## Sledeći zadatak — samo definisati

Samo ako 2.71.3.1 završi PASS, preporuči:

`Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy`

Ne izvršavaj 2.71.4 sada. Posle potvrđene objave konačnog izveštaja — STOP.
