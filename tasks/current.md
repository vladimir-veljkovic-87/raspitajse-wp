# Zadatak 2.75.7 — Provera 22 putanje na aktivnom stagingu i uslova za rezervnu kopiju

Repo vladimir-veljkovic-87/raspitajse-wp. Pročitaj izveštaje 2.75.3 i 2.75.6 na codex-reports. Fiksni server 8bba193a0c81813dc9d4c022f0fbe2b05f9640da, kandidat 4340255ac3909ee3f3f83de864244e881c87f09c, pomoćni alat 7c313dae65cfa702afce54ac3ea2476bf316f539. GitHub staging f6093c11d71ddc175ebf83fc69453c20aaca5239 nije polazište prenosa.

## Cilj

Utvrdi da li bi changed prenos prepisao lokalne izmene ili host fajlove i šta konkretno treba odobriti za izolaciju i konzistentnu staging kopiju. Ne ponavljaj probu 2.75.6 ili kompletan inventar. Samo čitanje aktivnog okruženja.

1. Lokalno izvedi tačan spisak iz pravila changed kandidata i oba Git objekta. Potvrdi 17 dodavanja, 5 zamena i 0 brisanja. Izračunaj SHA-256 sirovih Git bajtova i očekivane tipove. Pri neslaganju obustavi poređenje sa serverom i objasni razliku.
2. Preko prethodno potvrđenog SSH profila, poznatog ključa, naloga i kanonskih staging putanja proveri regularan marker i HEAD bez opcionih upisa. Pri promeni identiteta ili aktivnom deployu obustavi serverski deo. Samo za 22 dozvoljene javne putanje proveri roditelje, tip, broj veza, dozvole i prisustvo. Ne prati linkove. Za pet očekivanih regularnih postojećih fajlova uporedi otiske sa server Git verzijom i kandidatom. Za 17 novih očekuj odsustvo. Ne čitaj sadržaj neočekivanih kolizija. Navedi svaku razliku i odluku za njeno očuvanje bez prepisivanja. Na kraju ponovi marker i HEAD.
3. Bez fetch-a potvrdi dostupnost para Git objekata, stanje putanja oba locka bez otvaranja za zaključavanje i slobodan prostor. Iz dostupnih kontrola samo za čitanje proveri Hostinger Git mapiranje, automatski deploy, webhookove, cron i druge pisce za staging. Bez otkrivanja tajni ili URL-ova webhookova. Ako hPanel nije dostupan, ne nagađaj. Izdvoji samo konkretna pitanja za vlasnika, grupisana u jednu kratku listu. Odsustvo GitHub workflows ne dokazuje stanje Hostinger automatizacije.
4. Na osnovu postojećih procedura pripremi tačan redosled za zasebno odobren termin izolacije i backupa. Obuhvati dostupnost kandidata bez promene aktivnog checkout-a, alate izvan web prostora, neprekidno zaključavanje, blokadu upisa i spoljnih efekata, potvrdu staging baze i HPOS, usklađen snimak koda, baze, javnih i privatnih fajlova, proveru integriteta i povratak na isti presek. Jasno odvoji šta može Codex, šta zahteva operatora i šta je potrebno tek za deploy. Nadzorna skripta iz deployment/tests radi samo nad probom. Nemoj je pokretati na aktivnom stablu. Obeleži stvarne nedostatke bez uvođenja novih uslova za produkciju.

## Isporuka

Objavi samo datirani sanitizovan izveštaj 2.75.7 i identičan reports/latest.md na codex-reports. Potvrdi udaljeni SHA i link. Prikaži očekivano i zatečeno za 22 putanje, broj konflikata, preostale nepoznanice i odvojene odluke o spremnosti za izolaciju, backup i deploy. PASS poređenja zahteva sve 22 proverene putanje bez neobjašnjenih odstupanja. Nepotvrđene uslove prijavi odvojeno. Deploy ostaje neodobren.

Bez upisa na server, privremenih serverskih fajlova, aktivnih lockova, WordPress bootstrapa, WP-CLI, PHP-a na serveru, HTTP proba sajta, čitanja wp-config.php, baze, logova, privatnih dokumenata ili korisničkih podataka, promene podešavanja, backupa, merge-a, deploya i pristupa produkciji.
