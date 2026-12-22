---
paths:
  - "joomla_components/**/*.css"
  - "joomla_components/**/*.php"
  - "joomla_components/**/*.html"
---

# Tailwind CSS v4

All styling is Tailwind. Custom classes exist only as `@apply` compositions.

## CSS files

- Set every visual property through `@apply` utilities. Plain CSS declarations are limited to custom properties (`--foo`) and the at-rules `@import`, `@theme`, `@layer`.
- Nest child selectors and pseudo-elements natively (`svg { }`, `&::before`, `&:hover`). Write BEM modifiers as full selectors (`.block--modifier`), since `&--modifier` concatenation is SCSS-only.
- Responsive: `md:` inside `@apply`, or `@variant md`, in place of `@media`.

### v4 syntax

- Bare values where they exist: `z-45`, not `z-[45]`.
- CSS variables with parentheses: `left-(--railx)`, not `left-[var(--railx)]`. Add a type hint when ambiguous: `border-(length:--dot-border)`.
- In `@apply` calc values, write operators without underscores: `top-[calc((var(--a)-var(--b))/2)]`. Underscores for spaces belong only in HTML class attributes.
- `!important` as suffix: `mt-0!`, `lg:mt-0!`.

```css
.scroll-line-pin {
    @apply pointer-events-none absolute z-45 left-(--railx)
        top-[calc((var(--f-header-height)-var(--scroll-line-pin-height))/2)];

    svg {
        @apply block size-full;
    }
}

.scroll-line-pin--footer {
    @apply z-20;
}
```

## PHP/HTML templates

- Layout and appearance via Tailwind utility classes.
- Component classes (`scroll-line`, `btn`) only when defined with `@apply` in CSS.
- `style` attributes carry CSS custom properties only (e.g. `--cl-headline-before`).

```html
<div class="flex mt-8"></div>
<div class="scroll-line" style="--cl-headline-before: 2rem"></div>
```
