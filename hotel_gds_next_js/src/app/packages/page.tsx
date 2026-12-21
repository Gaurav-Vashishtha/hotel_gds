import type { Metadata } from "next";
import { PackagesView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("packages", "/holiday-packages", "Holiday Packages", await searchParams);
}

export default async function PackagesPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const bundle = await loadHotelBundle(await searchParams);
  return <PackagesView bundle={bundle} />;
}
