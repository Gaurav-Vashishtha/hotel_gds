"use client";

import { useMemo } from "react";
import { MapPin } from "lucide-react";
import { cityHref } from "@/lib/urls";
import { useHostContext } from "./UrlProvider";
import SearchSelect, { SearchOption } from "./SearchSelect";

/**
 * "Switch City" dropdown on the city page: popular cities first, then every city (of the country) with hotels.
 * Only names/counts are sent from the server; links are built here so a 2,000-city list stays light.
 */
export default function CitySelect({
  currentName,
  popular,
  cities,
}: {
  currentName: string;
  popular: { name: string; count?: number }[];
  cities: { name: string; count?: number }[];
}) {
  const ctx = useHostContext();
  const options = useMemo<SearchOption[]>(() => {
    const toOption = (c: { name: string; count?: number }, group: string): SearchOption => ({
      name: c.name,
      href: cityHref(ctx, c.name),
      count: c.count,
      group,
    });
    const list = [
      ...popular.map((c) => toOption(c, "Popular cities")),
      ...cities.map((c) => toOption(c, "All cities A–Z")),
    ];
    // the current city is always selectable, even when it is missing from both lists
    if (!list.some((o) => o.href === cityHref(ctx, currentName))) {
      list.unshift(toOption({ name: currentName }, "Popular cities"));
    }
    return list;
  }, [ctx, popular, cities, currentName]);

  return (
    <SearchSelect
      label="Switch City"
      icon={<MapPin />}
      currentHref={cityHref(ctx, currentName)}
      currentName={currentName}
      options={options}
      placeholder="Search city..."
      noun="cities"
    />
  );
}
