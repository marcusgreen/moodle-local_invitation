# Security audit — local_invitation

Audit date: 2026-12-25. Scope: all entry scripts, `classes/helper/util.php`,
`classes/form/*`, `lib.php`, `db/services.php`, `classes/external/*`.

## Findings

### 1. [FIXED] Privilege escalation via unrestricted system role (high)

`util::get_invitation_systemrole_choices()` returned every role assignable at
`CONTEXT_SYSTEM` with no capability filtering, and the selected role was
assigned via a raw `role_assign()` call with no permission check
(`util::create_login_and_enrol()` → `role_assign($invitation->systemrole, ...,
context_system::instance())`).

`local/invitation:manage` is granted to the `editingteacher` archetype by
default (`db/access.php`). Any course Teacher could set an invitation's
"System role for invited users" to Manager (or any other system role), then
open the join link themselves. `role_assign()` does not itself check
`moodle/role:assign` or the role's `allow_assign` table — that's the caller's
responsibility, and nothing did it.

**Fix:** `get_invitation_systemrole_choices()` now takes a `\context` and
filters through `get_assignable_roles()`, which enforces `moodle/role:assign`
+ `role_allow_assign` for the current user. `classes/form/edit.php::validation()`
also re-checks the submitted `systemrole` against the same filtered set, so a
tampered POST naming a roleid outside the rendered `<select>` is rejected
server-side, not just hidden from the UI.

### 2. [FIXED] Privilege escalation via unrestricted course role (high)

Same issue one level down: `util::get_invitation_role_choices()` returned
every role assignable at `CONTEXT_COURSE`, unfiltered, and `util::enrol_user()`
enrolled with that role unconditionally — unlike core's own enrolment UI,
which calls `get_assignable_roles()` before offering role choices. A Teacher
could configure an invitation to enrol an invitee (or a second account of
their own) at a course role above their own assign rights.

**Fix:** same pattern as #1 — `get_invitation_role_choices()` now takes the
course `\context` and filters through `get_assignable_roles()` (the guest
role is still added back explicitly, since it's intentionally excluded from
`role_context_levels` for `CONTEXT_COURSE`, but only when the user actually
holds `moodle/role:assign` in that context). `edit.php::validation()` rejects
a submitted `userrole` outside that set.

### 3. [OPEN] Title images servable without secret/expiry check (low/medium)

`local_invitation_pluginfile()` in `lib.php` deliberately skips
`require_login()` (invitees reach it pre-account, via `join.php`), scoping
access only to "does a `local_invitation` row with this id+courseid exist."
It does not check the invitation's secret, expiry, or active/maxusers state —
only that the invitation hasn't been deleted. An unauthenticated visitor who
enumerates small integer itemids against a known course context can fetch an
invitation's embedded title images even once that invitation can no longer be
joined (expired, full). Impact is limited to whatever a course admin chose to
embed in an invitation title (not sensitive data), but the file area isn't
gated behind anything invitation-specific the way join.php itself is.

**Not fixed in this pass.** Suggested fix: also verify `timestart <= now <
timeend` (and optionally `maxusers`) in the pluginfile callback, mirroring
`util::get_invitation_from_secret()`'s own availability check.

### 4. [OPEN] `format_text()` missing explicit context (low)

`classes/form/confirmation.php` calls `format_text($consent)` without a
`context` option, unlike every other `format_text`/`format_string` call in
this codebase. Not independently exploitable (consent text is admin-authored,
not attacker-controlled) but is a defense-in-depth / consistency gap.

**Not fixed in this pass.**

## Design notes for future review

- `join.php` and `error.php` intentionally omit `require_login()` — correct
  for a pre-account invitation flow, but means every code path they reach
  (`util::get_invitation_from_secret`, `create_login_and_enrol`, the
  pluginfile callback above) is reachable by anyone with the link and must be
  assumed hostile-input-safe.
- `invite.php` correctly derives context from the invitation's own
  `courseid` rather than trusting a client-supplied one when an `id` is
  present (prevents IDOR across courses).
- `db/services.php`'s `local_invitation_search_groups` is properly gated
  (`loginrequired`, declared capability, `validate_context()`,
  `require_can_use_invitation()`, parameterized SQL throughout).
