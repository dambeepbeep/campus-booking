# Booking review design

## Intent
Allow staff and administrators to review booking requests from the existing Bookings page, while students continue to manage and track their own bookings. Keep the workflow simple and use existing Laravel and Livewire patterns.

## Scope and behavior
- Students see only their own bookings and their current status.
- Staff and administrators see their own bookings and a separate pending requests section showing requester, facility, start and end times, and purpose.
- Either role can approve or reject a pending request without providing a reason. Save the reviewer in the existing `reviewed_by` field.
- Only staff and administrators may decide requests. A decision is valid only while the request is pending; a stale second decision must leave the first unchanged and show a useful message.
- Preserve existing booking conflict checks and personal booking behavior. Show students the updated status on the next page load or refresh.
- No email notifications, rejection reasons, or separate admin dashboard.

## Approaches
The selected approach adds a review section to the existing page, keeping navigation simple. A separate review page would provide more separation but add navigation and complexity. Reuse existing status and reviewer columns; no migration or dependency is expected.

## Implementation choices
Use server-side authorization and an atomic status transition to prevent concurrent decisions from overwriting one another. Use the existing page's Livewire and Flux conventions. Avoid exposing other users' requests to students. Preserve existing uncommitted work.
