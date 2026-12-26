---
paths:
    - '**'
---

# General

## Read the project brief and respect v1 scope

This is a mini e-commerce app (storefront + /admin). Read docs/project-brief.md before planning a feature. Stay within v1 scope; non-goals (real payments, multi-vendor, multi-currency, coupons, reviews, wishlists) need explicit approval. Do not add Composer/npm dependencies without approval.

## No deprecated functions, methods or libraries

Never use functions, methods, classes, props, config options or packages that are deprecated or abandoned in the installed version (PHP, Laravel, Inertia, React, Tailwind, browser APIs). Check the current docs when unsure and use the documented replacement. When touching code that uses a deprecated API, replace it. Do not silence deprecation warnings.

## No slop comments

Comment only what the code cannot say: why something is done, a constraint, or a non-obvious side effect. No comments that restate the code or the name, narrate steps or edits ("now we...", "added for...", "updated to..."), mark sections with banners, keep commented-out code, or pad with filler. Prefer a clearer name over a comment. PHPDoc stays for types PHP cannot express and for a short summary in the style of sibling files.
