<?php
namespace Pelican\Admin;

use Pelican\Api\TemplateRegistry;
use Pelican\Core\Input;
use Pelican\Core\Settings;
use Pelican\Frontend\PdfResponse;
use Pelican\Product\ProductProvider;

final class Administration {
	private const PAGE          = 'pelican-pdf-product-sheets';
	private const BRANDING      = 'pelican-pdf-product-sheets-branding';
	private const RESET         = 'pelican_restore_defaults';
	private const ASSET_VERSION = '1.0.0-4';

	private string $screen = '';
	private string $root   = '';
	private string $url    = '';

	public function __construct(
		private readonly Settings $settings,
		private readonly ProductProvider $products,
		private readonly TemplateRegistry $templates
	) {}

	public function register( string $root, string $url ): void {
		$this->root = $root;
		$this->url  = $url;
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'admin_init', $this->register_settings( ... ) );
		add_action( 'admin_enqueue_scripts', $this->enqueue( ... ) );
		add_action( 'admin_post_' . self::RESET, $this->reset( ... ) );
		add_filter( 'option_page_capability_' . self::PAGE, static fn () => 'manage_woocommerce' );
		add_filter( 'option_page_capability_' . self::BRANDING, static fn () => 'manage_woocommerce' );
		add_filter(
			'allowed_options',
			static function ( array $groups ): array {
				// Branding submits only Pelican's option. Add-on settings belong to General.
				$groups[ self::BRANDING ] = array( Settings::OPTION );
				return $groups;
			}
		);
	}

	public function menu(): void {
		$screen       = add_submenu_page(
			'woocommerce',
			__( 'Pelican Product Sheets', 'pelican-pdf-product-sheets' ),
			__( 'Product Sheets', 'pelican-pdf-product-sheets' ),
			'manage_woocommerce',
			self::PAGE,
			$this->page( ... )
		);
		$this->screen = is_string( $screen ) ? $screen : '';
	}

	public function enqueue( string $hook ): void {
		if ( $hook !== $this->screen || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$section = $this->section();
		wp_enqueue_style( self::PAGE . '-admin', $this->url . 'assets/css/admin.css', array(), self::ASSET_VERSION );
		if ( 'branding' === $section && current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		if ( in_array( $section, array( 'branding', 'templates' ), true ) ) {
			wp_enqueue_script( self::PAGE . '-admin', $this->url . 'assets/js/admin.js', array(), self::ASSET_VERSION, true );
		}
	}

	public function register_settings(): void {
		register_setting(
			self::PAGE,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'default'           => Settings::defaults(),
				'sanitize_callback' => $this->settings->save_input( ... ),
			)
		);
		do_action( 'pelican_register_admin_sections', self::PAGE );
	}

	public function reset(): void {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Accept only the exact server method.
		if ( ! current_user_can( 'manage_woocommerce' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'You cannot restore these settings.', 'pelican-pdf-product-sheets' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::RESET );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Accept only the exact confirmation flag.
		$confirmed = '1' === ( $_POST['pelican_confirm_reset'] ?? '' );
		$result    = $confirmed ? ( $this->settings->reset() ? 'restored' : 'failed' ) : 'confirmation';
		wp_safe_redirect( add_query_arg( 'pelican_reset', $result, $this->section_url( 'general' ) ) );
		exit;
	}

	public function page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$sections = array(
			'general'   => array( __( 'General', 'pelican-pdf-product-sheets' ), 'admin-generic' ),
			'branding'  => array( __( 'Branding', 'pelican-pdf-product-sheets' ), 'art' ),
			'templates' => array( __( 'Templates', 'pelican-pdf-product-sheets' ), 'media-document' ),
			'help'      => array( __( 'Help', 'pelican-pdf-product-sheets' ), 'editor-help' ),
		);
		$section  = $this->section();
		$settings = $this->settings->get();
		$name     = Settings::OPTION;
		?>
		<div class="wrap pelican-admin">
			<header class="pelican-header">
				<span class="pelican-mark dashicons dashicons-media-document" aria-hidden="true"></span>
				<div>
					<h1><?php esc_html_e( 'Pelican Product Sheets', 'pelican-pdf-product-sheets' ); ?></h1>
					<p><?php esc_html_e( 'Configure the PDFs customers download from your store.', 'pelican-pdf-product-sheets' ); ?></p>
				</div>
			</header>
			<?php settings_errors(); ?>
			<div class="pelican-layout">
				<nav class="pelican-nav" aria-label="<?php esc_attr_e( 'Product sheet settings', 'pelican-pdf-product-sheets' ); ?>">
					<?php foreach ( $sections as $slug => list( $label, $icon ) ) : ?>
						<a href="<?php echo esc_url( $this->section_url( $slug ) ); ?>" <?php echo $slug === $section ? 'aria-current="page"' : ''; ?>>
							<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<div class="pelican-content">
					<?php require $this->root . '/templates/admin/' . $section . '.php'; ?>
				</div>
			</div>
		</div>
		<?php
	}

	private function section(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation does not modify state.
		$value = isset( $_GET['section'] ) && is_string( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		return in_array( $value, array( 'general', 'branding', 'templates', 'help' ), true ) ? $value : 'general';
	}

	private function section_url( string $section ): string {
		return add_query_arg(
			array(
				'page'    => self::PAGE,
				'section' => $section,
			),
			admin_url( 'admin.php' )
		);
	}

	private function reset_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Displays feedback for the completed redirect.
		$status  = isset( $_GET['pelican_reset'] ) && is_string( $_GET['pelican_reset'] ) ? sanitize_key( wp_unslash( $_GET['pelican_reset'] ) ) : '';
		$message = match ( $status ) {
			'restored' => __( 'Default settings restored.', 'pelican-pdf-product-sheets' ),
			'failed' => __( 'Pelican could not restore defaults. Your previous settings were kept.', 'pelican-pdf-product-sheets' ),
			'confirmation' => __( 'Confirm that you want to restore defaults, then try again.', 'pelican-pdf-product-sheets' ),
			default => '',
		};
		if ( '' !== $message ) {
			$class = 'restored' === $status ? 'notice-success' : 'notice-error';
			echo '<div class="notice inline ' . esc_attr( $class ) . '" role="status"><p>' . esc_html( $message ) . '</p></div>';
		}
	}

	private function product_options(): array {
		$options = array();
		foreach ( wc_get_products(
			array(
				'type'    => array( 'simple', 'variable' ),
				'status'  => 'publish',
				'limit'   => 30,
				'return'  => 'ids',
				'orderby' => 'date',
				'order'   => 'DESC',
			)
		) as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$product = $this->products->eligible_product( $id );
			if ( null !== $product ) {
				$options[ $id ] = $product->get_name();
			}
		}
		return $options;
	}

	private function preview_selection( array $templates ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Selection is read-only; the PDF request is signed separately.
		$template = isset( $_GET['template_id'] ) && is_string( $_GET['template_id'] ) ? sanitize_text_field( wp_unslash( $_GET['template_id'] ) ) : 'pelican/classic';
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- Input::id accepts only canonical positive integers.
		$custom_id = Input::id( $_GET['custom_product'] ?? null );
		$id        = $custom_id > 0 ? $custom_id : Input::id( $_GET['product_id'] ?? null );
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput
		$submitted = isset( $_GET['product_id'] ) || isset( $_GET['custom_product'] );
		// phpcs:enable
		$available = isset( $templates[ $template ] );
		$product   = $available && $id > 0 && current_user_can( 'edit_post', $id ) ? $this->products->eligible_product( $id ) : null;
		return array( $available ? $template : 'pelican/classic', $custom_id, $id, $submitted, $product, $available );
	}
}
