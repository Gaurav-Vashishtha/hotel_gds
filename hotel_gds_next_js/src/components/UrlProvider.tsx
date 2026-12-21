"use client";

import { createContext, useContext } from "react";
import { HostContext, parseHostContext } from "@/lib/urls";

const defaultContext: HostContext = parseHostContext("localhost:3000", "http");

const UrlContext = createContext<HostContext>(defaultContext);

export function UrlProvider({
  value,
  children,
}: {
  value: HostContext;
  children: React.ReactNode;
}) {
  return <UrlContext.Provider value={value}>{children}</UrlContext.Provider>;
}

export function useHostContext(): HostContext {
  return useContext(UrlContext);
}
