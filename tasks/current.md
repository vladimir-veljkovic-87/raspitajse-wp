# Zadatak 2.75.11 — Priprema staging deploya bez punog backupa

Ova revizija zamenjuje 8cc28eb3. Vlasnik odustaje od pune kopije staginga i probe vraćanja podataka. Evidentiraj WAIVED_BY_OWNER, bez tvrdnje o izvršenom backupu. Ne kopiraj bazu, uploads ni privatne priloge. Odluka ne odobrava brisanje podataka ili deploy.

Izvrši lokalno na zasebnoj pomoćnoj grani od bf00de9681479558daf05e035d6f7383bb9b7616. Pročitaj izveštaj 2.75.10 i deployment/SUPERVISOR-2758.md. Ne menjaj kandidata 4340255ac3909ee3f3f83de864244e881c87f09c ni postojeće serverske skripte.

1. Pripremi zasebnu staging-only varijantu supervisora za fiksni par 8bba193a0c81813dc9d4c022f0fbe2b05f9640da → navedeni kandidat. Zahtevaj eksplicitno odobrenje izolovanog staging deploya bez punog backupa. Ne koristi postojeći argument potvrdnog backupa. Očuvaj originalni postupak i sve ostale zaštite, uključujući identitet staginga, lockove, proveru otisaka, ograničenje na 22 putanje, dozvole i automatski povratak izmenjenog koda. Ograničeni snimak tih putanja služi samo za povratak koda. Nema garancije povratka baze i podataka.
2. Dopuni uputstvo za budući termin sa izolacijom svih pisaca i spoljnih efekata, potvrdom odvojenosti od produkcije, DB/HPOS proverama i pravilima za prekid i ponovno otvaranje. Navedi šta tačno mora uraditi vlasnik. Ne dozvoli migracije ili pokretanje WordPressa u okviru prenosa.
3. Lokalno testiraj odbijanje bez odobrenja, pogrešnu metu i SHA, neuspeh zaključavanja, uspešan prenos 22/22 i rollback pri grešci u izolovanim probama. Ponovi regresije originala. Objavi pomoćnu granu i sanitizovan izveštaj na codex-reports sa reports/latest.md, potvrđenim commitom i SHA-256 novog alata. PASS samo za lokalnu pripremu.

Bez SSH, hPanela, stvarnih podataka, backupa, deploya, merge-a i produkcije. Ne ponavljaj inventar. Za kasniji prenos alata i deploy potrebno je posebno odobrenje vlasnika.