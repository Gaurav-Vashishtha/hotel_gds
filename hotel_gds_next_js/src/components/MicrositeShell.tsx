"use client";

import Link from "next/link";
import { useState } from "react";
import { GdsHotelBundle, resolveImageUrl } from "@/lib/api";
import { cityHref, countryHref, hotelHref, portalHref } from "@/lib/urls";
import { useHostContext } from "./UrlProvider";
import StarRating from "./StarRating";
import HotelCookieSync from "./HotelCookieSync";
import { SHOW_HOTEL_LOGO } from "@/lib/features";
import { ChevronDown, Globe, Menu, Phone, X } from "lucide-react";

interface MicrositeShellProps {
  bundle: GdsHotelBundle;
  activeNav?: string;
  children: React.ReactNode;
}

export default function MicrositeShell({
  bundle,
  activeNav = "home",
  children,
}: MicrositeShellProps) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [aboutOpen, setAboutOpen] = useState(false);
  const ctx = useHostContext();

  const { hotel, restaurants, banquets, other_hotels } = bundle;
  const hurl = hotel.fld_seourl || String(hotel.fld_id);
  // Restaurants / Conference menu items are shown only when the hotel has records for them.
  const hasRestaurants = Array.isArray(restaurants) && restaurants.length > 0;
  const hasBanquets = Array.isArray(banquets) && banquets.length > 0;

  // External hotel website booking link is no longer used: Book Now / Tariffs go to the hotel's Tariffs (enquiry) page.
  // const bookLink = hotel.fld_website?.trim();
  const phoneNumber = hotel.zone_mobile || hotel.fld_mobile || hotel.fld_phone || "+91 11 65660303";
  const phoneTel = `tel:${phoneNumber.replace(/[^\d+]/g, "")}`;

  const link = (page: string) => hotelHref(ctx, hurl, page);
  const tariffsHref = link("/tariffs");

  return (
    <div className="min-h-screen flex flex-col bg-slate-50 overflow-x-clip">
      <HotelCookieSync slug={hurl} />

      {/* Top strip + header stay pinned together while scrolling (also on mobile). */}
      <div className="sticky top-0 z-40">
      {/* Top strip: only "Asia Hotels and Resorts" (link to the HotelsGDS home page) and the contact number.
          Removed for now: "HotelsGDS.com" label, Destinations, GDS Services and Book Now (Book Now is in the main nav). */}
      <div className="bg-slate-950 text-slate-200 text-xs border-b border-slate-800">
        <div className="max-w-7xl mx-auto px-3 sm:px-6 min-h-10 py-1.5 flex items-center justify-between gap-3">
          <Link
            href={portalHref(ctx, "/")}
            className="font-semibold text-amber-400 hover:text-amber-300 transition flex items-center gap-1.5 min-w-0"
          >
            <Globe className="w-3.5 h-3.5 shrink-0" />
            <span className="truncate">Asia Hotels and Resorts</span>
          </Link>
          <a
            href={phoneTel}
            className="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-blue-600 hover:bg-blue-500 text-white font-semibold transition whitespace-nowrap shrink-0"
            aria-label={`Call ${phoneNumber}`}
          >
            <Phone className="w-3 h-3" />
            <span>{phoneNumber}</span>
          </a>
        </div>
      </div>

      {/* Main Navigation Header */}
      <header className="bg-white/95 backdrop-blur border-b border-slate-200 shadow-xs">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
          <Link href={link("/home")} className="min-w-0">
            <div className="flex items-center gap-3">
              {SHOW_HOTEL_LOGO && hotel.fld_logo && (
                <img
                  src={resolveImageUrl(hotel.fld_logo, "hotel_logo") || ""}
                  alt={hotel.fld_hotelname}
                  className="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0 hidden sm:block"
                  onError={(e) => {
                    (e.currentTarget as HTMLImageElement).style.display = "none";
                  }}
                />
              )}
              <div className="min-w-0">
                <div className="text-lg sm:text-xl font-extrabold text-slate-900 truncate">
                  {hotel.fld_hotelname}
                </div>
                <div className="flex items-center gap-2 text-xs text-slate-500">
                  <StarRating starInfo={hotel.star_info} size={13} />
                  {hotel.city_name && (
                    <span className="truncate">
                      {hotel.city_name}
                      {hotel.state_name ? `, ${hotel.state_name}` : ""}
                    </span>
                  )}
                </div>
              </div>
            </div>
          </Link>

          {/* Desktop Nav */}
          <nav className="hidden lg:flex items-center gap-1 text-sm font-medium text-slate-700">
            <Link
              href={link("/home")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "home" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Home
            </Link>

            <div
              className="relative"
              onMouseEnter={() => setAboutOpen(true)}
              onMouseLeave={() => setAboutOpen(false)}
            >
              <button
                type="button"
                onClick={() => setAboutOpen(!aboutOpen)}
                className={`px-3 py-2 rounded-lg inline-flex items-center gap-1 transition ${
                  ["about", "amenities", "restaurant", "conference", "attraction"].includes(activeNav)
                    ? "bg-blue-50 text-blue-700 font-semibold"
                    : "hover:bg-slate-100"
                }`}
              >
                <span>About Hotel</span>
                <ChevronDown className="w-3.5 h-3.5" />
              </button>
              {aboutOpen && (
                <div className="absolute left-0 top-full pt-1 w-52 z-50">
                  <div className="bg-white rounded-xl border border-slate-200 shadow-xl py-1.5">
                    <Link href={link("/aboutus")} className="block px-4 py-2 text-sm hover:bg-slate-50">
                      About Us
                    </Link>
                    <Link href={link("/amenities")} className="block px-4 py-2 text-sm hover:bg-slate-50">
                      Amenities
                    </Link>
                    {hasRestaurants && (
                      <Link href={link("/restaurant")} className="block px-4 py-2 text-sm hover:bg-slate-50">
                        Restaurants
                      </Link>
                    )}
                    {hasBanquets && (
                      <Link href={link("/conferencesbanquet")} className="block px-4 py-2 text-sm hover:bg-slate-50">
                        Conference
                      </Link>
                    )}
                    {/* Attractions hidden for now:
                    <Link href={link("/attraction")} className="block px-4 py-2 text-sm hover:bg-slate-50">
                      Attractions
                    </Link> */}
                  </div>
                </div>
              )}
            </div>

            <Link
              href={link("/rooms")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "rooms" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Rooms
            </Link>

            <Link
              href={tariffsHref}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "tariffs" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Tariffs
            </Link>

            {/* Packages hidden for now:
            <Link
              href={link("/packages")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "packages" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Packages
            </Link> */}
            <Link
              href={link("/photogallery")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "gallery" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Photos
            </Link>
            <Link
              href={link("/contactus")}
              className={`px-3 py-2 rounded-lg transition ${
                activeNav === "contact" ? "bg-blue-50 text-blue-700 font-semibold" : "hover:bg-slate-100"
              }`}
            >
              Contact Us
            </Link>
            <Link
              href={tariffsHref}
              className="ml-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-xs transition"
            >
              Book Now
            </Link>
          </nav>

          {/* Mobile Hamburger */}
          <button
            type="button"
            onClick={() => setMobileOpen(!mobileOpen)}
            className="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-700"
            aria-label="Toggle Menu"
          >
            {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>

        {/* Mobile Nav Drawer */}
        {mobileOpen && (
          <div className="lg:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1 text-sm">
            <Link href={link("/home")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Home</Link>
            <Link href={link("/aboutus")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">About Us</Link>
            <Link href={link("/amenities")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Amenities</Link>
            {hasRestaurants && (
              <Link href={link("/restaurant")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Restaurants</Link>
            )}
            {hasBanquets && (
              <Link href={link("/conferencesbanquet")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Conference</Link>
            )}
            {/* <Link href={link("/attraction")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Attractions</Link> */}
            <Link href={link("/rooms")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Rooms</Link>
            <Link href={tariffsHref} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Tariffs</Link>
            {/* <Link href={link("/packages")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Packages</Link> */}
            <Link href={link("/photogallery")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Photos</Link>
            <Link href={link("/contactus")} className="block px-3 py-2 rounded-lg hover:bg-slate-100">Contact Us</Link>
            <Link href={tariffsHref} className="block px-3 py-2 rounded-lg bg-blue-600 text-white font-semibold text-center mt-2">
              Book Now
            </Link>
          </div>
        )}
      </header>
      </div>

      <main className="flex-1">{children}</main>

      {/* Footer matching hotel_gds_frontend/includes/footer.php */}
      <footer className="bg-slate-900 text-slate-300 border-t border-slate-800 mt-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
          {/* Column 1: Hotel & Enquiry Address */}
          <div className="space-y-4">
            <div>
              <h2 className="text-xl font-bold text-white">{hotel.fld_hotelname}</h2>
              <p className="text-xs text-slate-400 mt-1">
                Book {hotel.fld_hotelname} in {hotel.city_name || "India"} at the best available price with instant confirmation.
              </p>
            </div>
            <div className="text-sm space-y-1.5">
              <div>
                <span className="text-slate-400">Location: </span>
                <span className="text-slate-200">{hotel.fld_address}</span>
              </div>
            </div>
            <div className="pt-2 border-t border-slate-800 space-y-1.5 text-xs">
              <div className="font-semibold text-amber-400 uppercase tracking-wider">
                For Enquiry and Booking Contact
              </div>
              <div className="text-white font-medium">Asia Hotels and Resorts</div>
              <div className="text-slate-400">
                505, TCW Tower, Sector 19, Dwarka, New Delhi 110075, India
              </div>
              <a
                href={phoneTel}
                className="inline-flex items-center gap-2 mt-1 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 hover:bg-white/10 text-sm font-semibold text-white"
                aria-label={`Call ${phoneNumber}`}
              >
                <Phone className="w-4 h-4 text-amber-400" />
                <span>{phoneNumber}</span>
              </a>
              {/* <div className="pt-2">
                <a
                  href="https://pmny.in/Ira6e34M4vhn"
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-block px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs transition"
                >
                  Pay Now
                </a>
              </div> */}
            </div>
          </div>

          {/* Column 2: Our Other Hotels */}
          <div>
            <h3 className="text-sm font-bold uppercase tracking-wider text-white mb-4">
              Our Other Hotels
            </h3>
            <ul className="space-y-3">
              {other_hotels.map((oh) => {
                const ohSlug = oh.fld_seourl || String(oh.fld_id);
                const logoSrc = SHOW_HOTEL_LOGO ? resolveImageUrl(oh.fld_logo, "hotel_logo") : null;
                return (
                  <li key={oh.fld_id}>
                    <Link
                      href={hotelHref(ctx, ohSlug, "/")}
                      className="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-800/80 transition group"
                    >
                      <div className="w-12 h-10 rounded-lg bg-slate-800 overflow-hidden shrink-0 flex items-center justify-center text-[10px] text-slate-500">
                        {logoSrc ? (
                          <img
                            src={logoSrc}
                            alt={oh.fld_hotelname}
                            className="w-full h-full object-cover"
                            onError={(e) => {
                              (e.currentTarget as HTMLImageElement).style.display = "none";
                            }}
                          />
                        ) : (
                          (oh.fld_hotelname || "").trim().slice(0, 2).toUpperCase() || "—"
                        )}
                      </div>
                      <div className="min-w-0">
                        <div className="text-sm font-semibold text-slate-100 group-hover:text-amber-300 truncate">
                          {oh.fld_hotelname}
                        </div>
                        <div className="text-xs text-slate-400 truncate">
                          {oh.city_name || "India"}
                        </div>
                      </div>
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>

          {/* Column 3: Quick Hotel Links */}
          <div className="space-y-4">
            <h3 className="text-sm font-bold uppercase tracking-wider text-white">
              Quick Hotel Links
            </h3>
            <div className="grid grid-cols-2 gap-2 text-xs">
              <Link href={link("/home")} className="hover:text-amber-300">Hotel Overview</Link>
              <Link href={link("/aboutus")} className="hover:text-amber-300">About Us</Link>
              <Link href={link("/amenities")} className="hover:text-amber-300">Hotel Amenities</Link>
              <Link href={link("/rooms")} className="hover:text-amber-300">Rooms Category</Link>
              <Link href={link("/tariffs")} className="hover:text-amber-300">Room Tariff &amp; Rates</Link>
              <Link href={link("/deals")} className="hover:text-amber-300">Hotel Deals</Link>
              {/* <Link href={link("/packages")} className="hover:text-amber-300">Holiday Packages</Link> */}
              <Link href={link("/photogallery")} className="hover:text-amber-300">Photo Gallery</Link>
              {hasRestaurants && <Link href={link("/restaurant")} className="hover:text-amber-300">Restaurants</Link>}
              {hasBanquets && <Link href={link("/conferencesbanquet")} className="hover:text-amber-300">Conference</Link>}
              <Link href={link("/contactus")} className="hover:text-amber-300">Contact &amp; Map</Link>
              <Link href={link("/query")} className="hover:text-amber-300">Send Enquiry</Link>
            </div>
            <div className="pt-3 border-t border-slate-800 text-xs text-slate-400">
              Explore more hotels in{" "}
              {hotel.city_name && (
                <Link
                  href={cityHref(ctx, hotel.city_name)}
                  className="text-amber-400 hover:underline font-medium"
                >
                  {hotel.city_name}
                </Link>
              )}{" "}
              or{" "}
              <Link href={countryHref(ctx, "India")} className="text-blue-400 hover:underline font-medium">
                All India Destinations
              </Link>
              .
            </div>
          </div>
        </div>

        <div className="border-t border-slate-800 bg-slate-950/70 py-4 px-4 text-center text-xs text-slate-500">
          All trademarks, logos and names are properties of their respective owners. Managed by HotelsGDS.com.
        </div>
      </footer>
    </div>
  );
}
