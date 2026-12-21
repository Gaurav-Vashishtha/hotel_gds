import type { Metadata } from "next";
import { RoomDetailView } from "@/components/HotelSubpages";
import { apiFetch, GdsRoom, slugify } from "@/lib/api";
import { loadHotelBundle } from "@/lib/hotelContext";
import { getServerHostContext } from "@/lib/serverHost";
import { canonicalFullUrl } from "@/lib/urls";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  const sp = await searchParams;
  const ctx = await getServerHostContext();
  const bundle = await loadHotelBundle(sp);
  if (!bundle?.hotel) {
    return { title: "Room Detail | HotelsGDS.com" };
  }
  const rawId = typeof sp.id === "string" ? Number(sp.id) : 0;
  const room = (rawId ? bundle.rooms.find((r) => r.fld_id === rawId) : bundle.rooms[0]) || null;
  const roomName = room?.room_type_name || "Room Detail";
  const hurl = bundle.hotel.fld_seourl || String(bundle.hotel.fld_id);
  const canonicalPath = `/room-detail/${slugify(roomName)}`;
  return {
    title: `${roomName} - ${bundle.hotel.fld_hotelname} | HotelsGDS.com`,
    description: `Check room details, amenities, and rates for ${roomName} at ${bundle.hotel.fld_hotelname}${bundle.hotel.city_name ? `, ${bundle.hotel.city_name}` : ""}.`,
    alternates: {
      canonical: canonicalFullUrl(ctx, hurl, canonicalPath, room ? { id: room.fld_id } : undefined),
    },
  };
}

export default async function RoomDetailPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const sp = await searchParams;
  const bundle = await loadHotelBundle(sp);
  const rawId = typeof sp.id === "string" ? Number(sp.id) : 0;

  let room: GdsRoom | null = null;
  let roomAmenities: { fld_id: number; fld_name: string }[] = [];

  if (rawId > 0) {
    try {
      const res = await apiFetch<{
        room: GdsRoom;
        room_amenities: { fld_id: number; fld_name: string }[];
      }>(`/gds/room/${rawId}`);
      room = res.room;
      roomAmenities = res.room_amenities || [];
    } catch {
      room = bundle?.rooms.find((r) => r.fld_id === rawId) || null;
      roomAmenities = room?.amenities || [];
    }
  } else if (bundle?.rooms?.length) {
    room = bundle.rooms[0];
    roomAmenities = room.amenities || [];
  }

  return <RoomDetailView bundle={bundle} room={room} roomAmenities={roomAmenities} />;
}
