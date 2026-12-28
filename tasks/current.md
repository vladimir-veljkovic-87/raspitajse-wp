# Zadatak 2.75.6 — Potvrda povratka na Hostingeru i neprekidnog zaključavanja

Pročitaj izveštaj 20261228T095613Z-zadatak-2_75_5.md na codex-reports i deployment/DRILL-2755.md. U vladimir-veljkovic-87/raspitajse-wp kreni sa feature/task-2.75.5-recovery-drill na 49af0d8bee627ca42b4603b9a6421f376674b068. Za pomoćni kod koristi feature/task-2.75.6-recovery-locks. Fiksni par changed je 8bba193a0c81813dc9d4c022f0fbe2b05f9640da → 4340255ac3909ee3f3f83de864244e881c87f09c. Ne menjaj kandidata.

## Cilj i lokalni deo

1. Sačuvaj ispravku čitanja Git razlike bez /dev/fd. Proveri paket iz 49af0d8b lokalno bez Pythona i /dev/fd. Prethodni uspešni lokalni paket imao je SHA-256 f63c08ba94be27631c5615ed3cfdbb39b27c3393a445a56954cd442d428703f9. Ako se arhiva ponovo pravi, proveri raspakovani sadržaj prema fiksnom izvoru i dokumentuj razliku zbog metapodataka. Nikada ne koristi neispravni 35b32019.
2. U pomoćnom alatu implementiraj i testiraj nadzorni proces koji drži prvo runner pa runtime od snimanja do konačne verifikacije ili povratka. Reši samoblokiranje bez preskakanja provera. Nasleđeni deskriptori moraju odgovarati očekivanim regularnim fajlovima, vlasniku i inode-u i stvarno držati ekskluzivnu bravu. Sam broj deskriptora ili promenljiva okruženja nije dokaz. Sačuvaj postojeći samostalni režim. Oslobađaj obrnutim redom. Samo u privremenoj kopiji testiraj bezbedno ekskluzivno kreiranje odsutnog runtime locka i očuvanje postojećeg runner inode-a.
3. Dokaži odbijanje drugog procesa između faza, pogrešnih, zamenjenih ili zatvorenih deskriptora, symlinka i neplanirane izmene. Proveri bezbedan završetak pri grešci i mogućnost ponovnog ulaska posle završetka. Pokreni ciljane deployment regresije, bash -n i git diff --check iz čistog checkouta. Ne menjaj aktivni deploy mehanizam.

## Ograničena hosting proba

4. Uz potvrđen SSH profil, ključ, nalog i kanonske putanje proveri da su regularan marker i HEAD i dalje na očekivanom serverskom SHA. Ako identitet, izdvojenost prostora ili odsustvo aktivnog deploya nisu dovoljno potvrđeni, prekini serverski deo. Bez fetch-a u aktivnom repozitorijumu.
5. Za ovaj zadatak dozvoljen je jedan novi privatni privremeni direktorijum sa umask 077 na staging hostingu izvan svih web korena, repozitorijuma, korisničkih i release podataka. Samo unutar njega dozvoljeni su probni upisi i privatni testni lockovi. Primeni iste granice paketa i provere kao u 2.75.5, ograniči trajanje na 120 s po probi. Pripremi lokalno i verifikuj otiske pre izvršenja na hostu. U odvojenim poddirektorijumima proveri ispravljenu 2.75.5 i novu verziju sa neprekidnim zaključavanjem. Ako lokalna izmena nije spremna, ipak proveri ispravljenu 2.75.5. Samo sintetički Git identiteti, probni marker i odobreni javni kod. Bez poziva aktivne deploy skripte.
6. Potvrdi konkurenciju dva procesa, snapshot, prekid nakon 9/22 i povratak, zatim 22/22, verifikaciju, odbijanje neočekivane izmene i povratak. Nezavisno uporedi prethodne bajtove, dozvole, odsutne putanje, marker i manifest. Navedi simulacije. Proveri identitet i vlasništvo direktorijuma pre čišćenja, ukloni samo sopstvenu probu i potvrdi uklanjanje i nepromenjen aktivni HEAD i marker i pri neuspehu.

## Objava

Commituj i pushuj samo pomoćnu granu i proveri udaljeni SHA. Objavi sanitizovan datirani izveštaj 2.75.6 i identičan reports/latest.md na codex-reports. Odvoji lokalne rezultate, oba hosting testa i preostale uslove za stvarnu izolaciju. Za nedovršene dokaze prijavi PARTIAL. Ne ponavljaj inventar. Bez otvaranja stvarnih lockova za zaključavanje, promene aktivnog sajta, PHP-a na serveru, baze, privatnih dokumenata, stvarnog backupa, merge-a, deploya ili produkcije.
