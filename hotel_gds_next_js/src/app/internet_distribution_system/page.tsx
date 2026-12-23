import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

const SLUG = "internet_distribution_system";

export const generateMetadata = () => gdsPageMetadata(SLUG);

export default function Page() {
  return <GdsPageRenderer slug={SLUG} />;
}
