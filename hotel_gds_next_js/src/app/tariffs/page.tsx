import type { Metadata } from "next";
import { TariffsView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("tariffs", "/room-tariff", "Tariff & Rates", await searchParams);
}

export default async function TariffsPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const bundle = await loadHotelBundle(await searchParams);
  return <TariffsView bundle={bundle} />;
}
