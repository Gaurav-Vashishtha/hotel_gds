import type { Metadata } from "next";
import { CityResp, LocationDirectoryView, LocationResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl, toSlug } from "@/lib/urls";

async function resolveLocationName(city: string, locationSlug: string): Promise<string> {
  if (!city || locationSlug.toLowerCase() === "others") {
    return locationSlug;
  }
  try {
    const cityData = await apiFetch<CityResp>(`/gds/geo/city/${encodeURIComponent(city)}`, {
      revalidate: LISTING_REVALIDATE,
    });
    const wantedSlug = toSlug(locationSlug);
    const matched = cityData?.locations?.find(
      (loc) =>
        loc.fld_name.toLowerCase() === locationSlug.toLowerCase() ||
        toSlug(loc.fld_name) === wantedSlug
    );
    return matched ? matched.fld_name : locationSlug;
  } catch {
    return locationSlug;
  }
}

async function fetchLocation(city: string, locationSlug: string, page?: string): Promise<LocationResp | null> {
  try {
    const resolvedLocation = await resolveLocationName(city, locationSlug);
    const qs = new URLSearchParams();
    if (city) qs.set("city", city);
    if (resolvedLocation) qs.set("location", resolvedLocation);
    if (page) qs.set("page", page);
    return await apiFetch<LocationResp>(`/gds/geo/location?${qs.toString()}`, {
      revalidate: LISTING_REVALIDATE,
    });
  } catch {
    return null;
  }
}

export async function generateMetadata({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string[] }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  const { slug } = await params;
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const city = (typeof sp.city === "string" && sp.city) || ctx.subdomain || "";
  const locationSlug = decodeURIComponent(slug[slug.length - 1] || "");
  const data = await fetchLocation(city, locationSlug);
  const cityName = data?.city?.fld_city || city;
  const locName = data?.location_name || locationSlug;
  const canonical = canonicalFullUrl(
    ctx,
    cityName ? toSlug(cityName) : ctx.subdomain,
    `/location/${toSlug(locationSlug)}`
  );
  return {
    title: `Hotels near ${locName}${cityName ? `, ${cityName}` : ""} | HotelsGDS.com`,
    description: `Browse hotels near ${locName}${cityName ? ` in ${cityName}` : ""}. Compare tariffs, amenities, and book directly on HotelsGDS.com.`,
    alternates: { canonical },
  };
}

export default async function LocationSlugPage({
  params,
  searchParams,
}: {
  params: Promise<{ slug: string[] }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const { slug } = await params;
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const city = (typeof sp.city === "string" && sp.city) || ctx.subdomain || "";
  const page = typeof sp.page === "string" ? sp.page : "";
  const locationSlug = decodeURIComponent(slug[slug.length - 1] || "");

  const data = await fetchLocation(city, locationSlug, page);
  const basePath = `/location/${slug.map(encodeURIComponent).join("/")}`;

  return (
    <LocationDirectoryView
      data={data}
      nav={{ basePath }}
    />
  );
}
