import type { Metadata } from "next";
import { GalleryView } from "@/components/HotelSubpages";
import { buildHotelMetadata, loadHotelBundle } from "@/lib/hotelContext";

export async function generateMetadata({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}): Promise<Metadata> {
  return buildHotelMetadata("gallery", "/photo-gallery", "Photo Gallery", await searchParams);
}

export default async function PhotoGalleryPage({
  searchParams,
}: {
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const bundle = await loadHotelBundle(await searchParams);
  return <GalleryView bundle={bundle} />;
}
