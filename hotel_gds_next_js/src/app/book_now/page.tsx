import type { Metadata } from "next";
import { BookNowView } from "@/components/HotelSubpages";
import { redirect } from "next/navigation";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { hotelHref } from "@/lib/urls";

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

  // For now "Book Now" sends guests to the hotel's Tariffs page (enquiry form only).
  // Remove this redirect to re-enable the online booking checkout below.
  if (bundle) {
    const ctx = await getServerHostContext();
    redirect(hotelHref(ctx, bundle.hotel.fld_seourl || String(bundle.hotel.fld_id), "/tariffs"));
  }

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
