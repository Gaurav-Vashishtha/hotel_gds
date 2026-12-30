import Link from "next/link";
import { GdsHotelBundle, GdsRoom, resolveImageUrl, slugify, stripHtml } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { hotelHref, portalHref } from "@/lib/urls";
import MicrositeShell from "./MicrositeShell";
import BreadcrumbBanner from "./BreadcrumbBanner";
import QueryForm from "./QueryForm";
import GalleryGrid from "./GalleryGrid";
import MapEmbed from "./MapEmbed";
import BookingCheckoutClient from "./BookingCheckoutClient";
import { PackageRow } from "./PackageCard";
import {
  Building,
  CheckCircle2,
  Mail,
  MapPin,
  Phone,
  Sparkles,
  Tag,
  Users,
  Utensils,
} from "lucide-react";
import SafeImage from "@/components/SafeImage";
import { SHOW_MICROSITE_PACKAGES } from "@/lib/features";

async function NoHotelFallback() {
  const ctx = await getServerHostContext();
  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50 p-6">
      <div className="max-w-md bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-4 shadow-sm">
        <h1 className="text-xl font-bold text-slate-900">Hotel Not Loaded</h1>
        <p className="text-sm text-slate-600">
          Please ensure the Laravel backend API is running and select a hotel from the portal.
        </p>
        <Link
          href={portalHref(ctx, "/")}
          className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold"
        >
          Go to HotelsGDS Portal
        </Link>
      </div>
    </div>
  );
}

export async function AboutUsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, about_content, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const img = resolveImageUrl(about_content?.fld_image, "hotel_contents", "/assets/about/1.jpg");
  const heading =
    meta_tags?.about?.heading?.trim() ||
    `Experience Comfort, Style, and Hospitality in ${hotel.city_name || "India"}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="about">
      <BreadcrumbBanner
        title="About Us"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "About Us" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          {img && (
            <div className="lg:col-span-5">
              <SafeImage
                src={img}
                alt={hotel.fld_hotelname}
                className="w-full rounded-2xl object-cover aspect-[4/3] border border-slate-200"
              />
            </div>
          )}
          <div className={img ? "lg:col-span-7 space-y-4" : "lg:col-span-12 space-y-4"}>
            <div className="text-lg font-bold text-blue-700">{hotel.fld_hotelname}</div>
            <p className="text-sm sm:text-base text-slate-600 leading-relaxed">
              Welcome to {hotel.fld_hotelname}, a comfortable accommodation in{" "}
              {hotel.city_name || "India"}. Discover convenient hotel booking, warm hospitality,
              modern facilities, and easy access to nearby attractions.
            </p>
            {about_content?.fld_description && (
              <div
                className="prose-html text-sm sm:text-base"
                dangerouslySetInnerHTML={{ __html: about_content.fld_description }}
              />
            )}
            <div className="pt-2 flex flex-wrap gap-3">
              <Link
                href={hotelHref(ctx, hurl, "/contact-us")}
                className="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"
              >
                Contact Us
              </Link>
              <Link
                href={hotelHref(ctx, hurl, "/rooms-category")}
                className="px-5 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold"
              >
                Explore Rooms
              </Link>
            </div>
          </div>
        </div>
      </section>
    </MicrositeShell>
  );
}

export async function AmenitiesView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, amenities, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.amenities?.heading?.trim() ||
    `${hotel.fld_hotelname} Services and Facilities`;

  return (
    <MicrositeShell bundle={bundle} activeNav="amenities">
      <BreadcrumbBanner
        title="Hotel Amenities"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Hotel Amenities" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div className="max-w-3xl space-y-2">
          <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
          <p className="text-sm text-slate-600">
            Enjoy modern amenities at {hotel.fld_hotelname} in {hotel.city_name || "India"}, designed for both business and leisure travellers.
          </p>
        </div>

        {amenities.length > 0 ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
            {amenities.map((item) => (
              <div
                key={item.fld_id}
                className="bg-white rounded-xl border border-slate-200 px-4 py-3.5 shadow-xs flex items-center gap-3"
              >
                <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0" />
                <span className="text-sm font-semibold text-slate-800">{item.fld_name}</span>
              </div>
            ))}
          </div>
        ) : (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Standard hospitality facilities including Front Desk, Housekeeping, and Room Service are available.
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function RoomsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, rooms, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.rooms?.heading?.trim() ||
    `Stay in the Best Rooms at ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="rooms">
      <BreadcrumbBanner
        title="Rooms"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Rooms" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        {rooms.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {rooms.map((room, idx) => {
              const roomName = room.room_type_name || `Room #${room.fld_id}`;
              const roomImg =
                resolveImageUrl(room.fld_image, "rooms_img", `/assets/best-rooms/${(idx % 6) + 1}.jpg`) ||
                "/assets/best-rooms/1.jpg";
              const detailHref = hotelHref(ctx, hurl, `/room-detail/${slugify(roomName)}`, {
                id: room.fld_id,
              });
              // Book Now goes to the hotel's Tariffs (enquiry) page for now.
              const bookHref = hotelHref(ctx, hurl, "/room-tariff");
              const rate = room.fld_cont_sing > 0 ? room.fld_cont_sing : room.fld_rackrate_sing;
              return (
                <div
                  key={room.fld_id}
                  className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col"
                >
                  <Link href={detailHref} className="block aspect-[16/10] bg-slate-200 overflow-hidden">
                    <SafeImage src={roomImg} fallback="/assets/best-rooms/1.jpg" alt={roomName} className="w-full h-full object-cover" />
                  </Link>
                  <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div>
                      <div className="flex items-start justify-between gap-2">
                        <h3 className="text-lg font-bold text-slate-900">
                          <Link href={detailHref} className="hover:text-blue-600">{roomName}</Link>
                        </h3>
                        {rate > 0 && (
                          <span className="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700">
                            INR {Number(rate).toLocaleString()}
                          </span>
                        )}
                      </div>
                      <div className="text-xs text-slate-500 mt-1">
                        Max Guests: {room.fld_maxadult} Adults, {room.fld_maxchild} Children
                      </div>
                      <p className="text-xs text-slate-600 mt-2 line-clamp-3">
                        {stripHtml(room.fld_description) || "Well-appointed guest room with modern comforts."}
                      </p>
                    </div>
                    <div className="flex gap-2 pt-2 border-t border-slate-100">
                      <Link
                        href={detailHref}
                        className="flex-1 text-center py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                      >
                        Overview &amp; Amenities
                      </Link>
                      <Link
                        href={bookHref}
                        className="flex-1 text-center py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
                      >
                        Book Now
                      </Link>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            No rooms listed yet for this property.
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function RoomDetailView({
  bundle,
  room,
  roomAmenities,
}: {
  bundle: GdsHotelBundle | null;
  room: GdsRoom | null;
  roomAmenities: { fld_id: number; fld_name: string }[];
}) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, rooms } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const activeRoom = room || rooms[0] || null;
  const roomName = activeRoom?.room_type_name || "Room Detail";
  const roomImg = resolveImageUrl(activeRoom?.fld_image, "rooms_img", "/assets/best-rooms/1.jpg");

  return (
    <MicrositeShell bundle={bundle} activeNav="rooms">
      <BreadcrumbBanner
        title={roomName}
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[
          { label: "Rooms", href: hotelHref(ctx, hurl, "/rooms-category") },
          { label: roomName },
        ]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-12">
        {activeRoom ? (
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div className="lg:col-span-6 space-y-6">
              <div>
                <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">
                  {roomName} in {hotel.fld_hotelname}
                  {hotel.city_name ? `, ${hotel.city_name}` : ""}
                </h2>
                <div className="mt-2 flex flex-wrap gap-3 text-xs text-slate-600">
                  <span className="px-3 py-1 rounded-full bg-slate-100 font-medium">
                    Max Adults: {activeRoom.fld_maxadult}
                  </span>
                  <span className="px-3 py-1 rounded-full bg-slate-100 font-medium">
                    Max Children: {activeRoom.fld_maxchild}
                  </span>
                  {(activeRoom.fld_cont_sing > 0 || activeRoom.fld_rackrate_sing > 0) && (
                    <span className="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold">
                      From INR{" "}
                      {Number(
                        activeRoom.fld_cont_sing > 0
                          ? activeRoom.fld_cont_sing
                          : activeRoom.fld_rackrate_sing
                      ).toLocaleString()}
                    </span>
                  )}
                </div>
              </div>

              {roomImg && (
                <SafeImage
                  src={roomImg}
                  fallback="/assets/best-rooms/1.jpg"
                  loading="eager"
                  alt={roomName}
                  className="w-full rounded-2xl object-cover aspect-[16/10] border border-slate-200 shadow-sm"
                />
              )}

              <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <h3 className="text-lg font-bold text-slate-900">Room Overview</h3>
                {activeRoom.fld_description ? (
                  <div
                    className="prose-html text-sm"
                    dangerouslySetInnerHTML={{ __html: activeRoom.fld_description }}
                  />
                ) : (
                  <p className="text-sm text-slate-600">
                    Spacious and thoughtfully furnished {roomName} offering modern amenities and comfort.
                  </p>
                )}
              </div>

              {roomAmenities.length > 0 && (
                <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                  <h3 className="text-lg font-bold text-slate-900">Room Amenities</h3>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    {roomAmenities.map((a) => (
                      <div key={a.fld_id} className="flex items-center gap-2 text-sm text-slate-700">
                        <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>{a.fld_name}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>

            <div className="lg:col-span-6 space-y-4">
              <QueryForm
                hotelId={hotel.fld_id}
                hotelName={`${hotel.fld_hotelname} - ${roomName}`}
                cityName={hotel.city_name || ""}
                stateId={hotel.fld_state}
                title={`Enquire / Book ${roomName}`}
              />
              <Link
                href={hotelHref(ctx, hurl, "/room-tariff")}
                className="block w-full text-center py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm shadow-sm transition"
              >
                Book Now &rarr;
              </Link>
            </div>
          </div>
        ) : (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Room details not found.
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function TariffsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.tariffs?.heading?.trim() ||
    `Affordable Luxury ${hotel.fld_hotelname} Tariff Rates ${hotel.city_name || ""}`;

  // For now the Tariffs page (also the target of every "Book Now" button) shows only the enquiry form.
  // The tariff / room-rate tables and deals are kept below in TariffTablesSection for later re-activation.
  return (
    <MicrositeShell bundle={bundle} activeNav="tariffs">
      <BreadcrumbBanner
        title="Tariff & Rates"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Tariff" }]}
      />
      <section className="max-w-3xl mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
        <div className="space-y-2">
          <h2 className="text-xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
          <p className="text-sm text-slate-600">
            Send us your travel dates and requirements and our reservation team will share the best available rates.
          </p>
        </div>
        <QueryForm
          hotelId={hotel.fld_id}
          hotelName={hotel.fld_hotelname}
          cityName={hotel.city_name || ""}
          stateId={hotel.fld_state}
          title="Check Rates & Book Your Stay"
        />
      </section>
    </MicrositeShell>
  );
}

/** Tariff tables + deals previously shown on the Tariffs page. Not rendered for now; kept for future activation. */
export async function TariffTablesSection({ bundle }: { bundle: GdsHotelBundle }) {
  const ctx = await getServerHostContext();
  const { hotel, tariffs, deals, rooms } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  return (
    <div className="space-y-10">
        {tariffs.length > 0 ? (
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="px-5 py-3.5">Room Type</th>
                  <th className="px-5 py-3.5">Plan</th>
                  <th className="px-5 py-3.5">Valid Date</th>
                  <th className="px-5 py-3.5">Single (INR)</th>
                  <th className="px-5 py-3.5">Double (INR)</th>
                  <th className="px-5 py-3.5 text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {tariffs.slice(0, 20).map((t) => (
                  <tr key={t.fld_id} className="hover:bg-slate-50">
                    <td className="px-5 py-3.5 font-semibold text-slate-900">
                      {t.room_type_name || `Room #${t.fld_roomtype}`}
                    </td>
                    <td className="px-5 py-3.5 text-slate-600">{t.rate_type_name || "Standard"}</td>
                    <td className="px-5 py-3.5 text-xs text-slate-500">{t.fld_date_to}</td>
                    <td className="px-5 py-3.5 font-bold text-blue-700">
                      INR {Number(t.fld_price_sing).toLocaleString()}
                    </td>
                    <td className="px-5 py-3.5 font-bold text-blue-700">
                      INR {Number(t.fld_price_doub).toLocaleString()}
                    </td>
                    <td className="px-5 py-3.5 text-right">
                      <Link
                        href={hotelHref(ctx, hurl, "/book-now", { room_id: t.fld_roomtype, rate: t.fld_price_sing })}
                        className="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
                      >
                        Book
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : rooms.length > 0 ? (
          <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="px-5 py-3.5">Room Category</th>
                  <th className="px-5 py-3.5">Single Occupancy</th>
                  <th className="px-5 py-3.5">Double Occupancy</th>
                  <th className="px-5 py-3.5 text-right">Book</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {rooms.map((r) => (
                  <tr key={r.fld_id}>
                    <td className="px-5 py-3.5 font-semibold">{r.room_type_name || `Room #${r.fld_id}`}</td>
                    <td className="px-5 py-3.5 font-bold text-blue-700">
                      INR {Number(r.fld_cont_sing > 0 ? r.fld_cont_sing : r.fld_rackrate_sing).toLocaleString()}
                    </td>
                    <td className="px-5 py-3.5 font-bold text-blue-700">
                      INR {Number(r.fld_cont_doub > 0 ? r.fld_cont_doub : r.fld_rackrate_doub).toLocaleString()}
                    </td>
                    <td className="px-5 py-3.5 text-right">
                      <Link
                        href={hotelHref(ctx, hurl, "/book-now", { room_id: r.fld_id })}
                        className="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold"
                      >
                        Book
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="rounded-2xl bg-amber-50 border border-amber-200 p-5 text-sm text-amber-900">
            Special Online Rates will be updated soon. Please send us an enquiry below for the best rates &amp; packages.
          </div>
        )}

        {deals.length > 0 && (
          <div className="space-y-4">
            <h3 className="text-xl font-bold text-slate-900">Active Hotel Deals</h3>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
              {deals.map((d) => (
                <div key={d.fld_id} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2">
                  <div className="flex items-center gap-2 text-amber-600 text-xs font-bold uppercase">
                    <Tag className="w-3.5 h-3.5" /> Deal Offer
                  </div>
                  <div className="font-bold text-slate-900">{d.fld_deal_name}</div>
                  <div className="text-xl font-extrabold text-emerald-700">
                    INR {Number(d.fld_price_deal).toLocaleString()}
                  </div>
                  <div className="text-xs text-slate-500">
                    {d.fld_fromdate} &rarr; {d.fld_todate}
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
    </div>
  );
}

export async function RestaurantsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, restaurants, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.restaurant?.heading?.trim() ||
    `Savor the Flavors at ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="restaurant">
      <BreadcrumbBanner
        title="Restaurant & Dining"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Restaurant" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        {restaurants.length > 0 ? (
          <div className="space-y-8">
            {restaurants.map((rest) => {
              const img = resolveImageUrl(rest.fld_image, "restaurant");
              return (
                <div
                  key={rest.fld_id}
                  className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6"
                >
                  <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    {img && (
                      <div className="lg:col-span-5">
                        <SafeImage
                          src={img}
                          alt={rest.fld_title || hotel.fld_hotelname}
                          className="w-full rounded-2xl object-cover aspect-[4/3] border border-slate-200"
                        />
                      </div>
                    )}
                    <div className={img ? "lg:col-span-7 space-y-4" : "lg:col-span-12 space-y-4"}>
                      <div className="inline-flex items-center gap-2 text-xs font-bold uppercase text-amber-600">
                        <Utensils className="w-4 h-4" /> Dining
                      </div>
                      <h3 className="text-xl font-bold text-slate-900">
                        {rest.fld_title || hotel.fld_hotelname}
                      </h3>
                      {rest.fld_description && (
                        <div
                          className="prose-html text-sm sm:text-base"
                          dangerouslySetInnerHTML={{ __html: rest.fld_description }}
                        />
                      )}
                      <Link
                        href={hotelHref(ctx, hurl, "/contact-us")}
                        className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"
                      >
                        Reserve a Table / Contact Us
                      </Link>
                    </div>
                  </div>
                  {rest.facilities_list && rest.facilities_list.length > 0 && (
                    <div className="pt-4 border-t border-slate-100">
                      <h4 className="text-sm font-bold text-slate-900 mb-3">Dining Facilities</h4>
                      <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        {rest.facilities_list.map((fac, i) => (
                          <div key={i} className="flex items-center gap-2 text-xs sm:text-sm text-slate-700">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>{fac}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        ) : (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Restaurant details for this hotel are not listed yet.
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function BanquetsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, banquets, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.conference?.heading?.trim() ||
    `Host Corporate & Social Events at ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="conference">
      <BreadcrumbBanner
        title="Conferences & Banquet"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Conferences & Banquet" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        {banquets.length > 0 ? (
          <div className="space-y-8">
            {banquets.map((b) => {
              const img = resolveImageUrl(b.fld_image, "banquet");
              return (
                <div key={b.fld_id} className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
                  <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    {img && (
                      <div className="lg:col-span-5">
                        <SafeImage
                          src={img}
                          alt={b.fld_event_title || hotel.fld_hotelname}
                          className="w-full rounded-2xl object-cover aspect-[4/3] border border-slate-200"
                        />
                      </div>
                    )}
                    <div className={img ? "lg:col-span-7 space-y-4" : "lg:col-span-12 space-y-4"}>
                      <div className="flex flex-wrap items-center gap-3">
                        <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase text-blue-600">
                          <Building className="w-4 h-4" /> Events &amp; Conferences
                        </span>
                        {b.fld_maxpersons ? (
                          <span className="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-semibold">
                            <Users className="w-3.5 h-3.5" /> Up to {b.fld_maxpersons} Guests
                          </span>
                        ) : null}
                      </div>
                      <h3 className="text-xl font-bold text-slate-900">
                        {b.fld_event_title || hotel.fld_hotelname}
                      </h3>
                      {b.fld_description && (
                        <div
                          className="prose-html text-sm sm:text-base"
                          dangerouslySetInnerHTML={{ __html: b.fld_description }}
                        />
                      )}
                      <Link
                        href={hotelHref(ctx, hurl, "/contact-us")}
                        className="inline-block px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"
                      >
                        Enquire for Event / Banquet
                      </Link>
                    </div>
                  </div>
                  {b.facilities_list && b.facilities_list.length > 0 && (
                    <div className="pt-4 border-t border-slate-100">
                      <h4 className="text-sm font-bold text-slate-900 mb-3">Facilities</h4>
                      <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        {b.facilities_list.map((fac, i) => (
                          <div key={i} className="flex items-center gap-2 text-xs sm:text-sm text-slate-700">
                            <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                            <span>{fac}</span>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        ) : (
          <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
            Banquet &amp; conference facilities info is available on request.
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function PackagesView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, packages, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.packages?.heading?.trim() ||
    `Holiday Packages in ${hotel.city_name || "India"} for Memorable Stays`;

  return (
    <MicrositeShell bundle={bundle} activeNav="packages">
      <BreadcrumbBanner
        title="Holiday Packages"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Holiday Packages" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        {/* Packages listing disabled for now (records untouched): set SHOW_MICROSITE_PACKAGES to true to restore. */}
        {SHOW_MICROSITE_PACKAGES && packages.length > 0 ? (
          <div className="space-y-6">
            {packages.map((pkg, idx) => (
              <PackageRow key={pkg.fld_id} pkg={pkg} idx={idx} hurl={hurl} ctx={ctx} />
            ))}
          </div>
        ) : (
          <div className="max-w-2xl">
            <QueryForm
              hotelId={hotel.fld_id}
              hotelName={hotel.fld_hotelname}
              cityName={hotel.city_name || ""}
              stateId={hotel.fld_state}
              title="Request a Custom Holiday Package"
            />
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function GalleryView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, photos, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.gallery?.heading?.trim() ||
    `Exclusive Gallery of ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="gallery">
      <BreadcrumbBanner
        title="Photo Gallery"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Photos" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
        <GalleryGrid photos={photos} hotelName={hotel.fld_hotelname} />
      </section>
    </MicrositeShell>
  );
}

export async function ContactView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, meta_tags } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const heading =
    meta_tags?.contact?.heading?.trim() ||
    `Book a Room or Contact ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;
  const phone = hotel.zone_mobile || hotel.fld_mobile || hotel.fld_phone || "+91 11 65660303";

  return (
    <MicrositeShell bundle={bundle} activeNav="contact">
      <BreadcrumbBanner
        title="Contact Us"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Contact Us" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-10">
        <div className="space-y-2">
          <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{heading}</h2>
          <p className="text-sm text-slate-600">
            <strong>{hotel.fld_hotelname}</strong> · {hotel.fld_address}
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <div className="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
              <MapPin className="w-5 h-5" />
            </div>
            <h3 className="font-bold text-slate-900 text-sm">Reservation Desk</h3>
            <p className="text-xs text-slate-600 leading-relaxed">
              Asia Hotels and Resorts<br />
              505, TCW Tower, Sector 19, Dwarka, New Delhi 110075, India
            </p>
          </div>
          <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <div className="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
              <Mail className="w-5 h-5" />
            </div>
            <h3 className="font-bold text-slate-900 text-sm">E-mail</h3>
            <p className="text-xs text-slate-600">
              <a
                href={`mailto:info${hotel.zone_email || ""}@hotelsgds.com`}
                className="text-blue-600 hover:underline font-medium"
              >
                info{hotel.zone_email || ""}@hotelsgds.com
              </a>
            </p>
          </div>
          <div className="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-2">
            <div className="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
              <Phone className="w-5 h-5" />
            </div>
            <h3 className="font-bold text-slate-900 text-sm">Reservation Phone</h3>
            <p className="text-xs text-slate-600 font-semibold">{phone}</p>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div className="lg:col-span-6">
            <QueryForm
              hotelId={hotel.fld_id}
              hotelName={hotel.fld_hotelname}
              cityName={hotel.city_name || ""}
              stateId={hotel.fld_state}
              title="Send Enquiry"
            />
          </div>
          <div className="lg:col-span-6">
            <MapEmbed
              label={hotel.fld_hotelname}
              query={`${hotel.fld_hotelname}, ${hotel.fld_address}, ${hotel.city_name || ""}`}
              lat={hotel.fld_latidute}
              lng={hotel.fld_longitude}
            />
          </div>
        </div>
      </section>
    </MicrositeShell>
  );
}

export async function AttractionsView({ bundle }: { bundle: GdsHotelBundle | null }) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, attractions, city_attraction } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);

  return (
    <MicrositeShell bundle={bundle} activeNav="attraction">
      <BreadcrumbBanner
        title="Nearby Attractions"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Attractions" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">
          Attractions Near {hotel.fld_hotelname}, {hotel.city_name || "India"}
        </h2>

        {attractions.length > 0 && (
          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
            {attractions.map((a) => (
              <div
                key={a.fld_id}
                className="bg-white rounded-xl border border-slate-200 p-4 shadow-xs flex items-center gap-3"
              >
                <Sparkles className="w-4 h-4 text-amber-500 shrink-0" />
                <span className="text-sm font-semibold text-slate-800">{a.fld_name}</span>
              </div>
            ))}
          </div>
        )}

        {city_attraction?.fld_details && (
          <div className="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h3 className="text-lg font-bold text-slate-900 mb-3">
              About {hotel.city_name} Sightseeing
            </h3>
            <div
              className="prose-html text-sm sm:text-base"
              dangerouslySetInnerHTML={{ __html: city_attraction.fld_details }}
            />
          </div>
        )}
      </section>
    </MicrositeShell>
  );
}

export async function BookNowView({
  bundle,
  initialRoomId,
  initialRate,
}: {
  bundle: GdsHotelBundle | null;
  initialRoomId?: number;
  initialRate?: number;
}) {
  if (!bundle) return <NoHotelFallback />;
  const ctx = await getServerHostContext();
  const { hotel, rooms } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);

  return (
    <MicrositeShell bundle={bundle} activeNav="tariffs">
      <BreadcrumbBanner
        title="Book Online"
        homeHref={hotelHref(ctx, hurl, "/")}
        crumbs={[{ label: "Book Now" }]}
      />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <BookingCheckoutClient
          hotel={hotel}
          rooms={rooms}
          initialRoomId={initialRoomId}
          initialRate={initialRate}
        />
      </section>
    </MicrositeShell>
  );
}
