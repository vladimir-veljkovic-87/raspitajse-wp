# 2.73.6 — Mobile performance

Compare 8768939fa959820dad569b43b379658eff6be800 with f132453fa6d9e451760c292665abfe079ed81ecf. See [runner prerequisites](README.md). From a clean repository with both commits available run

```powershell
$env:NODE_PATH = "$env:TEMP\rs2731-pw\node_modules"
pwsh -NoProfile -File tools/mobile/run.ps1 -Profile
pwsh -NoProfile -File tools/mobile/run.ps1 -Plans basic
```

Chrome 159.0.8154.58 headless, Node 24.22.3, playwright-core 1.55.0. Each command clones HEAD inside the offline Docker fixture. The profile serves both child themes on one warmed WordPress and MariaDB instance using identical synthetic jobs, long titles, a generated local logo and gzip for text and JavaScript. Mail intercepted, external origins blocked. No remote fonts, real catalog, hosting stack or third-party services. The functional run's older unthrottled metrics are excluded.

Each theme gets a warm list and detail navigation, then five cold guest contexts per page at 390 × 844 with touch. CDP before navigation disables cache and sets 4× CPU, 150 ms latency, 200000 B/s down and 93750 B/s up. The median CPU loop ratio and elapsed blank POST, 200000 B download and 93750 B upload were 4.89× and 183/1202/1244 ms in run A, 4.52× and 185/1196/1237 ms in run B.

The observation ends two seconds after load. LCP is the last buffered candidate, CLS the maximum session window excluding recent input, TTFB navigation responseStart. Count local CDP responses and sum loadingFinished encodedDataLength before interaction. Filter time runs from submit to the frame following a visible result title with the loading cover gone. One result required. This includes navigation and is not field INP. Fixed order and synthetic data limit interpretation of small timing differences.

## Samples and medians

### Run A

| Page | Theme | Metric | Samples | Median |
|---|---|---|---|---|
| list | before | LCP ms | 2320, 2304, 2328, 2296, 2384 | 2320 |
| list | before | CLS | 0.0610378, 0.0610378, 0.0610378, 0.0610378, 0.0610378 | 0.0610378 |
| list | before | TTFB ms | 153, 157, 156, 154, 155 | 155 |
| list | before | Requests | 65, 65, 65, 65, 65 | 65 |
| list | before | Bytes | 606566, 606564, 606564, 606564, 606565 | 606564 |
| list | before | Filter ms | 4177, 4175, 4171, 4088, 4273 | 4175 |
| list | after | LCP ms | 2436, 2516, 2424, 2364, 2476 | 2436 |
| list | after | CLS | 0.0000802, 0.0000802, 0.0000802, 0.0000802, 0.0000802 | 0.0000802 |
| list | after | TTFB ms | 155, 223, 154, 155, 251 | 155 |
| list | after | Requests | 65, 65, 65, 65, 65 | 65 |
| list | after | Bytes | 606742, 606744, 606742, 606742, 606742 | 606742 |
| list | after | Filter ms | 4166, 4136, 4176, 4172, 4139 | 4166 |
| detail | before | LCP ms | 2884, 2864, 2888, 2872, 2900 | 2884 |
| detail | before | CLS | 0.0001111, 0.0001111, 0.0001111, 0.0001111, 0.0001111 | 0.0001111 |
| detail | before | TTFB ms | 155, 155, 155, 154, 155 | 155 |
| detail | before | Requests | 64, 64, 64, 64, 64 | 64 |
| detail | before | Bytes | 531010, 531009, 531012, 531010, 531012 | 531010 |
| detail | after | LCP ms | 2292, 2316, 2296, 2316, 2316 | 2316 |
| detail | after | CLS | 0.0001111, 0.0001111, 0.0001111, 0.0001111, 0.0001111 | 0.0001111 |
| detail | after | TTFB ms | 153, 152, 155, 155, 155 | 155 |
| detail | after | Requests | 64, 64, 64, 64, 64 | 64 |
| detail | after | Bytes | 531232, 531232, 531232, 531231, 531233 | 531232 |

### Run B (independent clean clone)

| Page | Theme | Metric | Samples | Median |
|---|---|---|---|---|
| list | before | LCP ms | 2332, 2424, 2320, 2404, 2316 | 2332 |
| list | before | CLS | 0.0610378, 0.0609589, 0.0610378, 0.0610378, 0.0610378 | 0.0610378 |
| list | before | TTFB ms | 155, 154, 154, 159, 155 | 155 |
| list | before | Requests | 65, 65, 65, 65, 65 | 65 |
| list | before | Bytes | 606564, 606563, 606565, 606566, 606564 | 606564 |
| list | before | Filter ms | 4122, 4224, 4197, 4145, 4162 | 4162 |
| list | after | LCP ms | 2320, 2412, 2496, 2288, 2448 | 2412 |
| list | after | CLS | 0.0000802, 0.0000563, 0.0000802, 0.0000802, 0.0000802 | 0.0000802 |
| list | after | TTFB ms | 154, 155, 204, 154, 222 | 155 |
| list | after | Requests | 65, 65, 65, 65, 65 | 65 |
| list | after | Bytes | 606742, 606742, 606742, 606742, 606744 | 606742 |
| list | after | Filter ms | 4143, 4407, 4164, 4158, 4109 | 4158 |
| detail | before | LCP ms | 2948, 2904, 2880, 2912, 2840 | 2904 |
| detail | before | CLS | 0.0001111, 0.0001111, 0.0001111, 0.0001111, 0.0001111 | 0.0001111 |
| detail | before | TTFB ms | 155, 154, 154, 154, 154 | 154 |
| detail | before | Requests | 64, 64, 64, 64, 64 | 64 |
| detail | before | Bytes | 531009, 531011, 531010, 531010, 531010 | 531010 |
| detail | after | LCP ms | 2272, 2336, 2292, 2276, 2260 | 2276 |
| detail | after | CLS | 0.0001111, 0.0001111, 0.0001111, 0.0001111, 0.0001111 | 0.0001111 |
| detail | after | TTFB ms | 154, 156, 155, 153, 155 | 155 |
| detail | after | Requests | 64, 64, 64, 64, 64 | 64 |
| detail | after | Bytes | 531234, 531232, 531231, 531233, 531232 | 531232 |

Run A screenshots — [list before](evidence/performance/before-list.png) · [list after](evidence/performance/after-list.png) · [detail before](evidence/performance/before-detail.png) · [detail after](evidence/performance/after-detail.png). List PNGs have identical SHA-256. Both detail captures retain the same visible layout.

## Decision

* List LCP was the job title. Select2 moved the jobs by 18.75 px and the fallback filter button moved the listing by 50 px. Match the enhanced ordering control height and reserve the fallback space until insertion. Browsers without :has retain the original fallback behavior. A 66 px pilot overcompensated by 16 px.
* Detail LCP was the v1 header. Discover its 23556 B CSS background early only for public unrestricted default headers without a featured image. The local 144 px employer logo already had dimensions and rendered at 50 and 100 px with automatic loading. Keep those dimensions.
* Render-blocking resource counts stayed at 26 and 25. Large list transfers included fa-solid-900.woff2 (75934 B), template.css (67182 B), themify.woff (56313 B), leaflet.js (41138 B), woocommerce.css (32609 B), jquery.min.js (30639 B) and bootstrap.css (25117 B). No safe removal established for icons, layout, location and commerce integrations or interactive dependencies. Same-version popup assets had different hashes. No global dequeue or script reordering.
* Excluded a trial in which PHP cached the previous symlink target and another with an invalid post-insertion placeholder assertion. The runner disables PHP realpath caching, compares the served stylesheet with the selected Git version, checks final button height and verifies the preload state on every navigation. Only the complete passing run appears above.

The detail improvement was 568 and 628 ms with no extra request. List CLS fell by over 99% in both runs. List LCP medians increased by 116 and 80 ms (5.0% and 3.4%). Four of ten final list TTFBs exceeded 200 ms versus none at baseline. Causality is unresolved. Keep the reservation for the consistent shift reduction given unchanged request counts, less than 200 extra list bytes, overlapping timing ranges across runs and essentially unchanged filter medians (−9 and −4 ms). No list speedup claimed. Recheck on representative devices before release.

All 40 measured navigations and 20 filter submissions passed the local HTTP failure and JS checks. Generic resource console errors are handled separately through local HTTP and request failure events because external requests are deliberately blocked. These results are local only.

Functional regression PASS in a third fresh clone with Basic. Guest and candidate layout, filters, focus and keyboard at 360/390/768/1440, CV submission and private download digests and denials at 390/1440, employer review, application contact, replies across package states, independent contact denial and SEO active → expired → filled → draft → private → incomplete → active. No full plan matrix rerun. Real catalog and Diamond contract remain separate.
