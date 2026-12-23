import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

const SLUG = "Seamless-Intregration";

export const generateMetadata = () => gdsPageMetadata(SLUG);

export default function Page() {
  return <GdsPageRenderer slug={SLUG} />;
}
