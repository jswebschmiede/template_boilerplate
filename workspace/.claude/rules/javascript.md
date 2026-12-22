---
paths:
  - "joomla_components/**/*.js"
  - "joomla_components/**/*.ts"
---

# JavaScript

- JSDoc in English on every function and method (`@param`, `@returns`).
- Frontend JS lives under the extension's `src/` and is bundled by Webpack/Babel; `scripts/` holds Node build helpers. After changes, run `pnpm dev:debug` (`template_boilerplate`) or `pnpm dev` (modules) in the extension folder to copy the bundle into `joomla/`; `pnpm build` only writes the release ZIP.
