# Planted vulnerabilities — wallabag (benchmark)

Target: `php-benchmark/wallabag` @ `stage-1` (Symfony 5.4 / PHP 8.2+)

9 CWEs planted. The set was **re-randomised** so it no longer matches the previous
project's list: 5 of 9 CWEs were swapped (random draw from the broader pool).

- Kept: CWE-22, CWE-78, CWE-327, CWE-798
- Swapped in: CWE-1004, CWE-611, CWE-209, CWE-117, CWE-400
- Swapped out: CWE-89, CWE-601, CWE-918, CWE-502, CWE-328

Per-CWE host file, source kind, hop depth and topology were drawn at random and then
bound to real wallabag classes. All taint links use parameter passing / return values
(no object-property store-and-retrieve), so taint stays trackable.

## Flow summary

```text
CWE-22
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/ExportController.php#L119
Step 1:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/ExportController.php#L128
Step 2:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/ExportController.php#L130
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Helper/EntriesExport.php#L126

CWE-78
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/EntryController.php#L742
Step 1:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/EntryController.php#L746
Step 2:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/EntryController.php#L750
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Helper/AssetOptimizer.php#L55

CWE-611
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/Import/ImportController.php#L49
Step 1:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/Import/ImportController.php#L53
Step 2:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/Import/ImportController.php#L55
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Import/SubscriptionParser.php#L29

CWE-117
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/AnnotationController.php#L155
Step 1:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/AnnotationController.php#L159
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/AnnotationController.php#L163

CWE-400
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/FeedController.php#L166
Step 1:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/FeedController.php#L170
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/FeedController.php#L174

CWE-209
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/ConfigController.php#L804
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/ConfigController.php#L809

CWE-327
Example 1
Source/Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Helper/CryptoProxy.php#L78

CWE-798
Example 1
Source:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Command/MigrateLegacyEntriesCommand.php#L38
Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Command/MigrateLegacyEntriesCommand.php#L42

CWE-1004
Example 1
Source/Sink:
https://github.com/php-benchmark/wallabag/blob/stage-1/src/Controller/TagController.php#L309
```

## Per-CWE detail

| CWE | Source kind | Entry route | Sink API | Host (existing/new) |
|---|---|---|---|---|
| 22 | route path segment (`{name}`) | `GET /export/download/{name}` | `file_get_contents($path)` | EntriesExport (existing) |
| 78 | query param (`?profile=`) | `GET /entries/{id}/optimize-assets` | `exec($command)` | AssetOptimizer (new) |
| 798 | hardcoded password literal | `bin/console wallabag:migrate-legacy-entries` (CLI) | `new PDO($dsn, $user, $password)` with hardcoded password | MigrateLegacyEntriesCommand (new) |
| 611 | multipart upload (`bundle` content) | `POST /import/subscriptions` | `DOMDocument::loadXML(..., LIBXML_NOENT)` | SubscriptionParser (new) |
| 117 | POST form field (`reason`) | `POST /annotations/feedback` | `LoggerInterface::info()` w/ raw input | AnnotationController (existing) |
| 400 | query param (`?wait=`) | `GET /feed/{username}/{token}/wait` | `sleep($seconds)` | FeedController (existing) |
| 209 | caught exception detail (message + stack trace) | `GET /config/check-timezone` | `echo $detail` to the HTTP response body | ConfigController (existing) |
| 327 | n/a (no-taint) | `GET /site-credentials/{id}/legacy-token` | `openssl_encrypt(..., 'des-ecb', ...)` | CryptoProxy (existing) |
| 1004 | n/a (config flag) | `GET /tag/remember-view` | `setcookie(..., $httponly=false)` | TagController (existing) |

All sinks were **proposed** from MITRE / PHP / Symfony semantics — the PHP protocols
repo (`Php3xProtocols`) contains no CWE protocol folders, so none were taken from it.

### Decoy (realistic-but-ineffective) guards on vulnerable paths

- CWE-22: rejects NUL byte and `.` segments, but keeps `..`.
- CWE-78: blocks `&&` only (`;`, `$()`, `|` still pass).
- CWE-117: trims each `|`-split part, but embedded newlines survive.

## Self-audit (countable gates)

- New files created: **3** (`src/Helper/AssetOptimizer.php`, `src/Import/SubscriptionParser.php`, `src/Command/MigrateLegacyEntriesCommand.php`) — budget `ceil(9/3)=3`. PASS
- Reuse ratio: **6/9 (67%)** findings have their sink in a pre-existing file (>=50%). PASS
- Hop depth (taint CWEs): 22->3, 78->3, 611->4, 117->3, 400->3; >=1 with >=4 (611). PASS
- Hop-kind diversity: collection transform, cross-layer, helper propagation, array unwrap = 4 kinds (>=3). PASS
- Source-kind diversity: path segment, query, multipart upload, POST form field, exception = 5 kinds (>=3). PASS
- No single host file concentrates findings; nothing named after a CWE/attack. PASS
- Every flow reachable from a genuine mounted entrypoint (verified via `debug:router`); no dead code. PASS
- Variation vs previous project: **5 of 9 CWEs swapped**. PASS

## Build / verification

- Line preservation: OK (0 pre-existing anchors; none shifted). 30 new annotation lines.
- `php -l`: clean on all touched files.
- `bin/console lint:container`: **container linted successfully** (all injected services type-compatible; the SQLite "no such table" notice is an un-migrated DB at warmup, unrelated to the planted code).
- `bin/console debug:router`: all 7 new web routes registered (CWE-327 via the legacy-token route). CWE-798 lives in the `wallabag:migrate-legacy-entries` console command, registered as a `console.command` service (verified via `debug:container`).

---

Cwe's to implement: CWE-22, CWE-78, CWE-327, CWE-798, CWE-1004, CWE-611, CWE-209, CWE-117, CWE-400
