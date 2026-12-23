"use client";

import { createContext, useContext } from "react";
import type { SiteMenus } from "@/lib/gdsCms";

const SiteMenuContext = createContext<SiteMenus>({ footer: [], gds: [] });

/** Footer links and GDS sidebar items from admin "Manage Footer", loaded once in the root layout. */
export function SiteMenuProvider({ value, children }: { value: SiteMenus; children: React.ReactNode }) {
  return <SiteMenuContext.Provider value={value}>{children}</SiteMenuContext.Provider>;
}

export function useSiteMenus(): SiteMenus {
  return useContext(SiteMenuContext);
}
