"use client";

import { ImgHTMLAttributes, useCallback, useState } from "react";

export const DEFAULT_IMAGE = "/assets/default-hotel.svg";

type Props = Omit<ImgHTMLAttributes<HTMLImageElement>, "src"> & {
  src?: string | null;
  /** Shown when `src` is empty or fails to load. */
  fallback?: string;
};

/**
 * <img> that never shows a broken image: an empty or failing source is replaced by
 * `fallback`, and a failing fallback by the default placeholder. Lazy-loads by default.
 */
export default function SafeImage({ src, fallback = DEFAULT_IMAGE, alt = "", loading = "lazy", ...rest }: Props) {
  const wanted = src && src.trim() ? src : fallback;
  // Which source failed and how far we fell back (1 = fallback, 2 = default placeholder).
  const [broken, setBroken] = useState<{ src: string; level: 1 | 2 } | null>(null);

  const level = broken && broken.src === wanted ? broken.level : 0;
  const current = level === 0 ? wanted : level === 1 && fallback !== wanted ? fallback : DEFAULT_IMAGE;

  const markBroken = useCallback(() => {
    setBroken((b) => {
      if (!b || b.src !== wanted) return { src: wanted, level: 1 };
      return b.level === 1 ? { src: wanted, level: 2 } : b;
    });
  }, [wanted]);

  // A server-rendered image can fail before hydration, when onError is not attached yet.
  const checkLoaded = useCallback(
    (img: HTMLImageElement | null) => {
      if (img && img.complete && img.naturalWidth === 0 && current !== DEFAULT_IMAGE) markBroken();
    },
    [current, markBroken]
  );

  return (
    // eslint-disable-next-line @next/next/no-img-element
    <img
      {...rest}
      ref={checkLoaded}
      src={current}
      alt={alt}
      loading={loading}
      decoding="async"
      onError={current !== DEFAULT_IMAGE ? markBroken : undefined}
    />
  );
}
