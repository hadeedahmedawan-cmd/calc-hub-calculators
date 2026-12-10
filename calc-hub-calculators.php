<?php
/**
 * Plugin Name:       CalcHub Embeddable Calculators
 * Plugin URI:        https://calc-hub.xyz/embed
 * Description:       Embed 150+ fast, ad-free, privacy-first calculators and unit converters from CalcHub into any post or page using [calchub tool="loan"].
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Hadeed Ahmed Awan
 * Author URI:        https://calc-hub.xyz/about
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       calc-hub-calculators
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CalcHub_Calc_Plugin {

	public function __construct() {
		add_shortcode( 'calchub', array( $this, 'render_shortcode' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function register_settings() {
		register_setting(
			'calchub_calc_options',
			'calchub_calc_show_credit',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);
	}

	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'tool'   => 'loan',
				'theme'  => 'light',
				'credit' => '',
			),
			$atts,
			'calchub'
		);

		$slug = sanitize_title( $atts['tool'] );
		if ( empty( $slug ) ) {
			return '';
		}

		$theme = ( 'dark' === strtolower( trim( $atts['theme'] ) ) ) ? 'dark' : 'light';

		if ( '' !== $atts['credit'] ) {
			$show_credit = ( 'true' === strtolower( trim( $atts['credit'] ) ) );
		} else {
			$show_credit = (bool) get_option( 'calchub_calc_show_credit', false );
		}

		wp_enqueue_script(
			'calchub-calc-resize',
			plugins_url( 'assets/calchub-resize.js', __FILE__ ),
			array(),
			'1.0.0',
			true
		);

		$wid        = wp_unique_id( 'calchub-' );
		$iframe_url = add_query_arg(
			array(
				'theme' => $theme,
				'wid'   => $wid,
			),
			'https://calc-hub.xyz/embed/' . rawurlencode( $slug )
		);

		$border_color = ( 'dark' === $theme ) ? '#1e293b' : '#e2e8f0';
		$bg_color     = ( 'dark' === $theme ) ? '#0f172a' : '#ffffff';
		$footer_bg    = ( 'dark' === $theme ) ? '#0b1120' : '#f8fafc';
		$footer_text  = ( 'dark' === $theme ) ? '#94a3b8' : '#64748b';

		$label    = ucwords( str_replace( '-', ' ', $slug ) );
		$calc_url = 'https://calc-hub.xyz/c/' . rawurlencode( $slug );

		$html  = '<div style="width:100%;max-width:100%;border:1px solid ' . esc_attr( $border_color ) . ';border-radius:12px;overflow:hidden;background:' . esc_attr( $bg_color ) . ';margin:16px 0;">';
		$html .= '<iframe id="' . esc_attr( $wid ) . '" src="' . esc_url( $iframe_url ) . '" title="' . esc_attr( $label . ' — CalcHub' ) . '" loading="lazy" sandbox="allow-scripts allow-same-origin allow-forms" style="width:100%;height:420px;border:0;display:block;"></iframe>';

		if ( $show_credit ) {
			$html .= '<p style="margin:0;padding:8px 14px;font-size:12px;text-align:right;border-top:1px solid ' . esc_attr( $border_color ) . ';background:' . esc_attr( $footer_bg ) . ';color:' . esc_attr( $footer_text ) . ';">';
			$html .= 'Powered by <a href="' . esc_url( $calc_url ) . '" target="_blank" rel="noopener" style="color:inherit;font-weight:600;text-decoration:none;">' . esc_html( $label ) . ' — CalcHub</a>';
			$html .= '</p>';
		}

		$html .= '</div>';

		return $html;
	}

	public function add_settings_page() {
		add_options_page(
			__( 'CalcHub Calculators', 'calc-hub-calculators' ),
			__( 'CalcHub Calculators', 'calc-hub-calculators' ),
			'manage_options',
			'calc-hub-calculators',
			array( $this, 'render_settings_page' )
		);
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'CalcHub Embeddable Calculators', 'calc-hub-calculators' ); ?></h1>
			<p><?php esc_html_e( 'Add any calculator from CalcHub into a post or page using this shortcode:', 'calc-hub-calculators' ); ?></p>
			<p><code>[calchub tool="loan" theme="light"]</code></p>

			<h2><?php esc_html_e( 'Popular Examples', 'calc-hub-calculators' ); ?></h2>
			<ul>
				<li><code>[calchub tool="mortgage"]</code></li>
				<li><code>[calchub tool="loan"]</code></li>
				<li><code>[calchub tool="bmi"]</code></li>
				<li><code>[calchub tool="compound-interest" theme="dark"]</code></li>
			</ul>
			<p>
				<a href="https://calc-hub.xyz/embed" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Browse all 150+ calculator slugs on CalcHub →', 'calc-hub-calculators' ); ?>
				</a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'calchub_calc_options' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Attribution Link', 'calc-hub-calculators' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="calchub_calc_show_credit" value="1" <?php checked( 1, get_option( 'calchub_calc_show_credit', false ) ); ?> />
								<?php esc_html_e( 'Optional: Show a small "Powered by CalcHub" link below embedded calculators', 'calc-hub-calculators' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}

new CalcHub_Calc_Plugin();
