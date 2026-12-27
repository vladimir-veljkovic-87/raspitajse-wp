# Codex Execution Report

- Task: Zadatak 2.74.2 — Zakazana obaveštenja kandidatima o novim oglasima
- Task ID: 2.74.2
- Result: PASS
- Recorded at (UTC): 2026-12-27T10:56:07Z
- Source branch: feature/task-2.74.2-job-alerts
- Source HEAD: f51c92c33012d20052bac8ab7c7dd9c2ce7ed786
- Source working tree clean: YES
- Staging deploy marker: unavailable
- Staging environment: unavailable

[Izveštaj 2.74.2](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/codex-reports/reports/20261227T105607Z-zadatak-2_74_2.md)

## Lokalni PASS

Specifikacija 66578279a5b3be50f260ea37c15aa9dbe76e51fc. Početni SHA f993df4efd571da3a89637c538aff7f157658b89. Potvrđen udaljeni HEAD feature/task-2.74.2-job-alerts f51c92c33012d20052bac8ab7c7dd9c2ce7ed786. Čisto radno stablo.

[Tabela, stanja i komande](https://github.com/vladimir-veljkovic-87/raspitajse-wp/blob/f51c92c33012d20052bac8ab7c7dd9c2ce7ed786/tools/mail/JOB-ALERTS.md) · [Integracioni testovi](https://github.com/vladimir-veljkovic-87/raspitajse-wp/tree/f51c92c33012d20052bac8ab7c7dd9c2ce7ed786/tools/mail)

Commit 76b70c60 proširuje tools/mail/run.sh i test.py, dodaje alerts.php i alert-workers.php. Završni commit dodaje JOB-ALERTS.md i ažurira README.md. Provereni scenariji nisu otkrili aplikativnu grešku. Poslovna pravila i mehanizmi ponavljanja ostali su nepromenjeni.

## Rezultati Job Alert proba

Brojevi označavaju SMTP pokušaje i prihvaćene poruke. Regresije 2.74.1 su odvojene.

| Slučaj | Očekivano | Izmereno | Stanje |
|---|---|---|---|
| Dnevno | 3/3 | 3/3 | 5 različitih oglasa, zatim prazan period |
| Nedeljno | 3/3 | 3/3 | 5 različitih oglasa, zatim prazan period |
| Dvonedeljno | 3/3 | 3/3 | 5 različitih oglasa, zatim prazan period |
| Mesečno | 3/3 | 3/3 | 5 različitih oglasa, zatim prazan period |
| Prerano, ponovljeno, prazno ili obrisano | 0/0 | 0/0 | Bez novih isporuka |
| Dva istovremena radnika i ponavljanje | 1/1 | 1/1 | Drugi zatekao aktivno zaključavanje |
| Odbijanje i uspešan pokušaj posle jednog sata | 2/1 | 2/1 | retryable_failed → delivered |
| Tri odbijanja | 3/0 | 3/0 | terminal_failed, prazna evidencija isporuke |
| WP-Cron i nastavak | 2/2 | 2/2 | 20 + 1 obrađenih, 19 praznih |
| Ukupno | 20/16 | 20/16 | 0 neočekivanih duplikata |

Stvarni WPJB upiti, sintetički zapisi, pravi lokalni STARTTLS prijemnik. Provereni primaoci, pošiljalac, Reply-To, tačni naslovi i lokalne veze oglasa, isključenje nacrta, isteklih i nepodudarnih oglasa. Lokalna kopija testnog bootstrap-a simulira oznaku staging za politiku pošiljaoca. Docker bez spoljne mreže, privremena MariaDB, sistemska isporuka zabranjena.

Za kalendarske granice i odložene pokušaje korišćeno je kontrolisano vreme servisa. Provereni su uključeni donji i isključeni gornji trenutak. Dva stvarna PHP procesa preklopljena su tokom SMTP pregovora. Pre ponavljanja posle odbijanja evidencija je bila prazna. Treći pokušaj proveravan je šest sati posle drugog.

Više stvarnih init ciklusa zadržalo je isti pojedinačni termin. Stari WPJB callback je odjavljen. Dospelost dva ciljna događaja pomerena je lokalno. Stvarni wp-cron.php obradio je evaluator i nastavak. Potvrđen je sledeći satni termin, prvobitno zakazivanje nastavka za 300 sekundi i njegovo uklanjanje nakon izvršenja. Nijedan drugi događaj nije pokrenut.

## Ograničenja i bezbednost

Ako SMTP prihvati poruku i potvrda se izgubi ili proces stane pre trajnog upisa, naredni pokušaj može proizvesti duplikat. Nepoznat ishod nije simuliran kao eksplicitno odbijanje. Hosting cron, stvarna isporučivost i monitoring ostaju zasebni.

Oba paketa prošla su iz zasebnih čistih klonova završnog SHA. PASS za 2.74.1, tools/account/run.sh sa 82 PASS zapisa, komunikacije, privatnost, PHP, Bash i Python sintaksu i git diff --check. Privremena kopija helpera prilagođena je lokalnim putanjama, višedelnoj oznaci i linku bez serverskih provera. Bez inventara, SSH-a, stvarnog staginga, spoljne pošte, izmena serverskog rasporeda, merge-a i deploya. Rollback nije potreban.

Production touched: NO
