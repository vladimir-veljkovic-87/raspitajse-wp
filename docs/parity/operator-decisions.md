# Odluke operatera — 2.71.6.2

Sve odluke su **PENDING**. Odgovori nisu uslov za završetak lokalnog paketa.
Potvrđene verzije, aktivacija, hashovi i 17 schema modela ne traže ručno odobravanje.

1. **Ko potvrđuje prava korišćenja i update/support kanal trećih strana?**
   Preporuka: dostaviti status vlasništva/izvora za Apus/Superio, WP Job Board Pro,
   Paid Listings, Private Message i Slider Revolution, bez ključeva; za ostale
   potvrditi javni/vendor kanal. GPL header nije dokaz premium support pretplate,
   a nedostajući header nije dokaz da treba kupovina. Repo-owned kod nije premium
   nabavka. Posledica: do potvrde ostaju postojeće verzije i entitlement gate.
2. **Prihvatate li aktuelne deployed verzije kao cilj kompatibilnosti?**
   Preporuka: WooCommerce 11.1.0, Elementor 4.2.4 i LiteSpeed 7.9.1, uz sve ostale
   verzije iz matrice, prvo proveriti lokalno; ne vraćati slepo stariji candidate.
   Posledica: potreban je zaseban source-reconciliation i compatibility zadatak,
   bez automatske instalacije ili deploya.
3. **Da li hosting potvrđuje da preview-domain prepisivanje više nije potrebno?**
   Preporuka: reverzibilno disable tek posle potvrde hosting vlasnika; posebno
   potvrditi auto-update i object-cache ownership. Predloženo izuzimanje samo
   `wp-content/mu-plugins/tests/` iz budućeg izvoza čuva repo testove i ne briše
   postojeći staging payload. Posledica: tačan future change scope mora biti odobren.
4. **Zadržavamo li HPOS i WPForms Lite, i kakva je staging log politika?**
   Preporuka: zadržati opaženu authority/edition, bez migracije; definisati pristup,
   redakciju i ograničeno zadržavanje debug logova. Posledica: promena funkcionalnih
   zahteva ili storage authority-ja traži zaseban migration/retention ugovor.
5. **Odobravate li najpre usku dijagnostiku historical write-a?**
   Preporuka: poseban zadatak sa jednom foreground vezom, identitetima/lockovima,
   prekidom pre prvog write-a i izlazom samo operation/table class/callsite/hash.
   Bez izvršavanja upita, transporta ili queue-a. Posledica: tek zasebno odobrenje
   omogućava tu dijagnostiku; ovaj paket ne odobrava SSH, runtime test ili deploy.
