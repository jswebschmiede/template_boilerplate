# Template Boilerplate - Joomla Template

## Description

Template Boilerplate is a base template for Joomla, serving as a starting point for developing custom templates. It provides a pre-configured structure and integrates modern development tools for efficient Joomla template development.

> [!WARNING]
> because this template uses tailwind css, the basic styling of joomla components may be not shown correctly. you have to rewrite the css for the components.
> this is not a production ready template. it is a template for development purposes.

## Features

- Pre-configured Webpack setup for efficient asset management
- Integration of Tailwind CSS for modern, responsive styling
- Automated build processes for development and production
- Progress display during the build process
- Automatic creation of ZIP archives for easy installation
- Automatic copying of files to your Joomla installation
- `theme.json` design tokens injected as `:root` CSS variables for shared styling across modules and components

## Prerequisites

- Node.js (version 21.5.0 or higher)
- pnpm (can be installed globally with `npm install -g pnpm`)
- Composer (for PHP dependencies such as color conversion; `pnpm build` runs it)
- Joomla 5.x or higher (tested with Joomla 5.0)
- PHP 8.3 or higher (tested with PHP 8.3)

## Installation

1. Clone the repository:

    ```
    git clone https://github.com/jswebschmiede/template_boilerplate.git
    ```

2. Navigate to the project directory:

    ```
    cd template_boilerplate
    ```

3. Install dependencies:

    ```
    pnpm install
    composer install
    ```

    `composer install` includes the dev tools PHPCS, PHPCBF and Rector, which linting needs.

## Rename the template

Replace every `boilerplate` placeholder (namespaces, language keys, Webpack paths, package names) with your template slug. Hyphens become underscores (`acme-shop` → `acme_shop`). The slug **is** the Joomla template name — there is no `template_` prefix.

```
pnpm rename -- acmeshop
pnpm rename -- acmeshop --dry-run
```

Language files such as `tpl_template_boilerplate.ini` are renamed to `tpl_acmeshop.ini`. The project folder is not renamed; rename `template_boilerplate` to `acmeshop` afterwards. Names of other repos such as `mod_boilerplate` and `com_boilerplate` are left alone.

## Workspace setup (VS Code and Claude Code)

[`workspace/`](workspace) contains the VS Code settings and the Claude Code setup (`CLAUDE.md`, hooks and rules). Both tools read them from the folder you open, the workspace root (`joomla_dev/` under [Development Mode](#development-mode)), so a script copies them there. Keep this order, because the VS Code paths only match once the folder is renamed:

1. `pnpm rename -- <slug>`
2. Rename the project folder to the slug
3. `pnpm setup:workspace`

```
pnpm setup:workspace
pnpm setup:workspace --dry-run
pnpm setup:workspace --force
```

Existing files are never overwritten; the script skips and lists them. `--force` overwrites them, `--dry-run` only prints what would happen. The script aborts if the template is not in a folder named `joomla_components`.

- Linting needs the Composer dev tools (`composer install`). Without them, the lint hook skips every file.
- The Claude Code hooks need `python3`.
- Formatting PHP on save needs the VS Code extension `valeryanm.vscode-phpsab`.

## theme.json

The goal is that design tokens from the template (colors, typography, containers, …) are available as global CSS custom properties on `:root`. Modules and components can reuse the same variables so frontend styling stays consistent with the active template theme.

### How it works

1. Edit tokens in [`src/theme.json`](src/theme.json) (WordPress-like structure under `settings`).
2. **Frontend (runtime):** [`ThemeHelper`](src/src/Helper/ThemeHelper.php) parses the JSON on each request and injects them via `$wa->addInlineStyle()` in [`logic.php`](src/logic.php). Hex colors are converted to `oklch(…)` with `ozdemirburak/iris`.
3. **Editor (build-time):** [`scripts/theme-json-root.js`](scripts/theme-json-root.js) (PostCSS) reads the same `theme.json` and prepends `:root { --tpl--… }` into `editor.min.css` for TinyMCE’s iframe (and into `blocks-editor.min.css` for the Blocks editor). Colors are converted with `culori` to the same `oklch(L% C H)` shape. Watch mode (`pnpm run dev`) rebuilds editor CSS when `theme.json` changes.
4. Emitted variables use the naming scheme `--tpl--style--global--{category}--{slug}` (e.g. `--tpl--style--global--color--primary`).
5. [`src/media/css/vendor/theme.css`](src/media/css/vendor/theme.css) maps Tailwind `@theme` tokens to those variables with `var(--tpl--style--global--…)` (no hardcoded value fallbacks — values come from PHP or the editor build).

### Usage in modules / components

```css
.my-module {
	color: var(--color-primary);
	/* or the runtime token directly: */
	color: var(--tpl--style--global--color--primary);
	max-width: var(--tpl--style--global--container--content);
}
```

Tailwind utilities such as `bg-primary` / `text-foreground` also resolve through the same tokens when wired in `theme.css`.

### Adding tokens

- Add any scalar under `settings.color`, `settings.typography.*`, or `settings.custom.*` in `theme.json` — the helper maps them dynamically (no PHP allowlist per key).
- For new tokens that should drive Tailwind utilities (`bg-brand`, …), also add a matching entry in `theme.css`.
- **Breakpoints** used by `@variant` / responsive utilities must stay as static lengths in `@theme` (CSS variables are not valid inside `@media`). Runtime `--tpl--…--breakpoint--*` vars are fine for JS or non-media CSS.

### Formats for the Blocks rich text

`theme.json` also lists the formats of the rich text of the Blocks package (`pkg_blocks`) under `blocks.formats` (outside `settings`, so ThemeHelper and `theme-json-root.js` ignore it). They are used when Components → Blocks → Options → „Rich Text“ → „Formats From“ is set to „Template (theme.json)“ and this template is the default site template.

```json
"blocks": {
	"formats": [
		{ "title": "TPL_TEMPLATE_BOILERPLATE_FORMAT_PRIMARY", "class": "has-primary-color", "type": "inline" },
		{ "title": "TPL_TEMPLATE_BOILERPLATE_FORMAT_LEAD", "class": "is-lead", "type": "block" }
	]
}
```

- `type`: `inline` wraps the selected text in `<span class>`, `block` sets the class of the paragraph or heading. `title` is a language key of `tpl_template_boilerplate.ini` (or plain text).
- The classes are defined once in [`src/media/css/vendor/blocks-formats.css`](src/media/css/vendor/blocks-formats.css), using the theme tokens. `app.css` imports it for the site (layer `components`).
- [`src/media/css/blocks-editor.css`](src/media/css/blocks-editor.css) builds `media/css/blocks-editor.min.css`, which the Blocks editor loads in the backend to show the formats. It contains only the format classes and the `:root` tokens (prepended by `theme-json-root.js` as for `editor.css`) — no Tailwind, no preflight, because the editor runs inside the backend, not in an iframe.
- A new format: add it to `blocks.formats`, define the class in `blocks-formats.css`, add the language key.

### Composer / vendor

PHP dependencies are installed into `src/vendor` (`composer.json` → `vendor-dir`). `pnpm build` runs `composer install --no-dev`, so the ZIP contains Iris but not PHPCS, PHPCBF and Rector.

This also removes the dev tools from your `src/vendor`. The next `pnpm dev` or `pnpm dev:debug` restores them if they are missing; without a dev build, run `composer install`.

## Usage

### Development Mode

To work in development mode and benefit from automatic reloading and copying the files to your Joomla installation:

- install the component in Joomla (see Production Mode)
- configure the `webpack.config.js` file with the path to your Joomla installation (default is `../../joomla`)
- folder structure should look like this. You can change the names of the folders, important is only the structur itself.

```
joomla_dev/
    - joomla/
    - joomla_components/
        - template_boilerplate/
```

- start the development server:

```
pnpm run dev
```

### Production Mode

To create a production-ready version of your template:

```
pnpm run build
```

This installs the PHP dependencies without dev tools (see [Composer / vendor](#composer--vendor)), creates an optimized version of the template and packages it into a ZIP file for installation in Joomla. If Composer fails, the build stops.

After installing or updating the template in Joomla, clear `administrator/cache/autoload_psr4.php` (or reinstall) so the template namespace for `ThemeHelper` is registered.

## Contributing

Contributions are welcome! Please create a pull request or open an issue for suggestions and bug reports.

## License

MIT License; see LICENSE.txt
