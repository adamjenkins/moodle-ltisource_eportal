# Test fixtures

| File | Source |
|---|---|
| `v6-appx5_p143_mexcbt-launch_id-token-payload.json` | Copied unchanged from 相互運用標準モデル Ver. 6.00 (ICT CONNECT 21, 2026-03-27), 資料 5, pp.143-144. |
| `v6-appx6_p144-145_mexcbt-review_id-token-payload.json` | Same, 資料 6, pp.144-145. Note the source's `resource link` key (space) and `custom: []` quirks in 資料 5; they are kept on purpose. |
| `lti13_tool.php` | Behat-only fake LTI 1.3 tool written for this plugin (shows the decoded id_token claims). |

The sample `deployment_id` `S_C113210000010` has an invalid MEXT check digit (expected 2); the
tests use it only where the format matters.

## Source and licence

The `v6-*` files are copied from 初等中等教育におけるシステム間連携のための相互運用標準モデル Ver. 6.00
(一般社団法人 ICT CONNECT 21, 2026-03-27), prepared under contract to 文部科学省 and published on its
教育データ標準 page: <https://www.mext.go.jp/a_menu/other/data_00001.htm>. PDF:
<https://ictconnect21.jp/ict/wp-content/uploads/2026/03/PSE_interoperability_standard_V6p00.pdf>.
They are used here as conformance-test data and are not covered by this repository's GPL licence.
