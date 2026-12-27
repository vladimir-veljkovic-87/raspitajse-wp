# Local browser regression

The current -Profile command measures [filter access and result visibility](FILTER-ACCESS.md).
For [2.73.7](FILTER-PERFORMANCE.md) use the test commit documented there.
For the historical [2.73.6 comparison](PERFORMANCE.md) use its documented test commit.

From the clean repository root in PowerShell with Docker Desktop, the local raspitajse-data-readiness-2715 image, Node 24, Chrome and playwright-core 1.55.0 available to Node:

```powershell
$env:NODE_PATH = "$env:TEMP\rs2731-pw\node_modules"
# If absent, install the runner separately before the offline test.
npm install --prefix "$env:TEMP\rs2731-pw" --ignore-scripts --no-audit --no-fund playwright-core@1.55.0
pwsh -NoProfile -File tools/mobile/run.ps1
```

The runner clones HEAD inside a disposable networkless container. Node binds loopback port 18731 and forwards requests over docker exec to the container loopback. Playwright rejects other origins. The synthetic session issuer and verifier are test-only. Never serve these tools on a site. The fixture uses actual WordPress, Superio parent and child, CMB2 and WPJB with a configured offcanvas sidebar, synthetic candidate sessions, intercepted mail, disabled scheduled work and no external fonts or APIs. The 2.73.4 runner also loads local WooCommerce and Paid Listings. It does not load CAPTCHA or a production database.

The browser prints three guest samples for list and detail (390 × 844, separate cold contexts, no throttling, warmed PHP/MariaDB, 2.5 seconds after load, LCP in ms and CLS session windows). Evidence goes to a new temporary directory. The checked-in before shots show the original layout after guarding the missing optional checkout function so the loading overlay can finish. The after shots use the same fixture. Run tools/account/run.sh separately in a fresh container for account regressions.

## Employer review (2.73.2)

The same command runs the employer suite after candidate submission. Use a fresh evidence directory. The fixture adds WP Private Message, project access and document controls, application tracking and the free job policy. The original 2.73.2 fixture seeded conversations. The current runner creates them through first contact below and dispatches vendor AJAX hooks. No purchase or real candidate data is involved.

At 360, 390, 768 and 1440 px the employer follows the local dashboard link, finds the application and checks the review dialog and focus return. At 390 (touch) and 1440 (keyboard), Chrome downloads the CV and sends two replies. The original candidate context checks both messages and downloads the separate attachment. SHA-256 must match the respective upload. A guest and unrelated employer must see neither the application nor the replies and must receive HTTP 403 for both documents.

See [employer evidence](evidence/employer/) for the synthetic 390 px layout before fixes (seed), the application cards, review, validation and received replies. External avatars are blocked. No fixture PDF or browser state is committed.

## Applicant contact (2.73.4 revision 2)

The default run.ps1 command now starts five sequential disposable containers, one for each [grant set](PACKAGE-CONTACT.md). To repeat a single scenario use the -Plans parameter with basic, gold, platinum, diamond-base or diamond-extended. Evidence is grouped by scenario. Only basic runs the guest layout, metrics and SEO phases. Each scenario submits two applications through Chrome, checks the owner's four viewport sizes and exercises the complete conversation on touch at 390 px and keyboard at 1440 px.

The original 2.73.3 and 2.73.4 behavior is preserved in Git history. The revised application form requires a verified candidate submission on the employer's own published job. It uses the WP Private Message handler and validates both nonces and the recipient. No CV database access is needed for this form. A direct message without the application binding uses separate grant and profile checks.

The test starts without any prepared correspondence. It checks closure after rendering, foreign accounts, incorrect recipients, invalid nonces, duplicate submissions, candidate replies and private documents. The basic scenario also changes packages during existing conversations. Independent outreach uses the real authenticated AJAX handler with a third candidate who did not apply. No order, payment or external delivery occurs. Run tools/account/run.sh in its own fresh networkless container for additional identity, status and single-grant regressions.

## Job SEO (2.73.5)

Run the PowerShell command above from a clean branch. The SEO phase follows the two browser applications. It temporarily loads All in One SEO 4.8.6.1 alongside WP Job Board Pro 1.2.86, Superio and its child theme, CMB2, WooCommerce, Paid Listings, WP Private Message and project MU plugins. The isolated CLI changes one synthetic listing and resets it before the employer suite. No global indexing policy is changed.

### Local evidence

Before loading raspitajse-job-seo.php, the same disposable site returned 200 with one canonical without the tracking parameter, max-image-preview:large and one WPJB JobPosting. Salary fields were empty and currency was an encoded symbol. The record lacked jobLocation even with map and taxonomy data. With yesterday's deadline, the response still returned 200, JobPosting, application controls and a canonical. Its URL remained in both the filtered and unfiltered results and the AIOSEO job sitemap.

After the fix, Chrome 159.0.8154.58 and HTTP checks on 1164dc04f081206c34240dfd5ec2e912afb4ffff gave the following counts. The two result pages were disjoint. Filter counts use Inzenjer. XML counts refer to job_listing-sitemap.xml.

| State | HTTP | Robots | Canonical | JobPosting | Pages | Filter | XML URLs |
|---|---:|---|---:|---:|---|---:|---:|
| Active today | 200 | max-image-preview:large | 1 | 1 | 6+4 | 2 | 10 |
| Deadline yesterday | 410 | noindex | 0 | 0 | 6+3 | 1 | 9 |
| Withdrawn from recruitment via filled flag | 410 | noindex | 0 | 0 | 6+3 | 1 | 9 |
| Draft | 404 | noindex | 0 | 0 | 6+3 | 1 | 9 |
| Private | 404 | noindex | 0 | 0 | 6+3 | 1 | 9 |
| Public without verified map location | 200 | max-image-preview:large | 1 | 0 | 6+4 | 2 | 10 |
| Republished with location | 200 | max-image-preview:large | 1 | 1 | 6+4 | 2 | 10 |

The local deadline is inclusive through 23:59:59 Europe/Belgrade. The CLI moved the deadline across the local day boundary without changing the system clock or running cron. No JobPosting appeared in list JSON-LD. The detail check walks all JSON-LD including @graph and retains the AIOSEO WebPage. The schema uses the WPJB footer filter and requires a title, description, date, employer, city matching a listing term and a two-letter country field from map metadata. Unverified salary, currency, remote work and other optional fields are omitted. Metadata checks include synthetic address, document and tracking markers.

Closed states rejected internal and email application requests with 403 and no application for the third candidate. The two original applications remained in the employer view for expired and filled states. Separate manual checks without AIOSEO gave 10 versus 9 URLs in the WordPress posts sitemap and presence versus absence in native search. Local plain permalinks only. No external indexing, cache invalidation on hosting, search engine submission or real email delivery was tested.

[390 px](evidence/seo/seo-390.png) · [1440 px](evidence/seo/seo-1440.png)
