# 2.73.8 — First usable job filter

## Change

The fallback opener used to be constructed in job-ui.js at jQuery ready, behind footer dependencies. On initial visits the Superio loading mask also blocked clicks. The child theme now binds the existing server-rendered form in wp_footer at priority 1 before the footer script queue. job-filters.js runs inline with localized labels. The original GET action, form elements and URL serialization survive. No replacement inputs, parallel form, duplicate initialization or new transport. CV behavior stays in job-ui.js. The initial main offcanvas archive skips the mask under the sidebar conditions in functions.php. Other layouts retain the previous preload policy. Native controls take precedence.

## Reproduce

Use the [runner prerequisites](README.md) with Node 24.22.3, Chrome 159.0.8154.58, playwright-core 1.55.0 and the existing Docker image. Start clean with the baseline 257106a1fcfc9562d01bcddfc95ea36c057da5c8 in history. Use fresh output directories.

```powershell
$env:NODE_PATH="$env:TEMP\rs2737-pw\node_modules"
pwsh -NoProfile -File tools/mobile/run.ps1 -Profile -Evidence "$env:TEMP\rs2738-A"
pwsh -NoProfile -File tools/mobile/run.ps1 -Profile -Evidence "$env:TEMP\rs2738-B"
node tools/mobile/filter-table.cjs "$env:TEMP\rs2738-A" "$env:TEMP\rs2738-B"
pwsh -NoProfile -File tools/mobile/run.ps1 -Plans basic
```

Run A used 6be0e9c2bae0d0841ab9184a3471e114c4236049. Run B and Basic used ab659d55b7d9aaf65e3c9ff6179c90fc333a5dfb with extra tests, table output and an opt-in fullwidth fixture. Same theme and profile. Each invocation uses a fresh networkless Docker clone with disposable MariaDB, local WordPress, intercepted mail and loopback-only browser routing. Two series, five cold samples per theme and view each. Same warmed server per pair, baseline first, cache disabled, 390 × 844 touch, CDP CPU 4×, 150 ms, 200000/93750 B/s down/up. CPU loop ratio and blank POST/download/upload timings document calibration.

## Reading the tables

All times in milliseconds. Each touch probe starts in its own context, directly navigating to the initial or captured filtered URL. All touch timestamps share navigation start. **touch.visible** requires the correct first job and count, visible styles, first line in viewport, no visible loader and a successful title hit test on two frames. **touch.controls** is DOM presence, **touch.available** the unobscured button hit test. Playwright taps the accessible button once both result and control are available. **touch.tap** is the trusted click, **touch.open** focus entering the visible search field in the open named dialog, **touch.input** the first trusted text input. **touch.gap** is open minus visible per sample, including automation and actionability checks. **touch.dom** is DOMContentLoaded end. No forced click, scripted opening or timed delay in these probes. After load and Select2 initialization the same value and focus must remain. All optimized probes require input before DOMContentLoaded ends.

Passive observations use separate contexts with no interaction during measurement. The initial list settles before a real form submission starts the filtered navigation. The two-second post-load observation window does not enter the event timestamps. **result** uses submit to the later of visible hit confirmation and title LCP. **filterMs** uses the hit confirmation alone. Other unprefixed metrics follow [2.73.7](FILTER-PERFORMANCE.md), including navigation-relative LCP and session-window CLS. Different contexts cannot be subtracted to infer interaction gaps. Small local samples in fixed order are not field metrics.

## Series 1

CPU 4.74×, calibration ms 190 / 1187 / 1220

| View | Metric | Before | Median | After | Median |
|---|---|---|---:|---|---:|
| list | lcp | 2332, 2392, 2668, 2332, 2276 | 2332 | 2264, 2276, 2408, 2228, 2284 | 2276 |
| list | cls | 0.0000802, 0.0000802, 0.0000563, 0.0000802, 0.0000563 | 0.0000802 | 0.0000802, 0.0000802, 0.0000802, 0.0000802, 0.0000802 | 0.0000802 |
| list | ttfb | 173, 177, 202, 160, 168 | 173 | 153, 154, 175, 156, 154 | 154 |
| list | requests | 65, 65, 65, 65, 65 | 65 | 64, 64, 64, 64, 65 | 64 |
| list | bytes | 606742, 606741, 606740, 606741, 606740 | 606741 | 530907, 530907, 530908, 530908, 606842 | 530908 |
| list | touch.visible | 5064, 4371, 4362, 4326, 4247 | 4362 | 2291, 2517, 2256, 2293, 2452 | 2293 |
| list | touch.controls | 4048, 4267, 4255, 4202, 4119 | 4202 | 2075, 2414, 2051, 2066, 2375 | 2075 |
| list | touch.available | 5055, 4362, 4358, 4323, 4240 | 4358 | 2075, 2414, 2051, 2066, 2375 | 2075 |
| list | touch.tap | 5178, 4507, 4470, 4812, 4332 | 4507 | 2473, 2692, 2437, 2515, 2582 | 2515 |
| list | touch.open | 5220, 4574, 4518, 4849, 4377 | 4574 | 2516, 2751, 2494, 2569, 2632 | 2569 |
| list | touch.input | 5362, 4754, 4679, 4953, 4507 | 4754 | 2617, 2920, 2614, 2699, 2704 | 2699 |
| list | touch.gap | 156, 203, 156, 523, 130 | 156 | 225, 234, 238, 276, 180 | 234 |
| list | touch.dom | 3965, 4036, 4058, 4043, 3978 | 4036 | 3830, 4033, 3590, 3640, 4056 | 3830 |
| filtered | lcp | 2104, 2132, 2176, 2036, 2416 | 2132 | 2700, 2116, 2168, 2100, 2452 | 2168 |
| filtered | cls | 0.0000576, 0.0000576, 0.0000576, 0.0000576, 0.0000576 | 0.0000576 | 0.0000576, 0.0000576, 0.0000576, 0.0000576, 0.0000576 | 0.0000576 |
| filtered | ttfb | 162, 165, 203, 161, 519 | 165 | 159, 160, 163, 173, 177 | 163 |
| filtered | requests | 65, 65, 65, 65, 65 | 65 | 65, 64, 65, 65, 64 | 65 |
| filtered | bytes | 606259, 606259, 606259, 606259, 606259 | 606259 | 606326, 530393, 606326, 606325, 530391 | 606325 |
| filtered | result | 2108, 2138, 2181, 2049, 2417 | 2138 | 2704, 2119, 2172, 2106, 2459 | 2172 |
| filtered | filterMs | 2105, 2138, 2178, 2049, 2413 | 2138 | 2703, 2119, 2169, 2106, 2456 | 2169 |
| filtered | pre | 15, 16, 14, 15, 353 | 15 | 13, 13, 16, 16, 16 | 16 |
| filtered | wait | 150, 152, 194, 150, 167 | 152 | 150, 150, 150, 161, 168 | 150 |
| filtered | transfer | 60, 66, 66, 61, 58 | 61 | 57, 75, 72, 60, 55 | 60 |
| filtered | display | 1883, 1904, 1906, 1823, 1840 | 1883 | 2484, 1881, 1933, 1870, 2219 | 1933 |
| filtered | ready | 2037, 2054, 2102, 1933, 2388 | 2054 | 2678, 2051, 2124, 2072, 2353 | 2124 |
| filtered | blocked | 64, 80, 71, 112, 24 | 71 | 21, 65, 41, 30, 96 | 41 |
| filtered | dom | 3919, 3972, 4002, 3885, 4493 | 3972 | 4514, 3641, 3933, 3903, 3966 | 3933 |
| filtered | controls | 3978, 4040, 4079, 3940, 4544 | 4040 | 2678, 2051, 2124, 2072, 2353 | 2124 |
| filtered | load | 4128, 4173, 4209, 4080, 4687 | 4173 | 4718, 3843, 4860, 4104, 4159 | 4159 |
| filtered | cached | 0, 0, 0, 0, 0 | 0 | 0, 0, 0, 0, 0 | 0 |
| filtered | touch.visible | 2218, 2478, 2394, 2361, 3171 | 2394 | 2330, 2369, 2255, 2241, 3012 | 2330 |
| filtered | touch.controls | 4210, 4208, 4183, 4180, 4668 | 4208 | 2117, 2115, 2054, 2038, 2802 | 2115 |
| filtered | touch.available | 4210, 4208, 4183, 4180, 4668 | 4208 | 2117, 2115, 2054, 2038, 2802 | 2115 |
| filtered | touch.tap | 4401, 4352, 4334, 4332, 4799 | 4352 | 2497, 2580, 2425, 2385, 3164 | 2497 |
| filtered | touch.open | 4447, 4386, 4372, 4371, 4826 | 4386 | 2536, 2638, 2461, 2425, 3210 | 2536 |
| filtered | touch.input | 4626, 4497, 4477, 4491, 4912 | 4497 | 2612, 2815, 2566, 2500, 3295 | 2612 |
| filtered | touch.gap | 2229, 1908, 1978, 2010, 1655 | 1978 | 206, 269, 206, 184, 198 | 206 |
| filtered | touch.dom | 3996, 4044, 4014, 3993, 4546 | 4014 | 3687, 3647, 3575, 3590, 4350 | 3647 |

## Series 2

CPU 4.60×, calibration ms 181 / 1186 / 1399

| View | Metric | Before | Median | After | Median |
|---|---|---|---:|---|---:|
| list | lcp | 2312, 2292, 2248, 2300, 2264 | 2292 | 2264, 2228, 2236, 2244, 2220 | 2236 |
| list | cls | 0.0000802, 0.0000563, 0.0000802, 0.0000563, 0.0000563 | 0.0000563 | 0.0000802, 0.0000802, 0.0000802, 0.0000802, 0.0000802 | 0.0000802 |
| list | ttfb | 153, 154, 153, 153, 154 | 153 | 155, 154, 154, 154, 153 | 154 |
| list | requests | 66, 66, 66, 66, 66 | 66 | 65, 65, 65, 65, 65 | 65 |
| list | bytes | 607667, 607667, 607666, 607666, 607667 | 607667 | 531835, 531833, 531833, 531833, 531833 | 531833 |
| list | touch.visible | 4266, 4241, 4259, 4249, 4231 | 4249 | 2214, 2253, 2258, 2239, 2254 | 2253 |
| list | touch.controls | 4132, 4104, 4128, 4113, 4097 | 4113 | 2031, 2086, 2069, 2050, 2062 | 2062 |
| list | touch.available | 4259, 4235, 4252, 4242, 4224 | 4242 | 2031, 2086, 2069, 2050, 2062 | 2062 |
| list | touch.tap | 4354, 4329, 4335, 4333, 4308 | 4333 | 2370, 2400, 2417, 2394, 2397 | 2397 |
| list | touch.open | 4397, 4370, 4372, 4370, 4341 | 4370 | 2409, 2438, 2451, 2441, 2442 | 2441 |
| list | touch.input | 4522, 4479, 4508, 4481, 4444 | 4481 | 2499, 2513, 2569, 2560, 2551 | 2551 |
| list | touch.gap | 131, 129, 113, 121, 110 | 121 | 195, 185, 193, 202, 188 | 193 |
| list | touch.dom | 4007, 4002, 4027, 4001, 3992 | 4002 | 3577, 3621, 3595, 3573, 3600 | 3595 |
| filtered | lcp | 2088, 2080, 2052, 2040, 2088 | 2080 | 2076, 2012, 2100, 2072, 2092 | 2076 |
| filtered | cls | 0.0000576, 0.0000576, 0.0000338, 0.0000338, 0.0000576 | 0.0000576 | 0.0000576, 0.0000576, 0.0000576, 0.0000576, 0.0000338 | 0.0000576 |
| filtered | ttfb | 170, 159, 162, 159, 159 | 159 | 159, 159, 160, 161, 158 | 159 |
| filtered | requests | 66, 66, 66, 66, 66 | 66 | 66, 65, 66, 66, 66 | 66 |
| filtered | bytes | 607184, 607183, 607186, 607183, 607184 | 607184 | 607251, 531316, 607250, 607250, 607250 | 607250 |
| filtered | result | 2098, 2086, 2061, 2046, 2092 | 2086 | 2079, 2028, 2105, 2076, 2097 | 2079 |
| filtered | filterMs | 2098, 2086, 2061, 2046, 2091 | 2086 | 2075, 2028, 2102, 2070, 2092 | 2075 |
| filtered | pre | 13, 11, 17, 12, 13 | 13 | 12, 13, 15, 15, 13 | 13 |
| filtered | wait | 161, 150, 150, 150, 150 | 150 | 150, 150, 150, 150, 150 | 150 |
| filtered | transfer | 54, 80, 62, 66, 67 | 66 | 71, 62, 62, 62, 62 | 62 |
| filtered | display | 1870, 1845, 1832, 1818, 1862 | 1845 | 1846, 1803, 1878, 1849, 1872 | 1849 |
| filtered | ready | 1969, 2023, 2034, 1940, 2031 | 2023 | 2030, 1928, 2050, 2030, 2064 | 2030 |
| filtered | blocked | 125, 60, 22, 103, 56 | 60 | 42, 96, 47, 36, 23 | 42 |
| filtered | dom | 3939, 3953, 3911, 3904, 3878 | 3911 | 3903, 3513, 3928, 3924, 3909 | 3909 |
| filtered | controls | 3990, 4006, 3958, 3957, 3931 | 3958 | 2030, 1928, 2050, 2030, 2064 | 2030 |
| filtered | load | 4143, 4175, 4120, 4113, 4082 | 4120 | 4098, 3718, 4127, 4128, 4102 | 4102 |
| filtered | cached | 0, 0, 0, 0, 0 | 0 | 0, 0, 0, 0, 0 | 0 |
| filtered | touch.visible | 2271, 2279, 2271, 2242, 2230 | 2271 | 2246, 2246, 2251, 2269, 2232 | 2246 |
| filtered | touch.controls | 4137, 4110, 4102, 4047, 4085 | 4102 | 2075, 2070, 2071, 2091, 2052 | 2071 |
| filtered | touch.available | 4137, 4110, 4102, 4047, 4085 | 4102 | 2075, 2070, 2071, 2091, 2052 | 2071 |
| filtered | touch.tap | 4272, 4229, 4218, 4150, 4188 | 4218 | 2378, 2350, 2388, 2388, 2334 | 2378 |
| filtered | touch.open | 4312, 4256, 4250, 4179, 4220 | 4250 | 2417, 2389, 2428, 2426, 2369 | 2417 |
| filtered | touch.input | 4425, 4348, 4341, 4251, 4318 | 4341 | 2507, 2495, 2510, 2512, 2466 | 2507 |
| filtered | touch.gap | 2041, 1977, 1979, 1937, 1990 | 1979 | 171, 143, 177, 157, 137 | 157 |
| filtered | touch.dom | 4017, 3991, 3993, 3954, 3975 | 3991 | 3625, 3625, 3594, 3636, 3610 | 3625 |


## Decision

Keep the change. Filtered gap medians fell 1978 → 206 ms and 1979 → 157 ms. Initial gap medians rose 78 and 72 ms while initial navigation-to-focus fell by 2005 and 1929 ms. Passive submit-to-result changed by +34 and −7 ms. Filtered CLS medians stayed at 0.0000576. One additional baseline response in B compared with A remains unattributed. Compare within each series. No consistent speedup claimed for result painting.

Basic regression passed at 360, 390, 768 and 1440 px. One fallback form, named search and location, focus indication, forward and reverse tab, Escape and focus return, empty results, exact job sets, reset, reload, history, single navigation per submit and sort selection by URL. Native fullwidth sidebar accepts input without a duplicate opener. Seven SEO steps including pagination passed, plus application with CV, attachment access checks and communication. Other packages were not rerun.

[Initial before](evidence/access/before-list.png) · [initial after](evidence/access/after-list.png) · [filtered before](evidence/access/before-filtered.png) · [filtered after](evidence/access/after-filtered.png) · [dialog](evidence/access/filters.png) · [native sidebar](evidence/access/native.png). Settled list images from A match byte for byte in each pair.
