# Admin Panel Implementation Plan

> **For agentic workers:** REQUIRED: Use superpowers:subagent-driven-development (if subagents available) or superpowers:executing-plans to implement this plan. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** The owner edits rooms, texts, gallery and settings of the English site through a Greek admin at `/admin/`.

**Architecture:** Content moves from the page files to JSON files in `data/` (no database), filled on the first request with today's texts. The public pages read it through `includes/content.php` and shared partials. The admin is adapted from the mnonline.gr one: schema-driven forms, one password, version history, backups.

**Tech Stack:** PHP 8.2 (gd, dom, mbstring; zip optional), Apache with mod_rewrite and mod_headers, plain JS. No new dependencies.

---

## How the code is delivered

**Status: Tasks 1-6 were built on 2026-12-28 on the branch `admin`, one commit per task.** The patches the steps refer to were removed after that: each is the same as its commit (`git log --oneline main..admin`). Open: Task 7, steps 2 and 3.

Run commands in Git Bash from `C:\xampp\htdocs\panos`. `PHP=/c/xampp/php/php.exe`, `P=docs/superpowers/plans/2026-12-28-admin-panel`.

## What the owner can edit

| Screen | Fields |
|---|---|
| Δωμάτια (3 tabs) | name, price, guest limit, size, description, amenities with icon, card photo, page photos |
| Κείμενα (5 tabs) | home, about + footer text, Explore places, services (Facilities, Extra Services), reviews |
| Gallery | add up to 10 photos at once, replace, remove, reorder, description |
| Ρυθμίσεις | email, phone, address, page titles and descriptions, Google Analytics ID, password |
| Αντίγραφα | download, restore, previous versions, unused photos |

Room name and guest limit also drive the menu, the booking form and its server check. The email is also where both forms are sent.

## Decisions

- **The three rooms are fixed.** Their content is editable; adding a fourth needs a new page file and an entry in `ROOM_KEYS`.
- **Not editable:** home slideshow, header photos, check-in/out and pets text, privacy policy text, colours. None were in the agreed list.
- **Booking requests stay emails.** No request list or availability calendar.
- **Analytics:** without an ID nothing is loaded. With one, a banner asks first and the footer gets a "Cookie Settings" link to withdraw. The privacy policy must name Google Analytics before an ID is entered.
- **`data/` is not in git.** It holds the live content and the password hash. A deploy must never overwrite it.

## File map

| Files | Responsibility |
|---|---|
| `includes/config.php`, `content.php`, `store.php`, `helpers.php`, `sanitize.php` | paths, loading content, JSON read/write with history, template helpers, rich-text whitelist |
| `includes/parts/*.php` | blocks that were repeated in several pages |
| `tools/migrate-lib.php`, `tools/seed/seed-content.php` | first-run content and setup code |
| `admin/lib/schemas.php` | what is editable: start here to add a field |
| `admin/lib/schema-form.php`, `form.php`, `photos.php`, `images.php`, `screen.php` | forms, photo lists, resizing, the shared screen |
| `admin/lib/auth.php`, `settings.php`, `backup.php`, `layout.php`, `bootstrap.php` | login, setting checks, backup, page frame |
| `tests/`, `tools/snapshot.php` | unit tests, end-to-end test, before/after page comparison |

---

### Task 1: Protect internal folders, add the test tools

**Files:** Modify `.htaccess`, `.gitignore`. Create `.gitattributes`, `tests/{run,lib,test-harness,test-htaccess}.php`, `tools/snapshot.php`, `.htaccess` in `tests`, `tools`, `admin/lib`.

This comes first, because from Task 3 on the site creates `data/`.

- [x] **Step 1: Branch**

```bash
git status --short     # expect only docs/
git switch -c admin
```

- [x] **Step 2: Apply** (`docs/.htaccess` already exists)

```bash
git apply --exclude=docs/.htaccess $P/1-protect-and-tools.patch
```

- [x] **Step 3: Test**

```bash
$PHP tests/run.php
for u in tests/run.php Tools/snapshot.php docs/ data/x admin/lib/x; do curl -s -o /dev/null -w "%{http_code} $u\n" http://localhost/panos/$u; done
```

Expected: `2 passed, 0 failed`; every URL 403.

- [x] **Step 4: Save the pages as they are now**, for Task 3

```bash
$PHP tools/snapshot.php save tests/snapshots/before
```

Expected: nine lines starting with `200`.

- [x] **Step 5: Commit**

```bash
git add -A && git commit -m "Block internal folders, add test runner and page snapshots"
```

### Task 2: Content store

**Files:** Create `includes/{config,helpers,store,sanitize,content}.php`, `tools/migrate-lib.php`, `tools/seed/seed-content.php`, `tests/{test-store,test-sanitize}.php`.

- [x] **Step 1: Apply the tests alone and see them fail**

```bash
git apply --include='tests/*' $P/2-content-store.patch
$PHP tests/run.php test-store
```

Expected: fatal error, `includes/store.php` missing.

- [x] **Step 2: Apply the code and test**

```bash
git apply --exclude='tests/*' $P/2-content-store.patch
$PHP tests/run.php
```

Expected: `39 passed, 0 failed`.

- [x] **Step 3: Commit**

```bash
git add -A && git commit -m "Add content store with the current texts as seed"
```

### Task 3: Render the pages from the store

**Files:** Modify all nine pages, `booking-mail.php`, `includes/{head,foot,footer,nav-bar,mailer}.php`, `js/custom.js`. Create `includes/parts/*.php`. Delete `includes/rooms.php`.

The snapshot from Task 1 is the test: the visitor must see no difference.

- [x] **Step 1: Apply**

```bash
git apply $P/3-public-pages.patch
```

- [x] **Step 2: Compare with the old pages**

```bash
$PHP tools/snapshot.php save tests/snapshots/after
$PHP tools/snapshot.php compare tests/snapshots/before tests/snapshots/after
$PHP tests/run.php
```

Expected: `All 9 pages identical`; `39 passed, 0 failed`. `data/` now exists. The comparison ignores two intended changes: `data-email` on `<body>`, and `mb-30` on all description paragraphs of the room pages.

- [x] **Step 3: Check that the new data is private**

```bash
for u in data/settings.json data/SETUP-CODE.txt DATA/rooms.json; do curl -s -o /dev/null -w "%{http_code} $u\n" http://localhost/panos/$u; done
git status --short | grep data/ || echo "data/ ignored"
```

Expected: 403 three times, then `data/ ignored`.

- [x] **Step 4: Look at home, a room page, gallery and booking in a browser**, desktop and 390px wide. Expected: as before, no console errors.

- [x] **Step 5: Commit**

```bash
git add -A && git commit -m "Render the pages from the content store"
```

### Task 4: Consent banner and analytics

**Files:** Create `includes/consent.php`, `js/consent.js`. Modify `includes/{foot,footer}.php`, `css/style.css`.

- [x] **Step 1: Apply and check that nothing shows without an ID**

```bash
git apply $P/4-consent.patch
curl -s http://localhost/panos/ | grep -c "consent" || true
```

Expected: `0`. The banner itself is tested in Task 6.

- [x] **Step 2: Commit**

```bash
git add -A && git commit -m "Add consent banner and GA4 behind it"
```

### Task 5: Admin library

**Files:** Create `admin/lib/*.php`, `tests/{admin-lib,test-auth,test-images,test-content,test-photos,test-settings,test-backup}.php`.

- [x] **Step 1: Apply the tests alone and see them fail**

```bash
git apply --include='tests/*' $P/5-admin-library.patch
$PHP tests/run.php test-content
```

Expected: fatal error, `admin/lib/images.php` missing.

- [x] **Step 2: Apply the code and test**

```bash
git apply --exclude='tests/*' $P/5-admin-library.patch
$PHP tests/run.php
```

Expected: `95 passed, 0 failed`. One of these tests posts every form back unchanged and requires exactly the stored data.

- [x] **Step 3: Commit**

```bash
git add -A && git commit -m "Add admin library: login, forms, photos, backup"
```

### Task 6: Admin screens

**Files:** Create `admin/{index,login,logout,rooms,pages,gallery,settings,backup}.php`, `admin/assets/*`, `admin/.htaccess`, `admin/.user.ini`, `tests/e2e.php`, `tests/e2e.sh`.

- [x] **Step 1: Apply**

```bash
git apply $P/6-admin-screens.patch
```

- [x] **Step 2: Unit and end-to-end tests**

```bash
$PHP tests/run.php
bash tests/e2e.sh
```

Expected: `95 passed, 0 failed` and `58 passed, 0 failed`. The end-to-end test works on a temporary copy, `C:\xampp\htdocs\e2e-sandbox-XXXXXX`, with its own `data/`, and deletes it at the end. It never touches the real content.

- [x] **Step 3: Consent banner in a browser, on a copy** (not in the real `data/`): set `G-TEST12345` in the copy's settings. Expected: no request to `googletagmanager.com` before Accept; one after it; none after Reject, and Reject removes old `_ga` cookies; "Cookie Settings" in the footer brings the banner back; the banner fits at 390px.

- [x] **Step 4: Admin in a browser, on the copy:** move a photo with ↑/↓, add two, delete one, use the text editor's buttons, save. No "Leave site?" prompt on saving. Expected: the site shows it, no console errors, usable at 390px.

- [x] **Step 5: Commit**

```bash
git add -A && git commit -m "Add admin screens and end-to-end checks"
```

### Task 7: Hand over

- [x] **Step 1: Final check**

```bash
$PHP tools/snapshot.php save tests/snapshots/final && $PHP tools/snapshot.php compare tests/snapshots/before tests/snapshots/final
git status --short
```

Expected: `All 9 pages identical`, clean tree.

- [ ] **Step 2: The user sets the password:** open `http://localhost/panos/admin/`, type the code from `data/SETUP-CODE.txt`, choose a password of at least 10 characters. The file then disappears. Forgotten password: delete `data/admin.json` and repeat.

- [ ] **Step 3: Ask the user** before merging `admin` into `main` and before pushing. Once merged, the patch folder can be deleted.

## When the site goes live

- PHP must be able to write to `data/`. On the first visit it is created; content edited locally moves over with Αντίγραφα (without PHP zip the backup has no photos: copy `data/uploads/` too).
- Set the admin password right after the upload, over HTTPS. On a live host the login cookie needs HTTPS.
- The server must be Apache with `.htaccess` enabled. Check that `/data/settings.json` answers 403.
- Do not put a proxy or CDN in front of `/admin/`: the login lockout counts by visitor address.
- Still open from before: `MAIL_FROM` in `includes/mailer.php`, a real email test, sitemap, privacy policy review.
