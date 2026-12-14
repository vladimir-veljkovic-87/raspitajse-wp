# Zadatak 2.72.4 — Revizija 2 — Slanje i preuzimanje privatnih dokumenata kroz stvarne forme

Status READY • Nastavak lokalne implementacije na grani `feature/task-2.72.4-private-files-messages` od `00bebcf6ba0785192439a6a4653bca239615f3ef`. Sačuvaj postojeće izmene i istoriju. Pročitaj original tasks/2.72.4.md na codex-tasks i izveštaj reports/latest.md na commitu `faecc3ee6721f9571d2e0245961555415adfeb63` grane codex-reports.

## Ishod

Završi preostalu lokalnu integraciju iz izveštaja PARTIAL. Korisnik kroz postojeću formu dodaje CV, prilaže dokument prijavi ili privatnoj poruci, a ovlašćeni primalac ga preuzima kroz aplikaciju. Iskoristi postojeći raspitajse-private.php, pravila 2.72.3 i tools/account. Ne ponavljaj inventar ili implementaciju već potvrđenih prava.

1. Poveži kontrole u interfejsu poruka, formi CV-a i prijave sa privatnim skladištem. Prati postojeće formate, ograničenja veličine, prevode i pravila slanja. Koristi projektne hookove i šablone bez menjanja core ili vendor koda. Sačuvaj slanje poruke bez priloga. Vezu dokumenta sa vlasnikom i konačnom prijavom ili porukom potvrdi na serveru. Obradi neuspešno čuvanje bez javne kopije, pogrešnog povezivanja ili lažne potvrde uspeha.
2. U izolovanom lokalnom WordPressu sa privremenom MariaDB i testnim web serverom pošalji stvarne multipart zahteve iz sva tri toka koristeći odgovarajuća polja, sesije i nonce. Proveri da forma zaista prikazuje kontrolu i upotrebljiv link. Za uspešnu prijavu koristi stvarnu obradu uz lokalno presretanje pošte. Direktni poziv helpera ili sideload ostaje samo dopunski test.
3. Preuzmi dokument preko HTTP linka koji izdaje aplikacija. Potvrdi sadržaj poređenjem bajtova ili otiska, tip sadržaja, bezbedno ime za preuzimanje i private/no-store. Proveri vlasnika, primaoca u odgovarajućem kontekstu, nepovezan nalog i gosta. Odbijanja ne otkrivaju privatni sadržaj ili putanju. Potvrdi pravila pristupa paketa i očuvanje kvote prema postojećem modelu.
4. Na sintetičkim primerima proveri dozvoljene formate, odbijanje nepodržanog i prevelikog fajla, nedostupno privatno skladište, očuvanje javnih slika i odsustvo javne kopije novih privatnih dokumenata. Lokalni RASPITAJSE_PRIVATE_DIR mora biti izvan javnih korena i aliasa testnog servera. Ne menjaj stvarne fajlove. Hosting, CDN i migracija starih URL-ova ostaju zasebne provere pre deploya.

## Verifikacija i objava

Pokreni ciljane integracije i povezane regresije iz tools/account, proveru privatnosti logova, lint i git diff --check. Ponovi ciljane testove iz čistog checkouta finalnog SHA. Koristi samo izolovane lokalne servise, sintetičke naloge i fajlove. Bez spoljne pošte, produkcije, SSH-a, staginga, merge-a i deploya.

Pushuj isti feature branch, potvrdi udaljeni SHA i objavi novi izveštaj na codex-reports pod ID-em 2.72.4 sa oznakom Revizija 2. Sačuvaj prethodni izveštaj. Prikaži za svaki tok rezultate forme, HTTP prenosa, veze sa objektom, dozvoljenog i odbijenog preuzimanja. Navedi početni i završni SHA, izmene, simulirane delove, ograničenja i link izveštaja. Lokalni PASS traži stvarne dokaze za sva tri toka. Za preostali lokalni nedostatak navedi PARTIAL i konkretan razlog. Ne uslovljavaj lokalni rezultat dostupnošću staginga. Uslovi 2.71 ostaju otvoreni.
