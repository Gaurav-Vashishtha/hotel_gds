import Link from "next/link";
import { GdsHotelBundle, resolveImageUrl, slugify, stripHtml } from "@/lib/api";
import { getServerHostContext } from "@/lib/serverHost";
import { hotelHref } from "@/lib/urls";
import MicrositeShell from "./MicrositeShell";
import QueryForm from "./QueryForm";
import FaqAccordion from "./FaqAccordion";
import MapEmbed from "./MapEmbed";
import StarRating from "./StarRating";
import { PackageTile } from "./PackageCard";
import { SHOW_MICROSITE_PACKAGES } from "@/lib/features";
import { ArrowRight, BedDouble, Calendar, CheckCircle2, MapPin, Phone, Sparkles } from "lucide-react";
import SafeImage from "@/components/SafeImage";

export default async function HotelHomeView({ bundle }: { bundle: GdsHotelBundle }) {
  const ctx = await getServerHostContext();
  const {
    hotel,
    home_content,
    rooms,
    amenities,
    packages,
    deals,
    faqs = [],
    meta_tags,
  } = bundle;

  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  const sliderSrc = resolveImageUrl(hotel.slider_image, "", "/assets/parallax/slide1.jpg") || "/assets/parallax/slide1.jpg";
  const aboutImg = resolveImageUrl(home_content?.fld_image, "hotel_contents", "/assets/about/1.jpg");
  const phone = hotel.zone_mobile || hotel.fld_mobile || hotel.fld_phone || "+91 11 65660303";

  const introLine = (home_content?.fld_intro_line || "").trim();

  const homeHeading =
    meta_tags?.home?.heading?.trim() ||
    `Book Your Stay at ${hotel.fld_hotelname}${hotel.city_name ? `, ${hotel.city_name}` : ""}`;

  return (
    <MicrositeShell bundle={bundle} activeNav="home">
      {/* Hero Banner + Enquiry Planner */}
      <section className="relative bg-slate-900 text-white overflow-hidden">
        <div
          className="absolute inset-0 bg-cover bg-center opacity-45"
          style={{ backgroundImage: `url('${sliderSrc}')` }}
        />
        <div className="absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/75 to-slate-900/60" />

        <div className="relative max-w-7xl mx-auto px-4 sm:px-6 py-12 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div className="lg:col-span-6 space-y-5">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-medium text-amber-300 backdrop-blur">
              <Sparkles className="w-3.5 h-3.5" />
              <span>Instant Confirmation · Best Direct Rates</span>
            </div>

            <div className="space-y-2">
              <h1 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                {hotel.fld_hotelname}
              </h1>
              <div className="flex flex-wrap items-center gap-3 text-sm text-slate-200">
                <StarRating starInfo={hotel.star_info} size={16} />
                {hotel.city_name && (
                  <span className="inline-flex items-center gap-1">
                    <MapPin className="w-4 h-4 text-amber-400" />
                    {hotel.city_name}
                    {hotel.state_name ? `, ${hotel.state_name}` : ""}
                    {hotel.country_name ? `, ${hotel.country_name}` : ""}
                  </span>
                )}
              </div>
            </div>

            <p className="text-sm sm:text-base text-slate-200 leading-relaxed max-w-xl">
              Book {hotel.fld_hotelname} in {hotel.city_name || "India"} at the best price. Comfortable rooms, curated hospitality, and instant confirmation.
            </p>

            <div className="flex flex-wrap gap-3 pt-1">
              <Link
                href={hotelHref(ctx, hurl, "/rooms-category")}
                className="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition shadow-lg"
              >
                <BedDouble className="w-4 h-4" />
                Explore Rooms
              </Link>
              <Link
                href={hotelHref(ctx, hurl, "/book-now")}
                className="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm backdrop-blur transition"
              >
                <Calendar className="w-4 h-4" />
                Book Online
              </Link>
            </div>
          </div>

          <div className="lg:col-span-6">
            <QueryForm
              hotelId={hotel.fld_id}
              hotelName={hotel.fld_hotelname}
              cityName={hotel.city_name || ""}
              stateId={hotel.fld_state}
            />
          </div>
        </div>
      </section>

      {/* About / Intro Section */}
      <section className="py-14 bg-white border-b border-slate-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
          <div className="max-w-3xl">
            <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{homeHeading}</h2>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {aboutImg && (
              <div className="lg:col-span-5">
                <div className="rounded-2xl overflow-hidden border border-slate-200 shadow-md bg-slate-100 aspect-[4/3]">
                  <SafeImage
                    src={aboutImg}
                    alt={`${hotel.fld_hotelname} view`}
                    className="w-full h-full object-cover"
                  />
                </div>
              </div>
            )}
            <div className={aboutImg ? "lg:col-span-7 space-y-5" : "lg:col-span-12 space-y-5"}>
              {/* Intro line: managed per hotel in admin (Home Content -> Intro Line); default line when empty */}
              <p className="text-sm sm:text-base text-slate-700 font-medium leading-relaxed">
                {introLine || (
                  <>
                    <strong>{hotel.fld_hotelname}</strong> is a preferred stay in{" "}
                    <strong>{hotel.city_name || "India"}</strong>, offering welcoming accommodation for couples, families, and business travellers.
                  </>
                )}
              </p>
              {home_content?.fld_description ? (
                <div
                  className="prose-html text-sm sm:text-base"
                  dangerouslySetInnerHTML={{ __html: home_content.fld_description }}
                />
              ) : (
                <p className="text-sm sm:text-base text-slate-600 leading-relaxed">
                  Welcome to {hotel.fld_hotelname} located at {hotel.fld_address}. Enjoy spacious rooms, personalized hospitality, and convenient access to city attractions.
                </p>
              )}

              {amenities.length > 0 && (
                <div className="flex flex-wrap gap-2 pt-1">
                  {amenities.slice(0, 8).map((a) => (
                    <span
                      key={a.fld_id}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100 text-slate-700 text-xs font-medium"
                    >
                      <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                      {a.fld_name}
                    </span>
                  ))}
                </div>
              )}

              <div className="flex flex-wrap gap-3 pt-2">
                {hotel.fld_website ? (
                  <a
                    href={hotel.fld_website}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition"
                  >
                    Book Online
                  </a>
                ) : (
                  <a
                    href={`tel:${phone.replace(/\s+/g, "")}`}
                    className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition"
                  >
                    <Phone className="w-4 h-4" />
                    Call for Reservation: {phone}
                  </a>
                )}
                <Link
                  href={hotelHref(ctx, hurl, "/about-us")}
                  className="px-5 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold transition"
                >
                  Read More About Hotel
                </Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Featured Rooms Section */}
      <section className="py-14 bg-slate-50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6">
          <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
            <div>
              <span className="text-xs font-bold uppercase tracking-wider text-blue-600">
                Accommodation
              </span>
              <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">
                Rooms &amp; Suites
              </h2>
            </div>
            <Link
              href={hotelHref(ctx, hurl, "/rooms-category")}
              className="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-700"
            >
              View All Rooms <ArrowRight className="w-4 h-4" />
            </Link>
          </div>

          {rooms.length > 0 ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {rooms.map((room, idx) => {
                const roomName = room.room_type_name || `Room #${room.fld_id}`;
                const roomImg =
                  resolveImageUrl(
                    room.fld_image,
                    "rooms_img",
                    `/assets/best-rooms/${(idx % 6) + 1}.jpg`
                  ) || "/assets/best-rooms/1.jpg";
                const roomSlug = slugify(roomName);
                const detailHref = hotelHref(ctx, hurl, `/room-detail/${roomSlug}`, { id: room.fld_id });
                // Book Now goes to the hotel's Tariffs (enquiry) page for now.
                const bookHref = hotelHref(ctx, hurl, "/room-tariff");
                const displayPrice = room.fld_cont_sing > 0 ? room.fld_cont_sing : room.fld_rackrate_sing;

                return (
                  <div
                    key={room.fld_id}
                    className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col hover:shadow-md transition"
                  >
                    <Link href={detailHref} className="block aspect-[16/10] bg-slate-200 overflow-hidden">
                      <SafeImage
                        src={roomImg}
                        fallback="/assets/best-rooms/1.jpg"
                        alt={`${roomName} of ${hotel.fld_hotelname}`}
                        className="w-full h-full object-cover hover:scale-105 transition duration-300"
                      />
                    </Link>
                    <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                      <div>
                        <div className="flex items-start justify-between gap-2">
                          <h3 className="text-lg font-bold text-slate-900">
                            <Link href={detailHref} className="hover:text-blue-600">
                              {roomName}
                            </Link>
                          </h3>
                          {displayPrice > 0 && (
                            <span className="shrink-0 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                              INR {Number(displayPrice).toLocaleString()}
                            </span>
                          )}
                        </div>
                        <p className="text-xs text-slate-600 mt-2 line-clamp-3">
                          {stripHtml(room.fld_description) ||
                            `Comfortable ${roomName} for up to ${room.fld_maxadult} adults and ${room.fld_maxchild} children.`}
                        </p>
                      </div>
                      <div className="flex items-center gap-2 pt-2 border-t border-slate-100">
                        <Link
                          href={detailHref}
                          className="flex-1 text-center py-2 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold"
                        >
                          Room Details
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
            <div className="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
              Room inventory details are being updated. Please send us an enquiry above for instant rates.
            </div>
          )}
        </div>
      </section>

      {/* Active Deals Strip (if any) */}
      {/* {deals.length > 0 && (
        <section className="py-12 bg-gradient-to-r from-blue-900 to-indigo-900 text-white">
          <div className="max-w-7xl mx-auto px-4 sm:px-6">
            <div className="flex items-center justify-between mb-6">
              <div>
                <span className="text-xs font-bold uppercase tracking-wider text-amber-400">
                  Special Offers
                </span>
                <h2 className="text-2xl font-extrabold mt-1">Exclusive Hotel Deals</h2>
              </div>
              <Link href={hotelHref(ctx, hurl, "/room-tariff")} className="text-xs font-semibold text-amber-300 hover:underline">
                See All Tariffs &rarr;
              </Link>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
              {deals.slice(0, 3).map((d) => (
                <div key={d.fld_id} className="rounded-2xl bg-white/10 border border-white/15 p-5 space-y-3 backdrop-blur">
                  <div className="text-base font-bold">{d.fld_deal_name}</div>
                  {d.room_name && <div className="text-xs text-blue-200">Room: {d.room_name}</div>}
                  <div className="flex items-baseline gap-2">
                    <span className="text-2xl font-extrabold text-amber-400">
                      INR {Number(d.fld_price_deal).toLocaleString()}
                    </span>
                    {d.fld_rackrate_price > d.fld_price_deal && (
                      <span className="text-xs line-through text-slate-300">
                        INR {Number(d.fld_rackrate_price).toLocaleString()}
                      </span>
                    )}
                  </div>
                  <div className="text-xs text-slate-200">
                    Valid: {d.fld_fromdate} to {d.fld_todate}
                  </div>
                  <Link
                    href={hotelHref(ctx, hurl, "/book-now", { deal_id: d.fld_id, room_id: d.fld_roomtype })}
                    className="inline-block px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold"
                  >
                    Book Deal
                  </Link>
                </div>
              ))}
            </div>
          </div>
        </section>
      )} */}

      {/* Packages Section — disabled for now (SHOW_MICROSITE_PACKAGES in lib/features) */}
      {SHOW_MICROSITE_PACKAGES && packages.length > 0 && (
        <section className="py-14 bg-white border-b border-slate-200">
          <div className="max-w-7xl mx-auto px-4 sm:px-6">
            <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
              <div>
                <span className="text-xs font-bold uppercase tracking-wider text-blue-600">
                  Holiday Packages
                </span>
                <h2 className="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">
                  Look Our Best Packages
                </h2>
              </div>
              <Link
                href={hotelHref(ctx, hurl, "/holiday-packages")}
                className="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-600 hover:text-blue-700"
              >
                All Packages <ArrowRight className="w-4 h-4" />
              </Link>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {packages.slice(0, 3).map((pkg, idx) => (
                <PackageTile key={pkg.fld_id} pkg={pkg} idx={idx} hurl={hurl} ctx={ctx} />
              ))}
            </div>
          </div>
        </section>
      )}

      {/* FAQs + Map */}
      <section className="py-14 bg-slate-50">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-8">
          <div className="lg:col-span-7 space-y-5">
            <div>
              <span className="text-xs font-bold uppercase tracking-wider text-blue-600">
                Helpful Answers
              </span>
              <h2 className="text-2xl font-extrabold text-slate-900 mt-1">
                Frequently Asked Questions
              </h2>
            </div>
            <FaqAccordion
              faqs={faqs}
              hotelName={hotel.fld_hotelname}
              cityName={hotel.city_name || "India"}
              address={hotel.fld_address}
              phone={phone}
              amenities={amenities.map((a) => a.fld_name)}
              roomTypes={rooms.map((r) => r.room_type_name || "").filter(Boolean)}
            />
          </div>

          <div className="lg:col-span-5 space-y-5">
            <div>
              <span className="text-xs font-bold uppercase tracking-wider text-blue-600">
                Location
              </span>
              <h2 className="text-2xl font-extrabold text-slate-900 mt-1">
                Find Us on the Map
              </h2>
            </div>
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
