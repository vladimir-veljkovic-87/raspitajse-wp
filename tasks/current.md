# Zadatak 2.76.9 — Privatni statički pregled na stage.raspitajse.com

Cilj je omogućiti vlasniku privatni pregled početne, pretrage i 12 sintetičkih detalja oglasa na postojećem Hostinger Business paketu. Lokalni Docker ostaje za funkcionalni WordPress. Pročitaj codex-reports/reports/20261230T164157Z-zadatak-2_76_8.md i tools/preview2768/README.md na 7cb856c71ec6a49b0528b2310ed9ba81db6129e4. Primeni tamošnji postupak. Objava zadatka, „gotovo” i nalog za početak rada ne odobravaju promenu hostinga ili prenos.

## A — odmah, bez promena servera

Proveri lokalni paket iz 2.76.8 ili ga ponovo izgradi iz navedenog SHA u izolovanoj kopiji. Zahtevaj tačno 17 odobrenih fajlova i SHA-256 manifesta 0904496cfb8687df6b40ac77bfa595a3cee647a8a5ec5e871a7376a70849c7b0. Bez PHP-a, tajni, korisničkih podataka, spoljnih zahteva, izvornih mapa, repozitorijuma ili dodatnih fajlova. Manifest ostaje privatan izvan web korena. Odstupanje objasni i zaustavi prenos.

Prvo proveri iz dostupnih dokaza da li je za postojeći staging domen moguće zasebno prazno odredište van oba WP stabla, bez brisanja ili ponovnog kreiranja postojećeg sajta. Stari staging je unutar produkcijskog public_html, zabrana 27512 mora ostati netaknuta. Ne pretpostavljaj da oznaka / u hPanelu potvrđuje fizičko mapiranje. Bez pristupa produkciji. Ako dokaz nedostaje, daj vlasniku jedno konkretno pitanje za Hostinger o dokumentovanom mapiranju, TLS-u, privatnoj zaštiti svih putanja pre sadržaja, isključenju izvršavanja i cache-a, alternativnim URL-ovima i povratku na zabranu. Ne kontaktiraj podršku u njegovo ime. Ne ponavljaj upit o izlaznom firewall-u za WP.

Predaj jedan objedinjeni predlog tačnog cilja, termina, potrebnih radnji vlasnika u hPanelu, kontrola, probnog resursa, prenosa, provera i rollbacka. Sačekaj izričit izbor statičkog režima i odobrenje vlasnika za tačan obim. Ako izvodljivost nije potvrđena, prijavi blokator i ostani na lokalnom prikazu. Ne menjaj domen ili hosting plan na svoju ruku.

## B — samo u odobrenom terminu i obimu

Po potvrdi cilja i prethodnog stanja prvo uspostavi podrazumevanu zabranu na novom odredištu. Ne izlaži sadržaj ni privremeno. Koristi odvojenu autentifikaciju preko HTTPS pre posluživanja bilo kog fajla. Vlasnik privatno postavlja pristup. Bez lozinki u chatu, Git-u, URL-ovima ili izveštajima. Potvrdi izolaciju od PHP-a, WP rewrite pravila, listanja direktorijuma, keširanja, aliasa i starih stabala prema README-u. Prvo dokaži odbijanje anonimnog pristupa i uspešan privatni pristup na bezopasnom probnom resursu. Ako preduslovi nisu dokazani, nema prenosa.

Prenesi samo provereni statički skup na odobreni prazan cilj. Potvrdi 17/17 otisaka, privatni pregled na telefonu ili emulaciji i desktopu, pretragu, filtere, detalje i povratak. Proveri svež anonimni kontekst i direktne resurse posle uspešnog pristupa. Pri grešci ili gubitku kontrole vrati zabranu na novom cilju prema odobrenom postupku i odmah obavesti vlasnika. Bez promene roditeljskog direktorijuma, stare blokade, DNS-a, deljenih kontrola, produkcije, WP bootstrapa, baze, cron-a, slanja, naplata ili merge-a.

Objavi sanitizovan izveštaj i reports/latest.md na codex-reports i potvrdi SHA. Ne objavljuj privatni paket. Razdvoji lokalnu proveru, hosting potvrde, stvarni prenos i udaljene rezultate. PASS samo za potvrđen privatni statički pregled. Udaljeni WordPress ostaje BLOCKED, 2.76.2 PARTIAL.
