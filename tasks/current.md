# Zadatak 2.74.4 — Zaštita obnovljenog oglasa pri istovremenom isteku

U vladimir-veljkovic-87/raspitajse-wp potvrdi feature/task-2.74.3-job-expiry na 0f7137891325bb90f1830ecf6d708c89e45cbc5b i nastavi na feature/task-2.74.4-expiry-race. Sačuvaj istoriju i postojeći rad.

## Cilj

U Raspitajse_Communications_Job_Listing_Expiry::run() provere owns_claim i is_due_job prethode wp_update_post. Test 2.74.3 obnavlja rok pre ponovne provere. Sada proveri šta se događa kada se obnova završi POSLE uspešne provere i PRE završnog upisa. Uspešno obnovljen oglas ne sme zbog stare odluke dobiti status expired.

## Izvršenje

1. Prati stvarni put obnove roka i promene statusa u projektnom kodu i WPJB. U izolovanom tools/mail okruženju sa pravim WordPressom i privremenom MariaDB koristi dva PHP procesa, zasebne konekcije i determinističku sinhronizaciju sa vremenskim ograničenjem. Na početnom SHA pokaži redosled čitanja, potvrđene obnove i upisa. Bez oslanjanja na sleep. Razdvoji simulirane korake od stvarne obnove.
2. Ako se trka potvrdi, uvedi najmanju ciljanu zaštitu u projektnom dodatku koja vezuje odluku za sam upis. Pri upisu moraju važiti vlasništvo nad zaključavanjem, objavljen status i važeći dospeli rok. Još jedna odvojena provera ostavlja isti problem. Sačuvaj WordPress/WPJB prelaze statusa, potrebne hookove, invalidaciju keša i druga polja oglasa. Bez trajnih promena šeme, zaključavanja cele tabele ili dugih transakcija preko spoljnih poziva. Ako zaštita već postoji, dokaži je testom.
3. Proveri obnovu i povlačenje oglasa pre upisa, preuzimanje zaključavanja od drugog procesa, dva konkurentna izvršenja, običan istek i ponavljanje. Proveri i obrnut redosled prema postojećim pravilima obnove. Potvrdi stanje iz nezavisne konekcije i svežeg WP procesa. Odbačena odluka ne sme izazvati prelaz u expired, lažni brojač uspeha ili mejl. Stvarni istek mora proizvesti tačno jedan očekivani prelaz. Proveri oslobađanje sopstvenog zaključavanja posle greške i očuvanje tuđeg.
4. Ponovi 2.74.1–2.74.3, uključujući 50/1/0, zaštitu kandidata i Job Alerts, relevantne regresije i lint, git diff --check iz čistog checkouta završnog SHA. Dokumentuj komande i sanitizovane rezultate pre i posle. Ne menjaj poslovna pravila. Ako bezbedno rešenje zahteva promenu vendor koda ili nedokazane pretpostavke, prijavi PARTIAL i precizan razlog.

Commituj i pushuj feature granu, proveri udaljeni SHA i čisto stablo. Objavi datirani izveštaj 2.74.4 i ažuriraj reports/latest.md na codex-reports uz očuvanje istorije. Lokalni PASS zahteva dokaz ponašanja pri konkurentnom upisu i očuvane regresije.

Samo lokalni sintetički podaci, izolovani Docker bez spoljne mreže i lokalni SMTP prijemnik za testove. Bez kompletnog inventara, SSH-a, staginga, produkcije, spoljnih poruka, tajni, ličnih podataka, izmena core/vendor koda, merge-a ili deploya.
