/**
 * Footer pages and GDS service pages managed from the admin panel ("Manage Footer" -> tbl_gds_pages).
 * The static content in gdsPages.ts is only a fallback for when the API is unreachable.
 */
import { apiFetch, GdsFooterPage, stripHtml } from "./api";

export interface SiteMenus {
  footer: GdsFooterPage[];
  gds: GdsFooterPage[];
}

/** Seconds the footer / GDS menu links are cached on the Next.js server. */
const MENU_REVALIDATE = 60;

/** Same result as Laravel's Str::slug for route names: "Seamless-Intregration" -> "seamless-intregration". */
export function gdsSlug(value: string): string {
  return value
    .toLowerCase()
    .replace(/^\/+/, "")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");
}

/** GDS routes that have their own folder under src/app (kept so existing URLs do not change). */
export const GDS_ROUTES = [
  "/gds",
  "/gds_representation_services",
  "/major_global_distibution_system",
  "/internet_distribution_system",
  "/Pegasus_Distribution",
  "/hotel_property_management_services",
  "/website_booking_engine",
  "/ta_commission_process",
  "/consortia_rfp_program",
  "/channel_management_system",
  "/revenue_management_system",
  "/Seamless-Intregration",
  "/Amadeus_Distribution_List",
  "/Galileo_Distribution_List",
  "/Sabre_Distribution_List",
  "/Worldspan_Distribution_List",
  "/gds_contact",
];

/** SEO URL -> existing route, e.g. "seamless-intregration" -> "/Seamless-Intregration". */
const STATIC_ROUTES: Record<string, string> = Object.fromEntries(GDS_ROUTES.map((r) => [gdsSlug(r), r]));

/** Path of a GDS service page: its legacy route when it has one, otherwise /gds/<seo-url>. */
export function gdsPagePath(page: Pick<GdsFooterPage, "slug" | "id">): string {
  const slug = page.slug ? gdsSlug(page.slug) : "";
  if (slug && STATIC_ROUTES[slug]) return STATIC_ROUTES[slug];
  return `/gds/${slug || page.id}`;
}

/** Links shown in the portal footer and the GDS sidebar menu, in admin sort order. */
export async function fetchSiteMenus(): Promise<SiteMenus> {
  try {
    const res = await apiFetch<{ pages: GdsFooterPage[] }>("/gds/pages?menu=1", {
      revalidate: MENU_REVALIDATE,
    });
    const pages = res?.pages ?? [];
    return {
      footer: pages.filter((p) => (p.section || "footer") === "footer"),
      gds: pages.filter((p) => p.section === "gds"),
    };
  } catch {
    return { footer: [], gds: [] };
  }
}

/** One published page by id or SEO URL; null when missing, unpublished or the API is down. */
export async function fetchCmsPage(idOrSlug: string): Promise<GdsFooterPage | null> {
  try {
    const res = await apiFetch<{ page: GdsFooterPage }>(`/gds/pages/${encodeURIComponent(idOrSlug)}`);
    return res?.page ?? null;
  } catch {
    return null;
  }
}

export function cmsMetaTitle(page: GdsFooterPage | null, fallback?: string): string {
  return (
    page?.meta_title?.trim() ||
    (page?.title ? `${page.title} | HotelsGDS.com` : fallback || "HotelsGDS.com")
  );
}

export function cmsMetaDescription(page: GdsFooterPage | null, fallback?: string): string | undefined {
  return (
    page?.meta_description?.trim() ||
    (page?.content ? stripHtml(page.content).slice(0, 160) : undefined) ||
    fallback
  );
}

export function cmsMetaKeywords(page: GdsFooterPage | null): string[] | undefined {
  const raw = page?.meta_keywords?.trim();
  if (!raw) return undefined;
  const list = raw.split(",").map((k) => k.trim()).filter(Boolean);
  return list.length ? list : undefined;
}

/** Wrap plain-text legacy content in paragraphs; leave real HTML alone. */
export function formatContentHtml(raw?: string | null): string {
  const trimmed = (raw || "").trim();
  if (!trimmed) return "";
  if (/<(p|div|table|ul|ol|h[1-6]|br|img)\b/i.test(trimmed)) {
    return trimmed;
  }
  return trimmed
    .split(/\r?\n\r?\n+/)
    .map((para) => `<p>${para.replace(/\r?\n/g, "<br />")}</p>`)
    .join("");
}
