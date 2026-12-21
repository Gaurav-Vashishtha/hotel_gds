import { NextResponse } from "next/server";
import { apiFetch, GdsHotel, LISTING_REVALIDATE, slugify } from "@/lib/api";
import { loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl } from "@/lib/urls";

function escapeXml(str: string): string {
  return str
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&apos;");
}

function buildXml(urls: string[]): string {
  const entries = urls
    .map(
      (loc) =>
        `  <url>\n    <loc>${escapeXml(loc)}</loc>\n    <changefreq>weekly</changefreq>\n  </url>`
    )
    .join("\n");
  return `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${entries}\n</urlset>\n`;
}

export async function GET() {
  const ctx = await getServerHostContext();
  const urls: string[] = [];

  if (ctx.subdomain) {
    const bundle = await loadHotelBundle();
    if (bundle?.hotel) {
      const hurl = bundle.hotel.fld_seourl || String(bundle.hotel.fld_id);
      const hotelPaths = [
        "/",
        "/about-us",
        "/hotel-amenities",
        "/rooms-category",
        "/room-tariff",
        "/holiday-packages",
        "/photo-gallery",
        "/contact-us",
        "/city-attractions",
        ...(bundle.restaurants?.length ? ["/restaurant"] : []),
        ...(bundle.banquets?.length ? ["/conferences-and-banquet"] : []),
      ];
      for (const p of hotelPaths) {
        urls.push(canonicalFullUrl(ctx, hurl, p));
      }
      for (const room of bundle.rooms || []) {
        const roomName = room.room_type_name || `room-${room.fld_id}`;
        urls.push(
          canonicalFullUrl(ctx, hurl, `/room-detail/${slugify(roomName)}`, { id: room.fld_id })
        );
      }
    } else {
      try {
        const cityData = await apiFetch<{
          city?: { fld_city?: string };
          locations?: { fld_name: string }[];
        }>(`/gds/geo/city/${encodeURIComponent(ctx.subdomain)}`, {
          revalidate: LISTING_REVALIDATE,
        });
        if (cityData?.city?.fld_city) {
          urls.push(canonicalFullUrl(ctx, ctx.subdomain, "/city"));
          for (const loc of cityData.locations || []) {
            urls.push(canonicalFullUrl(ctx, ctx.subdomain, `/location/${slugify(loc.fld_name)}`));
          }
        }
      } catch {
        urls.push(canonicalFullUrl(ctx, ctx.subdomain, "/"));
      }
    }
  } else {
    urls.push(canonicalFullUrl(ctx, null, "/"));
    urls.push(canonicalFullUrl(ctx, "india", "/country"));
    urls.push(canonicalFullUrl(ctx, null, "/deals"));
    urls.push(canonicalFullUrl(ctx, null, "/holiday-packages"));
    urls.push(canonicalFullUrl(ctx, null, "/gds"));

    try {
      const portal = await apiFetch<{
        top_cities?: { fld_city: string }[];
        states?: { fld_state_name: string }[];
        featured_hotels?: GdsHotel[];
      }>("/gds/portal", { revalidate: LISTING_REVALIDATE });
      for (const c of portal.top_cities || []) {
        urls.push(canonicalFullUrl(ctx, c.fld_city, "/city"));
      }
      for (const s of portal.states || []) {
        urls.push(canonicalFullUrl(ctx, s.fld_state_name, "/state"));
      }
      for (const h of portal.featured_hotels || []) {
        urls.push(canonicalFullUrl(ctx, h.fld_seourl || String(h.fld_id), "/"));
      }
    } catch {
      // ignore portal fallback error
    }
  }

  return new NextResponse(buildXml(urls), {
    status: 200,
    headers: {
      "Content-Type": "application/xml; charset=utf-8",
      "Cache-Control": "public, max-age=3600",
    },
  });
}
