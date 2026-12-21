# local_invitation — User Documentation

## What it does

Lets teachers invite people who don't have Moodle accounts into a course, via a
link (or QR code). Recipient clicks link, fills short form, account gets
created and auto-enrolled — no admin account-creation step needed.

## Setup

1. Copy plugin into `local/invitation`, visit admin notifications to install.
2. Site admin settings (`Site administration > Plugins > Local plugins > Invitation`):
   - Default course role for invited users.
   - Default system role for invited users.
   - Default max users per invitation.
   - Enable/disable "delete account on logout" behaviour.

## Teacher workflow (`invite.php?courseid=X`)

- Course nav (or usermenu icon) opens invitation management page.

  ![Invitation management page](images/invite-management.jpg)

- "New invitation" opens modal form:
  - **Title** — shown to invitee on join page.
  - **Course role** — role assigned on enrolment (per-invitation override of site default).
  - **System role** — site-wide role assigned to new account (per-invitation override).
  - **Max users** — cap on how many accounts can be created from this link.
  - **Available from / to** — date window the link is valid.
  - **Use group** — optionally auto-add invited users to a course group.

  ![New invitation form](images/new-invitation-form.jpg)

- Existing invitations list shows: link, QR code, usage count, edit, delete.

  ![Invitation details with link and QR code](images/invitation-details.jpg)

- Multiple invitations per course allowed simultaneously (each with own role/group/expiry).

## Invitee workflow (`join.php?courseid=X&id=SECRET`)

- Link opens join form showing the invitation title.
- User fills required fields (name — single or first/last depending on
  `singlenamefield` setting — plus email and any required profile fields).

  ![Join form showing invitation title](images/join-form.jpg)

- On submit: account created, enrolled into course with the invitation's
  course role, added to group if configured, assigned the system role,
  logged in, redirected to the course.
- Invalid/expired/exhausted links redirect to `error.php` with explanation.
- Already-logged-in users see a notice instead of the form (can't join twice
  with same session).

## Scheduled task

`remove_old_invitations` cleans up expired invitation records automatically.

---

## How this fork differs from upstream (grabs/moodle-local_invitation)

Upstream author: Andreas Grabs (grabs-edv.de), up to v5.1.2. This fork
(marcusgreen/moodle-local_invitation) branches off right after v5.1.2 and adds:

1. **Per-invitation system role** — upstream only let you set course role per
   invitation (system role was a single site-wide setting). This fork adds a
   `systemrole` dropdown to the edit form so each invitation can grant a
   different system role, alongside the existing course-role dropdown
   (`classes/form/edit.php`, `util::get_invitation_systemrole_choices()`).
2. **Invitation title shown on join page** — the join form now displays the
   invitation's title to the invitee instead of just the generic "Invitation"
   heading (`join.php`, `output\component\form`).
3. **Wider join form / infobox** — join page form and the "already logged in"
   infobox now span full width instead of a constrained column.
4. **Added unit test coverage** for the `util` helper class
   (`tests/local_invitation_util_test.php` or similar).

No other behavioural changes from v5.1.2 — group support, multiple
invitations per course, QR codes, and the scheduled cleanup task are all
upstream features, not additions from this fork.
