export function SiteHeader() {
  return (
    <>
      <nav className="navbar navbar-expand-lg bg-white d-none d-lg-flex">
        <div className="container-xl">
          <a className="navbar-brand display-4 me-4" href="/">
            Career Institute
          </a>
          <button
            className="navbar-toggler"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#offcanvasExample"
            aria-controls="offcanvasExample"
          >
            <span className="navbar-toggler-icon"></span>
          </button>
          <div
            className="offcanvas offcanvas-start"
            tabIndex={-1}
            id="offcanvasExample"
            aria-labelledby="offcanvasExampleLabel"
          >
            <div
              className="offcanvas-header px-5 pt-7"
              style={{ paddingBottom: "10px" }}
            >
              <h2 className="offcanvas-title fw-bold" id="offcanvasExampleLabel">
                Explore the Content!
              </h2>
              <button
                type="button"
                className="btn-close"
                data-bs-dismiss="offcanvas"
                aria-label="Close"
              ></button>
            </div>
            <div className="offcanvas-body list-group-item d-flex align-items-center">
              <ul className="navbar-nav me-auto">
                <li className="nav-item py-2 px-lg-4">
                  <a className="nav-link p-0 fw-normal fs-lg" href="/aboutUs/">
                    About Us
                  </a>
                </li>
                <li className="nav-item py-2 px-lg-4">
                  <a className="nav-link p-0 fw-normal fs-lg" href="/ourMission/">
                    Our Mission
                  </a>
                </li>
                <li className="nav-item py-2 px-lg-4">
                  <a className="nav-link p-0 fw-normal fs-lg" href="/courses/">
                    Courses
                  </a>
                </li>
                <li className="d-flex nav-item btn btn-sm btn-primary rounded-pill ms-5 p-0 align-items-center">
                  <a
                    className="nav-link px-2 px-lg-5 fw-normal fs-lg text-white"
                    href="/admissionProcedure/"
                  >
                    Admission Procedure
                  </a>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <nav className="navbar navbar-expand-lg bg-white border-bottom d-flex d-lg-none">
        <div className="container">
          <a className="navbar-brand display-4" href="/">
            Career Institute
          </a>
          <button
            className="navbar-toggler"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#offcanvas_sm"
            aria-controls="offcanvas_sm"
          >
            <span className="navbar-toggler-icon"></span>
          </button>
          <div
            className="offcanvas offcanvas-start"
            tabIndex={-1}
            id="offcanvas_sm"
            aria-labelledby="offcanvasLabel_sm"
          >
            <div className="offcanvas-header px-5 pt-7 pb-2">
              <h2 className="offcanvas-title fw-bold" id="offcanvasLabel_sm">
                Explore the Contents
              </h2>
              <button
                type="button"
                data-bs-dismiss="offcanvas"
                aria-label="Close"
                style={{ background: "transparent", border: "none" }}
              >
                <i className="fa-solid fa-right-to-bracket"></i>
              </button>
            </div>
            <div className="offcanvas-body">
              <ul className="navbar-nav">
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-circle-info col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/aboutUs/">
                    About Us
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-crosshairs col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/ourMission/">
                    Our Mission
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-book-open col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/courses/">
                    Courses
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-message col-2"></i>
                  <a
                    className="nav-link col-10 mt-n3 fs-lg"
                    href="/directorMessage/"
                  >
                    Director&apos;s Message
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-address-card col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/contactUs/">
                    Contact Us
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-arrows-rotate col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/changelogs/">
                    Changelogs
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-file-invoice col-2"></i>
                  <a
                    className="nav-link col-10 mt-n3 fs-lg"
                    href="/terms&Service/"
                  >
                    Terms and Service
                  </a>
                </li>
                <li className="nav-item-responsive row mb-3">
                  <i className="fa-solid fa-map col-2"></i>
                  <a className="nav-link col-10 mt-n3 fs-lg" href="/sitemaps/">
                    Sitemap
                  </a>
                </li>
              </ul>
              <span className="nav-item btn btn-primary mt-5 rounded-pill w-100">
                <a className="nav-link fs-lg text-white" href="/admissionProcedure/">
                  Admission Procedure
                </a>
              </span>
            </div>
          </div>
        </div>
      </nav>
    </>
  );
}
