# Career Institute Website

This project is the public Career Institute website. It is a static Next.js and TypeScript site intended for Vercel. The PHP academic ERP is maintained separately in the sibling `Academic-ERP/` project and is not part of this site's build or deployment.

## Project boundary

- This project serves public information pages and local website assets. It does not include ERP authentication, database access, or server-side PHP.
- Next.js exports the site as static files in `out/`; deployment does not need a PHP runtime or Next.js application server.
- The routine viewer is a browser-side feature. Its published batch list and OneDrive embed mappings are maintained in `src/lib/routines.ts`; it does not read the ERP database.
- `/routines/?batch=11-CBSE-Science` opens the selected routine. `/routine-sitemap/?batch=11-CBSE-Science` forwards the query parameters and URL fragment to `/routines/`.

## Requirements and local development

Use Node.js 20.9 or newer and npm.

```powershell
npm ci
npm run dev
```

Open `http://localhost:3000`. The pages are available at their trailing-slash paths, such as `/aboutUs/`, `/routines/`, and `/routine-sitemap/`.

## Commands

| Command | Purpose |
| --- | --- |
| `npm ci` | Install the locked dependencies |
| `npm run dev` | Start the local Next.js development server |
| `npm run build` | Generate the production static export in `out/` |
| `npm run lint` | Run ESLint |

## Page and asset layout

- `src/app/page.tsx` renders the home page.
- `src/app/[slug]/page.tsx` renders the registered static routes. `src/lib/pages.ts` is the route and metadata registry used to generate them.
- Legacy page markup is stored in `src/content/{slug}.html` and rendered by `src/components/legacy-content.tsx`.
- Interactive route renderers are selected from `pages.ts`; the routine viewer and the routine sitemap redirect live in `src/components/` because they read browser URL state.
- `src/lib/routines.ts` contains the supported batches and embed URL mapping.
- `src/components/` contains shared navigation, breadcrumbs, credits, and interactive page components.
- `public/library/` contains the site's local CSS, JavaScript, images, icons, and fonts.

When adding a content page, add its metadata and renderer to `src/lib/pages.ts` and its HTML to `src/content/`. Use a registered interactive renderer when a page needs browser behavior such as reading query parameters.

## Static build and Vercel

The project uses `output: "export"` and `trailingSlash: true` in `next.config.ts`. Run `npm run build`; the deployable static files are written to `out/`. Set this directory as the Vercel project root when the parent workspace is connected, then use `npm ci` for installation and `npm run build` for the build command. If this folder is connected as its own repository, it is already the project root.

Query-driven routine selection and redirects run in the browser after JavaScript loads. Batch mappings are a checked-in static list, so update `src/lib/routines.ts` when a published routine changes.

## Repository history

The current website source contains no ERP PHP files or credential files. Earlier commits in the combined Git history contain a previously tracked `credentials.env`; keep that history private until the old values have been rotated and the history has been purged.
