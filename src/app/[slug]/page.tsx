import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Breadcrumb } from "@/components/breadcrumb";
import { LegacyContent } from "@/components/legacy-content";
import { RoutineSitemapRedirect } from "@/components/routine-sitemap-redirect";
import { RoutineViewer } from "@/components/routine-viewer";
import { getPageDefinition, getStaticContent, staticPages } from "@/lib/pages";

type StaticPageProps = {
  params: Promise<{ slug: string }>;
};

export const dynamicParams = false;

export function generateStaticParams() {
  return staticPages.map(({ slug }) => ({ slug }));
}

export async function generateMetadata({ params }: StaticPageProps): Promise<Metadata> {
  const { slug } = await params;
  const page = getPageDefinition(slug);

  if (!page) {
    return { title: "Page Not Found | Career Institute" };
  }

  return {
    title: `${page.title} | Career Institute`,
    description: page.description,
  };
}

export default async function StaticPage({ params }: StaticPageProps) {
  const { slug } = await params;
  const page = getPageDefinition(slug);

  if (!page) notFound();

  const content = page.renderer === "content"
    ? <LegacyContent html={getStaticContent(page.slug)} />
    : page.renderer === "routine-viewer"
      ? <RoutineViewer />
      : <RoutineSitemapRedirect />;

  return (
    <>
      <Breadcrumb
        parent={page.breadcrumbParent}
        title={page.breadcrumbTitle}
        href={`/${page.slug}/`}
      />
      {content}
    </>
  );
}
