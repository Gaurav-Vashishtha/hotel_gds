import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

const SLUG = "revenue_management_system";

export const generateMetadata = () => gdsPageMetadata(SLUG);

export default function Page() {
  return <GdsPageRenderer slug={SLUG} />;
}
