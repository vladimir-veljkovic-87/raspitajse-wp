# 2.71.6.5 — DEBUG_PRIVACY

**PROPOSED / PENDING · SITE_OPERATOR**. Lokalni pregled je završen. Redakcija na dva mesta nije prošla. Postojeći DEBUG_PRIVACY ostaje otvoren, parent 2.71.6 PARTIAL. Nema nove nezavisne launch kontrole, odobrene politike ili serverske izmene.

Arhivirani R3 (runtime-2.71.6.1-r3-b.json, execution-2.71.6.1-r3.md § Debug) beleži uključene WP_DEBUG i WP_DEBUG_LOG pre MU u SHORTINIT. To nije sveže opažanje ni dokaz normalnog runtime-a. Procesno nametnuti display_errors/log_errors ne potvrđuju WP_DEBUG_DISPLAY, log target, pristup ili retention. Polazni kriterijum je release-plan-2.71.6.2.md § DEBUG_PRIVACY, decisions-2.71.6.2.json i operator-decisions.md pitanje 4.

## Jedan predlog politike — sve granice PROPOSED

- Staging podrazumevano WP_DEBUG=false, WP_DEBUG_DISPLAY=false, WP_DEBUG_LOG=false, PHP display_errors=Off. Samo za odobren incident sa sintetičkim podacima i proverenom privatnom putanjom dozvoliti WP_DEBUG=true najviše 30 minuta. WP_DEBUG_DISPLAY ostaje false, WP_DEBUG_LOG je apsolutna privatna putanja, nikad boolean true. Ako nije moguće garantovati filtriranje proizvoljnih PHP/WP/vendor grešaka pre upisa, ostaviti debug isključen. Posebno proveriti PHP/SAPI i hosting logove jer konstante ne blokiraju direktan error_log.
- Produkcija zasebno, sve tri WP konstante false, prikaz PHP grešaka isključen, bez nasleđivanja staging izuzetka. Samo zasebno odobrena minimalna privatna dijagnostika. Predlog ne menja produkciju.
- Dozvoliti samo fiksnu klasu događaja, ishod, vreme i zbirni broj. Bez request/response tela, zaglavlja, tokena, lozinki, kolačića, SQL vrednosti, slobodnog teksta, URL parametara, PII ili povezivih ID-eva. Ne preusmeravati hook payload direktno u log.
- SITE_OPERATOR odobrava imenovanog operatera i privremeni pristup za incident, evidentira čitanje i ukida pristup po zatvaranju. Poseban direktorijum van svih javnih root-ova, bez aliasa/symlinkova, 0700 i fajlovi 0600 za namenskog pisca, čitanje samo kontrolisanim privilegovanim pristupom. Bez deljenog hosting naloga za čitanje, javnih kopija, slanja u tikete ili backup izuzetaka.
- SITE_OPERATOR odgovara za rotaciju dnevno ili na 5 MiB, šta nastupi prvo. Najviše aktivni i tri arhivska fajla, ukupno 20 MiB po okruženju, najduže 72 sata od najstarijeg zapisa uključujući kopije. Ukloniti samo namenski segment pre prekoračenja bilo koje granice. Bez potvrđene kontrole ne aktivirati prikupljanje.
- Ako putanja nije dostupna, privatna ili upisiva, obustaviti dijagnostiku i upozoriti operatera samo fiksnim statusom. Bez javnog debug.log, stdout, odgovora klijentu ili nekontrolisanog PHP fallback-a. Ako direktni pozivi ili hosting onemogućavaju ovu garanciju, prekinuti probu i ostaviti uslov otvoren.

## Lokalni dokazi na 11b82b5

Test tools/parity/test-debug-privacy.php koristi postojeći Communications harness i stvarne callback-e uz sintetičke stubove. Hvata samo nov PHP error_log u privremenom fajlu, proverava pozitivnu oznaku i prikazuje isključivo kategorije. EXPOSED znači nalaz čak i kada dijagnostički proces završi uspešno.

| Putanja | Izlaz i odluka |
| --- | --- |
| wp-content/mu-plugins/raspitajse-staging-mail-safety.php:109,165–174 | Prekid zbog nedostajućeg inboxa emituje fiksnu poruku bez sentinela. Redirect emituje originalni to i headers kroz wp_json_encode pre uklanjanja recipient zaglavlja. JSON kodiranje nije redakcija. **EXPOSED** email, telefon, Authorization, Cookie i tajna u dodatnom zaglavlju. Sentinel tela nije emitovan. Predlog je zameniti ceo dinamički poziv fiksnim statusom preusmeravanja, bez promene rutiranja. |
| wp-content/themes/superio-child/functions.php:54–113, my_custom_page_callback | Izolovan originalni callback bez učitavanja teme. Direktni error_log na 60, 72–78, 83, 90 i 93 beleži ID, naslov, URL, datume, kontakt, adresu, zaradu i podatke poslodavca. intval samo tipizuje ID. **EXPOSED** email, telefon u adresi i payload u metapodatku zarade. Ukloniti dinamičke pozive ili ostaviti jedan fiksni ishod. Komentarisani print_r na 37 nije aktivan. |
| wp-content/plugins/raspitajse-communications/raspitajse-communications.php:351–358 | configure_phpmailer za nedostajući SMTP_PORT emituje naziv sa fiksne liste, bez vrednosti. Proveren izlaz te grane. |
| Isti plugin, includes/class-private-message-notifications.php:386 i class-candidate-application-tracking.php:204 | Stvarne hook opservacije, bez dokaza o trajnom upisu. Failure emituje samo kind/result bez sentinela odnosno application_id/result prema postojećem harness-u. ID ne prosleđivati u log. class-candidate-job-alert-integration.php:529–537 emituje rezime evaluatora. Persistencija kod downstream potrošača NOT_VERIFIED jer nema povezanog sink-a u ovoj proveri. |
| tools/data-readiness/privacy.php, rs2715_privacy | Direktno potvrđeno odbijanje sintetičkih email i Authorization ulaza iz klase postojećih testova. To je validator fixture-a, nije runtime filter. DB zavisni test.php nije pokretan. |

## Buduća provera i povratak — NOT_VERIFIED

Operator treba da prihvati granice, imenuje čitaoce i potvrdi mogućnosti hostinga. Posle posebno odobrenih minimalnih ispravki ponoviti iste probe i zahtevati odsustvo svih sentinela uz pozitivan kontrolni događaj. PHP, vendor, hosting i normalan WP tok nisu testirani. Nema tvrdnje o zaštiti stvarnih logova.

Tek u zasebno odobrenom staging prozoru po release planu proveriti marker, čist HEAD, cron pa runtime lock i sačuvati prethodno stanje. Proveriti efektivne konstante i PHP izlaze u normalnom web i CLI toku. Na izolovanom sintetičkom targetu dokazati upis kontrolnog statusa, odbijanje neovlašćenog OS i HTTP pristupa (uključujući rotirane kopije), odobreno čitanje i opoziv, odsustvo sentinela u svim izlazima i odgovorima. Testirati nedostupan target bez fallback-a, rotaciju po vremenu i veličini, broj kopija, zbirnu veličinu i uklanjanje po isteku 72 h. Sačuvati samo statuse i brojeve. Pri neuspehu ili isteku prozora isključiti debug, vratiti samo odobrenu izolovanu izmenu na bezbedno prethodno stanje, proveriti marker, pristup i odsustvo fallback-a, ukloniti samo test artefakte i otpustiti lockove obrnutim redom. Bez širokog brisanja logova.
