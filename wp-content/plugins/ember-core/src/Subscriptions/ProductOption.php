<?php
/**
 * "Subscribe & save" on the product page → cart → order → subscription rows.
 *
 * @package Ember\Core
 */

namespace Ember\Core\Subscriptions;

use Ember\Core\Catalog\CoffeeAdmin;
use Ember\Core\Roasting\RoastHooks;
use Ember\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class ProductOption {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'field' ), 20 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'cart_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'price' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'line_meta' ), 10, 3 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'create_subscriptions' ), 20, 3 );
		add_filter( 'woocommerce_checkout_registration_required', array( $this, 'require_account' ) );
	}

	public static function cart_has_subscription(): bool {
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $l ) {
			if ( ! empty( $l['ec_sub'] ) ) {
				return true;
			}
		}
		return false;
	}

	public function field(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! CoffeeAdmin::is_subscribable( $product ) || current_user_can( 'ec_wholesale' ) ) {
			return;
		}
		$pct       = (float) $this->settings->get( 'subscription_discount' );
		$intervals = $this->settings->ints( 'subscription_intervals' );
		$retail    = (float) wc_get_price_to_display( $product );
		$saving    = $this->settings->sub_pricing()->yearly_saving( $retail, 2, 5.95 );
		wp_enqueue_script(
			'ember-subscribe',
			EMBER_URL . 'assets/js/subscribe.js',
			array(),
			EMBER_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		?>
		<fieldset class="ec-purchase" data-ec-purchase>
			<legend class="screen-reader-text"><?php esc_html_e( 'Purchase option', 'ember-core' ); ?></legend>
			<label class="ec-purchase__opt">
				<input type="radio" name="ec_purchase" value="once" checked>
				<span><?php esc_html_e( 'One-time purchase', 'ember-core' ); ?></span>
			</label>
			<label class="ec-purchase__opt ec-purchase__opt--sub">
				<input type="radio" name="ec_purchase" value="sub">
				<span>
					<?php /* translators: %s: percent */ echo esc_html( sprintf( __( 'Subscribe & save %s%%', 'ember-core' ), wc_format_localized_decimal( $pct ) ) ); ?>
					<small><?php esc_html_e( 'Free shipping · roasted fresh for every delivery · skip, pause or cancel anytime', 'ember-core' ); ?></small>
				</span>
			</label>
			<div class="ec-purchase__interval" hidden>
				<label for="ec_interval"><?php esc_html_e( 'Deliver every', 'ember-core' ); ?></label>
				<select id="ec_interval" name="ec_interval">
					<?php foreach ( $intervals as $w ) : ?>
						<option value="<?php echo esc_attr( (string) $w ); ?>" <?php selected( 2, $w ); ?>><?php echo esc_html( sprintf( /* translators: %d: weeks */ _n( '%d week', '%d weeks', $w, 'ember-core' ), $w ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( $saving > 0 ) : ?>
					<p class="ec-purchase__saving"><?php echo esc_html( sprintf( /* translators: %s: amount */ __( 'Every 2 weeks saves about %s a year (incl. shipping).', 'ember-core' ), wp_strip_all_tags( wc_price( $saving, array( 'decimals' => 0 ) ) ) ) ); ?></p>
				<?php endif; ?>
			</div>
		</fieldset>
		<?php
	}

	/** @param array<string,mixed> $data */
	public function cart_data( array $data, int $product_id ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- add-to-cart form; values are whitelisted.
		if ( 'sub' !== sanitize_key( wp_unslash( $_POST['ec_purchase'] ?? '' ) ) ) {
			return $data;
		}
		$weeks = absint( $_POST['ec_interval'] ?? 0 );
		// phpcs:enable
		if ( in_array( $weeks, $this->settings->ints( 'subscription_intervals' ), true ) && CoffeeAdmin::is_subscribable( wc_get_product( $product_id ) ) ) {
			$data['ec_sub'] = array( 'weeks' => $weeks );
		}
		return $data;
	}

	public function price( \WC_Cart $cart ): void {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		$pricing = $this->settings->sub_pricing();
		foreach ( $cart->get_cart() as $line ) {
			if ( ! empty( $line['ec_sub'] ) ) {
				$regular = (float) wc_get_product( $line['data']->get_id() )->get_price( 'edit' );
				$line['data']->set_price( $pricing->price( $regular ) );
			}
		}
	}

	public function display( array $display, array $item ): array {
		if ( ! empty( $item['ec_sub'] ) ) {
			/* translators: %d: weeks */
			$display[] = array(
				'name'  => __( 'Subscription', 'ember-core' ),
				'value' => esc_html( sprintf( /* translators: %d: weeks between deliveries */ _n( 'Every %d week', 'Every %d weeks', $item['ec_sub']['weeks'], 'ember-core' ), $item['ec_sub']['weeks'] ) ),
			);
		}
		return $display;
	}

	public function line_meta( \WC_Order_Item_Product $item, string $key, array $values ): void {
		if ( ! empty( $values['ec_sub'] ) ) {
			$item->add_meta_data( '_ec_sub_weeks', (int) $values['ec_sub']['weeks'], true );
		}
	}

	public function require_account( bool $required ): bool {
		return $required || self::cart_has_subscription();
	}

	/**
	 * @param int       $order_id
	 * @param array     $posted
	 * @param \WC_Order $order
	 */
	public function create_subscriptions( $order_id, $posted, $order ): void {
		if ( ! $order->get_customer_id() ) {
			return;
		}
		$roast = new \DateTimeImmutable( (string) ( $order->get_meta( RoastHooks::META ) ?: 'today' ), wp_timezone() );
		$repo  = new Repository();
		foreach ( $order->get_items() as $item ) {
			/** @var \WC_Order_Item_Product $item */
			$weeks = (int) $item->get_meta( '_ec_sub_weeks' );
			if ( ! $weeks || $item->get_meta( '_ec_sub_id' ) ) {
				continue;
			}
			$id = $repo->create(
				array(
					'customer_id'     => $order->get_customer_id(),
					'product_id'      => $item->get_product_id(),
					'variation_id'    => $item->get_variation_id(),
					'qty'             => $item->get_quantity(),
					'grind'           => (string) ( $item->get_meta( 'grind' ) ?: 'Whole bean' ),
					'interval_weeks'  => $weeks,
					'next_renewal'    => $this->settings->renewals()->first_renewal( $roast, $weeks )->format( 'Y-m-d' ),
					'parent_order_id' => $order->get_id(),
					'payment_method'  => $order->get_payment_method(),
				)
			);
			$item->update_meta_data( '_ec_sub_id', $id );
			$item->save();
		}
	}
}
