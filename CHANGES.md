# Changes

## 0.1.0 (unreleased, MATURITY_ALPHA)

First build, for Moodle 5.3 only.

- Learning e-portal profile fields, with the user identifier (UUID) held in a plugin table and
  mirrored read-only into the `eportaluuid` profile field; tampering with the mirror is reverted.
- Version 4 UUID generation from the CSPRNG, uniqueness, audit log, admin CLI replacement.
- Organisation codes per course category with site defaults; MEXT school-code check digit as a
  warning.
- `before_launch` for mod_lti LTI 1.3 tools, opt-in per tool type: UUID `sub`, full role URIs,
  `S_`/`B_`/`P_` deployment_id, optional display names, `grade` and `classname`; idnumber,
  username, e-mail and legal names are blanked.
- Public API for the suite (`identity`, `org`, `deployment`, `roles`, `tool_policy`,
  `claim_builder`).
- UUID roster CSV export (admin page and CLI) in the V6 Ⅱ-1.2.1 format.
- Privacy provider.
