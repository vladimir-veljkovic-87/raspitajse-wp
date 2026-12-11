# Lokalni nastavak i predlog izolovane provere

Datum pregleda 2026-12-11. Ukupni runtime status ostaje BLOCKED.
Aktuelni task pointer je 2.71.6.3 na codex-tasks
44dcc76f5aead68da20ad2fa6ad8c59c0bebb8e0. Razgovor je ranije razmatrao 2.68.1.
Rad se nastavlja na postojećoj grani feature/task-2.71.6-vendor-configuration-parity,
iz zatečenog čistog HEAD-a 3247532e7422b83a15d72d99fd94ac63e064a7aa.
Prihvaćeni task baseline b0e3201cdde0fc83c733ad2ca6703f3fbf7b3332 je predak.
origin/staging je f6093c11d71ddc175ebf83fc69453c20aaca5239.
Task očekuje serverski HEAD/marker 8bba193a0c81813dc9d4c022f0fbe2b05f9640da.
Poslednja vrednost ovde nije ponovo proverena na serveru.

Cilj aktuelnog zadatka je klasifikacija prvog pokušaja SQL upisa uz prekid pre
izvršenja i sanitizovan operation/table-class/callsite dokaz. Aktuelno korisničko
uputstvo dozvoljava lokalni rad i statički pregled, a zabranjuje bootstrap.
Zato prethodni task runtime approval nije korišćen. Nije izdat task PASS.

## Lokalni deo

local-readiness.py proverava šest tačno dozvoljenih javnih source fajlova prema
postojećem source-boundary manifestu. Odbija izmenjene/nedostajuće fajlove,
symlinkove i nepoznatu putanju pre čitanja source-a. Hash scope je eksplicitno
LF-normalizovan lokalni source, bez tvrdnje o raw server bajtovima.
CLI uvek vraća nonzero i BLOCKED za runtime, čak i kada identitet source-a prođe.
To je lokalni izveštaj preduslova bez runtime launcher-a. Ne menja postojeći
istorijski guard i ne pretvara matching hash u dokaz bezbednog izvršavanja.

Postojeći test-bootstrap-query-boundary.php učitava samo wpdb definiciju klase
uz prazni konstruktor i lažni mysqli driver pod php -n. Ne učitava WordPress.
Dokazuje direktne driver pozive izvan query filtera.
Potpuna pre-driver SQL granica ostaje neimplementirana i nedokazana.
Kod za bezbedno proširen runtime put se ne finalizuje uz nedostajući MU source.

## Statički nalazi iz odobrenih staging fajlova

Pregled je koristio PHP token_get_all nad tekstom dva fajla. Nijedan analizirani
fajl nije require/include/eval izvršen. Literalne vrednosti su redigovane,
a naknadno su izvučeni samo ograničeni hook identifikatori i code path sufiksi.
wp-config.php i keš data konfiguracija nisu čitani. Hashovi su raw SHA-256
fajlova u trenutku pregleda, bez tvrdnje o ukupnom component fingerprint-u.

object-cache.php SHA-256
0888d468ece84dda092719550658a2e870f440def2e57fbbedd681cb06abe9f1.

- Top-level proverava bootstrap konstantu, uslovno definiše cache flag i bira
  LiteSpeed direktorijum preko WP_PLUGIN_DIR ili WP_CONTENT_DIR/plugins,
  sa WPMU_PLUGIN_DIR ili WP_CONTENT_DIR/mu-plugins fallback-om.
  Prisustvo litespeed-cache/litespeed-cache.php proverava file_exists.
- Proverava WP_CONTENT_DIR/.litespeed_conf.dat i
  litespeed-cache/src/object.lib.php. Data fajl nije čitan ovim pregledom.
- Na neuspelom pronalaženju, non-admin grana uključuje wp-includes/cache.php.
  Admin grana poziva error_log i registruje admin_notices ili
  network_admin_notices callback koji ispisuje grešku.
  error_log može izazvati neposredan upis zavisno od PHP konfiguracije.
- Druga grana postavlja wp_using_ext_object_cache(false), a omogućena library
  grana odmah require_once učitava src/object.lib.php.
  Telo i tranzitivne zavisnosti te biblioteke nisu pregledani u ovom nastavku.
  Cache konekcije, autentikacija, pisanje, connect-time efekti i logovanje
  kroz taj put ostaju nepoznati. Ime data fajla nije dokaz njegovog sadržaja.

hostinger-auto-updates.php SHA-256
675bbe629bf844ca4d27e3793406a12cf95802c1f36e150fd87dff5cf83b9b8b.

- Top-level proverava bootstrap konstantu, uslovno definiše constants i
  funkcije, i registruje pet filtera. Nema require/include u pregledanom fajlu.
- automatic_updater_disabled -> __return_true,
  auto_update_theme -> __return_false,
  auto_update_plugin -> __return_false,
  pre_http_request -> hostinger_use_proxy_services,
  site_status_tests -> hostinger_change_default_autoupdates_test.
- Mrežni callback bira package/API proxy i ima reentrancy flag.
  hostinger_fetch_package i hostinger_fetch_api pozivaju wp_remote_request.
  Package put proverava response/status/veličinu/ZIP i može pokušati fallback.
  hostinger_reset_stream_target otvara postojeći stream target u načinu koji
  može truncirati sadržaj. hostinger_read_file_head čita ograničen prefiks.
- Pregledani top-level neposredno registruje callbackove i definiše simbole.
  Nije opažen neposredan poziv navedenim download funkcijama u tom top-level-u.
  To nije garancija nulte mutacije čitavog bootstrapa. Drugi kod može pozvati
  filtere, menjati prioritete/konstante i pokrenuti HTTP ili stream efekat.
  Stvarna aktivacija, uslovi i sporedni efekti nisu provereni izvršavanjem.

## Konkretan predlog izolovane runtime provere — nije izvršen

1. Pripremiti disposable lokalni Docker projekat sa source kopijom tačnog
   odobrenog commita i posebno pregledanim host komponentama iste verzije/hash-a.
   Kopirati samo dozvoljeni source. Ne kopirati wp-config.php, .env,
   cache konfiguraciju, uploads, logove, backup-e, privatne podatke ili ključeve.
   Host komponente zadržati u kopiji. Dopuniti tranzitivni source review pre probe.
2. Napraviti novu minimalnu konfiguraciju sa isključivo lokalno generisanim
   test kredencijalima. Koristiti praznu zasebnu MariaDB bazu sa sintetičkom
   WordPress šemom i lokalni Redis/Memcached instance i namespace-ove.
   Koristiti disposable volumes. Nijedan staging/production servis ne montirati.
3. PHP/DB/cache povezati samo preko Docker internal mreže bez izlaza, bez
   objavljenih portova, host mreže, Docker socket-a ili host servisnih socket-a.
   Ne montirati SSH agent ili kredencijale. Po mogućnosti DB/cache UNIX socket-e
   deliti disposable volume-om, a PHP pokrenuti sa --network none.
   Fiksirati image digeste i PHP ekstenzije. Source mount read-only,
   private temp/log/write putanje ograničiti na disposable tmpfs/volumes.
4. Pre WordPressa instalirati proverenu DB granicu pre konstrukcije/drajvera.
   Dozvoliti samo pregledane potrebne read upite. Prvi write/unknown,
   višestruki ili obfuskovani upit prekinuti pre driver izvršenja.
   OS mrežna izolacija blokira i direktan cURL/socket, nezavisno od WP filtera.
   Blokirati proces launch i mail na OS/PHP nivou. Bez cron/AS runnera.
   Guard mora prekinuti pre shutdown/queue callbackova.
5. Testirati sintetičke uspešne read/bez-write puteve i negativne SQL,
   transport, cache-write, filesystem-write i shutdown puteve. Zatim odobriti
   jednu kopija-only probu sa reviewed stop granicom najkasnije na kraju
   muplugins_loaded. Meriti pre/post disposable DB/cache/filesystem stanje.
   Izlaz samo klase, component ID/hash/line i sanitizovani rezultati.
6. Obeležiti svaki override i razliku kopije. Izbrisati samo tačno imenovane
   disposable resurse tek po zapisivanju sanitizovanih rezultata.
   Nijedna komanda u ovom predlogu nije izvršena.

Ovakva kopija može potvrditi ponašanje pregledanog source-a u sintetičkom stanju.
Ne potvrđuje aktuelni staging environment, stvarno učitane MU pluginove/hookove,
stvarne konfiguracione vrednosti, drop-in konekcije ili stanje keša, hosting
routing/proxy/ekstenzije, realni marker/server SHA, konkurentne procese/lockove,
host regeneraciju, stvarne podatke/cron stanje ili identitet istorijskog upisa.
Izolacioni guardovi dodatno menjaju ponašanje posmatranog procesa.

## Otvoreni kriterijumi

Task runtime ostaje BLOCKED. Potrebni su kompletan hash-bound MU i tranzitivni
source review, potpuna pre-driver SQL granica i njeni SQL/parser/callsite/
shutdown testovi, reviewed stop boundary, odobren izvršiv package i wrapper,
fresh staging identity/protection/lock dokazi, bezbedan runtime record,
historical linkage procena i potvrđen cleanup/reverse unlock.
Ostali parent operator/license/version/preview/tests-payload/log-policy i
functional gate-ovi ostaju otvoreni. Arhiviran schema PASS ne zatvara te gate-ove.
Nedostajući runtime brojači ostaju NOT_MEASURED.

SSH u ovom nastavku korišćen je samo za statički pregled ova dva fajla.
Prethodni izveštaj sa SSH count 0 opisuje ranije izvršenje, a ne ovaj nastavak.
Deploy NO. Production touched NO.
## Stvarno izvršena lokalna verifikacija

Docker slika raspitajse-data-readiness-2715:latest, --network none, read-only
repo mount, disposable /tmp i executable privatni /root tmpfs.
Izvršeni su test-local-readiness.py (8 testova), test-decision-package.py
(8 testova), test.py (9 testova), test-revision3-evidence.py,
test-transaction.py, test-resolver-diagnostics.py, test-final.py i
php -n test-bootstrap-query-boundary.php. To su sintetički/offline testovi,
bez WordPress bootstrapa, stvarne DB konekcije ili stvarnih staging lockova.
Testovi uspešnog matching source-a i neispravnih hashova, nedostajućih fajlova,
symlinkova, nedozvoljenih putanja, stale/malformed/duplicate evidence-a i
lažnog runtime approval-a prolaze. Postojeći controller testovi pokrivaju
lokalne lock/marker/process/component/cleanup/reverse-unlock neuspehe.
To nije dokaz novog kompletno zaštićenog runtime launcher-a.

Prvi pokušaj resolver testa odbijen je jer /root tmpfs nije bio executable.
Fixture zahteva os.access(X_OK). Posle korekcije isključivo Docker tmpfs
opcije, suite prolazi. Produkcioni resolver trust kriterijumi nisu menjani.
Runtime SQL normalizacija/callsite/early-shutdown novog guarda ostaju NOT_RUN
jer takav pregledan runtime package nije završen.

Ponovljiv ulaz je tools/parity/run-local-readiness-offline.sh, unutar navedenog
izolovanog kontejnera. Status cele dijagnostike ostaje BLOCKED.