"use client";

import { useState } from "react";
import { Map as MapIcon, MapPin, Navigation } from "lucide-react";

interface MapEmbedProps {
  label: string;
  query: string;
  lat?: number | string | null;
  lng?: number | string | null;
}

export default function MapEmbed({ label, query, lat, lng }: MapEmbedProps) {
  const [tab, setTab] = useState<"map" | "directions">("map");
  // The Google map is only requested once the visitor asks for it (click "View on Map"), not on page load.
  const [mapLoaded, setMapLoaded] = useState(false);
  const [origin, setOrigin] = useState("");

  const hasCoords =
    lat !== undefined &&
    lng !== undefined &&
    lat !== null &&
    lng !== null &&
    Number(lat) !== 0 &&
    Number(lng) !== 0;

  const destination = hasCoords ? `${lat},${lng}` : query;
  const embedSrc = `https://maps.google.com/maps?q=${encodeURIComponent(destination)}&z=14&output=embed`;

  function openDirections(mode: "to" | "from") {
    const cleanOrigin = origin.trim();
    const url =
      mode === "to"
        ? `https://www.google.com/maps/dir/?api=1&origin=${encodeURIComponent(cleanOrigin)}&destination=${encodeURIComponent(destination)}`
        : `https://www.google.com/maps/dir/?api=1&origin=${encodeURIComponent(destination)}&destination=${encodeURIComponent(cleanOrigin)}`;
    window.open(url, "_blank", "noopener,noreferrer");
  }

  return (
    <div className="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div className="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
        <div className="flex items-center gap-2 text-sm font-bold text-slate-900">
          <MapPin className="w-4 h-4 text-blue-600" />
          <span>{label}</span>
        </div>
        <div className="flex items-center gap-1.5">
          <button
            type="button"
            onClick={() => {
              setTab("map");
              setMapLoaded(true);
            }}
            className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition ${
              tab === "map"
                ? "bg-blue-600 text-white"
                : "bg-white text-slate-600 border border-slate-200 hover:bg-slate-100"
            }`}
          >
            View Map
          </button>
          <button
            type="button"
            onClick={() => setTab("directions")}
            className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1 ${
              tab === "directions"
                ? "bg-blue-600 text-white"
                : "bg-white text-slate-600 border border-slate-200 hover:bg-slate-100"
            }`}
          >
            <Navigation className="w-3.5 h-3.5" />
            Get Directions
          </button>
        </div>
      </div>

      {tab === "map" && mapLoaded ? (
        <div className="h-[320px] w-full bg-slate-100">
          <iframe
            title={`Map of ${label}`}
            src={embedSrc}
            className="w-full h-full border-0"
            loading="lazy"
            referrerPolicy="no-referrer-when-downgrade"
          />
        </div>
      ) : tab === "map" ? (
        <button
          type="button"
          onClick={() => setMapLoaded(true)}
          className="group relative h-[220px] sm:h-[320px] w-full overflow-hidden bg-gradient-to-br from-blue-50 via-slate-100 to-emerald-50 text-left"
          aria-label={`View ${label} on map`}
        >
          {/* Decorative map-like grid; no network request until clicked */}
          <span
            aria-hidden
            className="absolute inset-0 opacity-60"
            style={{
              backgroundImage:
                "linear-gradient(rgba(148,163,184,0.25) 1px, transparent 1px), linear-gradient(90deg, rgba(148,163,184,0.25) 1px, transparent 1px)",
              backgroundSize: "32px 32px",
            }}
          />
          <span aria-hidden className="absolute left-0 right-0 top-1/2 h-2 -translate-y-6 bg-white/70 rotate-[-8deg]" />
          <span aria-hidden className="absolute top-0 bottom-0 left-1/3 w-2 bg-white/70 rotate-[12deg]" />
          <span className="relative z-10 flex h-full flex-col items-center justify-center gap-3 px-6 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-blue-600 text-white shadow-lg ring-8 ring-blue-600/15 transition group-hover:scale-110">
              <MapPin className="h-6 w-6" />
            </span>
            <span className="max-w-md text-sm font-semibold text-slate-800 line-clamp-2">{query}</span>
            <span className="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-bold text-blue-700 shadow-md border border-blue-100 group-hover:bg-blue-600 group-hover:text-white transition">
              <MapIcon className="h-4 w-4" />
              View on Map
            </span>
          </span>
        </button>
      ) : (
        <div className="p-6 space-y-4">
          <p className="text-sm text-slate-600">
            Enter your starting street, landmark, or city to open driving directions with{" "}
            <strong className="text-slate-900">{label}</strong>.
          </p>
          <input
            type="text"
            value={origin}
            onChange={(e) => setOrigin(e.target.value)}
            placeholder="e.g. Indira Gandhi International Airport, New Delhi"
            className="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 outline-none"
          />
          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              onClick={() => openDirections("to")}
              className="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"
            >
              Directions To Here
            </button>
            <button
              type="button"
              onClick={() => openDirections("from")}
              className="px-4 py-2 rounded-xl border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold"
            >
              Directions From Here
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
