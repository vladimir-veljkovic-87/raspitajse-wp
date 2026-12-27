# Alati → Zakazani poslovi

Pristup ima samo korisnik sa ovlašćenjem manage_options. Vremena su u prikazanoj zoni sajta. Redovi prikazuju stvarne WP-Cron termine i najnovije rezultate koje je dodatak primio preko tri postojeća observation hooka. Staging alat tools/raspitajse-staging-owned-cron-guard.php koristi iste zbirne rezultate za praćenje napretka. Njegov rad nije menjan.

- **Nedostaje satni raspored** — proverite aktivaciju dodatka i registraciju događaja. Nastavak Job Alerts je jednokratan i normalno nema termin kada je serija završena.
- **Termin kasni više od 15 minuta** — proverite da li hosting poziva WP-Cron. Za satne poslove prag bez prolaza je 60 minuta plus 15 minuta tolerancije. Ako je termin u budućnosti, a nema prolaza više od 75 minuta, proverite prekide izvršavanja i upis dijagnostike.
- **Nema dokaza o izvršenju** — sačekajte prvi predviđeni prolaz. Ako izostane, proverite izvršavanje i dostupnost baze. Budući termin nije potvrda uspeha.
- **Uspešno bez dospelih stavki** — posao je završio proveru. Nema potrebe za ručnim slanjem.
- **Preskok zbog zaključavanja** — sačekajte da drugi proces završi. Ako se ponavlja, proverite preklapanje radnika. Ne brišite zaključavanje ručno.
- **Greška pri obradi** — pogledajte brojače i poslednji uspeh. Proverite dostupnost baze, mapiranje poslodavca i SMTP dijagnostiku bez izlaganja podataka. Kod konačnog neuspeha eskalirajte operateru.
- **Preostale stavke bez zakazanog nastavka** — proverite ograničenja izvršavanja i sledeći redovni prolaz. Selektivni runner može namerno izostaviti nastavak.

Prihvatanje znači pozitivan rezultat transporta, bez potvrde dostave u sanduče. Ako aplikacija izgubi odgovor posle prihvatanja, ishod može ostati nepoznat. Ne šaljite ručno duplikat. Pregled ne pokreće ni popravlja poslove. Redovi obuhvataju i direktne pozive evaluatora. Nastavak se prepoznaje po aktivnom hooku, bez čuvanja argumenata. Četiri neautoloadovana JSON zapisa čuvaju samo poslednji prolaz i vreme uspeha. Posle četiri neuspešna konkurentna pokušaja upisa nadzor odustaje bez prekida posla.

## Lokalna provera

PowerShell, čisto stablo i postojeća Docker slika. Oba procesa moraju završiti kodom 0.

```powershell
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 3199a490 HEAD; bash -n tools/mail/run.sh; for f in tools/mail/*.php wp-content/plugins/raspitajse-communications/includes/class-scheduler-health.php wp-content/plugins/raspitajse-communications/raspitajse-communications.php wp-content/themes/superio-child/functions.php; do php -l "$f"; done; python3 -c "import ast; ast.parse(open(\"tools/mail/test.py\").read())"; bash tools/mail/run.sh; test -z "$(git status --porcelain)"'
$sha=git rev-parse HEAD
if(git status --porcelain){throw 'Dirty'}
docker run --rm --network none --mount "type=bind,source=$PWD,target=/repo,readonly" -e "EXPECTED=$sha" -w /fresh raspitajse-data-readiness-2715 bash -c 'set -eu; git config --global --add safe.directory /repo; git clone -q --shared /repo /fresh; test "$(git rev-parse HEAD)" = "$EXPECTED"; git diff --check 3199a490 HEAD; bash tools/account/run.sh >/tmp/reg 2>&1 || { grep  "^FAIL" /tmp/reg | cut -c1-40; exit 1; }; grep -c  "^PASS" /tmp/reg; echo PASS-account; test -z "$(git status --porcelain)"'
```

| Provera | Očekivano | Izmereno |
|---|---|---|
| Job Alerts redovni / nastavak | 20 / 1 obrađen | 20 / 1 |
| Podsetnici / istek kroz lokalni cron | 2 prihvaćena / 1 istek | 2 / 1 |
| Administrator / gost, kandidat, poslodavac | pristup / tri odbijanja | prikaz / 3 × 403 |
| Prvi prikaz | 4 reda bez dokaza | 4 |
| Simulirani raspored | nedostaje, kasni, zastareo rezultat | sva tri upozorenja |
| Simulirani ishodi | prazan, zaključan, greška, oporavak | sva četiri prepoznata |
| Istovremeni upis | novija greška i raniji uspeh | oba sačuvana |
| 60 privatnih ulaza | jedan zapis ispod 512 bajtova bez privatnih polja | potvrđeno |
| Prikaz | bez SQL upisa, poziva poslova i promena termina | 0 / 0 / 0 |
| Nadzor wp_mail / SMTP / prihvaćeno | 0 / 0 / 0 | 0 / 0 / 0 |

Test poziva WordPress administrativni callback direktno pod stvarnim ulogama. Koristi privremenu MariaDB, sintetičke podatke, lokalni STARTTLS i Docker bez mreže. Serija 2.74 pokriva lokalni transport, Job Alerts, istek, obnovu i podsetnike. Hosting raspored, stvarni prijem poruka i ponašanje na udaljenom serveru ostaju neprovereni.
