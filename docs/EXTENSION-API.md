# Extension API

Draft public contract for Lite 1.0. Compatibility remains provisional before the first public release. Lite owns all types under `Pelican\Api\`. Add-ons use their own PHP namespace and identifier prefix.

## Registration and selection

| WordPress hook | Arguments and behavior |
| --- | --- |
| Action `pelican_register_blocks` | Receives a `BlockRegistry`. Register block definitions with `register(string $type, BlockDefinitionInterface $definition): bool`. |
| Action `pelican_register_templates` | Receives a `TemplateRegistry`. Register with `register(stdClass $definition, string $label): bool`, where the definition follows the [template schema](TEMPLATE-SCHEMA.md). Use a translated plain-text label. |
| Filter `pelican_product_sheet_template_id` | Receives the selected template ID (initially `pelican/classic`) and an authorized `ProductSheetContext`. Return a registered template ID. Runs for storefront downloads only. An invalid or missing choice falls back to Classic. Admin previews use the template selected from the registry and default to Classic. |

Add-ons attach WordPress callbacks from their bootstrap, before `init` priority 20. After runtime checks, Lite registers its built-ins, fires the block action and then the template action. The Classic definition is validated with the same registered-type rules as add-ons. Both registries freeze after registration. Registration runs once per bootstrapped request and a failed prerequisite skips the actions. Template selection runs after authorization and data normalization. Keep callbacks side-effect free beyond registration and avoid other dependency initialization inside a render callback.

Registration returns `false` on invalid definitions, reserved namespaces, duplicate IDs or calls after freeze. The first valid registration wins. A rejected entry never replaces an existing definition. Lite records a safe diagnostic for authorized administrators. Registration takes a snapshot of template data so later mutation of the input object can't alter the registry. Add-ons should handle rejected registrations. Core reserves the `pelican/` prefix.

To assemble a product sheet, register a namespaced definition through the template hook and return its ID from the template selection filter. Each ordered block instance references either a built-in type or a type registered by an add-on. Reuse the built-in types when their data and settings fit. Document-specific page overrides and shared alignment and spacing presets are also available to add-ons. See the [v1 template schema and built-in settings](TEMPLATE-SCHEMA.md).

## Block definition contract

```php
namespace Pelican\Api;

interface BlockDefinitionInterface {
	public function normalize_settings( \stdClass $settings ): \stdClass;

	public function render(
		ProductSheetContext $context,
		\stdClass $settings
	): string;
}
```

Normalization validates settings and returns a JSON-compatible object. Throw `InvalidArgumentException` for invalid settings. Pass fresh normalized data into each render. The context is a read-only value object with getters `product_id(): int` and `data(): array`. Define the following v1 `data()` shape using value copies.

| Keys | Values |
| --- | --- |
| `title`, `price`, `sku`, `url` | Display strings in the store locale where appropriate. Optional empty values use an empty string. `price` is plain text. |
| `description_html` | Sanitized full description, with the short description as a fallback. |
| `short_description_html` | Sanitized summary when the full description is present and distinct. |
| `regular_price` | Formatted regular price for a discounted catalog price, otherwise empty. |
| `store_name` | Public site name as plain text. |
| `attributes` | Ordered list of arrays with string `label` and `value` fields. |
| `dimensions`, `weight` | Formatted strings with WooCommerce units, empty if unset. |
| `store_contact` | Ordered public address, email, phone and legacy contact lines. |
| `store_website`, `store_footer` | Optional public website URL and plain-text closing text. |
| `image_attachment_id`, `logo_attachment_id` | Integer IDs or zero if unset. Bundled blocks render images through the internal media pipeline. |

Disabled product fields use their documented empty values before extension hooks receive the context. Return an HTML fragment using the permitted formatting and link subset, or an empty string when there is no output. Escape plain values at the destination. Lite sanitizes extension fragments and rejects unsupported resource references before handing HTML to the renderer. The v1 extension fragment contract supports text and links. Media-heavy blocks will need a shared asset registration and staging contract. Add-ons must not use product data or template settings to fetch resources or emit file references. Renderers must not emit output directly. Lite maps unexpected render failures to a generic request error.

## Product data, settings and additional document types

| WordPress hook | Arguments and behavior |
| --- | --- |
| Filter `pelican_product_sheet_extra_data` | Receives an empty array and a normalized, eligible `ProductSheetContext`. Return a namespaced map of JSON-compatible additions. Lite exposes the bounded value as `$context->data()['extra']`. Core product fields remain authoritative. |
| Filter `pelican_product_sheet_block_settings` | Receives normalized `stdClass` settings, block type ID, template ID, block instance ID and the product context. Return a settings object for the instance. Lite revalidates it against the schema and block definition before rendering. Normalizers should be idempotent. The renderer applies the separately validated block style; it is not passed to the block or to this settings filter. |
| Action `pelican_register_admin_sections` | Receives the Pelican settings page and option group slug. Use `add_settings_section()` and `add_settings_field()` on that page during the callback. Register separate add-on options with their own sanitizers. The page requires `manage_woocommerce`. |
| Action `pelican_register_document_types` | Receives a `DocumentTypeRegistry` once the template registry is frozen. Register a namespaced type with `register(string $type, callable $generator): bool`. A generator accepts a type-specific request array and returns PDF bytes or null when the document is unavailable. The registry freezes after the action. |

Add-ons can retain the document registry passed to the action and call `generate(string $type, array $request): ?string` from their own authorized entry points. The registry returns null for an unknown type. The Lite routes always dispatch `pelican/product-sheet`. The built-in type expects `product_id` and accepts an optional boolean `preview`. A preview can specify a registered `template_id` and defaults to Classic. The HTTP preview and preview download routes require a nonce bound to the selection and disposition. The registry performs dispatch only. Callers own request authorization and nonce verification. The built-in generator still enforces public product eligibility. Registering another type does not add it to Lite's routes or UI.

## Compatibility and future use

Public contracts are the documented hooks, namespace types and schema. Lite and add-ons can release independently. Pro should declare its Lite dependency and supported version range, check availability after plugin loading, and stay inert with an actionable admin notice when compatibility checks fail. Use a fixture add-on to test both activation orders and version mismatch handling.

After stabilization, preserve hook argument order, signatures, field semantics and registered IDs within a major API version. Add fields and hooks compatibly, document introduction versions, and give deprecated entry points a documented transition with a supported replacement. Tie schema migrations to the schema version rather than the Lite release version. Keep the rendering engine interface an internal replacement seam until a concrete third-party engine use case defines the security and compatibility contract.

The template selection filter is sufficient for future product/category assignment on an eligible single-product sheet. Additional templates and text-oriented blocks use the registries. Later Pro workflows can register separate document generators. A public shared media pipeline can be designed once its requirements are known. Variations, wholesale pricing and quotations will need their own authorization and pricing context. Keep those workflows outside Lite's public single-product download route.

### Public data and rendering

Register only information suitable for public download. The PDF endpoints enforce Pelican's built-in product rules and respect a denial from `woocommerce_product_is_visible`. A visibility callback used for access control should work in an admin-post request without relying on the main storefront query. Preview additionally requires WooCommerce management and per-product edit permissions. Capability and nonce checks for any add-on endpoints are the add-on's responsibility.

Both preview and download dispatch through `pelican/product-sheet`, with the same product provider, template validator, HTML renderer and PDF engine. Preview can select a registered template explicitly. Storefront generation uses `pelican_product_sheet_template_id`. Compare the same template and saved settings when verifying output parity.
