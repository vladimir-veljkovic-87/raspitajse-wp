# Local browser regression

From the clean repository root in PowerShell with Docker Desktop, the local raspitajse-data-readiness-2715 image, Node 24, Chrome and playwright-core 1.55.0 available to Node:

```powershell
$env:NODE_PATH = "$env:TEMP\rs2731-pw\node_modules"
# If absent, install the runner separately before the offline test.
npm install --prefix "$env:TEMP\rs2731-pw" --ignore-scripts --no-audit --no-fund playwright-core@1.55.0
pwsh -NoProfile -File tools/mobile/run.ps1
```

The runner clones HEAD inside a disposable networkless container. Node binds loopback port 18731 and forwards requests over docker exec to the container loopback. Playwright rejects other origins. The synthetic session issuer and verifier are test-only. Never serve these tools on a site. The fixture uses actual WordPress, Superio parent and child, CMB2 and WPJB with a configured offcanvas sidebar, synthetic candidate sessions, intercepted mail, disabled scheduled work and no external fonts or APIs. It does not load WooCommerce, CAPTCHA or a production database.

The browser prints three guest samples for list and detail (390 × 844, separate cold contexts, no throttling, warmed PHP/MariaDB, 2.5 seconds after load, LCP in ms and CLS session windows). Evidence goes to a new temporary directory. The checked-in before shots show the original layout after guarding the missing optional checkout function so the loading overlay can finish. The after shots use the same fixture. Run tools/account/run.sh separately in a fresh container for account regressions.

## Employer review (2.73.2)

The same command runs the employer suite after candidate submission. Use a fresh evidence directory. The fixture adds WP Private Message, project access and document controls, application tracking and the free job policy. Page links and two existing conversations are seeded locally. The AJAX router dispatches only authenticated selection and reply hooks. It does not simulate a successful reply. Starting a conversation, package purchases and candidate database access are outside this scenario.

At 360, 390, 768 and 1440 px the employer follows the local dashboard link, finds the application and checks the review dialog and focus return. At 390 (touch) and 1440 (keyboard), Chrome downloads the CV and sends two replies. The original candidate context checks both messages and downloads the separate attachment. SHA-256 must match the respective upload. A guest and unrelated employer must see neither the application nor the replies and must receive HTTP 403 for both documents.

See [employer evidence](evidence/employer/) for the synthetic 390 px layout before fixes (seed), the application cards, review, validation and received replies. External avatars are blocked. No fixture PDF or browser state is committed.
