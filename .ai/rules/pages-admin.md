---
paths:
    - 'resources/js/pages/admin/**'
---

# Pages Admin

## Full page for complex forms, side sheet for quick ones

Complex or multi-section create/edit forms get their own full page (e.g. product create and edit). Quick and medium forms open in the side sheet over their list page with `FormSheet` from `@/components/admin/form-sheet` (e.g. category create and edit). Sheet forms keep their own `create`/`edit` routes, which render the list page with the form open, so links, refresh and the back button work. Call `useUnsavedChanges` in sheet forms so that closing asks before losing input.
