"use client";

import { useEffect } from "react";

export default function HotelCookieSync({ slug }: { slug?: string | null }) {
  useEffect(() => {
    if (slug && slug.trim() !== "") {
      document.cookie = `gds_active_hotel=${encodeURIComponent(slug)}; path=/; max-age=86400; SameSite=Lax`;
    }
  }, [slug]);

  return null;
}
