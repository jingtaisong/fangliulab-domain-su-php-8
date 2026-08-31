# PHP 7.3 → 8.3 Upgrade Notes

This project is the PHP 8.3–compatible version of the Fang Liu lab website
(originally written for PHP 7.3 + MySQL 5.6). All pages — the public site and
the admin at `/manasixvies/` — were tested end-to-end on PHP 8.3.6 with the
site database imported from `mysql.sql`. `mysql.sql` and all content,
images, CSS/JS are unchanged.

## What was changed and why

### 1. Smarty upgraded: 3.0.8 → 4.5.5 (`Smar/` folder)
The bundled Smarty 3.0.8 used `create_function()` and `each()`, both removed
in PHP 8.0, so every admin page that renders through Smarty would crash.
The `Smar/` folder now contains Smarty 4.5.5 (same entry point,
`Smar/Smarty.class.php`, so no include paths changed). The admin templates
(`manasixvies/templates/*.html`) use only `{foreach}` / `{if}` / `{$var}`,
which work unchanged. Compiled templates in `manasixvies/templates_c/` were
cleared; Smarty regenerates them automatically (the folder must stay writable).

### 2. Fatal errors fixed (would crash on PHP 8, worked or failed silently on 7.3)

- **Bare-word constants** (`$row[litpic]`, `ziduan_zhi(2,litpic)`): PHP 8
  throws `Undefined constant` errors instead of assuming the string. Every
  occurrence was quoted (`$row['litpic']`, `ziduan_zhi(2,'litpic')`) in
  `template/*.html`, `manasixvies/zy_admin.php`, `manasixvies/zy_classzi.php`,
  `manasixvies/templates/zy_classzi_add.html`.
- **`date_default_timezone_set(PRC)`** in `Include/config_db.php`: undefined
  constant → fatal on PHP 8. Now `'Asia/Shanghai'`.
- **`implode()` on undefined variables** in `classid_he()`, `classid_he_zi()`,
  `classid_heyualai()` (`Include/config_db.php`): TypeError on PHP 8 when a
  category query returns no rows. The accumulator arrays are now initialized,
  which reproduces the PHP 7.3 result ("" → falls back to `$strid`).
- **Removed `mysql_*` functions**: `mysql_fetch_assoc` → `mysqli_fetch_assoc`
  in `Include/config_db.php`; every `mysql_close()` (in `manasixvies/zy_close.php`,
  `save.php`, `zy_classzi.php`, `zy_classzi_add.php`) replaced with a guarded
  `mysqli_close($conn)` that also tolerates an already-closed connection.
- **mysqli error mode**: since PHP 8.1 mysqli throws exceptions on any SQL
  error by default, which crashed admin pages that relied on failed queries
  returning `false`. `mysqli_report(MYSQLI_REPORT_OFF);` in
  `Include/config_db.php` restores the PHP 7.3 behavior.
- **Fetching from failed queries**: PHP 8 throws a TypeError when
  `mysqli_fetch_array()` / `mysqli_fetch_assoc()` / `mysqli_num_rows()` receive
  `false`. All such call sites are now guarded
  (`($res instanceof mysqli_result) ? mysqli_fetch_array($res) : null`),
  matching the old "warning + null" behavior.

### 3. Deprecations cleaned up (silent now, future-proofing)

- `trim($_GET['x'])` / `trim($_POST['x'])` → `trim($_GET['x'] ?? '')`
  throughout (passing null to `trim()` is deprecated since 8.1).
- `Include/page.php`: required parameter after optional ones in the
  `PageClass` constructor (`$page_url` now defaults to `''`); `strlen($id)`
  cast to string.
- `ueditvido/php/Uploader.class.php`: declared the `$type` property
  (dynamic properties deprecated since 8.2).
- `Include/config_db.php` `sql_mysql()`: the RC4 key loop read a variable
  that was never defined (always yielding 0); hardcoded to 0 to keep the
  exact same decryption output without undefined-variable warnings.

## Deployment notes

- Requires PHP 8.3 with the `mysqli` extension (and `gd` if thumbnails are
  enabled). Database setup is unchanged — same `mysql.sql`, same credentials
  in `Include/config_db.php`.
- `manasixvies/templates_c/` and `upload/` must remain writable by the
  web server.
- If pages ever appear blank while testing, temporarily change
  `error_reporting(0);` at the top of `Include/config_db.php` to
  `error_reporting(E_ALL); ini_set("display_errors","1");` to see the error,
  then change it back.

## What was verified on PHP 8.3.6

All 12 public pages (index, research, team, publications, news, teaching,
contact, facilities, and the four detail views) and the admin (login,
dashboard, welcome, admin-user list/add, category list/add via Smarty,
site settings, content list, content edit form, UEditor config endpoint,
and a full "add page" save that wrote a record to the database) returned
HTTP 200 with full content and zero PHP fatal errors, with error display
forced on during testing.
