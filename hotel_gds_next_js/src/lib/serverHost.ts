import { headers } from "next/headers";
import { HostContext, parseHostContext } from "./urls";

export async function getServerHostContext(): Promise<HostContext> {
  const hdrs = await headers();
  const host = hdrs.get("x-gds-host") || hdrs.get("x-forwarded-host") || hdrs.get("host") || "localhost:3000";
  const proto = hdrs.get("x-gds-proto") || hdrs.get("x-forwarded-proto");
  return parseHostContext(host, proto);
}
