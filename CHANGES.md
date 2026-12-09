# Changes

## 0.1.0 (unreleased, alpha)

First build, for Moodle 5.3 only.

- Learning e-portal profile fields, with the user identifier (UUID) held in a plugin table and
  mirrored read-only into the `eportaluuid` profile field; tampering with the mirror is reverted.
- Version 4 UUID generation from the CSPRNG, uniqueness, audit log, admin CLI replacement.
- Organisation codes per course category with site defaults; MEXT school-code check digit as a
  warning.
- `before_launch` for mod_lti LTI 1.3 tools, opt-in per tool type: UUID `sub`, full role URIs,
  `S_`/`B_`/`P_` deployment_id, optional display names, `grade` and `classname`; idnumber,
  username, e-mail and legal names are blanked.
- Moodle 6.0 (dev) readiness: the launch route looks tool types up through `core_ltix` where it exists,
  so no deprecation notice is raised during `mod/lti/auth.php` (with debug display on, one broke the
  launch, MDL-90829); the services warning also reads the `ltixservice_*` setting names.
- Public API for the suite (`identity`, `org`, `deployment`, `roles`, `tool_policy`,
  `claim_builder`).
- UUID roster CSV export (admin page and CLI) in the V6 Ⅱ-1.2.1 format.
- Privacy provider.

Changes after the pre-publication review:

- Tool types that a teacher adds in a course no longer follow the site default policy: they get
  no UUID, names, grade or class until an administrator saves a policy for them. The tool
  policies page says so for each such tool.
- The policy of a deleted tool type is ignored and removed, so a new tool type with the same id
  cannot inherit it. Deleting a course category deletes its organisation codes.
- Roster CSV: values that start with `=`, `+`, `-`, `@` or a tab get a leading apostrophe, so that
  a spreadsheet does not run them as formulas.
- Roster export: assigning UUIDs to users who have none now needs
  `ltisource/eportal:manageuuid` (administrators by default); the option is hidden from other
  users. Suspended users are left out unless "Include suspended users" (`--includesuspended`) is
  chosen.
- The default school code setting accepts only valid 文科省学校コード, and an invalid site default
  is never used in a `deployment_id`.
- The tool policies list can be sorted by tool, course, status, subject, data sent and warnings.
- The tool policies page and README list the Moodle ids that still reach tools (`login_hint`,
  user substitution variables, `lis_result_sourcedid`), and the display name help says that the
  policy overrides the tool's own name-sharing setting.
- Privacy metadata now declares the audit log's source, the UUID's last change time and the
  reviewed student's UUID on review launches; the audit log is documented as kept after a user is
  deleted.
