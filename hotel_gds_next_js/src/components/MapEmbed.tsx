"use client";

import { useState } from "react";
import { MapPin, Navigation } from "lucide-react";

interface MapEmbedProps {
  label: string;
  query: string;
  lat?: number | string | null;
  lng?: number | string | null;
}

export default function MapEmbed({ label, query, lat, lng }: MapEmbedProps) {
  const [tab, setTab] = useState<"map" | "directions">("map");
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
            onClick={() => setTab("map")}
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

      {tab === "map" ? (
        <div className="h-[320px] w-full bg-slate-100">
          <iframe
            title={`Map of ${label}`}
            src={embedSrc}
            className="w-full h-full border-0"
            loading="lazy"
            referrerPolicy="no-referrer-when-downgrade"
          />
        </div>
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
