# 2.73.4 — Revizija 2 — Kontakt sa prijavljenim kandidatima

Odluka vlasnika od 15.12.2026. je u [specifikaciji](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/eb8bb53d952f509adf8a0a192f79e73113fb6c80/tasks/current.md). Ova matrica zamenjuje zaključak prve revizije o potrebi za CV paketom za prvu poruku iz prijave.

## Lokalni rezultat

Svaka ćelija prikazuje očekivano / izmereno. Baza označava serversko pravo pretrage preko Raspitajse_Account_Access::directory. Nezavisni kontakt je slanje privatne poruke trećem kandidatu bez prijave, preko izvornog AJAX handlera. Prava iz prijave proverena su na 390 i 1440 px.

| Varijanta | Svoja prijava | CV prilog | Prva poruka | Odgovor | Baza | Nezavisni kontakt | Promena kvota iz prijave |
|---|---|---|---|---|---|---|---|
| Basic Free | da/da | da/da | da/da | da/da | ne/ne | ne/ne | 0/0 |
| Gold | da/da | da/da | da/da | da/da | ne/ne | ne/ne | 0/0 |
| Platinum | da/da | da/da | da/da | da/da | da/da | da/da | 0/0 |
| Diamond bez dodatnih prava | da/da | da/da | da/da | da/da | ne/ne | ne/ne | 0/0 |
| Diamond sa oba ugovorena prava | da/da | da/da | da/da | da/da | da/da | da/da | 0/0 |

## Kako se dokazuje pravo

- [Prijava](../../wp-content/mu-plugins/raspitajse-first-contact.php) mora biti objavljena, vezana za objavljeni oglas ovlašćenog poslodavca i za obostrano povezan profil kandidata koji je autor prijave. Proveravaju se statusi naloga i zatvaranje. Slanje ponavlja proveru i zahteva nonce sesije, vezu prijave sa primaocem i vendor nonce. Postojeći razgovor otvara se preko Poruka uz proveru učesnika. Ponovljeni zahtev nakon uspeha ne kreira novi razgovor. Konkurentni zahtevi nisu testirani.
- [Prilog](../../wp-content/mu-plugins/raspitajse-private.php) se proverava posebno kroz konkretnu prijavu i SHA-256 poslatog PDF-a. Učesnici razgovora i pristup njihovim dokumentima zadržavaju postojeće kontrole.
- [Baza](../../wp-content/mu-plugins/raspitajse-account-access.php) zahteva važeću CV dodelu za običnog poslodavca. Nezavisni kontakt dodatno zahteva važeću dodelu kontakta, provere WPJB i Paid Listings i dostupan profil. Provera važi i kad iz zahteva izostanu oba polja prijave. Za WPJB kontakt mejlom dodat je uslov pre obrade, bez testa stvarne isporuke mejla.
- [Lokalne dodele](packages.php) koriste stvarne WooCommerce proizvode i Paid Listings. Basic nema dodelu. Gold i osnovni Diamond imaju dodelu oglasa. Platinum i prošireni Diamond imaju dodele oglasa, CV baze i kontakta. To su sintetičke kombinacije prava. Aplikacija ne donosi odluku po nazivu, ceni ili fiksnom ID-u proizvoda.
- [Browser test](employer.cjs) poredi broj razgovora, poruka, WPJB obaveštenja, presretnutih mejlova i nenultih brojača dodela. Negativni slučajevi obuhvataju gosta, drugu firmu, nepovezanog kandidata, zamenu primaoca, nevažeće nonce vrednosti i zatvaranje naloga posle otvaranja obrasca. [Regresije naloga](../account/applicant-contact.php) proveravaju i neodobrene naloge, nepodudarnog autora, tuđ oglas i pojedinačne dodele.

## Otvoreno povezivanje kataloga

Nedostaje potvrđena veza stvarnih WooCommerce proizvoda i ugovora sa dodelama prava. Za svaki proizvod treba potvrditi koje dodele nastaju i kako ističu ili se opozivaju. Diamond dobija samo stvarno dodeljena prava. Nije pretpostavljen univerzalni Diamond paket. Nisu testirani kupovina, naplata, aktivacija iz narudžbine ni živa konfiguracija. Cene, trajanja i limiti nisu menjani.

[Postupak](README.md) · [Snimci Basic Free](evidence/applicant-contact-r2/)
