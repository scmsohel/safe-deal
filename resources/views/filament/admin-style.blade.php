{{-- Soft colours for every admin page. Plain CSS on Filament's own class names, so no admin theme has to be built. --}}
<style>
    .fi-body { background: linear-gradient(160deg, #ecfdf5 0%, #f0f9ff 45%, #faf5ff 100%) fixed; }
    .dark .fi-body { background: linear-gradient(160deg, #06201a 0%, #0a1622 45%, #17102a 100%) fixed; }

    .fi-topbar { background: linear-gradient(90deg, #065f46, #0f766e); border-bottom: 0; }
    .fi-topbar .fi-logo, .fi-topbar .fi-icon-btn { color: #fff; }

    /* Side menu: each icon has its own colour; the open page is a green pill. */
    .fi-sidebar-item-btn { border-radius: 12px; }
    .fi-sidebar-item:nth-of-type(8n+1) .fi-sidebar-item-icon { color: #059669; }
    .fi-sidebar-item:nth-of-type(8n+2) .fi-sidebar-item-icon { color: #2563eb; }
    .fi-sidebar-item:nth-of-type(8n+3) .fi-sidebar-item-icon { color: #d97706; }
    .fi-sidebar-item:nth-of-type(8n+4) .fi-sidebar-item-icon { color: #7c3aed; }
    .fi-sidebar-item:nth-of-type(8n+5) .fi-sidebar-item-icon { color: #e11d48; }
    .fi-sidebar-item:nth-of-type(8n+6) .fi-sidebar-item-icon { color: #0d9488; }
    .fi-sidebar-item:nth-of-type(8n+7) .fi-sidebar-item-icon { color: #0284c7; }
    .fi-sidebar-item:nth-of-type(8n+8) .fi-sidebar-item-icon { color: #c026d3; }
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: linear-gradient(90deg, rgba(16, 185, 129, .24), rgba(16, 185, 129, .08)); }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: #047857; font-weight: 700; }
    .dark .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: #6ee7b7; }
    .fi-sidebar-group-label { color: #0f766e; font-weight: 700; }
    .dark .fi-sidebar-group-label { color: #5eead4; }

    .fi-header-heading { color: #065f46; }
    .dark .fi-header-heading { color: #a7f3d0; }

    /* Boxes and tables */
    .fi-section, .fi-ta-ctn { border-top: 3px solid rgba(16, 185, 129, .75); }
    .fi-section-header { background: linear-gradient(90deg, rgba(16, 185, 129, .16), rgba(59, 130, 246, .07)); }
    .fi-section:nth-of-type(3n+2) { border-top-color: rgba(59, 130, 246, .75); }
    .fi-section:nth-of-type(3n+2) > .fi-section-header { background: linear-gradient(90deg, rgba(59, 130, 246, .16), rgba(139, 92, 246, .07)); }
    .fi-section:nth-of-type(3n) { border-top-color: rgba(139, 92, 246, .75); }
    .fi-section:nth-of-type(3n) > .fi-section-header { background: linear-gradient(90deg, rgba(139, 92, 246, .16), rgba(244, 63, 94, .07)); }
    .fi-ta-table > thead > tr { background: rgba(16, 185, 129, .14); }
    .fi-ta-row:nth-child(even) { background: rgba(59, 130, 246, .05); }

    /* Headings that have no box around them (dashboard groups): no line, no band. */
    .fi-section.fi-section-not-contained { border-top: 0; }
    .fi-section.fi-section-not-contained > .fi-section-header { background: none; }

    /* Settings, create and edit pages: every field sits in its own box, both boxes of a row the same height. */
    .sd-settings { display: flex; flex-direction: column; gap: 1.5rem; }
    .sd-settings > .fi-btn { align-self: flex-start; min-width: 10rem; }
    :is(.sd-settings, .fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-fo-field { height: 100%; align-content: start; padding: .9rem 1rem 1rem; border: 1px solid rgba(16, 185, 129, .28); border-radius: 14px; background: rgba(16, 185, 129, .06); }
    :is(.sd-settings, .fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-fo-field:focus-within { border-color: #10b981; background: rgba(16, 185, 129, .11); }
    :is(.sd-settings, .fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-fo-field:has(.fi-fo-field) { padding: 0; border: 0; background: none; } /* a list of rows: only the fields inside get boxes */
    :is(.sd-settings, .fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-input-wrp { background-color: #fff; }
    .dark :is(.sd-settings, .fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-input-wrp { background-color: rgba(255, 255, 255, .06); }

    /* Tables: thin lines between the columns. */
    .fi-ta-table > thead > tr > .fi-ta-header-cell:not(:last-child),
    .fi-ta-table > tbody > .fi-ta-row > .fi-ta-cell:not(:last-child) { border-inline-end: 1px solid rgba(16, 185, 129, .2); }
</style>
