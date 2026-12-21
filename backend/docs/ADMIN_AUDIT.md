# Laravel admin: audit, feature work and UI update

The legacy Site Admin (`siteadmin/`) was the functional reference. Both apps use the same database. No tables were created, dropped or restructured.

All testing ran against `myhotel_testdb_audit`, a copy of `myhotel_testdb`. The production database was never written to.

---

## 1. Modules inspected

| Area | Modules |
|---|---|
| Access | Login, logout, dashboard, account & password, hotel-login permissions, menu |
| Hotels | List, pending registrations, overview, add/edit, authorize mail (creates the login and e-mails it), delete |
| Hotel workspace | Home, about, attractions, main info, taxes, amenities, banquets (with gallery), SEO meta tags, rooms, deals (taxes, policies, history), cancellation and child policies, restaurant, promotional prices and inventory, photo gallery, bank accounts, testimonials |
| Tariffs & inventory | Online and B2B tariff grids, rate inclusions, stop selling, promotional deals, last-minute page, hotel ranking, deal ranking |
| Bookings | All, direct and cancelled bookings; booking details; voucher; status change with optional guest e-mail; direct booking; delete |
| Logins | Hotel and parent-chain logins; travel agents (profile, bank details, bookings) |
| Masters | Room types, rate types, deal types, deal-for, maps, venue and function types, amenities, meeting layouts, hotel types, parent hotels, cancellation rules, child-policy rules, inclusions, currencies, feedback |
| Geo / CMS | Countries and country pages, states and state pages, cities (with locations, GDS mirror), page types, menus, pages, albums and photos, reviews, points of interest, city attractions, listing items, events, package categories, packages |

## 2. Missing fields and features added

### Hotels
- Rate type (None / Exclusive / Last-minute / Both) was missing and got wiped on save. It is now on the form.
- Star rating is stored as the legacy index (1–9) again. Before, the label was being saved.
- Fax added for management contacts.
- Other cities can be chosen from a filterable list; locations load for the selected city.
- Logo and slider images can be removed.
- Authorize mail creates or resets the hotel/chain login and e-mails it.
- New hotels get their 12 meta rows and 12 content pages created automatically.
- Approve pending registrations.

### Tariffs
- The online and B2B grids only show rate plans that are enabled for the hotel.
- Net-to-sell conversion: you type the NET rate and the sell rate (net × commission) is what gets stored.
- 62-day cap on one grid edit.
- Stop selling:
  - choose individual dates to close
  - "All rooms" closes the whole hotel
  - duplicate entries are rejected

### Bookings
- Invoice uses the legacy formula, including the 10% service charge.
- New filters: state, city, hotel type, check-in date range.
- Direct booking:
  - number format `BMH{Ymd}/{id}`
  - hotel search
  - room rate filled in automatically
  - invoice preview while typing
- Optional e-mail to the guest when the status changes.
- Printable voucher.

### Logins
Hotel logins now have create and edit pages with:
- password (left blank on edit = keep the current one)
- single hotel or whole chain
- CMS flag, status
- per-module permissions

Travel agents now have create, edit and view pages with:
- full profile, photo and logo
- 3 bank accounts
- country → state → city selection
- the agent's bookings

### Other
- Workspace: attractions (content page 3), main info, banquet gallery delete, SEO meta tags (`tbl_metatags`).
- Dashboard rebuilt with role-specific statistics.
- Changing the password now asks for the current password.

## 3. Pagination

Every list offers 10 / 25 / 50 / 100 rows per page. Pagination keeps search, filters and sorting.

Lists covered:
- Hotels and pending registrations
- All, direct and cancelled bookings
- Stop selling and promotional deals
- Hotel logins and travel agents
- All 28 generic resources and the 19 hotel/city/country/state-scoped resources

## 4. Search pages

Free-text search plus filters (with Reset) on:

| List | Filters |
|---|---|
| Hotels | Type, star, state, parent, city, status, added date range |
| Bookings | Status, type, hotel, state, city, hotel type, booked date range, check-in date range |
| Stop selling | Hotel, period (current / upcoming / past), date range |
| Promotional deals | Deal filters |
| Hotel logins | Scope (hotel / group), parent chain, status |
| Travel agents | Country, status, missing profile |
| Generic resources | Each resource's own filters |

Sortable columns and CSV export are available throughout.

## 5. Add / Edit / View / Delete fixes

### Updates only change what was posted
- Hotel other cities, SEO URL, main info and banquets keep their stored values when a field is not submitted.
- Agent optional fields and bank details work the same way.
- Image fields keep the current file unless a new file is uploaded or "remove" is ticked.

### Validation tolerates legacy data
- Duplicate hotel names already in the data no longer block saving.
- Master IDs that no longer exist stay selectable on edit forms.

### Deletes are guarded

| Record | Rule |
|---|---|
| Hotel | Blocked if it has rooms, deals, bookings, logins or photos. Otherwise child rows are removed in a transaction. |
| Booking | Removes guest details, rooms and members in one transaction. |
| Agent | Blocked if the agent has bookings. |
| Masters | Blocked when in use. |
| Own account | A login cannot delete or deactivate itself. |

### Other fixes
- Stale route links fixed (e.g. `admin.cities.index`, which caused a dashboard 500).
- Every route action exists (170 checked).
- No orphan controllers or views remain.

## 6. Database mapping corrections

### Hotels and deals
- Star rating is stored as an index, not a label. Rate type is saved.
- Deal dates are reversed in the legacy schema: `fld_todate` is the start and `fld_fromdate` is the end.

### Booking rooms
- `tbl_roominfo.fld_roomid` holds:
  - a hotel room id for new bookings
  - a master room-type id for old bookings
- Pages that show bookings resolve both.

### Inventory
- Stop-sell `selected_dates` is stored as Ymd. The room type is the master room-type id; 0 means all rooms.

### Content pages
- Attractions are `tbl_hotel_contents` page 3, not `tbl_attraction`.
- The last-minute page is the row with hotel id 0.

### Banquets and agents
- Banquet images belong to the hotel id.
- Agents:
  - the agent profile links to the login by e-mail
  - `tbl_booking.fld_agentid` holds the login's `fld_id`

### Passwords
- Super-admin passwords are plaintext in a varchar(30) column, so new passwords are capped at 30 characters.
- Hotel and agent passwords are md5.

## 7. UI/UX improvements

### Look and layout
- One design system on the existing Tailwind CDN, with no new dependencies. It has:
  - cards
  - buttons
  - inputs with inline error messages
  - badges
  - modern tables
  - empty states
  - breadcrumbs and page headers
- Responsive layouts.
- Grouped side menu that shows only what the login is allowed to use.

### Feedback and safety
- Toast notifications for success and errors.
- Confirmation dialogs before deletes and bulk actions.
- Double submissions are blocked.

### Form helpers
- Searchable dropdowns and hotel search boxes.
- Dependent selects (country → state → city; hotel → rooms).
- Image previews.

### Pages
- Login page restyled, with a show/hide password button.
- Dashboard redesigned.

## 8. Testing results per module

Every module was tested with real saves on the test database, not only by opening pages.

| Module | Result |
|---|---|
| Masters, Geo/CMS (47 resources) | Pass. Create, edit, show, toggle, bulk, export, search, sort, paging, uniqueness, in-use guards, uploads, duplicate-submit guard. |
| Hotels | Pass. Create with upload and seeding; edit prefill; partial update keeps data; validation; remove logo; slug change; authorize mail; toggle; bulk; approve; guarded delete; hotel-login restrictions. |
| Workspace | Pass. Content pages, taxes (negative value rejected), amenities (unknown id dropped), banquet insert, partial update and checkbox clearing, gallery upload and delete (other hotels' images protected), meta tags, partial main-info update, permission 403s. |
| Tariffs & inventory | Pass. Net 1000 at 18% stored as 1180 and shown back as 1000; B2B; inclusions; stop-sell create, duplicate check, all-rooms, filters, export, delete; rankings; last-minute. |
| Bookings | Pass. Booking 745 invoice = 3850, matching the stored amount; direct booking (invoice 14640); confirm with e-mail; same/invalid status handled; delete cascade; hotel scoping. |
| Hotel logins | Pass. See details below. |
| Travel agents | Pass. See details below. |
| Account & dashboard | Pass. Wrong current password rejected, 30-character limit, change and revert, e-mail-only change; all 3 dashboards render. |
| Regression crawl | Pass. 90 menu and workspace links and 105 create/edit/show pages all return 200. |

Hotel-login checks:
- Validation messages
- Create single-hotel and chain logins
- Edit keeps the password; confirmation must match
- Toggle and bulk actions
- Parent-chain login:
  - cannot target hotels outside its chain or other chains
  - cannot grant modules or CMS rights it lacks itself
  - cannot change its own account's access
- Single-hotel login gets 403

Travel-agent checks:
- Create with logo
- Edit prefill
- Changing the e-mail updates both the login and the profile
- Remove logo; partial update
- Delete blocked when the agent has bookings; otherwise the cascade works
- A login with no profile gets one created on save

## 9. Remaining issues

- **No soft deletes.** The legacy tables have no `deleted_at` column, so deletes are real; they are guarded instead.
- **Tailwind from CDN.** Fine for an admin panel. A compiled build would be faster and work offline.
- **Images missing locally.** Many legacy images are not in this checkout. Pages show the path; production has the files.
- **E-mail is logged, not sent.** `MAIL_MAILER=log`. Set up SMTP so authorize-mail and booking-status e-mails are delivered.
- **Main-info activity sections** are not editable; only the main fields are.
- **Inconsistent legacy data:**
  - orphan `main_info` rows
  - promo prices for deleted hotels (now view/delete only)
  - bookings from 2010 whose `fld_agentid` points at logins that are no longer agents
- **Tax mismatch between the website API and the admin.** The API saves room tax as an amount; the legacy admin and the invoice treat it as a percentage. Align the API.
- **Website API reads `tbl_attraction`** for hotel attractions, while the admin edits content page 3. Decide which one is authoritative.
- **Plaintext super-admin password.** The legacy login requires it. Moving to hashed passwords needs a coordinated change to both apps.
- **Test accounts** `audit_admin` and `audit_hotel` exist only in `myhotel_testdb_audit`, the test copy.
