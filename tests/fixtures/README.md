# Test fixtures

| File | Source |
|---|---|
| `v6-appx5_p143_mexcbt-launch_id-token-payload.json` | Copied unchanged from the suite dev-docs `dev-docs/gakushu-e-portal/spec-samples/` (same file name). Origin: 相互運用標準モデル Ver. 6.00 (ICT CONNECT 21, 2026-03-27), 資料 5, pp.143-144. |
| `v6-appx6_p144-145_mexcbt-review_id-token-payload.json` | Same, 資料 6, pp.144-145. Note the source's `resource link` key (space) and `custom: []` quirks in 資料 5; they are kept on purpose. |
| `lti13_tool.php` | Behat-only fake LTI 1.3 tool written for this plugin (shows the decoded id_token claims). |

The sample `deployment_id` `S_C113210000010` has an invalid MEXT check digit (SPEC E-4); the
tests use it only where the format matters.
