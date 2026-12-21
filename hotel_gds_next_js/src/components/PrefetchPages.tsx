"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";

/**
 * After the current page has loaded, quietly fetches the given pages (e.g. the next page of
 * a listing) in the background, so following those links renders immediately.
 */
export default function PrefetchPages({ hrefs }: { hrefs: string[] }) {
  const router = useRouter();
  const key = hrefs.join("|");

  useEffect(() => {
    if (!key) return;
    const run = () => key.split("|").forEach((h) => router.prefetch(h));
    const w = window as Window & { requestIdleCallback?: (cb: () => void) => number };
    if (w.requestIdleCallback) {
      w.requestIdleCallback(run);
    } else {
      const t = setTimeout(run, 800);
      return () => clearTimeout(t);
    }
  }, [key, router]);

  return null;
}
