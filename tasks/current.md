# Zadatak 2.76.2 — Izolacija staginga pre prvog pokretanja WordPressa

Cilj je obezbediti da buduće pokretanje stage.raspitajse.com ne koristi produkcijske resurse, ne otkrije podatke i ne pokrene spoljne isporuke ili zaostale poslove. Web blokada ostaje aktivna. Izuzetak za prenos koda je potrošen.

Pročitaj na codex-reports izveštaje 20261229T200635Z-zadatak-2_75_12.md i 20261229T210411Z-zadatak-2_76_1.md iz reports/. Staging HEAD i marker 4340255ac3909ee3f3f83de864244e881c87f09c. Lokalni browser testovi 3cd2b10ad156fb45610663104e04c9fa347a7235. Pomoćne grane nisu za deploy.

## A — priprema i ciljana provera

1. Iskoristi postojeće dokaze i zaštite. Bez kompletnog inventara. Dozvoljen je ciljani read-only pregled staginga poznatim SSH profilom bez PHP-a, WP-CLI ili WordPressa. Proveri identitet, marker, stanje blokade 27512 i kontrole relevantne za izolaciju. Bez zahteva PHP putanjama, produkciji ili spoljnim servisima. Ne iznosi sadržaj konfiguracija, tajne, korisničke podatke ili adrese.
2. Za svaku stavku navedi aktivnu kontrolu, dokaz, šta ostaje nepoznato i najmanju potrebnu promenu. Proveri odvojenu bazu, skladište i privatne priloge, redove, sesije, LiteSpeed page cache i object-cache.php. Ako odvojenost nije dokazana, prioritet je reverzibilno isključenje staging cache-a pre bootstrapa uz sprečavanje regeneracije. Bez povezivanja na deljeni cache ili flush-a.
3. Proveri kako pre prvog PHP zahteva sprečiti stvarne isporuke pošte uključujući direktni SMTP i SES, plaćanja, webhookove i izlazne HTTP pozive. Uključi direktne transporte mimo WP filtera. Utvrdi raspoložive nezavisne kontrole hostinga i njihov opseg. Sandbox, WP filter ili odsustvo aktivnog procesa sami ne dokazuju izolaciju. Ako kontrola zahteva hosting podršku, daj jedno precizno pitanje i bezbednu alternativu ako je dostupna.
4. Očuvaj zaštitu cron runnera, WP-Cron, Action Scheduler i automatskih ažuriranja. Ne menjaj raspored ili redove. Devet dospelih poslova i tri HPOS odstupanja su prethodno stanje, bez sanacije. Utvrdi uslove zaštite kopiranih podataka i oporavka pre budućeg runtime-a. Odricanje od backupa za prethodni prenos ne prenosi se automatski.
5. Pripremi minimalne potrebne izmene i proveri ih lokalno u izolovanoj kopiji sa sintetičkim podacima, bez spoljnog saobraćaja. Testiraj blokiranje, grešku i povratak u izolovano stanje. Koristi postojeće alate. Za nove testove ili dokumentaciju koristi feature/task-2.76.2-staging-isolation iz 3cd2b10a. Bez izmene poslovnog koda.

## B — samo uz izričito odobrenje vlasnika

Pre bilo kakvih serverskih izmena predstavi jedan objedinjeni predlog sa tačnim staging putanjama, efektima, terminom, proverama, zaštitom podataka i povratkom. Sačekaj odluku. Objava zadatka nije odobrenje. Ako ima blokatora, prvo navedi konkretan uzrok i rešenje. Ne menjaj zajedničke ili produkcijske kontrole.

Nakon odobrenja primeni samo navedene reverzibilne zaštite. Čuvaj originale privatno izvan web prostora, proveri identitet i dozvole pre i posle, zaustavi se pri odstupanju i očuvaj blokadu. Proveri rezultate bez pokretanja staging PHP-a. Bez ponovnog deploya, migracija, obrade reda, stvarnih isporuka, otvaranja sajta ili pristupa produkciji.

Objavi sanitizovan izveštaj i reports/latest.md na codex-reports, proveri SHA. Razdvoji lokalne testove, stvarno potvrđene staging kontrole i ono što zahteva kasniju runtime proveru. PASS samo za dokazano postavljene preduslove. Neproglašene ili nedostupne zaštite znače PARTIAL/BLOCKED. Prvo pokretanje i privatno otvaranje zahtevaju zasebne odluke.
