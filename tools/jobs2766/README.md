# 2.76.6 — lokalna pretraga

PHP 8.3 sa mbstring. Iz korena pokrenuti `php tools/jobs2766/pure.php` bez WP-a.
Search.php određuje kriterijume, vidljivost i granice strane. JobReader vraća Page.
Adapter mora dati jedinstvene redove po opadajućem paru (lokalni datum objave, ID).
Tri pripremljena upita po grupi od najviše 32 oglasa, plus katalog i provera detalja.
Doslovni mb_stripos u PHP-u čuva dijakritiku čak i pri neosetljivoj kolaciji baze.
Ukupan broj traži prolaz kroz sve kandidate. Pre većeg javnog skupa izmeriti vreme.
U toku paralelnih promena ovo nije transakcioni snimak. Samo lokalna proba.

## Postupak na Windows računaru

Koristiti isključivo projekat iz 2.76.3 sa sintetičkim podacima 2.76.4.
Pokrenuti iz čistog worktree-a. Završiti uređivanje, proveriti target.ps1 i Confirm-Idle,
napraviti novi Backup.ps1 iz instaliranog paketa 2.76.3. Ne menjati radne volumene.
Za probu koristiti tools/demo2764/trial.ps1 -Folder sa privatnim backupom.
Sačekati /tmp/trial764 i koristiti dobijeno ime kontejnera kao $trial.
Sve relativne komande ispod kreću iz korena u zasebnoj PowerShell sesiji
(pomoćne skripte mogu promeniti trenutni direktorijum).

```powershell
./tools/jobs2766/apply.ps1 $trial enable
./tools/jobs2766/apply.ps1 $trial test
Get-Content -Raw tools/jobs2766/probe.py | docker exec -i $trial python3 - $pageId on
./tools/jobs2766/apply.ps1 $trial disable
Get-Content -Raw tools/jobs2766/probe.py | docker exec -i $trial python3 - $pageId off
./tools/jobs2766/apply.ps1 $trial enable
```

$pageId je broj iz PAGE. Test graničnih primera menja samo novu probnu kopiju,
jednom po obnovi. Provera 503 uklanja taksonomiju samo iz memorije CLI procesa.
Ukloniti isključivo sopstvenu probu preko tools/demo2764/remove-trial.ps1 -Tag $trial.

Posle uspeha i ponovne provere mirovanja koristiti
`./tools/jobs2766/apply.ps1 rs2763-web-1 enable`. Ne prepisivati različite fajlove.
Stranica čuva link ka arhivi. Dodatak prikazuje kratki kod samo za njenu lokalnu rutu
i dodaje link u navigaciju pri prikazivanju početne. Povratak istom komandom sa
`disable` deaktivira dodatak, uklanja dinamički link i ostavlja dostupnu stranicu
sa vezom ka /?post_type=job_listing. Fajlovi i ID ostaju za ponovnu aktivaciju.
Nema brisanja ili zamene postojeće početne.

Pokrenuti `node tools/jobs2766/browser.cjs` sa Chrome i playwright-core 1.55.0 u NODE_PATH.
Ponoviti nakon Stop.ps1 i Start.ps1 -NoBrowser iz originalnog paketa.
Test očekuje neizmenjen skup i važeće datume iz 2.76.4. Pre objave pregledati snimke.
Za javnu primenu vlasnik tek odlučuje o naslovu, tačnoj lokaciji i prioritetu istaknutih.
