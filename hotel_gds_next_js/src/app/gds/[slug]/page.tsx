import GdsPageRenderer, { gdsPageMetadata } from "@/components/GdsPageRenderer";

/** GDS service pages added in admin "Manage Footer" that have no hand-made route: /gds/<seo-url>. */
type Props = { params: Promise<{ slug: string }> };

export async function generateMetadata({ params }: Props) {
  const { slug } = await params;
  return gdsPageMetadata(decodeURIComponent(slug));
}

export default async function GdsCmsPage({ params }: Props) {
  const { slug } = await params;
  return <GdsPageRenderer slug={decodeURIComponent(slug)} />;
}
