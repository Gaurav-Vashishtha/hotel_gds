# Frontend APIs

The Next.js site (`hotel_gds_next_js`) reads data only from the Laravel API (`backend`). Neither app keeps its own copy of the content.
This file lists every API call the frontend makes: which pages use it, which tables it reads, and which **admin panel section** manages that data.

- API base: `http://127.0.0.1:8000/api/v1` (`API_BASE_INTERNAL` / `NEXT_PUBLIC_API_BASE` in `hotel_gds_next_js/.env.local`)
- Routes: `backend/routes/api.php`. Controllers: `backend/app/Http/Controllers/Api/V1/`
- The frontend calls go through `apiFetch()` in `hotel_gds_next_js/src/lib/api.ts`.
- Admin panel: `http://127.0.0.1:8000/admin`. Admin "sections" below are the sidebar groups and items.

**How it works:** an admin saves something in the admin panel, which writes to the MySQL table. The API reads that table on the next request, and the frontend page shows it. Nothing is copied to the frontend. Some calls are cached by Next.js for a short time (see *Cache*), so changes can take that long to appear.

---

## Quick map

| # | API | Frontend pages | Admin section |
|---|-----|----------------|---------------|
| 1 | `GET /gds/portal` | Home `/`, sitemap | Hotels, Locations & Content → Cities, Hotel Deals, Travel Packages |
| 2 | `GET /gds/geo/country/{name}` | `/country`, `/country/{slug}`, home on a country subdomain | Locations & Content → Countries (+ Country Pages) |
| 3 | `GET /gds/geo/state/{name}` | `/state`, `/state/{slug}`, home on a state subdomain | Locations & Content → States (+ State Pages) |
| 4 | `GET /gds/geo/city/{name}` | `/city`, `/city/{slug}`, `/location/...`, home on a city subdomain, sitemap | Locations & Content → Cities (+ city Locations, Pages, Attractions) |
| 5 | `GET /gds/geo/city/{name}/hotels` | `/city` (hotel name list, loaded in the browser) | Hotels |
| 6 | `GET /gds/geo/location` | `/location`, `/location/{city}/{area}` | Cities → Locations / Areas, Hotels |
| 7 | `GET /gds/hotel/{hurl}` | All hotel microsite pages | Hotels + the hotel's workspace |
| 8 | `GET /hotels/{id}` | Hotel microsite pages (FAQ block) | Hotel workspace → FAQs |
| 9 | `GET /gds/room/{roomId}` | `/room_detail`, `/room-detail`, `/room-detail/{slug}` | Hotel workspace → Rooms, Online Rates |
| 10 | `GET /deals` | `/deals` | Hotel workspace → Deals, Bookings & Inventory → deal rankings |
| 11 | `GET /packages` | `/holiday-packages`, `/packages` | Locations & Content → Travel Packages, Package Categories |
| 12 | `GET /gds/pages`, `GET /gds/pages/{id or seo-url}` | Footer links, `/page_content`, all GDS service pages | **Manage Footer** |
| 13 | `POST /gds/query` | Every enquiry / contact form | Customers → Feedback |
| 14 | `POST /bookings` | `/book_now`, `/book-now` (checkout) | Bookings & Inventory → All Bookings |
| 15 | `/uploads/...`, `/images/...` (images) | Every page with images | Any image field in the admin |

---

## 1. `GET /gds/portal`: home page data
- **Controller:** `GdsApiController@portal`
- **Frontend:** `src/app/page.tsx` (portal home `/` and `/index`), `src/app/sitemap/route.ts`
- **Query params:** `q` (search text from the home page search box)
- **Cache:** none. Every home page visit calls it.
- **Returns and where it shows:**

| Field | Home page block | Table | How it is chosen | Admin section |
|-------|-----------------|-------|------------------|---------------|
| `top_cities` | **Top Cities in HotelsGDS.com** | `tbl_city` | Active cities with **Show in hotels menu** ticked (plus city id 5, Kolkata, hard-coded), ordered by **Hotels menu order**, max 12. The image is **Home Page Image**. | Locations & Content → **Cities** → edit city → *Show in hotels menu*, *Hotels menu order*, *Home Page Image* |
| `featured_hotels` | **Featured Hotels** | `tbl_hotel_info` | Active hotels; ones with **Show on home page** come first, then by **Ranking** (lower number first), max 18. | Overview → **Hotels** → edit hotel → *Show on home page*, *Ranking*; or Bookings & Inventory → **Hotel Ranking** |
| `deals` | Deals block | `tbl_deals` + hotel | Active deals of active hotels, by deal ranking, max 8 | Hotel workspace → **Deals**; Bookings & Inventory → **Deal Hotel Ranking** |
| `packages` | Packages block (currently commented out) | `tbl_trvpart_contents` | Newest 8 active packages | Locations & Content → **Travel Packages** |
| `countries`, `states` | Country / state links | `tbl_country`, `tbl_state` | Active rows | Locations & Content → **Countries**, **States** |
| `hotels_list` | Hotel link list | `tbl_hotel_info` | 60 active hotels, home-page ones first | **Hotels** |

## 2. `GET /gds/geo/country/{name}`: country page
- **Controller:** `GdsApiController@country`
- **Frontend:** `src/app/country/page.tsx` (`?country=` or the subdomain, default India), `src/app/country/[slug]/page.tsx`, `src/app/page.tsx` (checks whether a subdomain is a country). View: `CountryDirectoryView` in `src/components/GeoViews.tsx`.
- **Tables:** `tbl_country`, `tbl_state`, `tbl_city`, `tbl_country_pages`, `tbl_hotel_info`
- **Admin:** Locations & Content → **Countries** (country list, the country switch buttons), Countries → *Pages* (`country-pages`: the content blocks on the country page), **Cities** (*Show in hotels menu*: the "Top Cities" list on the country page).
- **Cache:** 120 s

## 3. `GET /gds/geo/state/{name}`: state page
- **Controller:** `GdsApiController@state`
- **Frontend:** `src/app/state/page.tsx`, `src/app/state/[slug]/page.tsx`, `src/app/page.tsx` (subdomain check). View: `StateDirectoryView`.
- **Tables:** `tbl_state`, `tbl_country`, `tbl_city`, `tbl_state_pages`, `tbl_hotel_info`
- **Admin:** Locations & Content → **States**, States → *Pages* (`state-pages`), **Hotels** (the hotel list).
- **Cache:** 120 s

## 4. `GET /gds/geo/city/{name}`: city page
- **Controller:** `GdsApiController@city`
- **Frontend:** `src/app/city_lending/page.tsx` (= `/city`, which uses the subdomain such as `goa.localhost:3000/city`; with no city it opens the first menu city, Goa), `src/app/city/[slug]/page.tsx`, `src/app/location/[...slug]/page.tsx` (looks up the city's areas), `src/app/page.tsx` (subdomain check), `src/app/sitemap/route.ts`. View: `CityDirectoryView`.
- **Params:** `{name}` (city name or slug), `id` (city id)
- **Returns:** the city, state and country; `locations` (areas with hotel counts); the first **20 hotels as cards**; `hotels_by_star` (up to 8 per star group); `total_hotels`; `more_hotels`; `attractions`; `city_pages`; `popular_cities` (the city switch buttons); `state_cities` (the "Cities in <state>" dropdown, only cities that have hotels).
- **Tables:** `tbl_city`, `tbl_state`, `tbl_country`, `tbl_location`, `tbl_hotel_info`, `tbl_tariffs` / `tbl_mghotel_roomstype` (starting price), `tbl_hotel_contents` (short description), `tbl_attrac_citywise`, `tbl_pages`
- **Admin:**
  - Locations & Content → **Cities**: name, banner (*Home Page Image*), meta title / description, *Show in hotels menu* + *Hotels menu order* (the popular city buttons, and the default city)
  - Cities → *Locations* (`locations`): the areas list
  - Cities → *Pages* (`city-pages`): the city content blocks
  - Locations & Content → **City Wise Attractions**: the "About <city>" text
  - **Hotels**: which hotels show (the hotel's city, *Ranking*, active status)
- **Cache:** 120 s

## 5. `GET /gds/geo/city/{name}/hotels?id=&offset=20`: city hotel name list
- **Controller:** `GdsApiController@cityHotelLinks`
- **Frontend:** `src/components/CityHotelLinks.tsx`, called **from the browser** after the city page has loaded, through the Next.js rewrite `/api/v1/*`. It fills the "Quick Online Hotels Booking Links" block with every hotel after the first 20.
- **Tables:** `tbl_hotel_info` (id, name, SEO URL only)
- **Admin:** Overview → **Hotels**

## 6. `GET /gds/geo/location?city=&location=`: area page
- **Controller:** `GdsApiController@location`
- **Frontend:** `src/app/location/page.tsx`, `src/app/location/[...slug]/page.tsx`. View: `LocationDirectoryView`.
- **Tables:** `tbl_location`, `tbl_city`, `tbl_state`, `tbl_country`, `tbl_hotel_info`
- **Admin:** Cities → *Locations*; **Hotels** → edit hotel → its location(s)
- **Cache:** 120 s

## 7. `GET /gds/hotel/{hurl}`: hotel microsite bundle
- **Controller:** `GdsApiController@hotel`
- **Frontend:** `loadHotelBundle()` in `src/lib/hotelContext.ts`, used by every microsite page: `/` on a hotel subdomain or with `?hurl=`, `/home`, `/aboutus` (`/about-us`), `/amenities` (`/hotel-amenities`), `/rooms` (`/rooms-category`), `/tariffs` (`/room-tariff`), `/restaurant`, `/conferencesbanquet` (`/conferences-and-banquet`), `/photogallery` (`/photo-gallery`), `/attraction` (`/city-attractions`), `/contactus` (`/contact-us`), `/query` (`/group_booking`), `/book_now` (`/book-now`), `/holiday-packages`, `/packages`. Views: `HotelHomeView`, `HotelSubpages`, `MicrositeShell`.
- **Params:** `{hurl}` (hotel SEO URL) or `hotel_id`
- **Returns and admin section** (Overview → Hotels → open a hotel; the **hotel workspace** sidebar):

| Data | Table(s) | Admin (hotel workspace) |
|------|----------|-------------------------|
| Hotel info, logo, contacts, stars, policy | `tbl_hotel_info` | **Hotels** → edit / **Property Information** |
| Home & about text | `tbl_hotel_contents` | **Home Content**, **About Us**, **Attractions** (attractions text) |
| Amenities | `tbl_hotel_amenities`, `tbl_amenities` | **Amenities** (master list: Masters & Rules → Hotel Amenities) |
| Rooms + room amenities | `tbl_mghotel_roomstype`, `tbl_room_amenities`, `tbl_roomstype` | **Rooms** (masters: Room Types, Room Amenities) |
| Tariffs | `tbl_tariffs`, `tbl_ratetype` | **Online Rates (B2C)** (master: Rate Types) |
| Deals | `tbl_deals` | **Deals** |
| Restaurants | `tbl_restaurants` | **Restaurants** |
| Banquets | `tbl_banquets`, `tbl_venue_type`, `tbl_function_type` | **Banquets** (masters: Venue Types, Function Types) |
| Photo gallery | `tbl_photogallery` | **Photo Gallery** |
| Hotel attractions list | `tbl_attraction` | legacy data (no admin screen) |
| City attraction text | `tbl_attrac_citywise` | Locations & Content → **City Wise Attractions** |
| FAQs | `tbl_hotel_faq` | **FAQs** |
| Reviews | `tbl_reviews` | City → *Reviews* (`reviews`) |
| Meta tags | `tbl_meta_info`, `tbl_metatags` | **Meta Tags & SEO** |
| Packages | `tbl_trvpart_contents` | Locations & Content → **Travel Packages** |

## 8. `GET /hotels/{id}`: hotel detail (FAQs only)
- **Controller:** `PublicDataController@hotelDetail`
- **Frontend:** `fetchHotelFaqs()` in `src/lib/hotelContext.ts`. Only the `faqs` field is used, for the FAQ accordion on microsite pages.
- **Admin:** hotel workspace → **FAQs**

## 9. `GET /gds/room/{roomId}`: room detail
- **Controller:** `GdsApiController@roomDetail`
- **Frontend:** `src/app/room_detail/page.tsx` (also `/room-detail`, `/room-detail/{slug}`)
- **Tables:** `tbl_mghotel_roomstype`, `tbl_roomstype`, `tbl_room_amenities`, `tbl_amenities_rooms`, `tbl_tariffs`, `tbl_ratetype`, `tbl_hotel_info`
- **Admin:** hotel workspace → **Rooms**, **Online Rates (B2C)**

## 10. `GET /deals?city=&dealid=&page=`: last-minute deals
- **Controller:** `PublicDataController@deals`
- **Frontend:** `src/app/deals/page.tsx`
- **Tables:** `tbl_deals` (active, shown), `tbl_hotel_info`, `tbl_mghotel_roomstype`, `tbl_roomstype`, `tbl_city`, `tbl_hotel_contents` (page intro text)
- **Params:** `city` (name, exact match first) or `city_id`, `dealid`, `page`
- **Returns:** `deals` (20 per page), `city` (the filtered city), `menu_cities` (the **Deals by city** menu, with the active deal count of each city)
- **Admin:** hotel workspace → **Deals** (create, activate); Bookings & Inventory → **Deal Hotel Ranking** (order), **Last Minute Deals**, **Promotional Deals**; Locations & Content → **Cities** → *Show in deals menu* + *Deals menu order* (which cities the "Deals by city" menu lists, and in what order)
- **Cache:** none

## 11. `GET /packages?q=&packid=&mpackid=`: holiday packages
- **Controller:** `PublicDataController@packages`
- **Frontend:** `src/app/holiday-packages/page.tsx` (`/packages` too)
- **Tables:** `tbl_trvpart_contents`, `tbl_travpartnercategory`
- **Admin:** Locations & Content → **Travel Packages**, **Package Categories**
- **Cache:** 120 s

## 12. `GET /gds/pages`: footer pages & GDS service pages
- **Controller:** `GdsApiController@gdsPage`
- **Frontend:**
  - `fetchSiteMenus()` (`src/lib/gdsCms.ts`) is called once in `src/app/layout.tsx` with `?menu=1`. It feeds the **footer links** (`PortalShell.tsx`) and the **GDS sidebar menu** (`GdsSideMenu.tsx`). Cache: 60 s.
  - `fetchCmsPage()` loads one page by id or SEO URL for `/page_content?page_id=…` (About Us, Contact Us, Services, Refund Policy, Agreement, Privacy Policy) and for every GDS page: `/gds`, `/gds_representation_services`, `/major_global_distibution_system`, `/internet_distribution_system`, `/Pegasus_Distribution`, `/hotel_property_management_services`, `/website_booking_engine`, `/ta_commission_process`, `/consortia_rfp_program`, `/channel_management_system`, `/revenue_management_system`, `/Seamless-Intregration`, `/Amadeus|Galileo|Sabre|Worldspan_Distribution_List`, `/gds_contact`, and `/gds/{seo-url}` for pages added later. Cache: none.
- **Params:** `section=footer|gds`, `menu=1`, `with_content=1`
- **Table:** `tbl_gds_pages`
- **Admin:** **Manage Footer** → All Pages / Footer Pages / GDS Service Pages / Add New Page:
  - *Section*: footer or GDS
  - *Menu / Link Label*, *Sort Order*, *Show in footer / GDS menu*: the links
  - *SEO URL*: the page address
  - *Heading*, *Sub Heading*, *Banner Image*, *Page Content*: the page itself
  - *Meta Title / Description / Keywords*: SEO
  - *Status*: published or hidden
- If the API is down, the frontend falls back to the built-in copy in `src/lib/gdsPages.ts`.

## 13. `POST /gds/query`: enquiry forms
- **Controller:** `GdsApiController@submitQuery`
- **Frontend:** `src/components/QueryForm.tsx`, used on hotel microsite contact/query pages (`/contactus`, `/query`, `/group_booking`), `/gds_contact`, `/page_content?page_id=1` (Contact Us), city pages with no hotels, and the home page.
- **Body:** `name`, `email`, `mobile`, `message`, `hotel_name`, `city`, `state`, `country`, `check_in`, `check_out`, `adults`, `kids`, `zipcode`
- **Writes to:** `tbl_feedback`
- **Admin:** Customers → **Feedback**

## 14. `POST /bookings`: room booking
- **Controller:** `BookingApiController@createBooking`
- **Frontend:** `src/components/BookingCheckoutClient.tsx` on `/book_now` (`/book-now`)
- **Writes to:** `tbl_booking`, `tbl_roominfo` (and clears `tbl_cart`)
- **Admin:** Bookings & Inventory → **All Bookings** (view, voucher, status mail), **Cancelled Bookings**

## 15. Images: `/uploads/*` and `/images/*`
- Rewritten by `hotel_gds_next_js/next.config.ts` to the backend: `/uploads/*` goes to `backend/public/uploads` (images uploaded in the new admin), and `/images/*` goes to `/legacy-images/*` (old site images, `backend/routes/web.php`).
- Resolved in the frontend by `resolveImageUrl()` (`src/lib/api.ts`).

---

## Backend APIs the frontend does not call
These routes exist in `backend/routes/api.php`, but no frontend page uses them yet:
`GET /bootstrap`, `GET /home`, `GET /hotels`, `GET /packages/{identifier}`, `GET /events`, `POST /enquiries`, `GET|POST|DELETE /cart`, `GET /bookings/lookup`, `POST /bookings/{id}/cancel`, `POST /bookings/{id}/modify`, `POST /auth/login`, `POST /auth/register`, `GET /agent/dashboard`, `PUT /agent/profile`.

## Running it
The frontend needs the backend running: `php artisan serve` (port 8000) in `backend`, plus MySQL (XAMPP). Opening the admin panel is not required. If the API can't be reached, the home page shows "Could not reach the backend API".
