import { HostContext, hotelHref, parseHostContext, toSlug } from "./urls";

export const API_BASE =
  typeof window === "undefined"
    ? process.env.API_BASE_INTERNAL || "http://127.0.0.1:8000/api/v1"
    : process.env.NEXT_PUBLIC_API_BASE || "http://127.0.0.1:8000/api/v1";
// export const API_BASE =
//   typeof window === "undefined"
//     ? process.env.API_BASE_INTERNAL || "https://aahr.info/admin/public/api/v1"
//     : process.env.NEXT_PUBLIC_API_BASE || "https://aahr.info/admin/public/api/v1";

export type ApiFetchInit = RequestInit & {
  /** Cache the GET response on the Next.js server for this many seconds (default: no cache). */
  revalidate?: number;
};

/** Seconds that public listing data (city / state / location / packages / deals) is cached. */
export const LISTING_REVALIDATE = 120;

export async function apiFetch<T>(path: string, init?: ApiFetchInit): Promise<T> {
  const url = `${API_BASE}${path.startsWith("/") ? path : `/${path}`}`;
  const { revalidate, ...rest } = init || {};
  const res = await fetch(url, {
    ...rest,
    ...(revalidate && revalidate > 0 ? { next: { revalidate } } : { cache: "no-store" as const }),
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(init?.headers || {}),
    },
  });
  if (!res.ok) {
    const text = await res.text();
    throw new Error(text || `API error ${res.status}`);
  }
  return res.json() as Promise<T>;
}

/**
 * Resolves either a newly uploaded `public/uploads/...` path or a legacy `images/...` filename.
 */
export function resolveImageUrl(
  value?: string | null,
  legacySubfolder = "",
  fallback?: string
): string | null {
  const trimmed = value?.trim();
  if (!trimmed) {
    return fallback ?? null;
  }
  if (/^https?:\/\//i.test(trimmed)) {
    return trimmed;
  }
  const clean = trimmed.replace(/^\/+/, "");
  if (clean.startsWith("uploads/")) {
    return `/${clean}`;
  }
  if (clean.startsWith("images/")) {
    return `/${clean}`;
  }
  return legacySubfolder ? `/images/${legacySubfolder}/${clean}` : `/images/${clean}`;
}

export function slugify(text: string): string {
  return toSlug(text);
}

export function micrositeHref(
  page: string,
  hurl?: string | null,
  extraQuery?: Record<string, string | number | undefined>,
  ctx?: HostContext
): string {
  const activeCtx =
    ctx ||
    parseHostContext(
      typeof window !== "undefined"
        ? window.location.host
        : process.env.NEXT_PUBLIC_ROOT_DOMAIN || "localhost:3000",
      typeof window !== "undefined" ? window.location.protocol.replace(":", "") : undefined
    );
  return hotelHref(activeCtx, hurl, page, extraQuery);
}

export function stripHtml(html?: string | null): string {
  if (!html) return "";
  return html
    .replace(/<[^>]+>/g, " ")
    .replace(/&nbsp;/gi, " ")
    .replace(/&amp;/gi, "&")
    .replace(/&lt;/gi, "<")
    .replace(/&gt;/gi, ">")
    .replace(/&quot;/gi, '"')
    .replace(/&#0?39;|&apos;/gi, "'")
    .replace(/&rsquo;|&lsquo;/gi, "'")
    .replace(/&rdquo;|&ldquo;/gi, '"')
    .replace(/&ndash;/gi, "–")
    .replace(/&mdash;/gi, "—")
    .replace(/&#(\d+);/g, (_, n) => String.fromCharCode(Number(n)))
    .replace(/\s+/g, " ")
    .trim();
}

export interface StarInfo {
  stars: number;
  half: boolean;
  label: string;
}

export interface GdsHotel {
  fld_id: number;
  fld_hotelname: string;
  fld_address: string;
  fld_city: string;
  city_id?: number;
  city_name?: string;
  state_name?: string;
  country_name?: string;
  fld_state_name?: string;
  fld_country_name?: string;
  fld_state: number;
  fld_country: string;
  fld_phone?: string;
  fld_mobile?: string;
  fld_email?: string;
  fld_website?: string;
  fld_logo?: string;
  slider_image?: string;
  fld_seourl: string;
  fld_starrating?: string | number;
  fld_latidute?: number;
  fld_longitude?: number;
  fld_policy?: string;
  star_info?: StarInfo;
  starting_price?: number | null;
  short_description?: string;
  location_name?: string;
  zone_phone?: string;
  zone_mobile?: string;
  zone_email?: string;
}

export interface GdsRoom {
  fld_id: number;
  fld_hotelid: number;
  fld_roomtype: number;
  room_type_name?: string;
  fld_description?: string;
  fld_image?: string;
  fld_rackrate_sing: number;
  fld_rackrate_doub: number;
  fld_cont_sing: number;
  fld_cont_doub: number;
  fld_maxadult: number;
  fld_maxchild: number;
  fld_avail_room: number;
  fld_tot_room: number;
  amenities?: { fld_id: number; fld_name: string }[];
}

export interface GdsPackage {
  fld_id: number;
  fld_pagename?: string;
  fld_travelpartner: string;
  fld_shortdesc?: string;
  fld_contents?: string;
  fld_thumsnail?: string;
  fld_days: number;
  fld_price: number;
  nights?: number | null;
  link_url?: string | null;
  city_names?: string[];
  category_name?: string | null;
  hotel_id?: number | null;
}

/** Legacy thumbnails live in images/package_thums/; new uploads under uploads/packages/. */
export function packageImageUrl(pkg: Pick<GdsPackage, "fld_thumsnail">, idx = 0): string {
  return (
    resolveImageUrl(pkg.fld_thumsnail, "package_thums", `/assets/blog/${(idx % 5) + 1}.jpg`) ||
    "/assets/blog/1.jpg"
  );
}

/** "N Nights / N+1 Days", as on the legacy packages page. */
export function packageDuration(pkg: Pick<GdsPackage, "fld_days" | "nights">): string {
  const days = Number(pkg.fld_days) || 0;
  const nights =
    pkg.nights !== undefined && pkg.nights !== null ? Number(pkg.nights) : Math.max(0, days - 1);
  if (nights > 0) {
    return `${nights} ${nights === 1 ? "Night" : "Nights"} / ${nights + 1} Days`;
  }
  return days > 1 ? `${days} Days` : "1 Day";
}

/** External booking link to itineraryindia.com matching the live HotelsGDS website. */
export function packageBookingLink(
  pkg: Pick<GdsPackage, "fld_id" | "fld_pagename" | "link_url" | "fld_travelpartner" | "fld_days" | "nights" | "hotel_id">,
  hurl?: string | null,
  ctx?: HostContext
): { href: string; external: boolean } {
  const link = pkg.link_url?.trim();
  if (link && /^https?:\/\//i.test(link)) {
    return { href: link, external: true };
  }
  const rawSlug = pkg.fld_pagename?.trim() || pkg.fld_travelpartner?.trim() || "";
  const slug = slugify(rawSlug);
  if (slug && pkg.fld_id) {
    const days = Math.max(1, Number(pkg.fld_days) || 1);
    const nights =
      pkg.nights !== undefined && pkg.nights !== null
        ? Math.max(0, Number(pkg.nights))
        : Math.max(0, days - 1);
    const durationPart = nights > 0 ? `${nights}nights-${nights + 1}days` : `${days}days`;
    return {
      href: `https://${slug}-${durationPart}-${pkg.fld_id}.itineraryindia.com/`,
      external: true,
    };
  }
  const hotelRef = hurl || (pkg.hotel_id ? String(pkg.hotel_id) : null);
  return { href: micrositeHref("/query", hotelRef, { package: pkg.fld_travelpartner }, ctx), external: false };
}

/** A page managed from admin "Manage Footer" (tbl_gds_pages): footer page or GDS service page. */
export interface GdsFooterPage {
  id: number | string | null;
  title: string;
  heading: string;
  subtitle?: string | null;
  menu_label?: string;
  slug?: string | null;
  section?: "footer" | "gds" | string;
  show_in_menu?: boolean;
  sort_order?: number;
  image?: string | null;
  /** Present on single-page responses (and listings requested with_content=1). */
  content?: string;
  meta_title?: string | null;
  meta_description?: string | null;
  meta_keywords?: string | null;
}

export interface GdsFaq {
  fld_id: number;
  fld_question: string;
  fld_answer?: string | null;
  fld_order?: number;
}

export interface GdsHotelBundle {
  hotel: GdsHotel;
  city?: { fld_id: number; fld_city: string; fld_home_image?: string } | null;
  state?: { fld_id: number; fld_state_name: string } | null;
  country?: { fld_id: number; fld_country_name: string } | null;
  home_content?: { fld_title?: string; fld_description?: string; fld_intro_line?: string | null; fld_image?: string; fld_metatitle?: string; fld_metadesc?: string } | null;
  about_content?: { fld_title?: string; fld_description?: string; fld_image?: string; fld_metatitle?: string; fld_metadesc?: string } | null;
  amenities: { fld_id: number; fld_name: string }[];
  rooms: GdsRoom[];
  tariffs: Array<{
    fld_id: number;
    fld_roomtype: number;
    rate_type_name?: string;
    room_type_name?: string;
    fld_price_sing: number;
    fld_price_doub: number;
    fld_extra_adult_price: number;
    fld_extra_child_price: number;
    fld_date_from: string;
    fld_date_to: string;
  }>;
  deals: Array<{
    fld_id: number;
    fld_deal_name: string;
    fld_price_deal: number;
    fld_rackrate_price: number;
    fld_fromdate: string;
    fld_todate: string;
    fld_description?: string;
    room_name?: string;
    fld_roomtype?: number;
  }>;
  restaurants: Array<{
    fld_id: number;
    fld_title: string;
    fld_description?: string;
    fld_image?: string;
    facilities_list?: string[];
  }>;
  banquets: Array<{
    fld_id: number;
    fld_event_title?: string;
    fld_description?: string;
    fld_image?: string;
    fld_maxpersons?: number;
    facilities_list?: string[];
    venue_types?: string[];
    function_types?: string[];
  }>;
  photos: Array<{
    fld_id: number;
    fld_title?: string;
    fld_smimage?: string;
    fld_bigimage?: string;
  }>;
  attractions: Array<{ fld_id: number; fld_name: string }>;
  city_attraction?: { fld_id: number; fld_details?: string } | null;
  packages: GdsPackage[];
  reviews: Array<{
    fld_id: number;
    fld_name: string;
    fld_description: string;
  }>;
  faqs?: GdsFaq[];
  meta_tags?: Record<string, { heading?: string; metas?: string }>;
  other_hotels: GdsHotel[];
}
