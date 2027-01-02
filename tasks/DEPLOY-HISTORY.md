# Raspitajse — šta je već urađeno na Hostingeru

Stanje prema [izveštaju od 02.01.2027](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/2f4a5f2ef07547d17a36186b63cb8d0427c46345/reports/latest.md). Istorijski dokaz, bez ovlašćenja. Za svaki novi prenos utvrdi trenutno stanje. [Izvršni zadatak](DEPLOY.md) je nezavisan od tasks/current.md.

## Jednokratna migracija 2.75.12 i 2.76.11

- Hostinger Business i lokalni Docker. Staging ima sopstveni vhost i bazu, ali deli nalog i fizički je unutar produkcijskog stabla. Fiksni koren je $HOME/domains/raspitajse.com/public_html/public_html_stage. Ne premeštati koren niti dirati roditelja. Ne oslanjati se na dvosmislenu oznaku / u hPanelu.
- 2.75.12 je preneo 22 putanje od 8bba193a do 4340255a. Stari marker 4340255ac3909ee3f3f83de864244e881c87f09c ostao je i posle zamene. Ne koristiti ga kao osnovu za diff nove instalacije. Runner je premešten iz checkouta jer je stari menjao mtime pre zaključavanja. Poslednje stanje je uklonjen raspored */15, bez automatskog vraćanja.
- [Plan C1–E](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/fd671e8b3a39d72f9da09c8dcce8a86f1e2e6c96/reports/20270101T151512Z-zadatak-2_76.md). C1 i C1b su šifrovane kopije STARE instalacije. Obnova u lokalnom Dockeru bez mreže proverila je 31.263 fajla, 4.388 direktorijuma i 88 tabela. Odstupala su vremenska polja AIOSEO keša. Ključ je vezan za Windows profil, nezavisan oporavak nije potvrđen. Čuvati obe kopije. One ne pokrivaju kasnije promene nove instalacije.
- Prema izveštajima CDN i keševi su isključeni, automatizacija zaustavljena. Prazna CDN tabela, hPanel OFF i prisustvo drop-in fajla pojedinačno ne dokazuju efektivno stanje. Gašenje CDN-a može menjati DNS. Ne ponavljati te intervencije. Deljeni hosting nema potvrđenu nezavisnu blokadu mrežnog izlaza po sajtu.
- C3 je zamenio stablo pod neprekidnom zabranom 27512. Kandidat fc1edfb54c24fb7240ef904d1fb888a2e8744614, zatvoreni manifest fb1bc2984633978ab0c035457c8da4c5c846db1c7702fe1c99a32a07a5a37cd3. C3 alat cbead34c42f11a8f5e94bb7673b99409f38b89f3, D f15044e59cc2f8dd6e730fac6eb47d37adc544d0, [izvor alata](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/a5e07c2e405c4f8d525b8d1ed50654f05933688f). Razlikovati izvor aplikacije, alat, stvarni manifest i istorijski marker.
- D je prošao kroz CLI. Nova baza ima 12 tabela, posle inicijalizacije samo SELECT, INSERT, UPDATE, DELETE. Proverena su dva modula, administrator, početna, poslovi i 50 sintetičkih oglasa. Ne ponavljati seed, ne kreirati administratora niti širiti prava pri rutinskom deployu.
- E ostaje zatvoren. Direktan 403 i odbijene statičke CDN probe ne dokazuju zaštitu alternativnih ulaza pre roditeljskih pravila i keša. Izuzetak za zatvoreni C3 je istekao. Ne preuzimati ga za budući prenos. Privatno otvaranje zahteva dokaz svih ulaza, bezazlenu probu autentifikacije i povratka bez javnog intervala i browser testove. Posle rešavanja sačuvati referencu na provereni profil zaštite i njegov postupak povratka.

## Šta zadržati za svaki sledeći put

Jedan poziv i jedan izveštaj. Razdvojiti pripremu koja se može završiti lokalno od rada na hostingu. Automatizovati provere promenljivih uslova. Ne tražiti ponovo inventar i slike hPanela ako postoji aktuelan dokaz. Kod prekida proveriti dnevnik pre bilo kakvog ponavljanja. Evidentirati svaku promenu ograničenja u sledećem izveštaju bez tajni.
