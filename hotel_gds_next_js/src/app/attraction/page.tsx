import type { Metadata } from "next";
import { AttractionsView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("attraction", "/city-attractions", "Nearby Attractions", await searchParams);
}

export default async function AttractionPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const bundle = await loadHotelBundle(await searchParams);
  return <AttractionsView bundle={bundle} />;
}
