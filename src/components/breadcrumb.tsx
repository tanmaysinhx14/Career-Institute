export function Breadcrumb({
  parent,
  title,
  href,
}: {
  parent: string;
  title: string;
  href: string;
}) {
  return (
    <div className="text-primary-emphasis bg-primary-subtle">
      <div className="container">
        <nav aria-label="breadcrumb">
          <ol className="breadcrumb">
            <li className="breadcrumb-item">
              <a className="text-decoration-none" href="/">
                {parent}
              </a>
            </li>
            <li className="breadcrumb-item active" aria-current="page">
              <a className="text-decoration-none text-primary-subtle" href={href}>
                <span>{title}</span>
              </a>
            </li>
          </ol>
        </nav>
      </div>
    </div>
  );
}
