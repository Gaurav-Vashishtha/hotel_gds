export interface HostContext {
  protocol: "http" | "https";
  rootDomain: string;
  port: string;
  subdomain: string | null;
  portalHost: string;
}

const PORTAL_SUBDOMAINS = new Set(["www", "api", "admin"]);

const MICROSITE_CANONICAL_PATHS: Record<string, string> = {
  "/home": "/",
  "/aboutus": "/about-us",
  "/amenities": "/hotel-amenities",
  "/conferencesbanquet": "/conferences-and-banquet",
  "/rooms": "/rooms-category",
  "/tariffs": "/room-tariff",
  "/packages": "/holiday-packages",
  "/photogallery": "/photo-gallery",
  "/contactus": "/contact-us",
  "/attraction": "/city-attractions",
  "/book_now": "/book-now",
  "/room_detail": "/room-detail",
};

export function toSlug(text: string): string {
  return text
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-")
    .replace(/^-+|-+$/g, "");
}

function isIpLiteral(hostname: string): boolean {
  return /^\d{1,3}(\.\d{1,3}){3}$/.test(hostname) || hostname.startsWith("[") || hostname.includes(":");
}

export function parseHostContext(rawHost?: string | null, rawProto?: string | null): HostContext {
  const hostValue = (rawHost || "").split(",")[0].trim().toLowerCase();
  const [rawHostname = "localhost", rawPort = ""] = hostValue.split(":");
  const hostname = rawHostname || "localhost";
  const port = /^\d+$/.test(rawPort) ? rawPort : "";

  const protoCandidate = (rawProto || "").split(",")[0].trim().toLowerCase();
  const isLocal =
    hostname === "localhost" || hostname.endsWith(".localhost") || isIpLiteral(hostname);
  const protocol: "http" | "https" =
    protoCandidate === "http" || protoCandidate === "https"
      ? protoCandidate
      : isLocal
      ? "http"
      : "https";

  const envRoot = (process.env.NEXT_PUBLIC_ROOT_DOMAIN || "").trim().toLowerCase();
  const envPortalHost = (process.env.NEXT_PUBLIC_PORTAL_HOST || "").trim().toLowerCase();
  const portSuffix = port ? `:${port}` : "";

  if (hostname === "localhost" || hostname.endsWith(".localhost") || isIpLiteral(hostname)) {
    const sub =
      hostname.endsWith(".localhost")
        ? hostname.slice(0, -".localhost".length)
        : null;
    const cleanSub = sub && !PORTAL_SUBDOMAINS.has(sub) ? sub : null;
    return {
      protocol,
      rootDomain: "localhost",
      port,
      subdomain: cleanSub,
      portalHost: `localhost${portSuffix}`,
    };
  }

  if (envRoot && (hostname === envRoot || hostname.endsWith(`.${envRoot}`))) {
    const sub =
      hostname === envRoot ? null : hostname.slice(0, -(envRoot.length + 1));
    const cleanSub = sub && !PORTAL_SUBDOMAINS.has(sub) ? sub : null;
    return {
      protocol,
      rootDomain: envRoot,
      port,
      subdomain: cleanSub,
      portalHost: envPortalHost || `www.${envRoot}${portSuffix}`,
    };
  }

  const parts = hostname.split(".").filter(Boolean);
  if (parts.length >= 3) {
    const first = parts[0];
    const rootDomain = parts.slice(1).join(".");
    const cleanSub = first && !PORTAL_SUBDOMAINS.has(first) ? first : null;
    return {
      protocol,
      rootDomain,
      port,
      subdomain: cleanSub,
      portalHost: envPortalHost || `www.${rootDomain}${portSuffix}`,
    };
  }

  const rootDomain = hostname || "hotelsgds.com";
  return {
    protocol,
    rootDomain,
    port,
    subdomain: null,
    portalHost:
      envPortalHost ||
      (rootDomain === "hotelsgds.com" ? `www.hotelsgds.com${portSuffix}` : `${rootDomain}${portSuffix}`),
  };
}

function buildQuery(query?: Record<string, string | number | undefined>): string {
  if (!query) return "";
  const params = new URLSearchParams();
  for (const [k, v] of Object.entries(query)) {
    if (v !== undefined && v !== null && String(v) !== "") {
      params.set(k, String(v));
    }
  }
  const s = params.toString();
  return s ? `?${s}` : "";
}

export function normalizePath(path: string): string {
  if (!path || path === "/") return "/";
  return path.startsWith("/") ? path : `/${path}`;
}

export function canonicalMicrositePath(page: string): string {
  const clean = normalizePath(page);
  return MICROSITE_CANONICAL_PATHS[clean] || clean;
}

export function subdomainOrigin(ctx: HostContext, subdomain: string): string {
  const cleanSub = toSlug(subdomain);
  const portSuffix = ctx.port ? `:${ctx.port}` : "";
  return `${ctx.protocol}://${cleanSub}.${ctx.rootDomain}${portSuffix}`;
}

export function portalOrigin(ctx: HostContext): string {
  return `${ctx.protocol}://${ctx.portalHost}`;
}

export function portalHref(
  ctx: HostContext,
  path = "/",
  query?: Record<string, string | number | undefined>
): string {
  const cleanPath = normalizePath(path);
  const qs = buildQuery(query);
  if (!ctx.subdomain) {
    return `${cleanPath}${qs}`;
  }
  return `${portalOrigin(ctx)}${cleanPath}${qs}`;
}

export function subdomainHref(
  ctx: HostContext,
  subdomain: string,
  path = "/",
  query?: Record<string, string | number | undefined>
): string {
  const cleanSub = toSlug(subdomain);
  const cleanPath = normalizePath(path);
  const qs = buildQuery(query);
  if (!cleanSub) {
    return portalHref(ctx, cleanPath, query);
  }
  if (ctx.subdomain === cleanSub) {
    return `${cleanPath}${qs}`;
  }
  return `${subdomainOrigin(ctx, cleanSub)}${cleanPath}${qs}`;
}

export function countryHref(ctx: HostContext, countryName: string): string {
  return subdomainHref(ctx, countryName, "/country");
}

export function stateHref(
  ctx: HostContext,
  stateName: string,
  query?: Record<string, string | number | undefined>
): string {
  return subdomainHref(ctx, stateName, "/state", query);
}

export function cityHref(
  ctx: HostContext,
  cityName: string,
  query?: Record<string, string | number | undefined>
): string {
  return subdomainHref(ctx, cityName, "/city", query);
}

export function locationHref(
  ctx: HostContext,
  cityName: string,
  locationName: string,
  query?: Record<string, string | number | undefined>
): string {
  const locSlug = locationName.toLowerCase() === "others" ? "others" : toSlug(locationName);
  return subdomainHref(ctx, cityName, `/location/${locSlug}`, query);
}

export function hotelHref(
  ctx: HostContext,
  hotelSlug: string | null | undefined,
  page = "/",
  extraQuery?: Record<string, string | number | undefined>
): string {
  const targetPath = canonicalMicrositePath(page);
  const cleanSlug = hotelSlug ? toSlug(hotelSlug) : "";
  if (cleanSlug) {
    return subdomainHref(ctx, cleanSlug, targetPath, extraQuery);
  }
  if (ctx.subdomain) {
    const qs = buildQuery(extraQuery);
    return `${targetPath}${qs}`;
  }
  const fallbackPath = targetPath === "/" ? "/home" : targetPath;
  const qs = buildQuery(extraQuery);
  return `${fallbackPath}${qs}`;
}

export function canonicalFullUrl(
  ctx: HostContext,
  subdomain: string | null,
  path = "/",
  query?: Record<string, string | number | undefined>
): string {
  const cleanPath = normalizePath(path);
  const qs = buildQuery(query);
  if (subdomain) {
    return `${subdomainOrigin(ctx, subdomain)}${cleanPath}${qs}`;
  }
  return `${portalOrigin(ctx)}${cleanPath}${qs}`;
}
