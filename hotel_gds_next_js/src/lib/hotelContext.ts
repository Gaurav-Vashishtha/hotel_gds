import type { Metadata } from "next";
import { cookies } from "next/headers";
import { apiFetch, GdsFaq, GdsHotelBundle } from "./api";
import { getServerHostContext } from "./serverHost";
import { canonicalFullUrl, canonicalMicrositePath, toSlug } from "./urls";

const RESERVED_SUBDOMAINS = new Set([
  "www",
  "localhost",
  "127",
  "hotelsgds",
  "hotel",
  "india",
  "admin",
  "api",
]);

interface ResolvedHotel {
  identifier?: string;
  fromSubdomain: boolean;
}

export async function resolveHotelTarget(
  searchParams?: Record<string, string | string[] | undefined>
): Promise<ResolvedHotel> {
  const rawHurl = searchParams?.hurl ?? searchParams?.hotel_id ?? searchParams?.hid;
  if (typeof rawHurl === "string" && rawHurl.trim() !== "") {
    return { identifier: rawHurl.trim(), fromSubdomain: false };
  }

  const ctx = await getServerHostContext();
  if (
    ctx.subdomain &&
    !RESERVED_SUBDOMAINS.has(ctx.subdomain) &&
    !/^\d+$/.test(ctx.subdomain)
  ) {
    return { identifier: ctx.subdomain, fromSubdomain: true };
  }

  const cookieStore = await cookies();
  const saved = cookieStore.get("gds_active_hotel")?.value;
  if (saved && saved.trim() !== "") {
    return { identifier: saved.trim(), fromSubdomain: false };
  }

  return { identifier: undefined, fromSubdomain: false };
}

export async function resolveHotelIdentifier(
  searchParams?: Record<string, string | string[] | undefined>
): Promise<string | undefined> {
  const { identifier } = await resolveHotelTarget(searchParams);
  return identifier;
}

async function fetchHotelFaqs(identifier: string | number): Promise<GdsFaq[]> {
  try {
    const detail = await apiFetch<{ faqs?: GdsFaq[] }>(
      `/hotels/${encodeURIComponent(String(identifier))}`
    );
    return Array.isArray(detail?.faqs) ? detail.faqs : [];
  } catch {
    return [];
  }
}

export async function loadHotelBundle(
  searchParams?: Record<string, string | string[] | undefined>,
  explicitSlug?: string
): Promise<GdsHotelBundle | null> {
  const resolved = explicitSlug
    ? { identifier: explicitSlug, fromSubdomain: false }
    : await resolveHotelTarget(searchParams);
  const identifier = resolved.identifier;

  try {
    const path = identifier
      ? `/gds/hotel/${encodeURIComponent(identifier)}`
      : `/gds/hotel`;

    const [bundle, prefetchedFaqs] = await Promise.all([
      apiFetch<GdsHotelBundle>(path),
      identifier ? fetchHotelFaqs(identifier) : Promise.resolve(null),
    ]);

    if (!bundle?.hotel) {
      return null;
    }

    if (resolved.fromSubdomain && identifier) {
      const seo = (bundle.hotel.fld_seourl || "").trim().toLowerCase();
      const idStr = String(bundle.hotel.fld_id);
      const wanted = identifier.trim().toLowerCase();
      const matchesHotel =
        seo === wanted ||
        toSlug(seo) === toSlug(wanted) ||
        idStr === wanted;
      if (!matchesHotel) {
        return null;
      }
    }

    const faqs =
      prefetchedFaqs !== null
        ? prefetchedFaqs
        : await fetchHotelFaqs(bundle.hotel.fld_id);

    return {
      ...bundle,
      faqs,
    };
  } catch {
    return null;
  }
}

function extractMetaTag(html: string | undefined, tag: "title" | "description"): string | undefined {
  if (!html) return undefined;
  if (tag === "title") {
    const match = html.match(/<title[^>]*>([\s\S]*?)<\/title>/i);
    return match?.[1]?.trim() || undefined;
  }
  const match = html.match(
    /<meta[^>]+name=["']description["'][^>]+content=["']([^"']*)["'][^>]*>/i
  ) || html.match(
    /<meta[^>]+content=["']([^"']*)["'][^>]+name=["']description["'][^>]*>/i
  );
  return match?.[1]?.trim() || undefined;
}

export async function buildHotelMetadata(
  pageKey: string,
  pagePath: string,
  fallbackTitle: string,
  searchParams?: Record<string, string | string[] | undefined>,
  explicitBundle?: GdsHotelBundle | null
): Promise<Metadata> {
  const ctx = await getServerHostContext();
  const bundle = explicitBundle ?? (await loadHotelBundle(searchParams));
  if (!bundle?.hotel) {
    return { title: `${fallbackTitle} | HotelsGDS.com` };
  }

  const { hotel, home_content, about_content, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const canonicalPath = canonicalMicrositePath(pagePath);
  const canonical = canonicalFullUrl(ctx, hurl, canonicalPath);

  const rawMeta = meta_tags?.[pageKey]?.metas;
  const parsedTitle = extractMetaTag(rawMeta, "title");
  const parsedDesc = extractMetaTag(rawMeta, "description");

  const contentTitle =
    pageKey === "home"
      ? home_content?.fld_metatitle?.trim()
      : pageKey === "about"
      ? about_content?.fld_metatitle?.trim()
      : undefined;
  const contentDesc =
    pageKey === "home"
      ? home_content?.fld_metadesc?.trim()
      : pageKey === "about"
      ? about_content?.fld_metadesc?.trim()
      : undefined;

  const locationLabel = [hotel.city_name, hotel.state_name].filter(Boolean).join(", ");
  const title =
    parsedTitle ||
    contentTitle ||
    (pageKey === "home"
      ? `${hotel.fld_hotelname}${locationLabel ? `, ${locationLabel}` : ""} | HotelsGDS.com`
      : `${fallbackTitle} - ${hotel.fld_hotelname}${locationLabel ? `, ${locationLabel}` : ""} | HotelsGDS.com`);

  const description =
    parsedDesc ||
    contentDesc ||
    `Book ${hotel.fld_hotelname}${locationLabel ? ` in ${locationLabel}` : ""} at best direct rates with instant confirmation on HotelsGDS.com.`;

  return {
    title,
    description,
    alternates: { canonical },
  };
}
