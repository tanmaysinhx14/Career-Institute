const currentSession = () => {
  const year = new Date().getFullYear();
  return `${year}-${String((year + 1) % 100).padStart(2, "0")}`;
};

const daysSinceLastUpdate = () => {
  const now = new Date();
  const today = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
  const updated = Date.UTC(2026, 7, 1);
  return String(Math.floor((today - updated) / 86_400_000));
};

export function LegacyContent({ html }: { html: string }) {
  const content = html
    .replaceAll("[[CURRENT_SESSION]]", currentSession())
    .replaceAll("[[YEARS_SINCE_1995]]", String(new Date().getFullYear() - 1995))
    .replaceAll("[[DAYS_SINCE_2026_08_01]]", daysSinceLastUpdate());
  const legacyFooter = content.match(/<footer\b(?=[^>]*\bclass=["'][^"']*\bpy-md-7\b[^"']*["'])[^>]*>[\s\S]*?<\/footer>/i)?.[0];
  const mainContent = legacyFooter ? content.replace(legacyFooter, "") : content;

  return (
    <>
      <main className="legacy-page-content" dangerouslySetInnerHTML={{ __html: mainContent }} />
      {legacyFooter ? <div dangerouslySetInnerHTML={{ __html: legacyFooter }} /> : null}
    </>
  );
}
