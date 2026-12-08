# Learning e-portal identity and launch layer (ltisource_eportal)

A `mod_lti` source sub-plugin for Moodle 5.3 that makes Moodle launch LTI 1.3 tools the way a
学習eポータル (learning e-portal) is expected to under the ICT CONNECT 21 相互運用標準モデル
Ver. 6.00 (March 2026, cited below as "V6 p.NN"):

- the user identifier (利用者識別子, a version 4 UUID) as `sub` instead of Moodle's user id;
- full IMS role URIs (`…/institution/person#Student`, `…/membership#Learner` …), never short
  forms or Moodle's Administrator roles (V6 p.49, 資料4 p.140-142);
- `deployment_id` = `S_<school code>`, `B_<municipality code>` or `P_<prefecture code>`
  (V6 p.50-51);
- optional display names, `grade` and `classname`, only for tools whose agreement allows them
  (V6 p.43, p.78-79);
- a UUID roster CSV for the school administration system (V6 Ⅱ-1.2.1, p.46-47).

It is the foundation of the 学習eポータル suite for Moodle, whose other plugins use its PHP API.
It is also useful on its own. The suite:

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal): identity
  and LTI launch layer (this plugin)
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster): OneRoster
  Japan Profile roster import
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt): MEXCBT activity
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi): study
  log (xAPI) sending
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal): reports
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home): learner
  home block
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures): test rosters and samples
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt): mock MEXCBT for
  tests
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs): mock LRS for tests

## Status

**Alpha** (0.1.0, `MATURITY_ALPHA`). The plugin has been built and tested only against the
suite's own test tools: the mock MEXCBT, a fixture LTI 1.3 tool, and generated rosters. It has
**not** been verified against the real MEXCBT, a real 校務支援システム (school administration
system) export or a real LRS, and it is **not** conformance-certified against the 標準モデル. Do
not use it with real children's data before you have tested it with your own tools.

There is no release yet, so there is no upgrade path to describe: install 0.1.0 fresh.

## Requirements

- Moodle 5.3 (`$plugin->supported = [503, 503]`).
- PHP 8.3 or 8.4.
- Core `mod_lti` (External tool), with the tools you launch set up as LTI 1.3 tool types.
- Optional: `tool_oneroster` (moodle-tool_oneroster), which fills the profile fields and UUIDs
  from the school's roster; `cli/sync_from_oneroster.php` needs it. Without it, the profile
  fields are filled by hand, by user upload or by your own integration.

## Installation

Copy the plugin to `public/mod/lti/source/eportal` in your Moodle 5.3 code (the folder name must
be `eportal`), then visit *Site administration > Notifications*. Installation creates a profile
field category "Learning e-portal" with these locked fields: `eportaluuid` (read-only mirror of
the UUID), `eportalaccounttype`, `eportalrole`, `eportalschoolcode`, `eportalorgcode`,
`eportalgrade`, `eportalclassname`, `eportalshussekino`, `eportalschoolyear`,
`eportalpreferredfamily`, `eportalpreferredgiven`.

Kana readings (フリガナ) use Moodle's own `lastnamephonetic` / `firstnamephonetic` fields. To show
them, set "Full name format" and "Alternative full name format" in *Site administration > Users >
Permissions > User policies*, for example `lastname firstname (lastnamephonetic firstnamephonetic)`.

## Configuration

1. *Site administration > Plugins > Activity modules > External tool > Learning e-portal
   (学習eポータル)*: the site's organisation codes, for a site that serves a single school or board
   of education, and the defaults for tools added at site level. The default school code must be a
   valid 文科省学校コード.
2. **One course category per school.** In the category's settings menu (*Site administration >
   Courses > Manage courses and categories*, open the category, then its menu), *Learning
   e-portal organisation codes* sets the school code and, for a board of education category, the
   municipality or prefecture code. Subcategories inherit them. A user's own school code or
   municipality code in their profile comes first.
3. *Site administration > Plugins > Activity modules > External tool > Learning e-portal tool
   policies* (`/mod/lti/source/eportal/index.php`): switch the profile on per LTI 1.3 tool type,
   and choose which optional data the tool may receive. **The site default is off.** The list can
   be sorted by any column.

### Which tools follow the site default

The site default applies only to tool types an administrator added at site level. A tool type a
teacher adds in a course never follows it: the profile stays off for that tool until an
administrator saves a policy for it on the tool policies page.

### Why the profile is opt-in per tool

With the UUID as `sub`, a tool can no longer use Moodle's own grade service (AGS) or membership
service (NRPS): those expect Moodle user ids. The tool policies page warns about tools that use
them. (`mod_mexcbt` has its own AGS endpoint that understands UUIDs.) The 標準モデル covers only
LTI Core for general tools (V6 p.78), so nothing it requires is lost.

### Known limitations (Moodle 5.3 core)

- The OIDC login request still sends `lti_deployment_id` = Moodle's tool type id; only the
  id_token claim carries `S_…`. LTI 1.3 Core §4.1.2 asks for the two to be equal, and a Moodle core
  change is needed to align them.
- The OIDC login request sends `login_hint` = the Moodle user id. It only links the login to the
  launch and is not in the id_token, but the tool does see it.
- A launch always carries `sub` (no anonymous launch) and `lis.person_sourcedid` (sent empty).
- Custom parameters that use user substitution variables, such as `$User.id`, `$User.username`,
  `$Person.sourcedId` or `$Person.email.primary`, are filled in by Moodle core with Moodle's own
  values before this plugin runs. Do not configure user substitution variables for tools under the
  profile.
- When a tool accepts grades, `lis_result_sourcedid` (the LTI 1.1 outcome id) contains the Moodle
  user id.
- With "Display name" on in a tool's policy, display names are sent even if the tool's own
  "Share launcher's name with the tool" setting is "Never": the policy is the administrator's
  explicit choice per tool and overrides it.
- Kana names and the school code are not sent as custom claims; the school code travels in
  `deployment_id`.
- A wrong MEXT check digit in a school code is only a warning: the sample school code in V6
  (p.143) itself fails it.
- mod_lti fires no event when a tool type is deleted. A policy left behind by a deleted tool type is
  ignored and removed the next time it is read or the tool policies page is opened.

### Moodle 6.x

Moodle's LTI support is moving into core as `core_ltix` (MDL-79109), and the `ltisource` plugin
type becomes `ltixsource` (MDL-90829). The planned launch switch-over (MDL-90289) currently gives
plugins no way to set `sub` or `deployment_id`. See those tracker issues for the current state.
This plugin targets Moodle 5.3 only.

## Capabilities

| Capability | Context | Default roles | What it allows |
|---|---|---|---|
| `ltisource/eportal:manageorg` | Course category | Manager | Edit the organisation codes of a course category (and its subcategories). |
| `ltisource/eportal:managetools` | System | Manager | Edit the per-tool learning e-portal policies. |
| `ltisource/eportal:exportroster` | System | Manager | Download the UUID roster CSV (personal data). |
| `ltisource/eportal:manageuuid` | System | None (administrators only) | Assign UUIDs to users who have none while exporting the roster. |

Replacing an existing UUID has no web page: only the CLI script `cli/replace_uuid.php` does it,
so shell access to the server is the only route. A future web page for it must require
`ltisource/eportal:manageuuid`.

Managers who are not site administrators open the tool policies page and the roster export page
by their URLs (`/mod/lti/source/eportal/index.php` and `/mod/lti/source/eportal/export.php`),
because mod_lti shows the plugin's admin pages only to site administrators.

## Roster export

*Site administration > Plugins > Activity modules > External tool > UUID roster export*
(`/mod/lti/source/eportal/export.php`), or the CLI, run from the Moodle directory as the web
server user:

```
php public/mod/lti/source/eportal/cli/export_roster.php --list
php public/mod/lti/source/eportal/cli/export_roster.php --schoolcode=B148210000013 --output=roster.csv
```

The file follows V6 Ⅱ-1.2.1 (p.46-47): UTF-8 without BOM, every value quoted, one school code per
file, `NULL` where the format requires it. E-mail addresses are included only on request.
Suspended users are left out unless you include them (`--includesuspended`). Users without a
UUID are left out unless someone holding `ltisource/eportal:manageuuid` chooses to assign them
one (`--createmissing`). A value that starts with `=`, `+`, `-`, `@` or a tab is written with a
leading apostrophe, so that a spreadsheet does not run it as a formula.

## Administration CLI

- `cli/replace_uuid.php` replaces a user's UUID, with a reason stored in the audit log. V6 p.79
  advises against rewriting UUIDs; use it only to correct a mistake. The roster importer never
  replaces UUIDs.
- `cli/sync_from_oneroster.php` copies UUIDs kept by `tool_oneroster` into this plugin (for sites
  where the roster import ran before this plugin was installed). It never replaces a differing
  UUID.

## Uninstalling

Uninstalling drops the plugin's tables, including the UUID table and its audit log, but **keeps
the eportal* profile fields and their data**, so that national identifiers survive a reinstall:
installing again takes the UUIDs from the `eportaluuid` field back into the plugin's table
(logged). To remove them, delete the fields in *Site administration > Users > User profile fields*
(category "Learning e-portal") after uninstalling.

## Privacy

Students are children: nothing beyond the UUID, roles and `deployment_id` is sent to a tool unless
an administrator allows it for that tool, and tools added in a course get nothing until an
administrator has set a policy for them. The privacy provider exports and deletes the UUID and its
audit log. When a user is deleted, the UUID itself is deleted, but the audit log rows (which UUID
the user held, and that it was released) are **kept as the audit record of the national
identifier**, because UUIDs follow a child across schools and should not be rewritten (V6
p.22-23, p.79). The plugin does not purge them automatically; while the user exists, a data
deletion request removes them.

## Support

Report problems and ideas at https://github.com/adamjenkins/moodle-ltisource_eportal/issues.
Report security problems privately as described in [SECURITY.md](SECURITY.md). Contributions:
[CONTRIBUTING.md](CONTRIBUTING.md).

## Licence

GNU GPL v3 or later (see [LICENSE](LICENSE)). © 2026 Adam Jenkins.

`tests/fixtures/v6-appx5_*.json` and `v6-appx6_*.json` are sample id_token payloads copied from
相互運用標準モデル Ver. 6.00 (© ICT CONNECT 21), 資料 5 and 資料 6; see
[tests/fixtures/README.md](tests/fixtures/README.md).

---

## 日本語

# 学習eポータル 利用者識別・起動レイヤー（ltisource_eportal）

ICT CONNECT 21「相互運用標準モデル Ver. 6.00」（2026 年 3 月。以下「V6 p.NN」）に沿って、
Moodle 5.3 から LTI 1.3 の外部ツールを学習eポータルとして起動するための `mod_lti` サブプラグインです。

- `sub` に利用者識別子（バージョン 4 の UUID）を送ります（Moodle のユーザー ID の代わり）。
- ロールは完全な IMS ロール URI で送ります。短縮形や Moodle の管理者ロールは送りません（V6 p.49、資料4 p.140-142）。
- `deployment_id` は `S_学校コード`・`B_自治体コード`・`P_都道府県コード` です（V6 p.50-51）。
- 表示氏名・学年コード（grade）・主所属クラス名（classname）は、ツールごとに許可した場合のみ送ります（V6 p.43、p.78-79）。
- 校務支援システム向けの利用者識別子（UUID）名簿 CSV を出力します（V6 Ⅱ-1.2.1、p.46-47）。

Moodle 用の学習eポータル プラグイン群の土台で、ほかのプラグインはこのプラグインの PHP API を使います。
単独でも使えます。プラグイン群：

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal)：利用者識別・起動レイヤー（本プラグイン）
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster)：OneRoster Japan Profile 名簿の取り込み
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt)：MEXCBT 活動
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi)：スタディ・ログ（xAPI）の送信
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal)：レポート
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home)：学習者ホームのブロック
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures)：テスト用の名簿とサンプル
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt)：テスト用の模擬 MEXCBT
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs)：テスト用の模擬 LRS

## 開発状況

**アルファ版**（0.1.0、`MATURITY_ALPHA`）です。プラグイン群のテスト用ツール（模擬 MEXCBT、テスト用の
LTI 1.3 ツール、生成した名簿）でのみ開発・テストしています。実際の MEXCBT、実際の校務支援システムの
出力、実際の LRS では検証して**いません**。標準モデルへの適合認証も受けて**いません**。ご自身のツールで
テストする前に、実際の児童生徒のデータで使わないでください。

まだリリースしていないため、アップグレード手順はありません。0.1.0 を新規にインストールしてください。

## 動作要件

- Moodle 5.3（`$plugin->supported = [503, 503]`）
- PHP 8.3 または 8.4
- Moodle 標準の `mod_lti`（外部ツール）。起動するツールは LTI 1.3 のツールタイプとして設定します。
- 任意：`tool_oneroster`（moodle-tool_oneroster）。学校の名簿からプロフィール項目と UUID を登録します。
  `cli/sync_from_oneroster.php` に必要です。ない場合は、プロフィール項目を手入力・ユーザー一括登録・
  独自の連携で登録します。

## インストール

Moodle 5.3 のコードの `public/mod/lti/source/eportal` にプラグインを置き（フォルダー名は `eportal`）、
「サイト管理 > 通知」を開きます。インストールすると、プロフィール項目のカテゴリー「Learning e-portal」と、
ロックされた項目 `eportaluuid`（UUID の読み取り専用の写し）・`eportalaccounttype`・`eportalrole`・
`eportalschoolcode`・`eportalorgcode`・`eportalgrade`・`eportalclassname`・`eportalshussekino`・
`eportalschoolyear`・`eportalpreferredfamily`・`eportalpreferredgiven` を作成します。

フリガナは Moodle 標準の `lastnamephonetic`・`firstnamephonetic` を使います。表示するには
「サイト管理 > ユーザー > 権限 > ユーザーポリシー」の「氏名表示形式」と「代替氏名表示形式」を、
たとえば `lastname firstname (lastnamephonetic firstnamephonetic)` にします。

## 設定

1. 「サイト管理 > プラグイン > 活動モジュール > 外部ツール > 学習eポータル」で、1 校または 1 つの
   教育委員会だけで使う場合の組織コードと、サイト単位で追加したツールの既定値を設定します。既定の
   学校コードは正しい形式の文科省学校コードである必要があります。
2. **学校ごとに 1 つのコースカテゴリ**を作ります。カテゴリの設定メニュー（「サイト管理 > コース >
   コースおよびカテゴリを管理する」でカテゴリを開き、そのメニュー）の「学習eポータル組織コード」で
   学校コード、教育委員会のカテゴリでは自治体コードまたは都道府県コードを設定します。サブカテゴリは
   これを引き継ぎます。利用者のプロフィールにある学校コード・自治体コードが優先されます。
3. 「サイト管理 > プラグイン > 活動モジュール > 外部ツール > 学習eポータル ツール別送信ルール」
   （`/mod/lti/source/eportal/index.php`）で、LTI 1.3 のツールタイプごとに有効にし、送ってよい任意の
   情報を選びます。**サイトの既定は無効です。** 一覧はどの列でも並べ替えられます。

### サイトの既定が適用されるツール

サイトの既定は、管理者がサイト単位で追加したツールタイプにのみ適用されます。教師がコース内で追加した
ツールタイプには適用されず、管理者がツール別送信ルールの画面で送信ルールを保存するまで無効のままです。

### ツールごとに有効にする理由

`sub` を UUID にすると、そのツールでは Moodle 標準の成績連携（AGS）・参加者一覧連携（NRPS）が
使えなくなります（これらは Moodle のユーザー ID を前提とするため）。ツール別送信ルールの画面で、
これらを使うツールに警告を表示します（`mod_mexcbt` は UUID に対応した独自の AGS を持っています）。
標準モデルは一般のツールについて LTI Core のみを扱うため（V6 p.78）、標準モデルの要件は失われません。

### 既知の制限（Moodle 5.3 本体）

- OIDC ログイン要求の `lti_deployment_id` は Moodle のツールタイプ ID のままです。`S_…` になるのは
  id_token のクレームだけです。LTI 1.3 Core §4.1.2 は両者の一致を求めており、そろえるには Moodle 本体の
  修正が必要です。
- OIDC ログイン要求の `login_hint` は Moodle のユーザー ID です。ログインと起動を結び付けるためだけに
  使われ、id_token には含まれませんが、ツールからは見えます。
- 起動には必ず `sub` が含まれます（匿名の起動はできません）。`lis.person_sourcedid` は空で送ります。
- `$User.id`・`$User.username`・`$Person.sourcedId`・`$Person.email.primary` など、利用者に関する
  置換変数を使うカスタムパラメーターには、このプラグインが動く前に Moodle 本体が Moodle の値を入れます。
  送信ルールを有効にしたツールには、利用者に関する置換変数を設定しないでください。
- 成績を受け付けるツールでは、`lis_result_sourcedid`（LTI 1.1 の成績 ID）に Moodle のユーザー ID が
  含まれます。
- 送信ルールで「表示氏名」をオンにすると、ツール側の氏名共有の設定が「しない」でも表示氏名を送ります。
  送信ルールはツールごとの管理者の明示的な選択として、ツール側の設定より優先されます。
- フリガナと学校コードはカスタムクレームとして送りません（学校コードは `deployment_id` で送ります）。
- 学校コードの検査数字の誤りは警告のみです（V6 p.143 のサンプルの学校コード自体が検査数字に合いません）。
- `mod_lti` はツールタイプを削除してもイベントを発生させません。削除されたツールタイプの送信ルールは、
  次に読み込まれたとき、またはツール別送信ルールの画面を開いたときに無視・削除されます。

### Moodle 6.x について

Moodle の LTI 機能は `core_ltix` として本体に移行中です（MDL-79109）。`ltisource` プラグインタイプは
`ltixsource` になります（MDL-90829）。予定されている起動処理の切り替え（MDL-90289）では、現時点で
プラグインから `sub` や `deployment_id` を設定する方法がありません。最新の状況は各トラッカーを
ご覧ください。このプラグインは Moodle 5.3 のみを対象としています。

## ケイパビリティ

| ケイパビリティ | コンテキスト | 既定のロール | 許可する操作 |
|---|---|---|---|
| `ltisource/eportal:manageorg` | コースカテゴリ | マネージャ | コースカテゴリ（とサブカテゴリ）の組織コードの編集 |
| `ltisource/eportal:managetools` | システム | マネージャ | ツール別の学習eポータル送信ルールの編集 |
| `ltisource/eportal:exportroster` | システム | マネージャ | 利用者識別子（UUID）名簿 CSV のダウンロード（個人情報） |
| `ltisource/eportal:manageuuid` | システム | なし（管理者のみ） | 名簿の出力時に、UUID のない利用者に UUID を発行する |

既存の UUID を変更する画面はありません。変更できるのは CLI スクリプト `cli/replace_uuid.php` だけで、
サーバーへのシェルアクセスが唯一の手段です。今後この操作の画面を作る場合は
`ltisource/eportal:manageuuid` を必須にします。

サイト管理者でないマネージャは、ツール別送信ルールと名簿出力の画面を URL
（`/mod/lti/source/eportal/index.php`、`/mod/lti/source/eportal/export.php`）で開きます。`mod_lti` が
プラグインの管理画面をサイト管理者にしか表示しないためです。

## 名簿の出力

「サイト管理 > プラグイン > 活動モジュール > 外部ツール > 利用者識別子（UUID）名簿の出力」
（`/mod/lti/source/eportal/export.php`）、または Moodle のディレクトリで Web サーバーのユーザーとして
CLI を実行します：

```
php public/mod/lti/source/eportal/cli/export_roster.php --list
php public/mod/lti/source/eportal/cli/export_roster.php --schoolcode=B148210000013 --output=roster.csv
```

標準モデル Ⅱ-1.2.1（p.46-47）の形式（UTF-8・BOM なし、全項目をダブルクォートで囲む、1 ファイル 1 校、
必要な箇所は `NULL`）で出力します。メールアドレスは指定した場合のみ含めます。利用停止中の利用者は
含める指定（`--includesuspended`）をしない限り出力しません。UUID のない利用者は、
`ltisource/eportal:manageuuid` を持つ利用者が発行を選んだ場合（`--createmissing`）を除き出力しません。
`=`・`+`・`-`・`@`・タブで始まる値は、表計算ソフトで数式として実行されないよう、先頭にアポストロフィを
付けて出力します。

## 管理用 CLI

- `cli/replace_uuid.php`：利用者の UUID を変更し、理由を監査記録に残します。V6 p.79 は UUID の書き換えを
  勧めていません。誤りの訂正にのみ使ってください。名簿の取り込みは UUID を書き換えません。
- `cli/sync_from_oneroster.php`：`tool_oneroster` が保持する UUID をこのプラグインに写します（このプラグインの
  インストール前に名簿を取り込んだサイト向け）。異なる UUID を書き換えることはありません。

## アンインストール

アンインストールすると、UUID の表と監査記録を含むプラグインの表は削除されますが、**eportal* の
プロフィール項目とその値は残します**。再インストールすると、`eportaluuid` 項目の UUID をプラグインの
表に戻します（記録に残ります）。削除するには、アンインストール後に「サイト管理 > ユーザー >
ユーザープロフィールフィールド」でカテゴリー「Learning e-portal」の項目を削除してください。

## プライバシー

利用者は児童生徒です。UUID・ロール・`deployment_id` 以外の情報は、管理者がツールごとに許可しない限り
送りません。コース内で追加されたツールには、管理者が送信ルールを設定するまで何も送りません。
プライバシー API で UUID と監査記録を出力・削除できます。利用者を削除すると UUID は削除しますが、
監査記録（どの UUID を持っていたか、それを解放したこと）は**利用者識別子の監査記録として保持します**。
UUID は進学・転校後も引き継がれ、書き換えるべきではないためです（V6 p.22-23、p.79）。自動では
削除しません。利用者が存在する間は、データ削除の依頼により削除されます。

## サポート

不具合や要望は https://github.com/adamjenkins/moodle-ltisource_eportal/issues へ。
セキュリティ上の問題は [SECURITY.md](SECURITY.md) の方法で非公開で報告してください。
貢献については [CONTRIBUTING.md](CONTRIBUTING.md) をご覧ください。

日本語の言語文字列はこのリポジトリには含めていません（AMOS で提供する予定です）。

## ライセンス

GNU GPL v3 以降（[LICENSE](LICENSE)）。© 2026 Adam Jenkins.

`tests/fixtures/v6-appx5_*.json` と `v6-appx6_*.json` は、相互運用標準モデル Ver. 6.00
（© ICT CONNECT 21）の資料 5・資料 6 から写したサンプルの id_token です
（[tests/fixtures/README.md](tests/fixtures/README.md) を参照）。
