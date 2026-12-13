# Zadatak 2.72.2 — Registracija, prijava i resetovanje lozinke

Status READY • Faza 2.72 — Security, Privacy & Account Lifecycle

Kreiraj granu `feature/task-2.72.2-account-auth` iz commita `2a2e195fc0a1cbdc034cee477403cdb92585a784` na `feature/task-2.72.1-log-privacy`. Ako grana već postoji, proveri poreklo i nastavi uz očuvanje zatečenog rada. Prethodni lokalni PASS je u `reports/latest.md` na codex-reports commitu `af39202ab41c7a5584923c9ada2e21398f897446`.

## Cilj

U jednom zadatku sprovedi lokalnu implementaciju i regresione provere za korisničke tokove kandidata i poslodavaca. Osloni se na postojeće WordPress mehanizme i projektne integracije. Prati samo relevantne forme, njihove serverske obrade i povratne poruke. Zadrži ispravno postojeće ponašanje i dopuni kontrole gde nedostaju. Izmene drži u kodu projekta, kroz postojeće hookove, pluginove ili child temu. Ne menjaj core ili vendor pakete.

1. Registracija — na serveru validiraj obavezna polja u odgovarajućem koraku i podržane tipove naloga. Dozvoli samo postojeće javne uloge kandidata i poslodavca. Sačuvaj odvojene tokove registracije i dopune profila, postojeću validaciju telefona, prevode i pravila aktivacije. Odbijena prijava za registraciju ne sme napraviti korisnika ili nepotpun profil. Proveri ponašanje kod duplikata.
2. Prijava — koristi postojeću WordPress autentifikaciju i pravila statusa naloga. Sačuvaj ispravna lokalna preusmerenja za obe uloge i bezbednu podrazumevanu destinaciju. Ne izlaži detalje naloga u javnim porukama o neuspešnoj prijavi.
3. Oporavak lozinke — koristi postojeći WordPress postupak za proveru i poništavanje ključa. Javni odgovor na zahtev za oporavak ne otkriva postojanje naloga. Zadrži ispravan tok za važeći zahtev i prevedene poruke. Lozinke, ključevi i kompletni linkovi za oporavak ne pripadaju logovima ili izveštaju.
4. Očuvaj provere zahteva na prilagođenim formama i serversku validaciju pre izmene stanja. Zadrži zaštitu pošte i obe ispravke iz 2.72.1. Ne uvodi novi sistem naloga, poslovna pravila paketa ili izmene hostinga.

## Lokalna verifikacija

Koristi sintetičke naloge u izdvojenom lokalnom okruženju. Dozvoljen je lokalni WordPress sa zasebnom privremenom bazom i test konfiguracijom, bez pristupa spoljnim servisima. Presretni poštu lokalno bez slanja. Testiraj stvarne projektne obrade za obe uloge, uspešan i odbijen tok registracije i prijave, postojeći i nepostojeći nalog pri oporavku, uspešnu promenu lozinke i odbijanje nevažećeg, isteklog i već iskorišćenog ključa. Proveri odgovore, uloge, stanje naloga i preusmerenja. Za izmenjene kontrole pokaži razliku pre i posle. Pokreni relevantne regresije, uključujući test-debug-privacy.php, lint i git diff --check. Ponovi ciljane provere iz čistog checkouta završnog commita.

Ako neka integracija nije dostupna lokalno, dovrši nezavisni rad i precizno razdvoji simulirane provere od stvarnih WordPress rezultata. Ne prijavljuj neizvršene tokove kao PASS.

## Objava

Pushuj novu feature granu, potvrdi udaljeni SHA i objavi jedan sanitizovan izveštaj pod ID-em 2.72.2 na codex-reports. Navedi početni i završni SHA, izmene, tabelu rezultata po toku i ulozi, ograničenja i direktan link. Bez stvarnih podataka, tajni, SSH-a, staginga, produkcije, merge-a ili deploya. Ne ponavljaj kompletan inventar. Otvorene stavke 2.71 ostaju uslovi za lansiranje.
