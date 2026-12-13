# Codex Execution Report

- Task: Zadatak 2.72.4 — Privatnost CV dokumenata, priloga i privatnih poruka
- Task ID: 2.72.4
- Result: PARTIAL
- Recorded at (UTC): 2026-12-13T21:05:23Z
- Source branch: feature/task-2.72.4-private-files-messages
- Source HEAD: 00bebcf6ba0785192439a6a4653bca239615f3ef
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

## Rezultat
PARTIAL prema codex-tasks bbde0d32911e55a8a344c51d12350665da297d17. Lokalni paket je prošao. Puna integracija učitavanja kroz forme ostaje otvorena.

Grana feature/task-2.72.4-private-files-messages polazi od d70f8faefe0f8181585fc3cfcdf88feb94ce4225 na feature/task-2.72.3-account-access.
[Potvrđen udaljeni commit 00bebcf6ba0785192439a6a4653bca239615f3ef](https://github.com/vladimir-veljkovic-87/raspitajse-wp/commit/00bebcf6ba0785192439a6a4653bca239615f3ef).

- wp-content/mu-plugins/raspitajse-private.php proverava učesnike, vlasništvo i vezu sa objektom, odvaja skladište od javnog direktorijuma i vraća dokument uz private/no-store. Postojeće pokretanje razgovora ostaje u dodatku.
- tools/account/private.php proverava prava i bajtove dokumenata.
- tools/account/thread.php izvršava odvojene AJAX obrade razgovora.
- tools/account/run.sh povezuje ove testove sa prethodnim regresijama.

## Rezultati iz svežeg klona završnog SHA
Docker bez mreže, sintetički podaci, lokalni WordPress i privremena MariaDB, pošta presretnuta lokalno. Čisto Git stanje pre i posle.

| Uloga | Proverena radnja | Rezultat |
|---|---|---|
| Gost | Nema liste, preuzimanja ili izmene tuđeg razgovora | PASS |
| Kandidat 1 | Sopstveni CV, prijava, pripadajući razgovor i prilog, odbijen pogrešan kontekst poruke | PASS |
| Kandidat 2 | Odvojena lista, odbijeni tuđi CV, izbor dokumenta i pristup prvoj prepisci | PASS |
| Poslodavac 1 | Prilog prijave za svoj oglas, odbijen pogrešan objekat, pristup sopstvenom razgovoru | PASS |
| Poslodavac 2 | Odbijena tuđa prijava i poruka, aktivan paket daje CV uz kvotu, istekao odbijen | PASS |
| Administrator | Odbijen opšti pristup, namenska radnja za prijavu sa nonce i ovlašćenjem vraća očekivane bajtove | PASS |
| Učesnici | Izbor, odgovor i brisanje preko stvarnih obrada dodatka. Drugi razgovor ostaje. Potvrđeno brisanje odgovora u bazi | PASS |

Odbijanja proverena poređenjem postova i metapodataka, izlaza i broja presretnutih poruka. Prvi test brisanja imao je zastareo keš zbog testnog bootstrapa. Posle uključivanja invalidacije potvrđeno je stanje i direktno u testnoj bazi.
PASS za nedostupno skladište, ograničenje tipa i veličine, čitanje bajtova, odsustvo kopije na testiranim javnim lokacijama i neizmenjeno usmeravanje javne slike. PASS za 34 slučaja naloga, regresije pristupa iz 2.72.3, test-debug-privacy.php, praćenje prijava, privatna obaveštenja, PHP lint, bash -n i git diff --check.

## Preostali posao
Testovi koriste upload prefilter i WordPress sideload. Za prijavu je priprema fajla pozvana direktno. Događaj uspešne prijave e-poštom, prikaz teme, oznaka čitanja i deo konfiguracije su simulirani. Provereno je usmeravanje PDF keša, bez generisanja PDF-a.
Potrebno je povezati i proveriti kontrolu priloga u interfejsu poruka, stvarne multipart forme za CV i prijave, dozvoljene formate, preuzimanje preko HTTP, zaglavlja i javne slike. Potvrditi granicu skladišta RASPITAJSE_PRIVATE_DIR izvan svih javnih korena i aliasa. Server i CDN nisu provereni. Bez konfigurisanog skladišta preuzimanje se odbija. Nije spremno za deploy.

## Migracija i povratak
Stari statički URL-ovi nisu dokazano zaštićeni. Pre prelaska napraviti zaštićenu rezervnu kopiju i mapu vlasnika, prijava, razgovora i otisaka. Odvojiti javne slike, izdvojiti nejasne veze za pregled, kopirati privatne fajlove van javnih korena, potvrditi otiske i kontrolisane veze, zatim blokirati stare URL-ove i očistiti keš. Proveriti direktne i autorizovane zahteve. Pri neuspehu zaustaviti prelazak i vratiti prethodno mapiranje i podatke iz kopije uz zadržanu zabranu javnog čitanja. Nema promena stvarnih dokumenata.

Bez SSH, staginga, merge-a, deploya ili ponavljanja inventara. Otvoreni uslovi 2.71 ostaju. Korišćena privremena kopija codex-report.sh prilagođena lokalnoj putanji i trodelnom ID-u.
Production touched: NO
