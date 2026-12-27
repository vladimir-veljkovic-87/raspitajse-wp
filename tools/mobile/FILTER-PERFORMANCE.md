# 2.73.7 — Time to visible job results

The child theme uses the existing Superio preload setting for this request only. At get_header, skip the startup mask on job archives containing the filter-title field sent by the search form (including an empty field). The initial archive and detail retain their settings. The same server query, links, URL navigation, access checks, sorting, pagination and form scripts remain in place. No cache policy changes.

## Reproduction

Follow [runner prerequisites](README.md) with Chrome 159.0.8154.58, Node 24.22.3, playwright-core 1.55.0, Docker Desktop and the local readiness image. Use a clean checkout of f10e0e78bf5150fecb7ab6529baed116bb68478b containing the baseline 5f2981755a1ad3c5d95706bdc4163673b77d8d9d in its history. Use fresh output directories.

```powershell
$env:NODE_PATH="$env:TEMP\rs2737-pw\node_modules"
npm install --offline --prefix "$env:TEMP\rs2737-pw" --ignore-scripts --no-audit --no-fund playwright-core@1.55.0
pwsh -NoProfile -File tools/mobile/run.ps1 -Profile -Evidence "$env:TEMP\rs2737-A"
pwsh -NoProfile -File tools/mobile/run.ps1 -Profile -Evidence "$env:TEMP\rs2737-B"
node tools/mobile/filter-table.cjs "$env:TEMP\rs2737-A" "$env:TEMP\rs2737-B"
pwsh -NoProfile -File tools/mobile/run.ps1 -Plans basic
```

The offline install assumes the pinned package is in the local npm cache. Each invocation of run.ps1 starts a fresh clone inside a disposable networkless container with WordPress, MariaDB and ten synthetic jobs. Mail is intercepted and browser requests restricted to the loopback relay. Both child themes run on the same warmed server in each series. Version switching verifies source bytes and disables PHP realpath caching. Series 1 used 0f2ed2a5d721745c50861f8a43b70afb9f9156e7. The next commit only added regression scenarios and the table generator. Series 2 and functional checks used f10e0e78bf5150fecb7ab6529baed116bb68478b.

## Measurement

Five fresh touch contexts per version per series at 390 × 844. CDP CPU 4×, 150 ms latency, 200000 B/s down and 93750 B/s up before navigation. Calibration rows give the observed CPU loop ratio and durations for blank POST, download and upload. Browser cache disabled throughout, including the second navigation. No decoded resource with zero transfer size observed. Both navigations pay for assets. No estimate of warm-cache behavior or production timing.

2.73.6 checked the first title and mask. Now require exactly one Inženjer Beograd 0 link in the new document, visible styles, first line within the viewport, no visible mask and two successive animation frames hitting the link. **result** uses the later of this check and the title's reported LCP. This avoids counting hidden text or early layout as success. The title is verified as LCP in every filtered sample. The 2 s settling wait is outside the timestamp. Screenshots show settled results. The fixed order and small samples limit conclusions about minor timing changes.

All times in ms. **filterMs** is submit to the frame check alone. **pre**, **wait**, **transfer**, **display** split result into submit to requestStart, request to first byte, HTML transfer and remaining time to confirmed display. Rounding and independent medians may affect sums. **ttfb** starts at navigation. **ready**, **dom**, **controls**, **load** are navigation-relative times for eligible title geometry, DOMContentLoaded end, observed filter opener and load end. **blocked** spans geometry to confirmed hit including frame scheduling. **cached** counts decoded resources with zero transferred bytes. CDP counts local responses and encoded bytes separately per navigation. CLS uses session windows. Prior unthrottled functional samples are excluded.

## Series 1

CPU 5.11×, calibration ms 190 / 1180 / 1219

| View | Metric | Before | Median | After | Median |
|---|---|---|---:|---|---:|
| list | lcp | 2272, 2292, 2904, 2396, 2260 | 2292 | 2248, 2388, 2264, 2260, 2284 | 2264 |
| list | cls | 0.0000802, 0.0000802, 0.0000802, 0.0000802, 0.0000802 | 0.0000802 | 0.0000802, 0.0000802, 0.0000802, 0.0000563, 0.0000802 | 0.0000802 |
| list | ttfb | 156, 154, 155, 156, 155 | 155 | 156, 189, 153, 154, 154 | 154 |
| list | requests | 65, 65, 65, 65, 65 | 65 | 65, 65, 65, 65, 65 | 65 |
| list | bytes | 606742, 606742, 606742, 606744, 606741 | 606742 | 606742, 606741, 606742, 606742, 606744 | 606742 |
| filtered | lcp | 2064, 2076, 2100, 2092, 2048 | 2076 | 2012, 2240, 2112, 2032, 2076 | 2076 |
| filtered | cls | 0.0000576, 0.0000576, 0.0000576, 0.0000576, 0.0000576 | 0.0000576 | 0.0000576, 0.0000576, 0.0001690, 0.0000338, 0.0000576 | 0.0000576 |
| filtered | ttfb | 162, 161, 163, 181, 158 | 162 | 158, 196, 161, 159, 160 | 160 |
| filtered | requests | 65, 65, 65, 65, 65 | 65 | 65, 65, 65, 65, 65 | 65 |
| filtered | bytes | 606293, 606295, 606293, 606293, 606295 | 606293 | 606260, 606259, 606260, 606259, 606260 | 606260 |
| filtered | result | 4171, 4154, 4133, 4229, 4133 | 4154 | 2016, 2248, 2116, 2039, 2082 | 2082 |
| filtered | filterMs | 4171, 4154, 4133, 4229, 4133 | 4154 | 2013, 2248, 2116, 2039, 2082 | 2082 |
| filtered | pre | 15, 14, 17, 21, 11 | 15 | 12, 15, 14, 12, 13 | 13 |
| filtered | wait | 150, 150, 150, 168, 150 | 150 | 150, 186, 150, 150, 150 | 150 |
| filtered | transfer | 70, 74, 74, 63, 63 | 70 | 66, 64, 74, 64, 65 | 65 |
| filtered | display | 3936, 3916, 3892, 3977, 3909 | 3916 | 1788, 1984, 1877, 1813, 1854 | 1854 |
| filtered | ready | 1959, 1962, 2041, 1980, 1929 | 1962 | 1923, 2130, 2071, 1926, 2010 | 2010 |
| filtered | blocked | 2209, 2189, 2088, 2241, 2201 | 2201 | 86, 114, 41, 110, 69 | 86 |
| filtered | dom | 3937, 3917, 3899, 3979, 3911 | 3917 | 3880, 4024, 3919, 3883, 3948 | 3919 |
| filtered | controls | 4006, 3969, 3952, 4076, 3967 | 3969 | 3932, 4109, 3960, 3941, 4011 | 3960 |
| filtered | load | 4152, 4123, 4096, 4183, 4099 | 4123 | 4083, 4232, 4110, 4076, 4156 | 4110 |
| filtered | cached | 0, 0, 0, 0, 0 | 0 | 0, 0, 0, 0, 0 | 0 |

## Series 2

CPU 4.21×, calibration ms 183 / 1201 / 1241

| View | Metric | Before | Median | After | Median |
|---|---|---|---:|---|---:|
| list | lcp | 2568, 2532, 2528, 2632, 2532 | 2532 | 2400, 2588, 2560, 2328, 2372 | 2400 |
| list | cls | 0.0000563, 0.0000563, 0.0000563, 0.0000563, 0.0000563 | 0.0000563 | 0.0000802, 0.0000563, 0.0000563, 0.0000802, 0.0000802 | 0.0000802 |
| list | ttfb | 176, 194, 169, 185, 172 | 176 | 156, 167, 178, 154, 154 | 156 |
| list | requests | 65, 65, 65, 65, 65 | 65 | 65, 65, 65, 65, 65 | 65 |
| list | bytes | 606742, 606744, 606742, 606742, 606742 | 606742 | 606742, 606743, 606741, 606742, 606743 | 606742 |
| filtered | lcp | 2324, 2256, 2224, 2192, 2184 | 2224 | 2240, 2268, 2064, 2032, 2060 | 2064 |
| filtered | cls | 0.0000576, 0.0000576, 0.0000576, 0.0000576, 0.0000576 | 0.0000576 | 0.0000576, 0.0000576, 0.0000338, 0.0000576, 0.0000576 | 0.0000576 |
| filtered | ttfb | 236, 181, 188, 202, 174 | 188 | 184, 173, 159, 160, 159 | 160 |
| filtered | requests | 65, 65, 65, 65, 65 | 65 | 65, 65, 65, 65, 65 | 65 |
| filtered | bytes | 606292, 606293, 606293, 606293, 606293 | 606293 | 606259, 606259, 606261, 606259, 606259 | 606259 |
| filtered | result | 4363, 4297, 4268, 4258, 4266 | 4268 | 2248, 2274, 2073, 2037, 2073 | 2073 |
| filtered | filterMs | 4363, 4297, 4268, 4258, 4266 | 4268 | 2248, 2273, 2073, 2037, 2073 | 2073 |
| filtered | pre | 21, 17, 22, 23, 19 | 21 | 21, 19, 12, 14, 13 | 14 |
| filtered | wait | 221, 169, 170, 187, 161 | 170 | 169, 160, 150, 150, 150 | 150 |
| filtered | transfer | 66, 61, 58, 72, 58 | 61 | 71, 70, 66, 61, 69 | 69 |
| filtered | display | 4055, 4050, 4019, 3976, 4028 | 4028 | 1987, 2025, 1846, 1810, 1842 | 1846 |
| filtered | ready | 2225, 2151, 2134, 2105, 2101 | 2134 | 2140, 2155, 1954, 1921, 1951 | 1954 |
| filtered | blocked | 2132, 2141, 2130, 2145, 2159 | 2141 | 101, 112, 116, 111, 119 | 112 |
| filtered | dom | 4102, 4038, 4015, 4001, 4017 | 4017 | 4024, 4066, 3923, 3885, 3938 | 3938 |
| filtered | controls | 4208, 4135, 4096, 4082, 4088 | 4096 | 4103, 4166, 3968, 3936, 3993 | 3993 |
| filtered | load | 4317, 4253, 4220, 4207, 4230 | 4230 | 4224, 4276, 4129, 4080, 4143 | 4143 |
| filtered | cached | 0, 0, 0, 0, 0 | 0 | 0, 0, 0, 0, 0 | 0 |


## Decision and checks

Keep the scoped change. Median submit-to-visible fell 4154 → 2082 ms and 4268 → 2073 ms. All final samples were faster than every baseline sample. Superio header.php and superio_body_classes use the same preload setting. The original mask waits for functions.js preloadSite, its timer and fade. The title was already laid out under it. Series 1 had identical filtered LCP medians despite a two-second visibility gain. There is no evidence this mask caused the prior initial-list LCP variation. Initial LCP varied even with unchanged loader behavior. Filtered CLS medians remained 0.0000576. The next filter opener still takes about four seconds and the same 65 responses are fetched. No claim of faster script initialization.

[Before](evidence/filter/before-filtered.png) and [after](evidence/filter/after-filtered.png) in series 1 have identical SHA-256. [Subsequent location search](evidence/filter/location-390.png) shows four matches.

PASS for both profiles with no detected local request or JS failures. Basic regression passed on 360/390/768/1440. At 390 touch and 1440 keyboard verify exact job sets (2 → 1 → reload → 4 → back to 1 → back to 2 → reset to 10), oldest sort selection via URL, application with CV, private file digests, access denials, first contact and replies. Also checked empty results, seven SEO steps with two-page archive membership and visibility changes. No full package matrix or live catalog checks.
