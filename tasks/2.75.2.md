# Zadatak 2.75.2 — Oporavak WooCommerce porudžbina u HPOS režimu i priprema za staging

U vladimir-veljkovic-87/raspitajse-wp potvrdi polazište feature/task-2.75.1-backup-restore na 56b082e7b5a905f52c59e481d006f8682d669fa3. Radi na feature/task-2.75.2-hpos-restore. Sačuvaj postojeći rad i istoriju.

## Cilj

Proba 2.75.1 koristila je posts. Arhivirani R3 beleži HPOS_CONFIGURED. To je istorijski dokaz konfiguracije. Proširi postojeći tools/restore tako da dokaže oporavak kada su WooCommerce HPOS tabele primarno skladište. Zadrži posts kao regresiju. Bez migracije stvarnih podataka.

## Izvršenje

1. Koristi postojeći izolovani postupak i verziju WooCommerce iz repozitorijuma. U zasebnoj sintetičkoj instanci pripremi HPOS šemu podržanim putem pre kreiranja porudžbina. Dokaži efektivni režim kroz WooCommerce API, izabrani data store i stvarne redove u odgovarajućim tabelama. Zabeleži stanje sinhronizacije. Samo postavljanje opcije nije dovoljno. Testiraj bez oslanjanja na rezervnu kopiju porudžbine u posts. Razlikuj placeholder od pune porudžbine.
2. Kreiraj najmanje dve sintetičke porudžbine različitih vlasnika sa različitim statusima, stavkama, iznosima, valutom, adresnim i dodatnim podacima. Bez stvarne naplate. Proveri vezu sa WPJB paketom i prava vlasnika i drugog poslodavca. Razdvoji ručno dodeljeni paket od automatskog dodeljivanja posle kupovine. Ne menjaj poslovna pravila.
3. Napravi kopiju i vrati je u prazno izolovano okruženje prema 2.75.1. Izvor mora biti nedostupan cilju. Pre pokretanja aplikacije uporedi šemu i logički sadržaj svih tabela i datoteke. Zatim iz svežeg procesa proveri isti aktivni režim, porudžbine preko WooCommerce API-ja, njihove veze i dozvole. Bez ponovnog kreiranja podataka, ručne popravke ili sinhronizacije koja bi prikrila gubitak. Potvrdi nula pokušaja slanja, plaćanja i nadziranih pozadinskih poslova.
4. Negativnim testom dokaži da nedostajuća obavezna HPOS tabela ili izgubljena veza stavke ne može proći proveru čak i kada je kontrolni zbir probnog paketa ispravan. Odbij pogrešan efektivni režim. Koristi samo namenski generisane testne kopije. Zadrži postojeće zaštite cilja i testove pristupa privatnim dokumentima.
5. U vodiču dodaj kratku tabelu spremnosti za prvi staging deploy na osnovu postojećih dokaza. Izdvoji samo konkretne preduslove za staging, uključujući aktuelni marker i režim porudžbina, obuhvat promena prema grani staging, okidače automatskog deploya, svežu kopiju baze i privatnih fajlova, postupak povratka koda i podataka, izolaciju slanja i pozadinskih poslova i relevantne otvorene stavke 2.71. Razdvoji potvrđeno lokalno, istorijsko i neprovereno. Navedi najmanji sledeći korak za svaku stvarnu prepreku. Bez novog kompletnog inventara i bez tvrdnje da je hosting proveren.

## Prihvatanje i objava

Iz čistog checkouta završnog SHA ponovi oba režima, negativne testove i relevantne regresije, lint i git diff --check. Dokumentuj ponovljivu komandu, rezultate po režimu i ograničenja. Lokalni PASS zahteva dokazan oporavak oba režima. Ako HPOS nije moguće potvrditi, prijavi PARTIAL sa tačnim razlogom. Lokalni PASS ne odobrava deploy.

Commituj i pushuj samo feature granu, proveri udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.75.2 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije. Samo sanitizovani dokazi, bez dumpova, arhiva, tajni ili ličnih podataka.

Samo sintetički podaci i lokalni Docker bez spoljne mreže za probe. Bez SSH-a, pristupa serverima, stvarnih kopija, spoljnih servisa tokom proba, izmena core/vendor koda, merge-a, pokretanja deploy workflow-a ili deploya.
