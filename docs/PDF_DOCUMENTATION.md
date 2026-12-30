# PDF and Print Documentation

## A. PDF Generation Overview

The application does **not** use a server-side PDF library. It renders a normal authenticated Blade/HTML view and asks the user's browser to print it. The browser's print engine produces the PDF when the user selects a PDF destination such as **Save as PDF**. There is no Dompdf, Snappy, mPDF, TCPDF, or server-side PDF package in `composer.json` or `composer.lock`; the renderer is the browser used by the operator and is not version-pinned by the application.

The print endpoint returns HTML, not an `application/pdf` response. This distinction matters when investigating a PDF that differs between Chrome, Edge, printer drivers, or user print-dialog settings.

## B. Rendering Flow

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant Route as documents.module.print
    participant Controller as DocumentController
    participant DB as MySQL / Eloquent
    participant Blade as print.blade.php
    User->>Browser: Selects an individual document or CR export scope
    Browser->>Route: GET /documents/{type}/{id}/print?scope=all
    Route->>Controller: Authenticated printDocument(...)
    Controller->>DB: Load selected document
    opt CR and scope=all
        Controller->>DB: Query child records for the CR
    end
    Controller->>Blade: Pass type metadata, data, scope, related records
    Blade-->>Browser: Rendered HTML + print.css + print.js
    User->>Browser: Clicks print button / chooses browser print
    Browser-->>User: Print dialog; user selects Save as PDF or a printer
```

The HTML route and Blade template start the process; no Laravel response class converts it to PDF. `resources/js/print.js` only calls `window.print()` when the page's print button is clicked.

## C. PDF-Related Files

| File | Responsibility |
| --- | --- |
| `routes/web.php` | Declares authenticated `GET /documents/{type}/{id}/print` as `documents.module.print`. |
| `app/Http/Controllers/Cmf/DocumentController.php::printDocument()` | Validates type through the catalogue, loads one model record, normalizes its JSON data, and optionally loads CR descendants when `scope=all`. Returns the print Blade view. |
| `app/Services/Cmf/DocumentReferenceService.php::relatedDocuments()` | Queries child document models by `related_document` or JSON `data->nomor_rfc`; its type keys follow configured workflow order. |
| `resources/views/documents/print.blade.php` | Shared HTML print document. Builds one document or a sequence of CR and descendants, then loops through configured sections. |
| `resources/views/documents/partials/print-field.blade.php` | Shared renderer for text/date values, multiline fields, radio/checkbox choices, and dynamic nested tables. |
| `resources/css/print.css` | Dedicated print/layout stylesheet compiled to `public/css/print.css`. Defines page layout, colors, font, margins, table borders, choices, and pagination. |
| `resources/js/print.js` | Attaches the print button to the browser `window.print()` API. Compiled to `public/js/print.js`. |
| `webpack.mix.js` | Compiles the print CSS and JS as separate Mix entries. |
| `public/mix-manifest.json` | Resolves compiled print asset URLs through Laravel's `mix()` helper. |

The print Blade page does not include the authenticated application layout or application CSS. It loads `mix('css/print.css')` and `mix('js/print.js')` only.

## D. Document Template Architecture

All seven documents share `documents/print.blade.php` and `documents/partials/print-field.blade.php`. The type metadata and ordered section/field schemas live in `config/cmf.php`; the print template does not have seven separate Blade templates.

| Type | Code | Configured model/table | Print title source |
| --- | --- | --- | --- |
| Change Request | CR | `ChangeRequest` / `cmf_change_requests` | `FORM PERMINTAAN PERUBAHAN` with the RFC subtitle |
| Change Impact Analysis | CIA | `ImpactAnalysis` / `cmf_impact_analyses` | Uppercase configured document title |
| Form Validation | VLD | `ValidationDocument` / `cmf_validations` | Uppercase configured document title |
| User Acceptance Test | UAT | `UatDocument` / `cmf_uat_documents` | Uppercase configured document title |
| Deployment Plan and Result | DPR | `Deployment` / `cmf_deployments` | Uppercase configured document title |
| Rollback Plan | RB | `RollbackPlan` / `cmf_rollback_plans` | Uppercase configured document title |
| Rollback Completion & Acceptance Certificate | BARB | `RollbackCertificate` / `cmf_rollback_certificates` | Uppercase configured document title |

Document titles are printed above the sheet sections. Section labels, field order, print subheadings, and fixed notes are derived from `config('cmf.documents.<type>.sections')`. The first section starts with a four-cell document-number/document-date row, followed by its fields. Section codes follow the matching Excel sheet, including repeated E/G codes where present.

## E. Data Mapping

`CmfDocument` casts the database JSON `data` column to a PHP array. The controller passes that record to the print view. The partial reads each field with `data_get($printDocument->data, $field['name'])`.

- **Text/date/number:** scalar values are printed in a bordered value cell. Dates are formatted `d/m/Y`; an unparseable date falls back to its stored text.
- **Textarea:** prints the configured field label, optional printable help text, and saved value in a multiline answer box. Form-only placeholders are not printed.
- **Radio:** one stored scalar is compared with the configured option values. The selected option receives a check mark inside round notation; other options show an empty round marker.
- **Checkboxes:** stored arrays are compared against every configured option in a two-column grid. Selected options show a check mark in square notation; others show an empty square marker.
- **Table:** saved rows are used when present; otherwise configured `default_rows` are printed, and when no defaults exist three empty rows are used. Table cell select/options are shown as square choices.
- **Table labels:** the table's configured column headers are the printed headings; the extra input-field title is omitted to avoid duplicate headings.
- **Empty values:** ordinary scalar cells remain empty. Choice fields still show each available option and an empty marker so the form is printable and fillable.
- **Related documents:** each print item uses its own model's `data`; the common `related_document` and configured JSON reference fields are used to locate descendants. No separate header/footer summary is generated for each child.

The template does not query the database from Blade. The controller supplies each document date from saved data (or its creation date when the document-date field is empty) and resolves missing RFC/deployment/rollback reference dates from linked documents.

## F. Layout and Styling

All printable layout rules are in `resources/css/print.css`.

| Setting | Current implementation |
| --- | --- |
| Page | A4 portrait through `@page`. |
| Browser margin | `@page` margin is zero to leave no area for browser-generated date/title/page headers and footers. |
| Document margins | A repeated outer table header/footer spacer reserves 16 mm at both top and bottom on each page. Horizontal content padding is 14 mm on each side. |
| Font | Times New Roman, 12 pt for form content; field help is 11 pt. |
| Main title | Centered, uppercase configured document title; the CR has its original RFC subtitle. |
| Section headers | Preserve configured Excel wording, bold 12 pt, pale green `#d9ead3`; print color adjustment is requested. |
| Tables | Full-width fixed layout; collapsed borders and zero spacing. The number/date row and first-section fields use four columns; later sections use the configured table layout. |
| Borders | Uniform `.75pt solid #222` for form and nested-table cells. The wrapper cell draws the nested-table perimeter; nested edge borders are omitted so the same outer edge is not drawn twice. |
| Multiline answer box | 32 mm minimum height, with configured printable notes above it when present. Placeholders are reserved for form entry and never shown in print. |
| Page breaks | Separate documents start on a new page. Form rows and multiline/table blocks request `break-inside: avoid`; section headers avoid a page break immediately after the heading. |
| Browser header/footer | Print CSS gives Chrome no page-margin area for its own headers/footers. The page frame creates document whitespace inside the page area instead. Print-dialog settings remain browser-controlled. |

The page frame uses an outer table with a repeated `thead` and `tfoot` row. This is intentional: a padding value on one long document element would only protect the start/end of that element, not add equal whitespace to every fragmented printed page.

## G. Border Precision and Nested Tables

There are two table layers: the outer page frame, the main form section table, and in some fields a nested table. `border-collapse: collapse` only resolves edges within a table's own border-collapsing context; it does not merge a parent's `<td>` border with the border of a separate nested table. Previously, the wrapper cell and the nested table both drew full outer borders, which produced visually doubled edges.

The current reusable rules in `print.css`:

1. Set `border-collapse: collapse` and `border-spacing: 0` on the frame and form/nested tables.
2. Use the same `.75pt` line on form and nested table cells.
3. Keep the table-field wrapper cell as the single outer perimeter and remove its padding so the inner grid aligns with it.
4. Remove the nested table's top/left/right/bottom outer cell edges. Keep its internal row and column separators.
5. Keep the field label separator within the wrapper cell.
6. Apply `box-sizing: border-box` to table cells to keep declared widths inclusive of borders and padding.

Do not re-add all four borders to every nested outer cell. If a new wrapper/table layer is introduced, decide which element owns each shared edge and leave the adjacent element's corresponding edge unset. Browser print engines may rasterize collapsed fractional widths differently; `.75pt` is chosen as one consistent PDF-friendly width, not as a guarantee of identical antialiasing on every device.

Page-break rules use browser print CSS (`break-inside` plus the legacy `page-break-inside` alias). Long rows taller than a printable page cannot be kept intact by CSS; reduce their content/height or split them into intentional rows if that case is introduced.

## H. Independent and Combined Exports

- **CR only:** use the CR print URL with `scope=cr` or without `scope=all`.
- **One child document:** open its own detail page and use its print action. The route receives that child's `{type}` and `{id}` and prints only that document.
- **CR plus descendants:** use the CR print URL with `scope=all`. Only when the selected type is `cr` does the controller call `relatedDocuments()`. The view appends available children in configured workflow order, each as a separate printed document.

These routes are authenticated. Route parameters are model IDs. The combined print path starts from the chosen CR ID and resolves children by its document number.

## I. How to Modify Print Templates

| Change | Files to update |
| --- | --- |
| Change a configured title, section, field label, help text, option, default table row, print note, or print subheading | `config/cmf.php` |
| Change section-code mapping or first-section number/date placement | `resources/views/documents/print.blade.php` |
| Change field/choice/table value rendering or placeholder handling | `resources/views/documents/partials/print-field.blade.php` and `resources/views/documents/partials/field.blade.php` |
| Change fonts, colors, page dimensions/margins, cell widths, borders, spacing, or page-break behavior | `resources/css/print.css` |
| Change the toolbar print action | `resources/views/documents/print.blade.php` and `resources/js/print.js` |
| Add a document type | Add a model, a new additive migration, catalogue metadata in `config/cmf.php`, and workflow order/references. Generic document routes use the config catalogue. Review dashboard, validation, deletion/reference rules, and print title mapping. |

For a new scalar field, define its stable `name`, `label`, and `type` in the section schema. The form, request validation, detail view, and print partial consume that schema. For a dynamic table, also define `columns` and optional `default_rows`; keep the stored JSON row keys equal to each column's `name`. For options, use `radio` or `checkboxes` with an explicit `options` list. A radio may set `appearance => square` when the form/template requires square marks.

After CSS/template changes, run the existing Mix build and clear/recompile Blade views when needed. Confirm both the screen preview and browser PDF preview; browser print settings can override paper size, scale, margins, and background output.

## J. Troubleshooting

| Symptom | Checks |
| --- | --- |
| Missing field or blank value | Confirm the config field `name` matches the key in document JSON. Check the saved row's `data` JSON and the passed model. |
| Missing CSS or unstyled print | Run `npm run production`; verify `public/css/print.css`, `public/mix-manifest.json`, browser Network response, and CSP console messages. |
| Checkbox/radio mark missing | Confirm the value matches one configured option exactly; test a local font with Unicode check support. The template uses a Unicode check mark and a fixed-width mark span. |
| Double or broken borders | Inspect the nested field HTML. Keep the main wrapper perimeter; do not restore the nested top/edge/bottom borders removed by `print.css`. Check computed border width and collapsed layout in browser dev tools. |
| Misaligned columns | Review the `colgroup` class and widths in `print.blade.php`; percentages must sum to 100%. Avoid adding fractional transforms or separate border rules. |
| Unexpected page break or cut row | Check `break-inside` on form/nested rows and block fields. Very tall rows cannot be kept together if taller than the printable area. Inspect print preview with the actual browser and paper size. |
| Browser date/title/page number appears | The application sets `@page` margin to zero and uses an in-document page frame. Verify the latest `print.css` is loaded, browser page-size/margin overrides are not active, and inspect the browser print preview. Browser-owned print controls cannot be set by `window.print()` JavaScript. |
| Wrong paper size or scale | Set A4 portrait and scale 100%/default in the print dialog; confirm no browser extension overrides the page. |
| Combined output omits child | Check that child `related_document` or `data.nomor_rfc` equals the selected CR's document number and the type is in `config/cmf.php` workflow order. |

Useful checks from the repository root:

```bash
php artisan route:list --path=documents
php artisan view:clear
php artisan view:cache
npm run production
```

The project has no automated PDF regression suite. A browser print preview and a generated sample for every type are needed after changing shared print rules.

## K. Compatibility Notes

Laravel handles routing, sessions, validation, Blade rendering, and Eloquent. PDF conversion itself is delegated to the user's browser, so there is no Composer PDF-library version or server conversion configuration to maintain. `window.print()`, `@page`, table header/footer groups, collapsed table borders, and `break-inside` are browser features; verify them against the supported Chrome/Edge deployment baseline.

The server-side application targets Laravel 8 and PHP 7.4 compatibility. Avoid PHP 8-only syntax in Blade/PHP. MySQL JSON columns and JSON-path query syntax are used by list/reference services. PDF output is generated through the browser's print engine; there is no spreadsheet export service.
