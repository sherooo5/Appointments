# Fork Changes — Organizer Approval, Mail Templates & Custom Fields

This fork of [SergeyMosin/Appointments](https://github.com/SergeyMosin/Appointments)
adds an organizer-approval workflow, customizable mail templates and custom form
fields. App version bumped to **2.8.0** (upstream base: 2.7.3).

Everything is **additive and opt-in** — with all new toggles defaulting to *off*,
the app behaves exactly like upstream until a feature is explicitly enabled per
appointment page.

---

## Feature overview

- **Organizer approval** — when enabled on a page, an attendee's confirmation
  parks the booking as `STATUS:TENTATIVE` (slot stays blocked) and emails the
  organizer Approve/Reject links. Approve → `STATUS:CONFIRMED`; Reject → event
  deleted. Decisions also possible from a **Pending Requests** page.
- **Mail templates** — per-user template library (5 types) with a placeholder
  picker; templates are assignable per page with fallback `page assignment →
  first user template → built-in default`.
- **Custom form fields** — per-page fields (text/dropdown/checkbox/date) via a
  Strategy registry; values stored as `X-APPT-FIELD-*` iCal properties and
  available as `{{field_key}}` mail placeholders.
- **QoL toggles** — free-text & predefined reject reasons (each reason = a reject
  template with its own email), a designated **default reason** (also sent when a
  pending booking is deleted in the calendar), appointment details in the pending
  list, and a navigation pending-count badge.

---

## Architecture

Classic Nextcloud MVC + Service + Mapper (no Clean Architecture / DDD). Thin
controllers, logic in services, `QBMapper`/`Entity`, constructor DI, OCP
interfaces only, decoupling via `IEventDispatcher`, schema via migrations.

```
Form submit → (approval on) attendee confirm → TENTATIVE + AttendeeConfirmedEvent
            → AttendeeConfirmedListener → OrganizerNotifyService (approve/reject tokens + mail)
Organizer approve → ApprovalService::approve → CONFIRMED + BookingApprovedEvent → final-confirm mail
Organizer reject  → ApprovalService::reject  → event deleted + BookingRejectedEvent → reject mail
Calendar delete (still pending) → AppointmentTrashedListener → default reject mail + token invalidation
```

---

## Database (migrations)

`Version020800Date20260521` and `Version020801Date20260523` create:

| Table | Purpose |
|---|---|
| `appt_pending_actions` | token-based confirm/approve/reject actions (type-separated, single-use, expiring) |
| `appt_mail_templates` | per-user mail template library |
| `appt_custom_fields` | per-page custom form field definitions |
| `appt_template_assignments` | page+type → template (default-reason / per-page template) |

> Migration gotchas learned on a real instance: Nextcloud forbids `BOOLEAN`
> `NotNull` columns (use nullable + default), and identifier names (incl. the
> auto PK index of long table names) must stay ≤ 30 chars.

---

## Files changed in upstream (merge-conflict risk)

Keep these in mind when merging new upstream releases. Most are additive
(appended methods / new registration lines); the deeper edits are flagged.

| File | Change |
|---|---|
| `appinfo/info.xml` | version 2.8.0; registers `PurgeExpiredTokens` cron |
| `appinfo/routes.php` | new routes (approve/reject, pending, templates, custom fields, assignments) — additive |
| `lib/AppInfo/Application.php` | registers fork event listeners — additive |
| `lib/Backend/HintVar.php` | new `APPT_SUPPRESS` constant — additive |
| `lib/Backend/IBackendConnector.php` | `pendingApprovalAttendee()` + `approveAttendee()` interface methods — additive |
| `lib/Backend/BCSabreImpl.php` | implements the two new methods — appended |
| `lib/Backend/BackendUtils.php` | new setting constants + defaults; new `dataSetPendingApproval()` / `dataApproveAttendee()`; **inline edit** in `dataSetAttendee()` to store `X-APPT-FIELD-*` |
| `lib/Backend/DavListener.php` | **inline edit**: skip the two `mailer->send()` calls when `HintVar::APPT_SUPPRESS` (side effects preserved) |
| `lib/Controller/PageController.php` | **deepest edit**: DI additions; branch in `cncfHandleAction()` for approval mode (TENTATIVE + event); custom-field render/validate in the form flow |
| `lib/Controller/StateController.php` | cleanup of page-scoped fork data on page delete |
| `src/components/settings-v2/Settings.vue` | mounts the new settings sections — additive |
| `src/components/Navigation2.vue` | Pending Requests nav entry + count badge — additive |

All other files are **new** (no merge conflicts): `lib/Controller/{OrganizerAction,
PendingOverview,Template,CustomField}Controller`, `lib/Service/*`,
`lib/Service/CustomFieldType/*`, `lib/Db/{PendingAction,MailTemplate,CustomField,
TemplateAssignment}(+Mapper)`, `lib/Events/*`, `lib/Listener/*`, `lib/Cron/
PurgeExpiredTokens`, `lib/Migration/Version0208*`, `templates/{organizer_action_*,
pending_overview}.php`, and `tests/Unit/*`.

---

## Per-page settings (all default `false` / `0`)

| Key | Effect |
|---|---|
| `orgApprovalEnabled` | enable the two-step approval workflow |
| `orgRejectReasonEnabled` | free-text reason box → `{{reject_reason}}` |
| `orgRejectReasonsEnabled` | organizer picks a predefined reason (= a reject template) |
| `orgPendingDetailsEnabled` | show date/time + custom fields in the pending list |
| `orgNavBadgeEnabled` | show pending-count badge in the navigation |
| `orgAutoRejectDays` | auto-reject still-pending bookings after N days (`0` = off) |

The **default reject reason** is the page-assigned `reject` template (Mail
Templates → assignment); it is preselected in the pickers and used on calendar
deletion / when no reason is chosen.

Two daily background jobs back the workflow: `PurgeExpiredTokens` (expires old
action tokens) and `AutoRejectPending` (auto-rejects bookings older than
`orgAutoRejectDays`, sending the default reject reason).

---

## Testing

- **Unit tests** live in `tests/Unit/` (same suite as upstream). 53 fork tests
  cover `PlaceholderResolver`, the field-type strategies, `TemplateRenderService`
  fallback, `CustomFieldService`, `ApprovalService` (token validation + reason/
  template gating), `AppointmentTrashedListener` and the `AutoRejectPending` cron.
- The whole fork was exercised end-to-end against `nextcloud:32` in Docker:
  migrations apply, DI resolves, routes register, the approve/reject HTTP flow
  flips the calendar status / deletes the event, and the reason/default features
  render the correct emails.

```bash
# build the frontend
npm ci && npm run build
# run the fork unit tests (on a configured Nextcloud dev instance)
./vendor/bin/phpunit -c apps/appointments/phpunit.xml tests/Unit
```
