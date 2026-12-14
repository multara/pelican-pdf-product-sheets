# PDF template schema version 1

Classic and add-on templates use the same schema validator, template registry, block registry and HTML renderer. A template defines a linear print flow. The public extension hooks are documented in the [Extension API](EXTENSION-API.md). The storefront Gutenberg download button has its own metadata.

~~~json
{
  "schemaVersion": 1,
  "id": "studio/compact-sheet",
  "documentType": "pelican/product-sheet",
  "page": {
    "size": "letter",
    "orientation": "portrait",
    "margins": { "vertical": 36, "horizontal": 44 }
  },
  "blocks": [
    { "id": "title", "type": "pelican/product-title" },
    { "id": "hero", "type": "pelican/product-image", "settings": { "size": "standard" }, "style": { "align": "center" } },
    { "id": "specs", "type": "pelican/product-attributes", "settings": { "density": "compact" } },
    { "id": "link", "type": "pelican/product-url" }
  ]
}
~~~

| Field | Rules |
| --- | --- |
| schemaVersion | Required integer with value 1. Unknown versions are rejected. |
| id | Required namespaced template ID such as studio/compact-sheet. Each segment starts with a lowercase ASCII letter and then uses lowercase letters, digits or hyphens. The limit is 80 characters. |
| documentType | Optional. Version 1 accepts pelican/product-sheet only. Omission implies that type and preserves older definitions. |
| page | Optional object. Size accepts a4 or letter. Orientation accepts portrait. Margins accepts vertical (top/bottom) and horizontal (left/right), each an integer from 18 to 90 points. Omitting size or either margin inherits the corresponding store setting. Classic declares portrait and inherits size and both margins. |
| blocks | Required ordered array of 1–50 block objects. The same block type can appear more than once. |
| blocks[].id | Required unique instance ID. It uses one lowercase segment of up to 64 characters, under the identifier rules above. |
| blocks[].type | Required registered type under the same namespaced ID rules as the template ID. The pelican/ namespace is reserved for core. |
| blocks[].settings | Optional JSON object. Omission uses the block's defaults. Each type validates its own keys, types and allowed values. |
| blocks[].style | Optional JSON object of renderer-owned presets. align accepts left, center or right and otherwise inherits catalog text direction and document CSS. spacing accepts none, small, medium or large and adds 0, 6, 12 or 18 points below the block. keepWithNext is a boolean (false by default) that asks the print engine to avoid a break after the block when space allows. |

Unknown keys, explicit nulls in place of objects, unavailable types, duplicate instance IDs, and invalid setting values are rejected. Error paths identify the affected field or setting object. Decode JSON objects as objects, including empty objects. The maximum compact JSON size is 64 KiB and the maximum depth is 12 containers including the root. Display labels come from the registry. Definitions carry declarative data and cannot provide HTML, CSS, executable code, file paths or resource URLs. The renderer applies only the installed stylesheet and known presets.

## Built-in blocks

Every block accepts the common align and spacing presets and keepWithNext flag. The settings below control individual blocks. Booleans require actual JSON booleans and enums are case-sensitive. The first value listed for a preset is its default.

| Type | Supported settings and default | Output when data is unavailable |
| --- | --- | --- |
| pelican/store-logo | size standard (up to 150 × 44 pt) or compact (100 × 28 pt). The media adapter preserves proportions. | Omitted if there is no permitted logo. |
| pelican/store-contact | showStoreName true. Displays the company name or site name, each configured public contact line and the optional website. | Omitted when no display lines remain. |
| pelican/store-footer | Empty settings object. Displays the configured plain text at the end of the sheet. | Omitted when footer text is empty. |
| pelican/product-title | size large (27 pt) or standard (22 pt). | Translated “Product” heading if the title is empty. |
| pelican/product-sku | showLabel true. | Omitted for an empty SKU. |
| pelican/product-price | showRegularPrice true. Shows a regular comparison price for an active sale when available. | Omitted for an empty price. A zero price is displayed. |
| pelican/product-image | size large (up to 400 × 214 pt) or standard (310 × 170 pt). The media adapter preserves proportions. | Omitted if the attachment is missing, inaccessible or unsupported. |
| pelican/product-description | showHeading true, showSummary true. The latter controls a separate summary when the full description exists. A summary used as the only description remains the main body. | Omitted when neither description is available. |
| pelican/product-dimensions | showLabel true. Uses WooCommerce's formatted dimensions. | Omitted when dimensions are unset. |
| pelican/product-weight | showLabel true. Uses WooCommerce's formatted weight. | Omitted when weight is unset. |
| pelican/product-attributes | density comfortable (5 pt vertical cell padding) or compact (3 pt), showHeading true. Column headers repeat when the table continues on another page. | Omitted when there are no visible, nonempty attributes. |
| pelican/product-url | display label (translated “View product”) or address. Both link to the public product URL. | Omitted when no product URL is available. |
| pelican/divider | weight thin (0.5 pt) or strong (1 pt). | Requires no product data. The renderer emits it only between rendered content blocks. |
| pelican/spacer | height 12 pt by default. The other allowed heights are 4, 8, 16, 24 and 32 pt. | Requires no product data. The renderer emits it only between rendered content blocks. |

The legacy pelican/product-measurements type remains registered for older v1 definitions. It accepts showLabel (true by default) and draws dimensions and weight using the same rules as their individual blocks. New templates can choose and order each measurement independently.

Classic keeps headings with the following content, allows long descriptions to flow, and uses bounded specification rows. Table rows cannot split across pages in Dompdf. Content blocks that return an empty fragment occupy no space. Dividers and spacers at the beginning or end of the rendered content are dropped, including when adjacent optional blocks have no data. If no printable block remains, the renderer reports an empty document error before invoking the PDF engine.

When Pro stores custom definitions, validate each definition on load and retain its schema version. Add deterministic migrations when a new version changes existing field meanings. Any builder can emit these same IDs, settings and style presets and submit them to the same validator. New layout regions or document types require an explicit schema contract. Lite registers templates through hooks and ships Classic as its only bundled definition.
