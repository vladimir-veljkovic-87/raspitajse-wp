# Codex Execution Report

- Task: Zadatak 2.71.6.5 — DEBUG_PRIVACY: lokalni predlog i provere
- Task ID: 2.71.6.5
- Result: PARTIAL
- Recorded at (UTC): 2026-12-13T13:20:06Z
- Source branch: feature/task-2.71.6-vendor-configuration-parity
- Source HEAD: 4482fa676ed1039dc477fff242fc7346851eedf5
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

## Task report

Lokalni pregled i predlog završeni. DEBUG_PRIVACY PENDING, redakcija nije prošla na dva mesta. Parent 2.71.6 PARTIAL. Nema novih launch uslova.
Baseline 11b82b5ffbf1de76bde042302383335abd87b533 bio je čist HEAD i potvrđen predak. Finalni lokalni i remote feature SHA 4482fa676ed1039dc477fff242fc7346851eedf5. Samo docs/parity/debug-privacy-2.71.6.5.md i tools/parity/test-debug-privacy.php. Runtime, arhiva, konfiguracija i reporting helper u repozitorijumu nepromenjeni.

PHP 8.3 CLI -n, Docker --network none, read-only i privremeni tmpfs. Radni checkout i svež izdvojeni checkout potrebnih fajlova finalnog commita dali iste rezultate. Bez WordPress bootstrapa, DB/cache konekcija ili stvarnih logova. PHP lint i git diff --check PASS. candidate-application-tracking-harness.php i private-message-notifications-harness.php PASS. rs2715_privacy odbija sintetički email i Authorization kao fixture validator. Failure hook privatnih poruka emituje samo kind/result. Status prijave emituje application_id/result, ne prosleđivati ID u log. Nedostajući SMTP parametar i blokada bez inboxa emituju samo fiksnu dijagnostiku bez sentinela.

Direktan privremeni PHP error_log capture — nalazi
- wp-content/mu-plugins/raspitajse-staging-mail-safety.php:165–174 izlaže email i zaglavlja sa sintetičkim telefonom, Authorization, Cookie i tajnom. Telo odsutno. JSON enkodiranje nije redakcija. Zameniti dinamički izlaz fiksnim statusom.
- wp-content/themes/superio-child/functions.php my_custom_page_callback:60,72–78,83,90,93 beleži ID i sirove podatke oglasa/poslodavca. Izolovani callback potvrđuje email, telefon u adresi i payload u metapodatku zarade. Ukloniti dinamičke pozive. Nema runtime izmena.

PROPOSED — SITE_OPERATOR da odobri režim i imenovane čitaoce. Na stagingu sva tri WP debug flag-a false, PHP prikaz isključen. Samo odobrena sintetička dijagnostika do 30 minuta uz WP_DEBUG true, DISPLAY false i WP_DEBUG_LOG kao privatnu apsolutnu putanju van web root-a, uz filtriranje pre upisa. Produkcija nezavisno sva tri false. Direktorijum 0700, fajl 0600, namenska prava i evidentiran privremeni pristup. Rotacija dnevno ili na 5 MiB, aktivni plus tri arhive, ukupno do 20 MiB i do 72 h sa kopijama. Samo fiksni statusi bez PII, tela, zaglavlja, tajni ili SQL vrednosti. Ako cilj nije bezbedan obustaviti dijagnostiku bez javnog fallback-a.

R3 WP_DEBUG i WP_DEBUG_LOG enabled su arhivirani SHORTINIT podaci. Normalni runtime, PHP/vendor greške, downstream sinkovi i hosting kontrole NOT_VERIFIED. Posle odobrenih ispravki ponoviti sentinele. Posebno odobrena buduća staging provera treba da potvrdi web/CLI režim, odbijanje HTTP i neovlašćenog čitanja, opoziv, rotaciju, istek i nedostupan target. Pri neuspehu vratiti samo izolovanu izmenu na bezbedno stanje pod postojećim lock protokolom, bez širokog brisanja. Sada rollback nije potreban.
SSH 0. Staging access 0. Deploy NO. Production access 0. Production touched: NO.
