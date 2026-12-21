import type { Metadata } from "next";
import { BanquetsView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("conference", "/conferences-and-banquet", "Conferences & Banquet", await searchParams);
}

export default async function ConferencesBanquetPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const bundle = await loadHotelBundle(await searchParams);
  return <BanquetsView bundle={bundle} />;
}
