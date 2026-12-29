# Codex Execution Report

- Task: Zadatak 2.76.2 — Izolacija staginga pre prvog pokretanja WordPressa
- Task ID: 2.76.2
- Result: PARTIAL
- Recorded at (UTC): 2026-12-29T21:14:27Z
- Source branch: feature/task-2.76.2-staging-isolation
- Source HEAD: c9669675c3e0111d2b6425ea10f2ff5f60f3b5ac
- Source working tree clean: YES
- Staging deploy marker: 4340255ac3909ee3f3f83de864244e881c87f09c
- Staging environment: unavailable

[Izveštaj 2.76.2](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261229T211427Z-zadatak-2_76_2.md)

## Ishod faze A

PARTIAL. Faza B nije odobrena. Prvi PHP zahtev ostaje blokiran. Izuzetak 2.75.12 je potrošen. Specifikacija 01abc514ed01d47cf235f7abb7d34c8973a912a3. Prethodni dokazi su izveštaji 2.75.12 i 2.76.1. Ciljana SSH provera 29.12.2026. od 21:10:29 do 21:11:52 UTC, bez staging PHP-a. Prvi uzrok zaustavljanja je aktivan LiteSpeed sa nepoznatom izolacijom backend-a. Nedostaju i nezavisna zabrana isporuka i odluka o oporavku podataka.

## Dokazi i uslovi

| Oblast | Stvarni dokaz | Nepoznato i minimalna mera |
|---|---|---|
| Identitet i web | Potvrđeni kanonski koren, feature/task-2.75.2-hpos-restore, HEAD i marker 4340255ac3909ee3f3f83de864244e881c87f09c. Blokada 27512 nepromenjena, SHA-256 de624218611dfa0133e4c6b100f4bab351a06d599d295caff168780508cbad18. 15 PHP putanja provereno statički, tri statičke kontrole 403 sa oznakom. | Nema runtime dokaza. Zadržati postojeći deny i proveravati ga nakon svakog zahvata. |
| Baza | Potvrđeni staging identitet i oba URL-a kroz read-only transakciju. Prethodna potvrda vlasnika o drugoj produkcijskoj bazi. | Ekskluzivne privilegije DB naloga nisu dokazane. Zahtevati pristup samo staging bazi i proverenu obnovu. |
| Skladište | Uploads je lokalni direktorijum bez linka na korenu, bez preusmeravanja kroz dve opcije. Nije potvrđena definicija privatnog korena u proveravanim mestima. Nema oznaka _rs_document u postmeta. | Nije dokaz odsustva starijih priloga ili deljenih mountova. Zabraniti pristup drugim stablima, koristiti izdvojeno prazno privatno skladište 0700 izvan weba. Ne kopirati stvarne priloge. |
| Sesije i kopirani podaci | Postoje WP i WooCommerce sesije. Nisu čitane vrednosti sesija. | Pre budućeg rada odvojiti ključeve i cookie opseg, isključiti stare sesije samo na izdvojenoj kopiji. Koristiti sintetičke naloge, anonimizovane podatke, privatni pristup i bezbedne logove. |
| Cache stranica | Ranije hPanel LiteSpeed ON. Aktivna konfiguracija dodatka, indikator WP_CACHE, CacheLookup i opcija page cache uključeni. Nema advanced-cache.php. | Zahtevati staging-only bypass na vhostu i svim slojevima ispred PHP-a, bez purge ili flush. Ne prihvatiti 403 kao dokaz bypass-a. |
| Object cache | Ranije hPanel OFF, ali opcija dodatka je uključena. Regularan object-cache.php 0644 jednak je šablonu dodatka. U staging src/object-cache.cls.php postoji kopiranje na liniji 364. Obe proverene LiteSpeed datoteke razlikuju se od Git izvora. | Efektivna konekcija i odvojenost nepoznate, bez kontakta sa servisom. Prvo zaustaviti regeneraciju, pa izdvojiti drop-in. WP_CACHE sam ne sprečava učitavanje iz wp-includes/load.php. |
| Pošta | MU zaštita odgovara kandidatu. pre_wp_mail i phpmailer_init mogu preusmeriti poštu. Communications bira SES SMTP, PHPMailer koristi stream_socket_client ili fsockopen. | Sandbox i preusmerenje nisu zabrana. Izolovati mrežu, lokalni MTA, sendmail, lokalne sokete i pomoćne procese. |
| Plaćanja i webhookovi | Stripe u aktivnim dodacima, nema aktivnih WC webhookova. To ne pokriva SDK ili direktan HTTP. | Blokirati izlaz uključujući DNS, IPv6, cURL, streamove i direktne sokete. Bez stvarnih ključeva na budućoj kopiji. WP filteri samo dopunski. |
| Runner i redovi | SHA runnera i guarda odgovaraju prethodnim. Obe brave regularne 0600, isti identiteti, feature grana zaustavlja normalni runner. Nula vidljivih mogućih izvršilaca u uzorku. Devet dospelih, aktivnih i rezervisanih 0. MU cron i AS datoteke odgovaraju kandidatu, DROP opcija uključena. | Registracija nije potvrđena. DROP obuhvata šest parova, cron guard uklanja async shutdown callback. Zadržati zabranu izvršavanja, nezavisnu pauzu drugih radnika i blokadu novih rasporeda. Bez promene cron stavke, devet poslova i tri istorijska HPOS odstupanja. |
| Ažuriranja | Vlasnik je ranije potvrdio isključenu automatizaciju. Nema nepraznih lista automatskih ažuriranja dodataka i tema. Prisutan hostinger-auto-updates.php. | Hosting agent i efektivna politika nisu potvrđeni. Potrebna potvrda zabrane regeneracije i host ažuriranja. Pre budućeg bootstrapa zahtevati DISABLE_WP_CRON, AUTOMATIC_UPDATER_DISABLED, WP_AUTO_UPDATE_CORE=false i DISALLOW_FILE_MODS. |

SSH profil nema CAP_NET_ADMIN niti upis u koren cgroup. To ne govori šta provajder može ponuditi. Nije utvrđen zaseban mrežni ili MTA prekidač. Nema dokaza za prenošenje lokalnih kontrola na hosting. Alternativa je postojeći izolovani lokalni Docker sa sintetičkim podacima ili zasebna hosting instanca bez produkcijskih resursa.

## Lokalna provera

Pokrenuti bash tools/isolation2762/run.sh iz korena grane. Lokalna slika 2715 bez mreže, bez mountova, samo lo. Git izvor WP hookova iz kandidata. Sintetički fajlovi i privatni privremeni direktorijum. Bez DB, WordPress bootstrapa i stvarnih isporuka.

- PASS 5/5. Normalno izdvajanje i vraćanje, prekid posle prvog premeštanja, odbijanje symlinka i kolizije, zaustavljanje pri regeneraciji bez prepisivanja. Originalna zabrana sačuvana. Test ne implementira serversku transakciju.
- PASS devet povratnih vrednosti na pravom WP dispatcheru, uključujući četiri AS filtera. Negativna kontrola potvrđuje da kasniji filter može poništiti zabranu. Lokalni PHP profil odbija pet probnih poziva nedostupnih funkcija bez mrežnog zahteva. To nisu dokazi staging runtime-a.
- Prva pomoćna provera statičkog indikatora okruženja prekinuta greškom citiranja nakon uspešne read-only transakcije. Ispravljena izolovana provera potvrdila je staging literal, bez prikaza konfiguracije.

## Predlog B, bez izvršenja

Termin 30 minuta od posebnog odobrenja nakon potvrde hosting kontrole, zasebnih resursa i plana oporavka. Operator ostaje dostupan. Bez promena zajedničkih postavki. Zadržati web zabranu, obustaviti konkurentne pisce i host regeneraciju, potvrditi staging-only bypass. Pod runner pa runtime bravom ponovo proveriti identitet, vlasnika, prava, jedan hard link, kanonske putanje i SHA. Ne koristiti lokalni test kao alat za instalaciju.

U nov privatni direktorijum izvan weba na istom filesystemu, režim 0700, sačuvati metapodatke i originale bez prepisivanja. Prvo izdvojiti wp-content/plugins/litespeed-cache/litespeed-cache.php (b7391adc545a650e354826a9e5a3be1d2fea86be6249188d301b412065020943), zatim wp-content/object-cache.php (0888d468ece84dda092719550658a2e870f440def2e57fbbedd681cb06abe9f1). Potvrditi odsustvo i posle otpuštanja brava, privatne otiske, nepromenjen marker i 403. Ne menjati bazu ili PHP konfiguraciju. Sama odsutnost glavnog fajla ne zaustavlja host agenta niti dokazuje da nema drugih loadera.

Pri prekidu očuvati zabranu. Vratiti samo proverene originale obrnutim redom na prazne putanje pod bravama, uz proveru prava i otisaka. Ako postoji nova datoteka, ostaviti je i sačuvati originale za intervenciju. Povratak znači zatvoren sajt bez PHP-a. Snimak koda ne pokriva bazu i dokumente. Pre runtime-a posebno odobriti privatnu šifrovanu kopiju staging baze, dokumenata i konfiguracije, ograničeno zadržavanje i uspešnu izdvojenu probu vraćanja. Prethodno odricanje ne važi. Bez runtime-a ili otvaranja u B.

## Pitanje za hosting
Možete li bez ikakve promene produkcije za samo staging vhost i njegove PHP/CLI radnike potvrditi i ponuditi proverljivu zabranu svih odlaznih veza (uključujući IPv4/IPv6, DNS, SMTP/SES, HTTP, lokalni MTA, sokete i pomoćne procese), uz izuzetak samo zasebne staging baze, odvojeno skladište i sesije, zaobilaženje svih slojeva LiteSpeed cache-a i sprečavanje regeneracije drop-ina i automatskih ažuriranja, uz opis opsega, dokaza i povratka, bez primene do našeg odobrenja?

## Objava
[Dokumentacija i testovi](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/c9669675c3e0111d2b6425ea10f2ff5f60f3b5ac/tools/isolation2762) iz 3cd2b10ad156fb45610663104e04c9fa347a7235. Potvrđen udaljeni c9669675c3e0111d2b6425ea10f2ff5f60f3b5ac. Dodati samo README.md, hooks.php, run.sh, test.py i transport.php u tools/isolation2762. git diff --check, bash -n i PHP proba prošli. Lokalna kopija report helpera prilagođena za putanju, broj zadatka i provereni marker bez runtime probe. Nema izmena staginga, poslovnog koda, obrade poslova, cache konekcije ili flush-a, deploya, merge-a ili otvaranja. Production touched: NO
