"use client";

import { useState } from "react";
import { resolveImageUrl } from "@/lib/api";
import { ChevronLeft, ChevronRight, X, ZoomIn } from "lucide-react";
import SafeImage from "@/components/SafeImage";

interface Photo {
  fld_id: number;
  fld_title?: string;
  fld_smimage?: string;
  fld_bigimage?: string;
}

export default function GalleryGrid({
  photos,
  hotelName,
}: {
  photos: Photo[];
  hotelName: string;
}) {
  const [selectedIdx, setSelectedIdx] = useState<number | null>(null);

  if (!photos.length) {
    return (
      <div className="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
        No gallery photos uploaded yet for {hotelName}.
      </div>
    );
  }

  const activePhoto = selectedIdx !== null ? photos[selectedIdx] : null;
  const activeSrc = activePhoto
    ? resolveImageUrl(activePhoto.fld_bigimage || activePhoto.fld_smimage, "photo_gallery/original")
    : null;

  return (
    <>
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        {photos.map((photo, idx) => {
          const src = resolveImageUrl(
            photo.fld_smimage || photo.fld_bigimage,
            "photo_gallery/original",
            `/assets/gallery/${(idx % 8) + 1}.jpg`
          );
          return (
            <button
              key={photo.fld_id}
              type="button"
              onClick={() => setSelectedIdx(idx)}
              className="group relative aspect-[4/3] rounded-2xl overflow-hidden bg-slate-200 border border-slate-200 shadow-sm text-left"
            >
              <SafeImage
                src={src}
                alt={photo.fld_title || hotelName}
                className="w-full h-full object-cover group-hover:scale-105 transition duration-300"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition flex items-end justify-between p-4">
                <span className="text-white text-sm font-semibold truncate">
                  {photo.fld_title || hotelName}
                </span>
                <ZoomIn className="w-5 h-5 text-white shrink-0" />
              </div>
            </button>
          );
        })}
      </div>

      {selectedIdx !== null && activePhoto && activeSrc && (
        <div
          className="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-xs flex items-center justify-center p-4"
          onClick={() => setSelectedIdx(null)}
        >
          <button
            type="button"
            onClick={() => setSelectedIdx(null)}
            className="absolute top-4 right-4 p-2 rounded-full bg-white/10 hover:bg-white/20 text-white"
          >
            <X className="w-6 h-6" />
          </button>

          <button
            type="button"
            onClick={(e) => {
              e.stopPropagation();
              setSelectedIdx((selectedIdx - 1 + photos.length) % photos.length);
            }}
            className="absolute left-4 p-2 rounded-full bg-white/10 hover:bg-white/20 text-white"
          >
            <ChevronLeft className="w-6 h-6" />
          </button>

          <div
            className="max-w-4xl max-h-[85vh] flex flex-col items-center"
            onClick={(e) => e.stopPropagation()}
          >
            <SafeImage
              src={activeSrc}
              loading="eager"
              alt={activePhoto.fld_title || hotelName}
              className="max-h-[75vh] w-auto rounded-xl shadow-2xl object-contain"
            />
            {activePhoto.fld_title && (
              <div className="mt-3 text-sm font-medium text-white">
                {activePhoto.fld_title}
              </div>
            )}
          </div>

          <button
            type="button"
            onClick={(e) => {
              e.stopPropagation();
              setSelectedIdx((selectedIdx + 1) % photos.length);
            }}
            className="absolute right-4 p-2 rounded-full bg-white/10 hover:bg-white/20 text-white"
          >
            <ChevronRight className="w-6 h-6" />
          </button>
        </div>
      )}
    </>
  );
}
