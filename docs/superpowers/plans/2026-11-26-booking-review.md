# Booking Review Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let staff and admins approve or reject pending bookings from the existing Bookings page.

**Architecture:** Add a policy ability and a server-side review action with an atomic pending-to-decision transition. Add a role-restricted pending list to the existing Livewire page while retaining each user's personal bookings.

**Tech Stack:** PHP, Laravel, Livewire, Flux, Pest.

**Spec:** `docs/superpowers/specs/2026-11-26-booking-review-design.md`

## Global Constraints

- No rejection reason, email notifications, separate admin dashboard, new dependency, or migration.
- Preserve current personal booking behavior, conflict checks, and existing uncommitted work.
- Record `reviewed_by`; only staff and administrators may decide pending requests.

## Review Focus

- A student calls the review method directly: deny it and leave the booking unchanged (Task 1).
- Two reviewers decide the same request: the second receives a stale-request message and cannot overwrite the first (Tasks 1 and 2).
- A caller passes a status other than approved or rejected: reject it without mutation (Task 1).
- A request no longer exists: show a safe not-found response without changing other bookings (Task 2).
- A student views the page: other people's pending request details are never rendered (Task 2).

---

### Task 1: Authorize and record booking decisions

**Files:**
- Modify: `app/Policies/BookingPolicy.php`
- Create: `app/Actions/Bookings/ReviewBookingAction.php`
- Test: `tests/Unit/BookingPolicyTest.php`, `tests/Feature/BookingReviewTest.php`

**Interfaces:**
- Produces: `BookingPolicy::review(User $user): bool`.
- Produces: `ReviewBookingAction::execute(User $reviewer, int $bookingId, BookingStatus $decision, string $fingerprint): bool`; true means updated, false means the request is missing, changed, or no longer pending; missing IDs are treated as stale. Reject other enum values with `InvalidArgumentException`.

- [ ] Add failing tests: staff and admin are authorized; students are denied. For each reviewer role and each decision, a pending booking becomes `approved` or `rejected` and `reviewed_by` equals the reviewer ID. Assert a student cannot update it, invalid status raises `InvalidArgumentException`, and a second decision returns false preserving the first status and reviewer. Assert an unknown ID returns false.
- [ ] Run `php artisan test --compact tests/Unit/BookingPolicyTest.php tests/Feature/BookingReviewTest.php`; expect failure because the ability and action do not exist.
- [ ] Implement the policy and action. Authorize server-side, validate the decision, and lock the booking, compare its displayed-details fingerprint, and conditionally update its pending status and reviewer together. Return whether exactly one row changed.
- [ ] Run the same tests; expect all to pass. Run `vendor/bin/pint --test` and fix formatting if necessary.

### Task 2: Add review controls to the bookings page

**Files:**
- Modify: `resources/views/pages/bookings/⚡index.blade.php`
- Test: `tests/Feature/BookingReviewTest.php`, `tests/Feature/BookingTest.php`

**Interfaces:**
- Consumes: `ReviewBookingAction::execute(User $reviewer, int $bookingId, BookingStatus $decision, string $fingerprint): bool` and the `review` policy ability from Task 1.
- Produces: Livewire methods `approveBooking(int $bookingId, ReviewBookingAction $action): void` and `rejectBooking(int $bookingId, ReviewBookingAction $action): void`, plus a computed pending-request query restricted to reviewers.

- [ ] Add failing Livewire tests that create a student booking through the existing form, show its requester, facility, time and purpose to both reviewer roles, and approve and reject requests. Verify the student's own list shows the new status after refresh. Assert students do not see another person's request and direct calls are denied. Assert stale or missing IDs display a useful message and do not alter another decision. Update the existing test that currently expects staff/admin not to see the student booking: their personal list stays scoped to themselves, while the review section shows pending requests.
- [ ] Run `php artisan test --compact tests/Feature/BookingReviewTest.php tests/Feature/BookingTest.php`; expect failures for missing review UI and methods.
- [ ] Implement a reviewer-only pending section with eager-loaded requester and facility, approve/reject buttons, loading protection, and success or stale feedback. Authorize both the query and every action on the server. Refresh the pending list after each attempt; retain the existing personal list and conflict logic.
- [ ] Run the same tests; expect all to pass. Run `php artisan test`, `vendor/bin/pint --test`, and `npm run build`; expect success. Report any existing failures separately.

