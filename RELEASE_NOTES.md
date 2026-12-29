# Communities release notes

## Changes made for the Calendars app (December 2026)

These changes sit on top of upstream commit `9400faa`.

### Added

- Searching in the Events, Services and People columns matches the whole card (title, description, price, people), with every word of the query required and case and accents ignored: `Q.Communities.matchesQuery(text, query)`. A column that has cards but no match shows a "No events/services/people match your search" line (`NoMatches` in the content text, `.Communities_no_matches` in the CSS).
- The People column also narrows the grid that is already on the page while the name is typed, because the server-side name search returned no avatars on SQLite.
- The Services column opens the reservation sheet of one availability when the page is opened with `?availability={publisherId}/{streamName}` (web/js/columns/availabilities.js). The Calendars directory and provider pages link to it. The availability must be of type `Calendars/availability`, and the column opens it once.

### Fixed

- `Communities::events()` passed its time window to `Streams::related()` as a `weight` range, which `Streams::related()` no longer reads. The list began with the oldest event ever held and showed past events. The window is now passed as `min` and `max`.
- The infinite scroll on the Services column asked for the next page from the number of cards that were visible. A search or filter that hid cards made the offset too small, and the services that were already loaded were added again. It now counts every card.

### Known behaviour

- Cancelling from the event column asks "Are you sure?" and then calls `going('no')`. When the event has a cancellation fee, the Calendars event tool shows a second confirm that names the fee. Nothing here changes either flow.
