# Zadatak 2.76.1 — Prijava lozinkom i dvosmerna prepiska u browseru

Pročitaj codex-reports/reports/20261229T202126Z-zadatak-2_76.md. Proširi tools/smoke276 iz c713fd1c8943166dc2bf99fed1c041a1572074fd na novoj grani feature/task-2.76.1-browser-messaging. Aplikacija ostaje na 4340255ac3909ee3f3f83de864244e881c87f09c. Sačuvaj postojeće izmene i testove. Menjaj samo lokalni testni paket.

Cilj je dokazati da poslodavac i kandidat mogu preko vidljivih kontrola da se prijave, razmene poruke vezane za dobrovoljnu prijavu i vide razgovor posle nove prijave.

1. Zadrži izolaciju 2.76, sintetičku bazu, presretanje pošte i zabranu spoljnih efekata i poslova. Koristi lokalno dostupan browser sa JavaScriptom i odvojene profile. Omogući potrebne lokalne resurse u testnom ruteru bez izlaganja pomoćnih putanja korisnicima. Ako nedostaje browser ili zavisnost, navedi šta tačno nedostaje. HTTP test sam ne zatvara ovaj zadatak.
2. Pripremi sintetičke naloge, oglas i dobrovoljnu prijavu koristeći postojeći test. Za browser tok kreni bez sesija i poruka. Prijavi učesnike kroz stvarni obrazac sajta lozinkom. Proveri odbijanje pogrešne lozinke. Bez ubrizgavanja kolačića, generisanja sesija ili direktnih poziva kontrolera u browser toku.
3. Vlasnik iz prijave šalje poruku. Kandidat je otvara u sandučetu i odgovara. Vlasnik vidi odgovor u istom razgovoru. Proveri redosled, po jednu kopiju obe poruke i očuvanje posle odjave i nove prijave. Drugi poslodavac bez te prijave ne vidi ni naslov ni sadržaj i ne može da odgovori. Nakon odjave zaštićena stranica pri novom učitavanju ne prikazuje razgovor.
4. Zabeleži očekivano i dobijeno, verzije, relevantne JS/PHP greške i sanitizovane snimke ključnih ekrana bez lozinki, tokena ili kolačića. Ponovi osnovni 2.76 test. Ako tok zapne, razlikuj problem testnog okruženja od problema aplikacije, prijavi prvi neuspešan korak i minimalnu reprodukciju. Ne menjaj poslovna pravila ili kod aplikacije radi prolaza.
5. Ukloni samo privremene resurse testa. Objavi testove i proveri udaljeni SHA. Objavi sanitizovani izveštaj i reports/latest.md na codex-reports. PASS samo za potvrđen tok kroz browser i regresiju, inače PARTIAL ili BLOCKED.

Bez kompletnog inventara, SSH-a, pristupa stagingu ili produkciji, stvarnih isporuka, merge-a, deploya ili promene izolacije. Lokalni test ne odobrava staging runtime ili otvaranje.
