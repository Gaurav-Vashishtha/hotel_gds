import Link from "next/link";
import { GdsHotel, resolveImageUrl } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import {
  canonicalFullUrl,
  cityHref,
  countryHref,
  hotelHref,
  HostContext,
  locationHref,
  portalHref,
  stateHref,
  toSlug,
} from "@/lib/urls";
import PortalShell from "./PortalShell";
import SearchSelect from "./SearchSelect";
import CitySelect from "./CitySelect";
import { SHOW_HOTEL_LOGO } from "@/lib/features";
import CityHotelLinks from "./CityHotelLinks";
import MapEmbed from "./MapEmbed";
import StarRating from "./StarRating";
import QueryForm from "./QueryForm";
import Pagination, { PageMeta } from "./Pagination";
import { Building2, CheckCircle2, ChevronRight, Globe2, MapPin } from "lucide-react";
import SafeImage from "@/components/SafeImage";

const FIVE_REASONS = [
  "30-70% Discount Hotel Rates & special seasonal offers.",
  "Best Available Rates throughout the year.",
  "Last Minute Deals, Hot Deals & curated Packages.",
  "Book Hotels across India with Instant Confirmation.",
  "Wide selection of properties across every budget.",
];

export interface CountryResp {
  country: { fld_id: number; fld_country_name: string };
  states: { fld_id: number; fld_state_name: string; hotel_count: number }[];
  top_cities: { fld_id: number; fld_city: string; fld_home_image?: string; hotel_count: number }[];
  pages: { fld_id: number; fld_title: string; fld_description?: string }[];
  all_countries: { fld_id: number; fld_country_name: string }[];
  /** Countries with active hotels (+ the current one), for the "Switch Country" dropdown. Absent on older API builds. */
  hotel_countries?: { fld_id: number; fld_country_name: string; hotel_count: number }[];
}

export interface StateResp {
  state: { fld_id: number; fld_state_name: string };
  country?: { fld_id: number; fld_country_name: string } | null;
  cities: { fld_id: number; fld_city: string; hotel_count: number }[];
  hotels: GdsHotel[];
  hotels_meta?: PageMeta;
  pages: { fld_id: number; fld_title: string; fld_description?: string }[];
}

/** Where the listing lives, so page links keep the current URL and query. */
export interface ListingNav {
  basePath: string;
  params?: Record<string, string | undefined>;
}

export interface CityResp {
  city: { fld_id: number; fld_city: string; fld_home_image?: string; fld_metatitle?: string; fld_metadesc?: string };
  state?: { fld_id: number; fld_state_name: string } | null;
  country?: { fld_id: number; fld_country_name: string } | null;
  locations: { fld_id: number; fld_name: string; hotel_count: number }[];
  total_hotels?: number;
  hotels: GdsHotel[];
  hotels_meta?: PageMeta;
  hotels_by_star: {
    "5_star": GdsHotel[];
    "4_star": GdsHotel[];
    "3_star": GdsHotel[];
    "2_star": GdsHotel[];
    budget: GdsHotel[];
  };
  attractions: { fld_id: number; fld_details?: string }[];
  city_pages?: { fld_id: number; fld_title: string; fld_sub_title?: string; fld_description?: string }[];
  /** Hotels not shown as cards; listed by name by CityHotelLinks. */
  more_hotels?: number;
  /** Popular (menu) cities, shown as quick-switch buttons like the country page. */
  popular_cities?: { fld_id: number; fld_city: string }[];
  /** Other cities of the same state that have hotels (no longer used by the city page dropdown). */
  state_cities?: { fld_id: number; fld_city: string; hotel_count: number }[];
  /** Every city of the country with hotels, for the "Switch City" dropdown. Absent on older API builds. */
  all_cities?: { fld_id: number; fld_city: string; hotel_count: number }[];
}

function BreadcrumbJsonLd({ items }: { items: { name: string; url: string }[] }) {
  const payload = {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map((item, idx) => ({
      "@type": "ListItem",
      position: idx + 1,
      name: item.name,
      item: item.url,
    })),
  };
  return (
    <script
      type="application/ld+json"
      dangerouslySetInnerHTML={{ __html: JSON.stringify(payload) }}
    />
  );
}

export interface LocationResp {
  city: { fld_id: number; fld_city: string };
  state?: { fld_id: number; fld_state_name: string } | null;
  country?: { fld_id: number; fld_country_name: string } | null;
  location_name: string;
  hotels: GdsHotel[];
  hotels_meta?: PageMeta;
  locations: { fld_id: number; fld_name: string }[];
}

function ReasonsCard() {
  return (
    <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
      <h3 className="font-bold text-slate-900 text-sm">5 Great Reasons to Book with Us</h3>
      <ul className="space-y-2 text-xs text-slate-600">
        {FIVE_REASONS.map((r, i) => (
          <li key={i} className="flex items-start gap-2">
            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
            <span>{r}</span>
          </li>
        ))}
      </ul>
    </div>
  );
}

function HotelDirectoryCard({ h, ctx }: { h: GdsHotel; ctx: HostContext }) {
  const slug = h.fld_seourl || String(h.fld_id);
  // Hotel logos are hidden for now: use the slider photo (or the default placeholder).
  const logo = h.slider_image
    ? resolveImageUrl(h.slider_image, "")
    : SHOW_HOTEL_LOGO
    ? resolveImageUrl(h.fld_logo, "hotel_logo")
    : null;
  return (
    <div className="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row gap-4 hover:shadow-md transition">
      <Link
        href={hotelHref(ctx, slug, "/")}
        className="w-full sm:w-36 h-28 rounded-xl bg-slate-100 overflow-hidden shrink-0"
      >
        <SafeImage src={logo} alt={h.fld_hotelname} className="w-full h-full object-cover" />
      </Link>
      <div className="flex-1 min-w-0 flex flex-col justify-between space-y-2">
        <div>
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="font-bold text-slate-900 text-base">
              <Link href={hotelHref(ctx, slug, "/")} className="hover:text-blue-600">
                {h.fld_hotelname}
              </Link>
            </h3>
            <StarRating starInfo={h.star_info} size={13} />
          </div>
          {h.location_name && (
            <div className="text-xs text-slate-500 mt-0.5">
              <strong>Hotel Area:</strong> {h.location_name}
            </div>
          )}
          {h.short_description && (
            <p className="text-xs text-slate-600 mt-1.5 line-clamp-2">{h.short_description}</p>
          )}
        </div>
        <div className="flex flex-wrap items-center gap-2 pt-1 text-xs">
          <Link
            href={hotelHref(ctx, slug, "/")}
            className="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"
          >
            Hotel Home
          </Link>
          <Link
            href={hotelHref(ctx, slug, "/room-tariff")}
            className="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold"
          >
            Tariff
          </Link>
          <Link
            href={hotelHref(ctx, slug, "/photo-gallery")}
            className="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold"
          >
            Photos
          </Link>
          <Link
            href={hotelHref(ctx, slug, "/contact-us")}
            className="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold"
          >
            Map &amp; Contact
          </Link>
        </div>
      </div>
    </div>
  );
}

export async function CountryDirectoryView({ data }: { data: CountryResp | null }) {
  if (!data) {
    return (
      <PortalShell activeNav="country">
        <div className="max-w-7xl mx-auto px-4 py-12 text-center text-sm text-slate-500">
          Country information unavailable.
        </div>
      </PortalShell>
    );
  }
  const ctx = await getServerHostContext();
  const { country, states, top_cities, pages, all_countries } = data;
  const countrySlug = toSlug(country.fld_country_name);
  // "Switch Country" dropdown lists every active country; hotel counts (when the API sends them) show as badges.
  const hotelCounts = new Map((data.hotel_countries ?? []).map((c) => [c.fld_id, Number(c.hotel_count) || 0]));
  const switchCountries = all_countries
    .filter((c) => c.fld_country_name?.trim())
    .map((c) => ({
      name: c.fld_country_name.trim(),
      href: countryHref(ctx, c.fld_country_name.trim()),
      count: hotelCounts.get(c.fld_id) || undefined,
    }))
    .filter((o, i, all) => all.findIndex((x) => x.href === o.href) === i);

  return (
    <PortalShell activeNav="country">
      <BreadcrumbJsonLd
        items={[
          { name: "Home", url: canonicalFullUrl(ctx, null, "/") },
          { name: country.fld_country_name, url: canonicalFullUrl(ctx, countrySlug, "/country") },
        ]}
      />
      <div className="bg-slate-900 text-white py-8 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="text-2xl sm:text-3xl font-extrabold">
              Hotels in {country.fld_country_name}
            </h1>
            <div className="flex items-center gap-1.5 text-xs text-slate-300 mt-1">
              <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
              <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
              <span className="text-amber-400 font-semibold">{country.fld_country_name}</span>
            </div>
          </div>
          <div className="flex flex-col gap-3 lg:items-end w-full lg:w-auto">
          {switchCountries.length > 1 && (
            <SearchSelect
              label="Switch Country"
              icon={<Globe2 />}
              currentHref={countryHref(ctx, country.fld_country_name.trim())}
              currentName={country.fld_country_name.trim()}
              options={switchCountries}
              placeholder="Search country..."
              noun="countries"
            />
          )}
          {all_countries.length > 1 && (
            <div className="flex flex-wrap gap-2 lg:justify-end">
              {all_countries.slice(0, 6).map((c) => (
                <Link
                  key={c.fld_id}
                  href={countryHref(ctx, c.fld_country_name)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold ${
                    c.fld_id === country.fld_id
                      ? "bg-amber-500 text-slate-950"
                      : "bg-white/10 hover:bg-white/20 text-white"
                  }`}
                >
                  {c.fld_country_name}
                </Link>
              ))}
            </div>
          )}
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside className="lg:col-span-4 min-w-0 space-y-6">
          <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h2 className="font-bold text-slate-900 text-sm">Top Cities in {country.fld_country_name}</h2>
            <div className="divide-y divide-slate-100">
              {top_cities.map((c) => (
                <Link
                  key={c.fld_id}
                  href={cityHref(ctx, c.fld_city)}
                  className="py-2.5 flex items-center justify-between text-sm hover:text-blue-600"
                >
                  <span className="font-medium">{c.fld_city}</span>
                  <span className="text-xs text-slate-400">{c.hotel_count} Hotels</span>
                </Link>
              ))}
            </div>
          </div>
          <ReasonsCard />
        </aside>

        <div className="lg:col-span-8 min-w-0 space-y-8">
          <MapEmbed label={country.fld_country_name} query={country.fld_country_name} />

          <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
            <h2 className="text-xl font-bold text-slate-900">About {country.fld_country_name}</h2>
            {pages.length > 0 ? (
              pages.map((p) => (
                <div key={p.fld_id} className="space-y-2">
                  <h3 className="font-semibold text-slate-800">{p.fld_title}</h3>
                  {p.fld_description && (
                    <div className="prose-html text-sm" dangerouslySetInnerHTML={{ __html: p.fld_description }} />
                  )}
                </div>
              ))
            ) : (
              <p className="text-sm text-slate-600 leading-relaxed">
                HotelsGDS.com is a comprehensive hotel reservation portal for {country.fld_country_name}, providing verified hotel information, discounted tariffs, and instant booking confirmations across major business and leisure destinations.
              </p>
            )}
          </div>

          <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
            <h2 className="text-lg font-bold text-slate-900">
              Quick Online Hotels Booking Links — States in {country.fld_country_name}
            </h2>
            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
              {states.map((s) => (
                <Link
                  key={s.fld_id}
                  href={stateHref(ctx, s.fld_state_name)}
                  className="px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 text-xs font-semibold text-slate-700 flex items-center justify-between transition"
                >
                  <span className="truncate">{s.fld_state_name} Hotels</span>
                  {s.hotel_count > 0 && (
                    <span className="text-[11px] text-slate-400 ml-1">({s.hotel_count})</span>
                  )}
                </Link>
              ))}
            </div>
          </div>
        </div>
      </div>
    </PortalShell>
  );
}

export async function StateDirectoryView({ data, nav }: { data: StateResp | null; nav?: ListingNav }) {
  if (!data) {
    return (
      <PortalShell activeNav="country">
        <div className="max-w-7xl mx-auto px-4 py-12 text-center text-sm text-slate-500">
          State not found.
        </div>
      </PortalShell>
    );
  }
  const ctx = await getServerHostContext();
  const { state, country, cities, hotels, pages, hotels_meta } = data;
  const onFirstPage = (hotels_meta?.current_page ?? 1) === 1;
  const stateSlug = toSlug(state.fld_state_name);
  const crumbs = [
    { name: "Home", url: canonicalFullUrl(ctx, null, "/") },
    ...(country
      ? [{ name: country.fld_country_name, url: canonicalFullUrl(ctx, toSlug(country.fld_country_name), "/country") }]
      : []),
    { name: state.fld_state_name, url: canonicalFullUrl(ctx, stateSlug, "/state") },
  ];

  return (
    <PortalShell activeNav="country">
      <BreadcrumbJsonLd items={crumbs} />
      <div className="bg-slate-900 text-white py-8 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6">
          <h1 className="text-2xl sm:text-3xl font-extrabold">Hotels in {state.fld_state_name}</h1>
          <div className="flex flex-wrap items-center gap-1.5 text-xs text-slate-300 mt-1">
            <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
            {country && (
              <>
                <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
                <Link href={countryHref(ctx, country.fld_country_name)} className="hover:text-white">
                  {country.fld_country_name}
                </Link>
              </>
            )}
            <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
            <span className="text-amber-400 font-semibold">{state.fld_state_name}</span>
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside className="lg:col-span-4 min-w-0 space-y-6">
          <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h2 className="font-bold text-slate-900 text-sm">Cities in {state.fld_state_name}</h2>
            <div className="divide-y divide-slate-100 max-h-96 overflow-y-auto">
              {cities.map((c) => (
                <Link
                  key={c.fld_id}
                  href={cityHref(ctx, c.fld_city)}
                  className="py-2 flex items-center justify-between text-sm hover:text-blue-600"
                >
                  <span className="font-medium">{c.fld_city}</span>
                  <span className="text-xs text-slate-400">{c.hotel_count} Hotels</span>
                </Link>
              ))}
            </div>
          </div>
          <ReasonsCard />
        </aside>

        <div className="lg:col-span-8 min-w-0 space-y-8">
          <MapEmbed
            label={state.fld_state_name}
            query={`${state.fld_state_name}${country ? `, ${country.fld_country_name}` : ""}`}
          />

          {onFirstPage && pages.length > 0 && (
            <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
              {pages.map((p) => (
                <div key={p.fld_id} className="space-y-2">
                  <h2 className="text-lg font-bold text-slate-900">{p.fld_title}</h2>
                  {p.fld_description && (
                    <div className="prose-html text-sm" dangerouslySetInnerHTML={{ __html: p.fld_description }} />
                  )}
                </div>
              ))}
            </div>
          )}

          {hotels.length > 0 && (
            <div className="space-y-4">
              <h2 id="hotels" className="text-xl font-bold text-slate-900 scroll-mt-24">
                Recommended Hotels in {state.fld_state_name}
                {hotels_meta ? ` (${hotels_meta.total.toLocaleString()})` : ""}
              </h2>
              <div className="space-y-4">
                {hotels.map((h) => (
                  <HotelDirectoryCard key={h.fld_id} h={h} ctx={ctx} />
                ))}
              </div>
              {nav && <Pagination meta={hotels_meta} basePath={nav.basePath} params={nav.params} label="hotels" anchor="hotels" />}
            </div>
          )}
        </div>
      </div>
    </PortalShell>
  );
}

export async function CityDirectoryView({ data, nav }: { data: CityResp | null; nav?: ListingNav }) {
  if (!data) {
    return (
      <PortalShell activeNav="city">
        <div className="max-w-7xl mx-auto px-4 py-12 text-center text-sm text-slate-500">
          City not found.
        </div>
      </PortalShell>
    );
  }
  const ctx = await getServerHostContext();
  const { city, state, country, locations, hotels, hotels_by_star, attractions, city_pages = [], hotels_meta } = data;
  const totalHotels = hotels_meta?.total ?? data.total_hotels ?? hotels.length;
  const onFirstPage = (hotels_meta?.current_page ?? 1) === 1;
  const cityBanner = resolveImageUrl(city.fld_home_image, "city_img");
  const citySlug = toSlug(city.fld_city);
  const popularCities = [...(data.popular_cities ?? [])];
  // the open city always shows (highlighted), even when it is not a popular city
  if (popularCities.length && !popularCities.some((c) => c.fld_id === city.fld_id)) {
    popularCities.push({ fld_id: city.fld_id, fld_city: city.fld_city });
  }
  // "Switch City" dropdown: popular cities first, then every city of the country with hotels (not the
  // cities/locations inside this state). Older API builds without all_cities show the popular cities only.
  const allCities = (data.all_cities ?? []).map((c) => ({ name: c.fld_city.trim(), count: Number(c.hotel_count) || undefined }));
  const cityCounts = new Map((data.all_cities ?? []).map((c) => [c.fld_id, Number(c.hotel_count) || 0]));
  const popularForSelect = (data.popular_cities ?? []).map((c) => ({
    name: c.fld_city.trim(),
    count: cityCounts.get(c.fld_id) || (c.fld_id === city.fld_id ? totalHotels : undefined),
  }));

  const crumbs = [
    { name: "Home", url: canonicalFullUrl(ctx, null, "/") },
    ...(country
      ? [{ name: country.fld_country_name, url: canonicalFullUrl(ctx, toSlug(country.fld_country_name), "/country") }]
      : []),
    ...(state
      ? [{ name: state.fld_state_name, url: canonicalFullUrl(ctx, toSlug(state.fld_state_name), "/state") }]
      : []),
    { name: city.fld_city, url: canonicalFullUrl(ctx, citySlug, "/city") },
  ];

  const starGroups = [
    { label: `Top 5 Star Hotels in ${city.fld_city}`, items: hotels_by_star["5_star"] },
    { label: `Top 4 Star Hotels in ${city.fld_city}`, items: hotels_by_star["4_star"] },
    { label: `Top 3 Star Hotels in ${city.fld_city}`, items: hotels_by_star["3_star"] },
    { label: `Top 2 Star Hotels in ${city.fld_city}`, items: hotels_by_star["2_star"] },
    { label: `Top Budget Hotels in ${city.fld_city}`, items: hotels_by_star.budget },
  ].filter((g) => g.items.length > 0);

  return (
    <PortalShell activeNav="city">
      <BreadcrumbJsonLd items={crumbs} />
      <div className="bg-slate-900 text-white py-8 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
          <div>
          <h1 className="text-2xl sm:text-3xl font-extrabold">
            Hotels in {city.fld_city}{country ? `, ${country.fld_country_name}` : ""}
          </h1>
          <div className="flex flex-wrap items-center gap-1.5 text-xs text-slate-300 mt-1">
            <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
            {country && (
              <>
                <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
                <Link href={countryHref(ctx, country.fld_country_name)} className="hover:text-white">
                  {country.fld_country_name}
                </Link>
              </>
            )}
            {state && (
              <>
                <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
                <Link href={stateHref(ctx, state.fld_state_name)} className="hover:text-white">
                  {state.fld_state_name}
                </Link>
              </>
            )}
            <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
            <span className="text-amber-400 font-semibold">{city.fld_city}</span>
          </div>
          </div>

          {/* change city, laid out like the country page: searchable dropdown + popular cities as quick buttons */}
          <div className="flex flex-col gap-3 lg:items-end w-full lg:w-auto min-w-0">
            <CitySelect currentName={city.fld_city.trim()} popular={popularForSelect} cities={allCities} />
            {popularCities.length > 1 && (
              <div className="flex flex-wrap gap-2 lg:justify-end">
                {popularCities.map((c) => (
                  <Link
                    key={c.fld_id}
                    href={cityHref(ctx, c.fld_city)}
                    className={`px-3 py-1.5 rounded-lg text-xs font-semibold ${
                      c.fld_id === city.fld_id
                        ? "bg-amber-500 text-slate-950"
                        : "bg-white/10 hover:bg-white/20 text-white"
                    }`}
                  >
                    {c.fld_city}
                  </Link>
                ))}
              </div>
            )}
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside className="lg:col-span-4 min-w-0 space-y-6">
          {locations.length > 0 && (
            <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
              <h2 className="font-bold text-slate-900 text-sm">
                Locations in {city.fld_city}
              </h2>
              <div className="flex flex-wrap gap-2">
                {locations.map((loc) => (
                  <Link
                    key={loc.fld_id}
                    href={locationHref(ctx, city.fld_city, loc.fld_name)}
                    className="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-xs font-medium text-slate-700 transition"
                  >
                    {loc.fld_name} {loc.hotel_count > 0 ? `(${loc.hotel_count})` : ""}
                  </Link>
                ))}
                <Link
                  href={locationHref(ctx, city.fld_city, "others")}
                  className="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-xs font-medium text-slate-700"
                >
                  Others
                </Link>
              </div>
            </div>
          )}

          <MapEmbed
            label={`Map of ${city.fld_city}`}
            query={`${city.fld_city}${state ? `, ${state.fld_state_name}` : ""}`}
          />

          {starGroups.map((g, idx) => (
            <div key={idx} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-2.5">
              <h3 className="font-bold text-slate-900 text-sm">{g.label}</h3>
              <ul className="space-y-1.5 text-xs">
                {g.items.slice(0, 8).map((h) => (
                  <li key={h.fld_id}>
                    <Link
                      href={hotelHref(ctx, h.fld_seourl || String(h.fld_id), "/")}
                      className="text-blue-600 hover:underline font-medium flex items-center gap-1.5"
                    >
                      <Building2 className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span className="truncate">{h.fld_hotelname}</span>
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}

          <ReasonsCard />
        </aside>

        <div className="lg:col-span-8 min-w-0 space-y-6">
          {onFirstPage && cityBanner && (
            <div className="rounded-2xl overflow-hidden border border-slate-200 shadow-sm h-52 bg-slate-200">
              <SafeImage src={cityBanner} alt={city.fld_city} loading="eager" className="w-full h-full object-cover" />
            </div>
          )}

          <h2 id="hotels" className="text-xl font-extrabold text-slate-900 scroll-mt-24">
            Recommended Hotels in {city.fld_city} ({totalHotels.toLocaleString()})
          </h2>

          {hotels.length > 0 ? (
            <div className="space-y-4">
              {hotels.map((h) => (
                <HotelDirectoryCard key={h.fld_id} h={h} ctx={ctx} />
              ))}
              {hotels_meta && nav ? (
                <Pagination meta={hotels_meta} basePath={nav.basePath} params={nav.params} label="hotels" anchor="hotels" />
              ) : (
                <CityHotelLinks
                  cityId={city.fld_id}
                  cityName={city.fld_city.trim()}
                  offset={hotels.length}
                  count={data.more_hotels ?? Math.max(0, totalHotels - hotels.length)}
                />
              )}
            </div>
          ) : (
            <div className="space-y-6">
              <div className="bg-white rounded-2xl border border-slate-200 p-6 text-sm text-slate-600">
                We have negotiated hotel rates &amp; holiday packages for {city.fld_city}. Send us an enquiry below and our team will respond promptly.
              </div>
              <QueryForm
                cityName={city.fld_city}
                title={`Enquire for Hotels in ${city.fld_city}`}
              />
            </div>
          )}

          {onFirstPage && attractions.length > 0 && (
            <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-3">
              <h3 className="text-lg font-bold text-slate-900">About {city.fld_city}</h3>
              {attractions.map((a) => (
                <div
                  key={a.fld_id}
                  className="prose-html text-sm"
                  dangerouslySetInnerHTML={{ __html: a.fld_details || "" }}
                />
              ))}
            </div>
          )}

          {onFirstPage && city_pages.length > 0 && (
            <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
              {city_pages.map((p) => (
                <div key={p.fld_id} className="space-y-2">
                  <h3 className="text-lg font-bold text-slate-900">{p.fld_title}</h3>
                  {p.fld_description && (
                    <div className="prose-html text-sm" dangerouslySetInnerHTML={{ __html: p.fld_description }} />
                  )}
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </PortalShell>
  );
}

export async function LocationDirectoryView({ data, nav }: { data: LocationResp | null; nav?: ListingNav }) {
  if (!data) {
    return (
      <PortalShell activeNav="city">
        <div className="max-w-7xl mx-auto px-4 py-12 text-center text-sm text-slate-500">
          Location not found.
        </div>
      </PortalShell>
    );
  }
  const ctx = await getServerHostContext();
  const { city, location_name, hotels, locations, hotels_meta } = data;
  const citySlug = toSlug(city.fld_city);
  const locSlug = location_name.toLowerCase() === "others" ? "others" : toSlug(location_name);

  return (
    <PortalShell activeNav="city">
      <BreadcrumbJsonLd
        items={[
          { name: "Home", url: canonicalFullUrl(ctx, null, "/") },
          { name: city.fld_city, url: canonicalFullUrl(ctx, citySlug, "/city") },
          { name: location_name, url: canonicalFullUrl(ctx, citySlug, `/location/${locSlug}`) },
        ]}
      />
      <div className="bg-slate-900 text-white py-8 border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-4 sm:px-6">
          <h1 className="text-2xl sm:text-3xl font-extrabold">
            Hotels near {location_name}, {city.fld_city}
          </h1>
          <div className="flex flex-wrap items-center gap-1.5 text-xs text-slate-300 mt-1">
            <Link href={portalHref(ctx, "/")} className="hover:text-white">Home</Link>
            <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
            <Link href={cityHref(ctx, city.fld_city)} className="hover:text-white">
              {city.fld_city}
            </Link>
            <ChevronRight className="w-3.5 h-3.5 text-slate-500" />
            <span className="text-amber-400 font-semibold">{location_name}</span>
          </div>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <aside className="lg:col-span-4 min-w-0 space-y-6">
          <div className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <h2 className="font-bold text-slate-900 text-sm flex items-center gap-1.5">
              <MapPin className="w-4 h-4 text-blue-600" /> Other Locations in {city.fld_city}
            </h2>
            <div className="flex flex-wrap gap-2">
              {locations.map((loc) => (
                <Link
                  key={loc.fld_id}
                  href={locationHref(ctx, city.fld_city, loc.fld_name)}
                  className="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-xs font-medium text-slate-700"
                >
                  {loc.fld_name}
                </Link>
              ))}
            </div>
          </div>
          <ReasonsCard />
        </aside>

        <div className="lg:col-span-8 min-w-0 space-y-4">
          <h2 id="hotels" className="text-xl font-bold text-slate-900 scroll-mt-24">
            Hotels in {location_name} ({(hotels_meta?.total ?? hotels.length).toLocaleString()})
          </h2>
          {hotels.length > 0 ? (
            <>
              {hotels.map((h) => (
                <HotelDirectoryCard key={h.fld_id} h={h} ctx={ctx} />
              ))}
              {nav && <Pagination meta={hotels_meta} basePath={nav.basePath} params={nav.params} label="hotels" anchor="hotels" />}
            </>
          ) : (
            <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
              No hotels mapped to this specific locality yet.{" "}
              <Link href={cityHref(ctx, city.fld_city)} className="text-blue-600 underline">
                View all hotels in {city.fld_city}
              </Link>
              .
            </div>
          )}
        </div>
      </div>
    </PortalShell>
  );
}
