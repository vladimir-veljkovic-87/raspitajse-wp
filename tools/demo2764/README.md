# 2.76.4 · lokalna demonstracija

Koristiti samo uz radnu kopiju 2.76.3 i Docker Desktop desktop-linux. Nema promena aplikacionih fajlova. Git grana sadrži alate i fiktivne podatke, bez baze, lozinki i priloga.

## Pregled
Pokrenite Start Raspitajse i Demo oglasi. Na početnoj stranici Pristup otvara obrazac za lozinku. Demo nalozi nudi vlasnika prvog oglasa, kandidata i drugog poslodavca. Koristite tri različita profila browsera. Lokalna prečica prikazuje korisničko ime i kopira početnu lozinku na najviše 45 sekundi. Ne objavljivati sadržaj clipboarda. Prvobitna prečica i nalozi ostaju za početni skup.

U Prijavama otvorite pregled i razgovor, ili izaberite Poruke. Pretraga i filter provereni su preko parametara arhive filter-title i filter-location[] (slug termina). Na početnoj nema direktnog linka do cele liste, a u testiranom prikazu liste nema vidljivog polja filter-title. Za novu prijavu izaberite oglas bez prijave i koristite samo probni PDF. Ne delite privatne profile ili dokumente.

## Granice i ponavljanje
Iz PowerShell-a u ovom folderu ./Apply.ps1 je pregled bez upisa. Pre prvog unosa zahteva tačno početno stanje te instalacije, obe slobodne kontrole uređivanja, originalne limite, identitet i izolaciju. Ne primenjivati na drugom projektu. Pre prvog upisa ./Apply.ps1 -Apply koristi Backup.ps1 i Restore-Test.ps1 iz 2.76.3 i privremeno gasi samo lokalni prolaz. Ne pokretati druge radnje istovremeno. Za već registrovan skup ne pokušava popravke ili upis. Izmene tekstova ostaju vlasniku. Ako je nepotpun ili je otkriven konflikt identiteta, zaustaviti se i prvo proveriti kopiju. Nikad automatski ne vraćati backup preko rada vlasnika.

Stabilni ključevi su u _rs764 na nalozima, profilima, oglasima i terminima. rs764_ids beleži veze i početne otiske oglasa. rs764_flow_1 i rs764_flow_2 beleže ID oglasa, vlasnika, kandidata, prijave, privatnog dokumenta, razgovora i odgovora. Datumi su relativni prema sačuvanom datumu prve inicijalizacije. Profili imaju tekstualne inicijale. Zarade su opisane u EUR u tekstu i lokalnom metapodatku umesto globalne valute sa pogrešnim simbolom. Smene, iskustvo i smeštaj su u opisima, lokacija, vrsta posla, zanimanje i rokovi koriste taksonomije i polja dodatka.

## Izdvojena proba
trial.ps1 -Folder sa putanjom do kopije pre unosa pravi nov označen kontejner i tri volumena. Koristiti samo ime te probe za docker exec. U kontejneru redom php /demo/seed.php interrupt (očekivani izlaz 75), php /demo/seed.php apply, python3 /demo/flow.py, bash /demo/verify.sh repeat i php /demo/seed.php cleanup. Poslednji korak proverava brisanje jednog neizmenjenog oglasa u praznoj sintetičkoj probi i očuvanje izmenjenog i povezanog oglasa. Nije opšti brisač. Ponovni check tada mora odbiti promenjeni zapis. remove-trial.ps1 -Tag uklanja samo sopstvenu probu po imenu i oznaci. Nema brisanja radnog skupa.

Za proveru browsera potreban je Chrome i lokalni playwright-core 1.55.0 dostupan Node-u. Pokrenuti node browser.cjs sa ID-em prvog demonstracionog oglasa iz izlaza FLOW 1 na ovoj instalaciji. Browser čita sintetičku lozinku samo u memoriji. Proba privatnosti proverava prijavu, naslov razgovora i obrazac vezan za konkretan ID. Drugi poslodavac ima sopstvenu, odvojenu prijavu i prepisku sa sličnim tekstom.
