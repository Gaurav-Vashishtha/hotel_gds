import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

const SLUG = "Sabre_Distribution_List";

export const generateMetadata = () => gdsPageMetadata(SLUG);

export default function Page() {
  return <GdsPageRenderer slug={SLUG} />;
}
