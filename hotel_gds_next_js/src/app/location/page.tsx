import { LocationDirectoryView, LocationResp } from "@/components/GeoViews";
import { apiFetch, LISTING_REVALIDATE } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";

export default async function LocationPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const city = (typeof sp.city === "string" && sp.city) || ctx.subdomain || "";
  const location = typeof sp.location === "string" ? sp.location : "";
  const page = typeof sp.page === "string" ? sp.page : "";
  let data: LocationResp | null = null;
  try {
    const params = new URLSearchParams();
    if (city) params.set("city", city);
    if (location) params.set("location", location);
    if (page) params.set("page", page);
    data = await apiFetch<LocationResp>(`/gds/geo/location?${params.toString()}`, { revalidate: LISTING_REVALIDATE });
  } catch {
    data = null;
  }
  return <LocationDirectoryView data={data} nav={{ basePath: "/location" }} />;
}
