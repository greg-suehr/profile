# The poem in the margin

Design proposal for [gregsuehr.com/poems](https://gregsuehr.com/poems). Planning only.

A reader sees a poem and asks for another. The page suggests they try another device. They take the obvious shortcut and reload. Same poem. They open a private window. Same poem. They pull out their phone, get a different poem, then go back to the first device to see if they can shake the original.

Aim for **surprise, curiosity, and a little indignation**. The reader gets to devise the experiment. Leave the existing essay intact, especially archy’s complaint about readers who want to know how the trick works.

## What the reader sees

Keep the heading, essay, and back link. Give the poem the character of a marginal note. It has a short gold rule above it and a small, muted ↻ below it. No introductory copy.

The arrow opens a dialog. It never cycles through the collection.

> **Want to see another poem?**
>
> Try another device.
>
> You can also try another browser, or change some settings on this one.

Set the last sentence smaller. Give the dialog a quiet close control. Stop there. No “What’s this?”, explanation of the selection, hints about which settings work, or confirmation that the reader has been here before. Even a successful escape gets no announcement. The poem changes.

Give the arrow a generous hit area, visible keyboard focus, and the accessible name “Want to see another poem?” Keep focus inside the open dialog, support Escape, and return focus to the arrow on dismissal.

## Place the poem

**Desktop.** Keep the essay at its current reading width (34em). Place the poem in the open right gutter within the page container, roughly level with the first paragraph. Leave enough space between the two for the verse to read as a separate voice. Keep the poem in normal page flow so a long selection can extend down the margin without overlapping anything.

**Smaller screens.** When the columns no longer fit comfortably, place the poem between the heading and the essay. Push the whole callout to the right edge of the content area. Keep the verse left-aligned inside it, with the rule and arrow aligned to the start of the verse. Try 1.25rem in place of the current 1.5rem minimum and reduce the surrounding space proportionally. Let the block use the full available width when necessary. Preserve authored line breaks and allow long lines to wrap before they cause horizontal scrolling.

Choose the breakpoint using the longest lines in the collection. Check the shortest poem too. It should still sit distinctly to the right on a phone. Scope layout changes to this page.

### The gold rule

Keep the existing color and approximately the same 2.5rem × 2px silhouette. Cut a few fine gaps into the rule. At first glance it should still read as a line.

Derive the gap pattern from a coarse version of the device characteristics and the current edition, independently of the winning poem. Two devices can draw the same poem and leave different marks. A reader comparing them might be the only person who notices.

Keep the pattern stable on reload. Limit the number of possible patterns and keep the mark decorative, with no tooltip, legend, animation, or explanation. Use the plain rule when the experiment is unavailable.

Decide deliberately which inputs feed the mark. If a reader changes a setting and the mark moves while the poem stays (or the reverse), they learn which inputs matter. That is a small hint, at odds with “no hints about which settings work.” Either feed the mark the same normalized inputs as the poem, or accept the hint as part of the game.

## How the selection works

The target is a repeatable choice among 30 or more published haiku and other short poems. Prefer agreement across browsers on one machine, even at the cost of some devices sharing a poem. A browser can only report a view of its environment. Identical reports must produce identical results within an edition.

1. **Curate an edition.** Give eligible poems a dedicated tag and permanent IDs independent of their wording or display order. Freeze the roster and selection rules for the edition. Always honor unpublishing immediately.
2. **Deliver the whole collection, encoded.** Embed the same encoded collection (eligible IDs and poem texts) in the page for every browser, e.g. base64 or a simple XOR keyed by the edition ID. Decode only the winning poem for display. View Source and plain-text crawlers should see no poem text; search engines that run scripts index at most the one poem their own crawler draws. This is obfuscation, not secrecy: anyone who reads the script can decode the collection, and any browser can fake its inputs. Only put poems in the pool that may be read publicly. Select locally without requesting a poem-specific resource. Keep readings, derived values, and the winning ID out of storage, URLs, logs, and analytics.
   *Why local:* sending readings, a hash, or even the winning ID to the server would mean reading information from the reader's device and transmitting it, which EU/UK rules treat like cookies (consent normally required), and would land device-derived values next to IP addresses in Upsun's router logs. Keeping everything in the browser keeps the page's implied claim true: nothing about your device left your browser. If the collection grows large, a separate same-for-everyone file (e.g. `/poems/edition.json`, `X-Robots-Tag: noindex`) is acceptable, but it adds a request before the poem can render.
3. **Normalize the inputs.** Start with screen dimensions sorted to tolerate rotation, broad OS family, touch capability, and display density ranges. Browser zoom changes `devicePixelRatio`, and in Firefox also `screen.width/height`; use physical pixels (screen size × device pixel ratio, rounded) so zoom does not move the poem, and confirm across zoom levels. Safari and Firefox standardize or cap some values (processor count, graphics strings) that Chromium reports raw; such fields work against same-machine agreement across browsers, so measure that agreement per field. Test coarse graphics family and processor count separately. Treat language and time zone as weak candidates. Group related display readings so they cannot dominate by sheer number.
4. **Score the poems.** Use a deterministic function of the edition, permanent poem ID, and normalized inputs. Break ties by permanent ID. Reordering the collection must never change the winner.
5. **Render once.** Avoid flashing a random poem before the selected one appears. Keep a readable server-rendered fallback if scripting fails. Hide the arrow when the challenge cannot run or fewer than two poems qualify.

Skip IP addresses, raw user agents, canvas and audio probes, and installed-font scans in the first experiment. Accept missing or standardized values. Never ask readers to disable privacy protections.

### Compare three selection methods

| Method | How it chooses | What to watch |
| --- | --- | --- |
| Rendezvous hashing | Score every poem against one normalized fingerprint and keep the highest score. | A single changed field can scramble the entire ranking. |
| Weighted scoring | Each signal family gives each poem a deterministic, centered score. Add the weighted scores and take the highest total. Missing families contribute zero. | A small change can still flip a close race. |
| Shortlist | Use the most stable fields to select five candidates by rendezvous hashing. Let the remaining families rank those five. | A change in a supposedly stable field can replace the shortlist. |

Start with rendezvous hashing as the baseline. Test the alternatives on the same recorded observations. Favor the simplest method that delivers comparable results. Adding signals is worthwhile only when it improves separation between devices without materially hurting repeat visits.

### Time limit

Proposed starting point is a quarterly drawing on December 1, March 1, June 1, and September 1. Have the server supply the edition ID so changing a device clock or time zone cannot independently turn the season. A new edition permits a new choice. An occasional repeat is fine. Keep dates, edition numbers, and countdowns off the page.

## Test before choosing the algorithm

Use a development-only comparison view to inspect normalized values, scores, winning margins, and what changes when each signal family is omitted. Keep all diagnostics out of the public experience.

| Trial | Desired result within one edition |
| --- | --- |
| Reload, restart, clear site data, or switch networks | Same poem and mark |
| Resize the window, rotate a phone, or zoom | Same poem wherever possible |
| Drag the window to another monitor, or dock and undock a laptop | Record how often the poem changes (`screen` reports the current display) |
| Open a private window or switch browsers on one machine | Same poem as often as possible |
| Compare unrelated devices | Usually different poems |
| Compare matching phones or managed laptops | Record how often they agree |
| Change display or regional settings, then restore them | Original poem returns when the original inputs return |

Measure ordinary repeatability, same-device agreement across browsers, and different-device separation separately. Compare browsers on actual devices, including Safari, Firefox, Chromium, and mobile browsers. Reserve some devices for a final check after tuning. With 30 poems, a 1-in-30 match rate assumes independent, evenly distributed choices. Common device configurations can make matches much more frequent.

Check the network and browser storage for leaks. Confirm that View Source and a plain-text crawl of the page show no poem text. Verify that selection can run again in an already loaded page while offline. Check keyboard operation, narrow screens, enlarged text, and script failure. Finally, give someone the page without instructions. Watch what they try after dismissing the dialog. If they reach for their phone or open a private window on their own, the invitation worked.

## Existing paths

- [ProfileController](../src/Shared/Controller/ProfileController.php) supplies published poems on the Greg Suehr host.
- [Poems template](../templates/greg/poems.html.twig) currently filters by Haiku collection or tag and draws a random entry. Retain that behavior as the fallback when eligible haiku exist.
- [Haiku partial](../templates/professional/_haiku.html.twig) owns the gold rule and verse.
- [Portfolio styles](../assets/styles/portfolio.scss) define the callout and essay. Keep the shared essay styles intact.
