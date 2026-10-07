# Learning e-portal identity and launch layer (`ltisource_eportal`)

A `mod_lti` source sub-plugin for Moodle 5.3 that makes Moodle launch LTI 1.3 tools the way a
学習eポータル must under the ICT CONNECT 21 相互運用標準モデル Ver. 6.00 (March 2026):

- the user identifier (利用者識別子, UUID) as `sub`, never Moodle's user id;
- full IMS role URIs (`…/institution/person#Student`, `…/membership#Learner` …), never short
  forms or Moodle's Administrator roles;
- `deployment_id` = `S_<school code>`, `B_<municipality code>` or `P_<prefecture code>`;
- optional display names, `grade` and `classname`, only for tools whose agreement allows them.

It is the foundation of a plugin suite (`tool_oneroster`, `mod_mexcbt`, `tool_eportal_xapi`,
`report_eportal`, `block_eportal_home`), which use its PHP API. It is also useful on its own.

**Status:** 0.1.0, alpha, Moodle 5.3 only (`$plugin->supported = [503, 503]`), PHP 8.3+.

## Installation

Copy the plugin to `public/mod/lti/source/eportal` and visit *Site administration >
Notifications*. Installation creates a profile category "Learning e-portal" with these locked
fields: `eportaluuid` (read-only mirror), `eportalaccounttype`, `eportalrole`,
`eportalschoolcode`, `eportalorgcode`, `eportalgrade`, `eportalclassname`, `eportalshussekino`,
`eportalschoolyear`, `eportalpreferredfamily`, `eportalpreferredgiven`.

Kana readings (フリガナ) use Moodle's own `lastnamephonetic` / `firstnamephonetic` fields. To show
them, set *Site administration > Users > Permissions > User policies* "Full name format" and
"Alternative full name format", for example `lastname firstname (lastnamephonetic firstnamephonetic)`.

## Configuration

1. *Site administration > Plugins > Activity modules > External tool > Learning e-portal
   (学習eポータル)*: site organisation codes for a single-school site, and the defaults for tools.
2. **One course category per school.** In the category's menu, *Learning e-portal organisation
   codes* sets the school code (and, for a board of education category, the municipality or
   prefecture code). Subcategories inherit. A user's own school code or municipality code in their
   profile comes first.
3. *Learning e-portal tool policies*: switch the profile on per LTI 1.3 tool, and choose which
   optional data the tool may receive. **The site default is off.**

### Why the profile is opt-in per tool

With the UUID as `sub`, a tool can no longer use Moodle's own grade service (AGS) or membership
service (NRPS): those expect Moodle user ids. The tool policies page warns about tools that use
them. (`mod_mexcbt` has its own AGS endpoint that understands UUIDs.)

### Known limitations (Moodle 5.3 core)

- The OIDC login request still sends `lti_deployment_id` = Moodle's tool type id; only the
  id_token claim carries `S_…`. A core patch is needed to align them.
- A launch always carries `sub` (no anonymous launch) and `lis.person_sourcedid` (sent empty).
- The custom-parameter substitution `$User.id` and LTI 1.1 outcome ids still contain Moodle ids:
  do not configure `$User.id` for tools under the profile.

## Roster export

*Site administration > … > UUID roster export*, or the CLI:

```
php mod/lti/source/eportal/cli/export_roster.php --list
php mod/lti/source/eportal/cli/export_roster.php --schoolcode=B148210000013 --output=roster.csv
```

The file follows V6 Ⅱ-1.2.1: UTF-8 without BOM, every value quoted, one school code per file,
`NULL` where the format requires it. E-mail addresses are included only on request.

## Administration CLI

- `cli/replace_uuid.php` replaces a user's UUID with a logged reason (capability
  `ltisource/eportal:manageuuid`, admin only). The roster importer never replaces UUIDs.
- `cli/sync_from_oneroster.php` copies UUIDs kept by `tool_oneroster` into this plugin.

## Uninstalling

Uninstalling drops the plugin's tables, including the UUID table, but **keeps the eportal*
profile fields and their data**, so that national identifiers survive a reinstall: installing again
takes the UUIDs from the `eportaluuid` field back into the plugin's table (logged). To remove them,
delete the fields in *Site administration > Users > User profile fields* (category "Learning
e-portal") after uninstalling.

## Privacy

Students are children: nothing beyond the UUID, roles and deployment_id is sent to a tool unless
an administrator allows it for that tool. The privacy provider exports and deletes the UUID and its
audit log.

## 日本語

学習eポータル標準モデル（相互運用標準モデル Ver. 6.00）に沿って、Moodle 5.3 から LTI 1.3 の外部ツールを
起動するための `mod_lti` サブプラグインです。

- `sub` に利用者識別子（UUID）を送ります（Moodle のユーザー ID は送りません）。
- ロールは完全な URI で送ります。
- `deployment_id` は `S_学校コード`・`B_自治体コード`・`P_都道府県コード` です。
- 表示氏名・学年コード（grade）・主所属クラス名（classname）は、ツールごとに許可した場合のみ送ります。

設定の手順：

1. サイト管理 > プラグイン > 活動モジュール > 外部ツール > 学習eポータル で、1 校だけで使う場合の
   組織コードと、ツールの既定値を設定します。
2. 学校ごとに 1 つのコースカテゴリを作り、カテゴリのメニュー「学習eポータル組織コード」で学校コードを
   設定します。
3. 「学習eポータル ツール別送信ルール」で、ツールごとに有効にします（既定は無効）。UUID を `sub` に
   すると、そのツールでは Moodle 標準の成績連携（AGS）・参加者一覧連携（NRPS）が使えなくなります。

既知の制限：ログイン要求の `lti_deployment_id` はツールタイプIDのままです（Moodle 本体の修正が必要）。

利用者識別子（UUID）名簿は「利用者識別子（UUID）名簿の出力」画面または `cli/export_roster.php` で、
標準モデルの形式（UTF-8・BOM なし、全項目をダブルクォートで囲む、1 ファイル 1 校）で出力できます。

アンインストールしても、プロフィール項目とその値（UUID の写しを含む）は削除しません。

日本語の言語文字列はこのリポジトリには含めていません（AMOS で配布予定）。

## Licence

GNU GPL v3 or later. © 2026 Adam Jenkins.
