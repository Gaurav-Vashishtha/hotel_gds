import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

const SLUG = "gds_representation_services";

export const generateMetadata = () => gdsPageMetadata(SLUG);

export default function Page() {
  return <GdsPageRenderer slug={SLUG} />;
}
