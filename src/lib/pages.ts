import { readFileSync } from "node:fs";
import path from "node:path";

export const staticPages = [
  {
    slug: "aboutUs",
    title: "About Us",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "About Us",
    description: "Learn about Career Institute and its academic support in Patna.",
    renderer: "content",
  },
  {
    slug: "admissionProcedure",
    title: "Admission Procedure",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "Admission Procedure",
    description: "Find out how to contact Career Institute about admissions.",
    renderer: "content",
  },
  {
    slug: "courses",
    title: "Courses",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "Courses",
    description: "Explore the academic courses offered by Career Institute.",
    renderer: "content",
  },
  {
    slug: "contactUs",
    title: "Contact Us",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "Contact Us",
    description: "Contact Career Institute in Kankarbagh, Patna.",
    renderer: "content",
  },
  {
    slug: "ourMission",
    title: "Our Mission",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "Our Mission",
    description: "Read about the goals and teaching approach of Career Institute.",
    renderer: "content",
  },
  {
    slug: "directorMessage",
    title: "Director's Message",
    breadcrumbParent: "Information Pages",
    breadcrumbTitle: "Director's Message",
    description: "A message from the director of Career Institute.",
    renderer: "content",
  },
  {
    slug: "terms&Service",
    title: "Terms & Service",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Terms & Service",
    description: "Terms and service information for Career Institute.",
    renderer: "content",
  },
  {
    slug: "changelogs",
    title: "Changelogs",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Changelogs",
    description: "Website and service update history for Career Institute.",
    renderer: "content",
  },
  {
    slug: "sitemaps",
    title: "Sitemaps",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Sitemaps",
    description: "Browse the public pages on the Career Institute website.",
    renderer: "content",
  },
  {
    slug: "routine-sitemap",
    title: "Routine Sitemap",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Routine Sitemap",
    description: "This route forwards visitors to the static routine viewer.",
    renderer: "routine-sitemap-redirect",
  },
  {
    slug: "routines",
    title: "Routines",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Routines",
    description: "View the published class routines for Career Institute batches.",
    renderer: "routine-viewer",
  },
  {
    slug: "faculties",
    title: "Unavailable",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Unavailable",
    description: "Faculty information is currently unavailable on the website.",
    renderer: "content",
  },
  {
    slug: "unavailable",
    title: "Unavailable",
    breadcrumbParent: "Service Pages",
    breadcrumbTitle: "Unavailable",
    description: "This Career Institute page is currently unavailable.",
    renderer: "content",
  },
] as const;

export type StaticPage = (typeof staticPages)[number];
type ContentPage = Extract<StaticPage, { renderer: "content" }>;

export function getPageDefinition(slug: string) {
  return staticPages.find((page) => page.slug === slug);
}

export function getStaticContent(slug: "home" | ContentPage["slug"]) {
  return readFileSync(path.join(process.cwd(), "src", "content", `${slug}.html`), "utf8");
}
