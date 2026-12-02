---
version: 1.0
name: APTIKOM-Directory-Design-System
base_references:
  - awesome-design-md/ibm (structural authority, crisp hairlines, single assertive blue accent)
  - awesome-design-md/cal (generous whitespace, clean cards, tabular data clarity)
  - emil-design-eng (ease-out curves under 250ms, :active press feedback, zero transition:all)
  - web-design-guidelines (WCAG focus-visible rings, semantic controls, tabular-nums)
---

# Smart Member Directory APTIKOM — Design System

## Color Tokens
- `canvas`: `#f8fafc` (Soft institutional slate paper)
- `surface`: `#ffffff` (Crisp card & panel surface)
- `surface-subtle`: `#f1f5f9` (Secondary panel & table header surface)
- `ink`: `#0f172a` (Primary typography)
- `ink-muted`: `#475569` (Secondary descriptions & metadata)
- `ink-subtle`: `#64748b` (Captions & labels)
- `hairline`: `#e2e8f0` (1px borders, zero heavy drop shadows)
- `primary`: `#0f62fe` (Assertive institutional blue for primary CTAs & active filters)
- `primary-hover`: `#0043ce`
- `semantic-verified`: `#15803d` on `#dcfce7` (`VERIFIED` / `ACTIVE`)
- `semantic-pending`: `#b45309` on `#fef3c7` (`PENDING` / `SELF_DECLARED`)
- `semantic-danger`: `#b91c1c` on `#fee2e2` (`REJECTED` / `EXPIRED` / `FAILED`)

## Typography & Rhythm
- **Sans:** `'IBM Plex Sans', system-ui, -apple-system, sans-serif`
- **Monospace:** `'JetBrains Mono', ui-monospace, monospace` (member numbers, codes, tokens, timestamps)
- Numeric columns, IDs, counts, and dates always use `font-variant-numeric: tabular-nums`.
- Headings use `text-wrap: balance`.

## Interaction & Accessibility Rules
1. Only animate compositor properties (`transform`, `opacity`) or explicit border/color transitions (`150ms–200ms cubic-bezier(0.23, 1, 0.32, 1)`). Never `transition: all`.
2. Buttons use `:active { transform: scale(0.97); }` for tactile press feedback.
3. All interactive controls provide visible `:focus-visible` ring (`2px solid #0f62fe`).
4. Respect `@media (prefers-reduced-motion: reduce)` by disabling transitions/transforms.
5. Every form control has an explicit `<label>`, `autocomplete`, and accessible error feedback.
