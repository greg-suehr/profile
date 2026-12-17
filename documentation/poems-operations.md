# Running the margin poem

Apply migration `Version20261217210000` and build the Encore assets before serving the new page. On the target database, tag published poems with `margin` in the existing poem editor. Include only public text. The browser receives every eligible body in reversible base64.

For the initial drawing, run `make console c="app:poems:freeze 2026-12"` with the current UTC quarter start. Aim for at least 30 distinct poems. The command snapshots the IDs of published, nonblank entries. It refuses to overwrite an edition. Until the first snapshot, only the old random haiku fallback is available.

For subsequent changes, edit the tags and freeze a future quarter before it begins. March, June, September and December start new drawings automatically. If no replacement is scheduled, the previous roster carries forward. IDs are database primary keys, so preserve them on import. Text corrections take effect immediately. **Unpublish to withdraw** from the next request. Removing a tag alone affects future snapshots. A browser that already received a collection retains that copy until it leaves or reloads the page.

## Local checks

Use the development build and visit `http://gregsuehr.local:8000/poems?compare`. With fewer than two eligible poems the comparison substitutes 30 synthetic entries. Preview the shortest and longest samples, or use the fallback link to render without the drawing. Run again recomputes the selection and comparisons locally, including offline. Optional graphics information requires WebGPU availability. Production builds omit the comparison entry.

The public baseline is rendezvous hashing. Keep v1 scoring and normalization stable within the quarter. Compare the same observations across methods before changing rules. Count unchanged repeat pairs, matching cross-browser pairs on one device and differing unrelated-device pairs separately. Test matching hardware and monitor changes separately too. Zoom that changes density bands or changes the ratio without compensating screen dimensions can still move a selection. The synthetic tests establish determinism, not real-world agreement.

Run focused tests without resetting the database.

```sh
docker compose --env-file .env.local run --rm --no-deps php php bin/phpunit tests/Shared/Poems
docker compose --env-file .env.local run --rm --no-deps node node --test tests/Shared/Poems/draw.test.mjs
```
