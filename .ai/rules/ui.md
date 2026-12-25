---
paths:
    - 'resources/js/components/ui/**'
---

# Ui

## Custom shadcn-style UI primitives

UI primitives are our own components modeled on shadcn/ui: variant maps + `cn()` from `@/lib/utils`, Tailwind v4 with CSS-variable theme tokens (background, foreground, primary, muted, destructive, border, ring), accessible (labels, focus rings, ARIA), and pass through `className` and refs. Reuse existing primitives before creating new ones; no third-party component libraries without approval.
