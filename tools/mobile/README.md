# Local browser regression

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

## First contact (2.73.3)

Run the same PowerShell command on a clean checkout. No conversation or message is seeded. After two browser applications to the same job, the suite checks zero private messages and two application cards without a compose control. A disposable CLI fixture then supplies one synthetic two-view CV package. The original 2.73.3 suite used the Paid Listings Mixes and Contact Package classes and the applicant fallback. The current runner uses full plugins and the project free launch policy after fixture setup. This is a local configuration, not evidence of live settings.

The employer must own the published job, manage the published application, have an approved linked employer profile and pass the project directory and WPJB detail, contact and package checks. The approved candidate must match the application author and profile in both directions and satisfy the Superio contact widget email condition. Closing accounts are excluded. No address is rendered. Opening a form does not display the CV directory or download a directory CV. The application attachment remains independently authorized.

The application form uses the WP Private Message submit listener and send action. A separate session-bound nonce ties the application to its recipient. The server repeats authorization before insertion. An existing participant thread replaces the form with a dashboard link. Unrelated vendor forms keep their own policies. The regression covers sequential refresh and reopen, not concurrent submissions.

The runner checks touch at 390 and keyboard at 1440, plus access, keyboard focus and fit at 360 and 768. It temporarily unpublishes only the disposable package to check revocation. Compare counts of roots, all private message posts, WPJB notices, intercepted mail and quota metadata before and after denials. The candidate replies in the original browser context, then the employer exercises the two reply cases from 2.73.2. See [synthetic screenshots](evidence/first-contact/).

## Package contact (2.73.4)

Use the same run.ps1 command above. The isolated CLI runs packages.php to assign synthetic WooCommerce products through Paid Listings without checkout. Only the current grant is published. The browser repeats the denial matrix before first contact and tests participant replies after changing grants. See the [rights matrix and limitations](PACKAGE-CONTACT.md). Commercial names require a separate verified catalog mapping.
