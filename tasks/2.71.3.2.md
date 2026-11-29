# Zadatak 2.71.3.2 — Dodaj ripgrep u offline test sliku i završi release 2.71.3

Status: READY
Supersedes blocked execution: 2.71.3.1 — PARTIAL: ADDITIONAL_TEST_DEPENDENCY_REQUIRED — ripgrep
Base branch: feature/task-2.70-transactional-staging-rollback
Base HEAD: 2c0c70123af61fc539f61d3349fff369fe1cd9d5
Staging marker / PREVIOUS_SHA: f6093c11d71ddc175ebf83fc69453c20aaca5239
Production: FORBIDDEN
Risk class: AUTONOMOUS_SAFE
Mutation class: REPOSITORY_ONLY_RELEASE_REFRESH_WITH_PINNED_TEST_DEPENDENCIES
Deployment: FORBIDDEN
Time budget: 90 minutes

## Cilj

Dodaj jedini dokazano nedostajući harness dependency, Debian paket `ripgrep`, u disposable PHP test sliku i zatim izvrši kompletan Zadatak 2.71.3 bez staging ili produkcijskih mutacija.

Uspešan rezultat:

`PASS: WP_7_1_5_RELEASE_AND_POSTDEPLOY_VERIFIER_READY`

Ovaj dokument menja samo odobrenu package listu iz 2.71.3.1. Svi ostali zahtevi iz `tasks/2.71.3.md` i `tasks/2.71.3.1.md` ostaju obavezni.

## Obavezni kontekst

Pročitaj u celosti:

- `tasks/2.71.3.md`;
- `tasks/2.71.3.1.md`;
- `reports/20261129T142242Z-zadatak-2_71_3.md`;
- `reports/20261129T144008Z-zadatak-2_71_3_1.md`;
- sve ostale dokumente i izveštaje koje ta dva zadatka zahtevaju.

Potvrdi pre rada:

- base i remote reference su nepromenjeni;
- source working tree je čist na exact base HEAD-u;
- propisana feature grana i dalje ne postoji lokalno ni remote;
- prethodni pokušaji nisu napravili implementaciju, WordPress import, commit, push, SSH poziv ili staging mutaciju;
- zvanična PHP bazna slika ima RepoDigest `docker.io/library/php@sha256:ab657f49471efd8ec265ce14ee20a855e19aee3f3ed3c55910528dab9fa3ffd8`;
- postojeći derived cache, ako se koristi, odgovara prijavljenom image ID-u `sha256:fb15e161c4b965605e2871bbc5e20ab2192c727356a3066beffcd6541b5e1137` i nije pokrenut.

Ako bilo šta odstupa, ne veruj cache-u; ponovo izgradi disposable sliku iz exact zvaničnog RepoDigest-a. Ne menjaj host.

## Jedino novo odobrenje

Pored pet već odobrenih Debian paketa iz 2.71.3.1, izričito je dozvoljen još samo:

- `ripgrep` iz standardnog Debian Bookworm repozitorijuma pod `deb.debian.org`.

Finalna eksplicitna package lista je:

- `git`;
- `rsync`;
- `python3`;
- `unzip`;
- `ca-certificates`;
- `ripgrep`.

Normalne zavisnosti koje Debian `apt` automatski razreši za ove pakete su dozvoljene. Nije dozvoljen nijedan sedmi eksplicitni paket.

Zabranjeni ostaju third-party izvori, Composer/Packagist, host instalacije, curl-pipe-shell, dodatne PHP ekstenzije, baza, web server, Node i cron servis.

## Preflight dependency inventory

Pre build-a statički pregledaj obavezne postojeće harness-e i novi planirani verifier harness. Potvrdi da van standardnih coreutils/findutils alata zahtevaju samo:

- Bash;
- PHP CLI;
- Git;
- rsync;
- Python 3;
- unzip;
- `rg`;
- standardne alate već prisutne u Debian/PHP base slici (`grep`, `sed`, `awk`, `find`, `xargs`, `cmp`, `sha256sum`, `mktemp`, `flock`).

Ako je pre početka implementacije dokazano potreban još jedan nestandardni alat, završi `BLOCKED: ADDITIONAL_TEST_DEPENDENCY_REQUIRED` bez instalacije i bez izmene source-a.

Ne menjaj postojeći harness samo da bi sakrio ili zaobišao dependency.

## Disposable test slika

Koristi task-private build context van repozitorijuma.

- Baziraj se na exact zvaničnom RepoDigest-u iznad.
- Instaliraj samo finalnu eksplicitnu package listu.
- Zabeleži novi derived image ID, `rg --version`, PHP/Git/rsync/Python verzije i package verziju `ripgrep`.
- Ne menjaj Windows/WSL host package manager, PATH, sistemski PHP ili Docker daemon konfiguraciju.
- Ukloni build context nakon provere.

## Mrežna izolacija

Mreža je dozvoljena samo za:

- zvaničnu PHP sliku ako exact digest nije lokalno dostupan;
- Debian `apt-get update/install` za odobrenu listu;
- zvanične WordPress 7.1.5 archive/checksum resurse.

Svi lint, harness, byte-parity, commit i fresh-checkout testovi moraju se izvršiti u containeru sa `--network none`.

Pre testova ponovo dokaži:

- nema default route;
- DNS probe pada;
- HTTP probe pada;
- `command -v rg` uspeva;
- `rg --version` odgovara instaliranom Debian paketu.

Mrežu ne uključuj ponovo tokom test faze.

## Izvršenje kompletnog release zadatka

Posle dependency preflighta izvrši ceo 2.71.3 od početka, bez preskakanja:

1. kreiraj propisanu feature granu tačno iz base HEAD-a;
2. preuzmi i verifikuj zvanični WordPress 7.1.5 paket;
3. importuj kanonski core byte-identično;
4. implementiraj potpuno read-only repository-owned postdeploy verifier;
5. implementiraj LF/literalni-`\n` i NUL-safe parser regresije;
6. pokreni novi verifier harness dva puta;
7. pokreni oba postojeća snapshot/rollback harness-a dva puta;
8. pokreni stacked i fokusirane product harness-e;
9. izvrši PHP lint, diff/syntax i fresh-checkout gate-ove;
10. dokaži archive/working-tree/index/commit/fresh-checkout byte parity;
11. pushuj samo propisanu feature granu;
12. objavi tačno jedan konačni izveštaj.

Ne koristi PARTIAL izveštaje kao zamenu za testove. Ne pristupaj staging serveru.

## Cleanup i stanje

Na kraju:

- svi test containere moraju biti uklonjeni;
- task-private build context, WordPress arhiva i fresh checkout ukloni tek posle svih dokaza;
- derived image može ostati samo kao lokalni cache;
- repository working tree mora biti čist na finalnom commitu;
- postojeći staging immutable snapshot ostaje netaknut i neinspektovan.

## Nulta staging mutacija

Obavezno:

- SSH invocations: `0`;
- WordPress bootstraps: `0`;
- snapshot/deploy/restore invocations: `0/0/0`;
- staging filesystem/DB/cache changes: `0`;
- production access: `0`.

## Izveštaj

Objavi tačno jedan konačni izveštaj:

`Zadatak 2.71.3.2 — Dodaj ripgrep u offline test sliku i završi release 2.71.3`

Izveštaj mora sadržati sve stavke iz 2.71.3 i 2.71.3.1, plus:

- finalni dependency inventory;
- `ripgrep` package i tool verziju;
- exact base RepoDigest i novi derived image ID;
- offline probe rezultate;
- rezultate svih harness-a i byte-parity gate-ova;
- remote feature HEAD i clean working tree;
- Deploy: `NO`;
- Production access: `0`;
- `Production touched: NO`.

## Sledeći zadatak — samo definisati

Samo ako 2.71.3.2 završi PASS, preporuči:

`Zadatak 2.71.4 — Fresh-key single-process transactional staging deploy`

Ne izvršavaj 2.71.4 sada. Posle potvrđene objave konačnog izveštaja — STOP.
