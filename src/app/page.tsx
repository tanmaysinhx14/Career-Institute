import { LegacyContent } from "@/components/legacy-content";
import { getStaticContent } from "@/lib/pages";

export default function HomePage() {
  return <LegacyContent html={getStaticContent("home")} />;
}
