import type { Metadata } from "next";
import { BookNowView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("book", "/book-now", "Book Online", await searchParams);
}

export default async function BookNowPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const bundle = await loadHotelBundle(sp);
  const initialRoomId = typeof sp.room_id === "string" ? Number(sp.room_id) : undefined;
  const initialRate = typeof sp.rate === "string" ? Number(sp.rate) : 0;

  return (
    <BookNowView
      bundle={bundle}
      initialRoomId={initialRoomId}
      initialRate={initialRate}
    />
  );
}
