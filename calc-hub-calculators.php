<?php
/**
 * Plugin Name:       CalcHub Calculators
 * Plugin URI:        https://calc-hub.xyz/embed
 * Description:       Embed 158+ fast, privacy-first online calculators and unit converters via Gutenberg block or [calchub] shortcode.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Hadeed Awan
 * Author URI:        https://calc-hub.xyz
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       calc-hub-calculators
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CALCHUB_VERSION', '1.1.0' );

/**
 * Load the bundled list of 158 calculators.
 *
 * @return array
 */
function calchub_get_tools() {
	static $tools = null;

	if ( null === $tools ) {
		$path  = __DIR__ . '/includes/tools-list.php';
		$tools = file_exists( $path ) ? require $path : array();
		if ( ! is_array( $tools ) ) {
			$tools = array();
		}
	}

	return $tools;
}

/**
 * Find a calculator entry by slug (exact first, then case-insensitive).
 *
 * @param string $slug Calculator slug.
 * @return array|null
 */
function calchub_find_tool( $slug ) {
	$slug  = (string) $slug;
	$tools = calchub_get_tools();

	foreach ( $tools as $tool ) {
		if ( isset( $tool['slug'] ) && $tool['slug'] === $slug ) {
			return $tool;
		}
	}

	$lower = strtolower( $slug );
	foreach ( $tools as $tool ) {
		if ( isset( $tool['slug'] ) && strtolower( $tool['slug'] ) === $lower ) {
			return $tool;
		}
	}

	return null;
}

/**
 * Resolve a clean canonical slug and readable title.
 * Preserves mixed-case slugs such as power-dBm.
 *
 * @param string $raw_slug Raw tool attribute.
 * @return array{slug:string,name:string}
 */
function calchub_resolve_tool( $raw_slug ) {
	$clean = preg_replace( '/[^a-zA-Z0-9-]/', '', (string) $raw_slug );
	$clean = trim( (string) $clean, '-' );

	if ( '' === $clean ) {
		$clean = 'loan';
	}

	$found = calchub_find_tool( $clean );
	if ( $found ) {
		return array(
			'slug' => $found['slug'],
			'name' => $found['name'],
		);
	}

	return array(
		'slug' => $clean,
		'name' => ucwords( str_replace( '-', ' ', $clean ) ) . ' Calculator',
	);
}

/**
 * Register scripts and Gutenberg block.
 */
function calchub_init() {
	wp_register_script(
		'calchub-resize',
		plugins_url( 'assets/calchub-resize.js', __FILE__ ),
		array(),
		CALCHUB_VERSION,
		true
	);

	wp_register_script(
		'calchub-block-editor',
		plugins_url( 'assets/block-editor.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		CALCHUB_VERSION,
		true
	);

	if ( is_admin() ) {
		$block_data = array(
			'tools'         => calchub_get_tools(),
			'defaultTheme'  => get_option( 'calchub_default_theme', 'light' ),
			'defaultCredit' => get_option( 'calchub_show_credit', '0' ),
			'embedBaseUrl'  => 'https://calc-hub.xyz/embed/',
			'siteBaseUrl'   => 'https://calc-hub.xyz/c/',
		);

		wp_add_inline_script(
			'calchub-block-editor',
			'window.calcHubBlockData = ' . wp_json_encode( $block_data ) . ';',
			'before'
		);
	}

	if ( function_exists( 'register_block_type' ) ) {
		register_block_type(
			__DIR__,
			array(
				'render_callback' => 'calchub_render_block',
			)
		);
	}
}
add_action( 'init', 'calchub_init' );

/**
 * Shared renderer for both block and shortcode.
 *
 * @param array $atts     Attributes.
 * @param bool  $is_block Whether called from Gutenberg block.
 * @return string
 */
function calchub_render_embed( $atts, $is_block = false ) {
	$default_theme  = get_option( 'calchub_default_theme', 'light' );
	$default_credit = get_option( 'calchub_show_credit', '0' );

	$tool_raw = isset( $atts['tool'] ) ? $atts['tool'] : 'loan';
	$resolved = calchub_resolve_tool( $tool_raw );
	$slug     = $resolved['slug'];
	$label    = $resolved['name'];

	$theme_raw = isset( $atts['theme'] ) ? strtolower( trim( (string) $atts['theme'] ) ) : '';
	if ( 'dark' === $theme_raw || 'light' === $theme_raw ) {
		$theme = $theme_raw;
	} else {
		$theme = ( 'dark' === $default_theme ) ? 'dark' : 'light';
	}

	$credit_raw = isset( $atts['credit'] ) ? strtolower( trim( (string) $atts['credit'] ) ) : '';
	if ( in_array( $credit_raw, array( '1', 'true', 'yes' ), true ) ) {
		$show_credit = true;
	} elseif ( in_array( $credit_raw, array( '0', 'false', 'no' ), true ) ) {
		$show_credit = false;
	} else {
		$show_credit = ( '1' === (string) $default_credit || true === $default_credit );
	}

	wp_enqueue_script( 'calchub-resize' );

	$wid   = wp_unique_id( 'calchub-' );
	$src   = 'https://calc-hub.xyz/embed/' . rawurlencode( $slug ) . '?theme=' . rawurlencode( $theme ) . '&wid=' . rawurlencode( $wid );
	$link  = 'https://calc-hub.xyz/c/' . rawurlencode( $slug );

	if ( $is_block && function_exists( 'get_block_wrapper_attributes' ) ) {
		$wrapper_attrs = get_block_wrapper_attributes( array( 'class' => 'calchub-embed-wrap' ) );
	} else {
		$wrapper_attrs = 'class="calchub-embed-wrap"';
	}

	$html  = '<div ' . $wrapper_attrs . '>';
	$html .= sprintf(
		'<iframe id="%1$s" src="%2$s" title="%3$s" loading="lazy" style="width:100%%;min-height:560px;border:0;border-radius:12px;display:block;" allow="clipboard-write"></iframe>',
		esc_attr( $wid ),
		esc_url( $src ),
		esc_attr( $label )
	);

	if ( $show_credit ) {
		$html .= sprintf(
			'<p class="calchub-credit" style="margin:6px 0 0;font-size:12px;color:#6b7280;">Powered by <a href="%1$s" target="_blank" rel="noopener">%2$s</a> &mdash; CalcHub</p>',
			esc_url( $link ),
			esc_html( $label )
		);
	}

	$html .= '</div>';

	return $html;
}

/**
 * Gutenberg block render callback.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function calchub_render_block( $attributes ) {
	return calchub_render_embed( is_array( $attributes ) ? $attributes : array(), true );
}

/**
 * Shortcode handler: [calchub tool="loan" theme="light" credit=""]
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function calchub_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'tool'   => 'loan',
			'theme'  => '',
			'credit' => '',
		),
		$atts,
		'calchub'
	);

	return calchub_render_embed( $atts, false );
}
add_shortcode( 'calchub', 'calchub_shortcode' );

/**
 * Sanitize theme option.
 *
 * @param mixed $val Input value.
 * @return string
 */
function calchub_sanitize_theme( $val ) {
	return ( 'dark' === $val ) ? 'dark' : 'light';
}

/**
 * Sanitize checkbox option.
 *
 * @param mixed $val Input value.
 * @return string
 */
function calchub_sanitize_checkbox( $val ) {
	return empty( $val ) ? '0' : '1';
}

/**
 * Register settings.
 */
function calchub_register_settings() {
	register_setting(
		'calchub_settings',
		'calchub_default_theme',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'calchub_sanitize_theme',
			'default'           => 'light',
		)
	);

	register_setting(
		'calchub_settings',
		'calchub_show_credit',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'calchub_sanitize_checkbox',
			'default'           => '0',
		)
	);
}
add_action( 'admin_init', 'calchub_register_settings' );

/**
 * Add Settings link on the Installed Plugins row.
 *
 * @param array $links Existing action links.
 * @return array
 */
function calchub_plugin_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=calchub-calculators' ) ) . '">' . esc_html__( 'Settings', 'calc-hub-calculators' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'calchub_plugin_action_links' );

/**
 * Add Settings submenu page.
 */
function calchub_admin_menu() {
	add_options_page(
		__( 'CalcHub Calculators', 'calc-hub-calculators' ),
		__( 'CalcHub Calculators', 'calc-hub-calculators' ),
		'manage_options',
		'calchub-calculators',
		'calchub_settings_page'
	);
}
add_action( 'admin_menu', 'calchub_admin_menu' );

/**
 * Enqueue filter & copy helper JS only on our Settings page.
 *
 * @param string $hook Current admin page hook.
 */
function calchub_admin_enqueue( $hook ) {
	if ( 'settings_page_calchub-calculators' !== $hook ) {
		return;
	}

	wp_register_script( 'calchub-admin-tools', false, array(), CALCHUB_VERSION, true );
	wp_enqueue_script( 'calchub-admin-tools' );

	$js = <<<'JS'
(function () {
	var searchEl = document.getElementById('calchub-admin-search');
	var catEl = document.getElementById('calchub-admin-cat');
	var countEl = document.getElementById('calchub-admin-count');
	var rows = document.querySelectorAll('#calchub-tools-table tbody tr');

	function filterRows() {
		var q = searchEl ? searchEl.value.trim().toLowerCase() : '';
		var cat = catEl ? catEl.value : '';
		var shown = 0;

		for (var i = 0; i < rows.length; i++) {
			var r = rows[i];
			var rCat = r.getAttribute('data-cat') || '';
			var rText = r.getAttribute('data-search') || '';
			var ok = (!cat || rCat === cat) && (!q || rText.indexOf(q) !== -1);
			r.style.display = ok ? '' : 'none';
			if (ok) shown++;
		}

		if (countEl) {
			countEl.textContent = 'Showing ' + shown + ' of ' + rows.length + ' calculators';
		}
	}

	if (searchEl) searchEl.addEventListener('input', filterRows);
	if (catEl) catEl.addEventListener('change', filterRows);

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.calchub-copy-btn');
		if (!btn) return;
		var text = btn.getAttribute('data-copy');
		if (!text) return;

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function () {
				var orig = btn.textContent;
				btn.textContent = 'Copied!';
				setTimeout(function () { btn.textContent = orig; }, 1400);
			});
		} else {
			var tmp = document.createElement('input');
			tmp.value = text;
			document.body.appendChild(tmp);
			tmp.select();
			document.execCommand('copy');
			document.body.removeChild(tmp);
			var orig = btn.textContent;
			btn.textContent = 'Copied!';
			setTimeout(function () { btn.textContent = orig; }, 1400);
		}
	});
})();
JS;

	wp_add_inline_script( 'calchub-admin-tools', $js );
}
add_action( 'admin_enqueue_scripts', 'calchub_admin_enqueue' );

/**
 * Render the Settings & 158 Calculators Directory page.
 */
function calchub_settings_page() {
	$theme      = get_option( 'calchub_default_theme', 'light' );
	$credit     = get_option( 'calchub_show_credit', '0' );
	$tools      = calchub_get_tools();
	$categories = array();

	foreach ( $tools as $t ) {
		if ( ! empty( $t['category'] ) ) {
			$categories[ $t['category'] ] = true;
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'CalcHub Calculators Settings', 'calc-hub-calculators' ); ?></h1>
		<p>
			<?php esc_html_e( 'Insert any calculator using the "CalcHub Calculator" block in the WordPress editor, or paste a shortcode like [calchub tool="loan"] anywhere.', 'calc-hub-calculators' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'calchub_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="calchub_default_theme"><?php esc_html_e( 'Default Theme', 'calc-hub-calculators' ); ?></label>
					</th>
					<td>
						<select id="calchub_default_theme" name="calchub_default_theme">
							<option value="light" <?php selected( $theme, 'light' ); ?>><?php esc_html_e( 'Light', 'calc-hub-calculators' ); ?></option>
							<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php esc_html_e( 'Dark', 'calc-hub-calculators' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Attribution Link', 'calc-hub-calculators' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="calchub_show_credit" value="1" <?php checked( $credit, '1' ); ?> />
							<?php esc_html_e( 'Show subtle "Powered by CalcHub" link below embedded calculators (optional)', 'calc-hub-calculators' ); ?>
						</label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr />

		<h2><?php esc_html_e( 'All 158 Calculators & Shortcodes', 'calc-hub-calculators' ); ?></h2>
		<p>
			<input type="search" id="calchub-admin-search" class="regular-text" placeholder="<?php esc_attr_e( 'Search calculators (e.g. mortgage, bmi, ohm)...', 'calc-hub-calculators' ); ?>" />
			<select id="calchub-admin-cat">
				<option value=""><?php esc_html_e( 'All Categories', 'calc-hub-calculators' ); ?></option>
				<?php foreach ( array_keys( $categories ) as $cat_name ) : ?>
					<option value="<?php echo esc_attr( $cat_name ); ?>"><?php echo esc_html( $cat_name ); ?></option>
				<?php endforeach; ?>
			</select>
			<span id="calchub-admin-count" style="margin-left:10px;color:#646970;">
				<?php
				/* translators: %d: number of calculators */
				echo esc_html( sprintf( __( 'Showing %1$d of %1$d calculators', 'calc-hub-calculators' ), count( $tools ) ) );
				?>
			</span>
		</p>

		<table id="calchub-tools-table" class="widefat striped" style="max-width:1000px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Calculator', 'calc-hub-calculators' ); ?></th>
					<th><?php esc_html_e( 'Category', 'calc-hub-calculators' ); ?></th>
					<th><?php esc_html_e( 'Shortcode', 'calc-hub-calculators' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'calc-hub-calculators' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $tools as $tool ) : ?>
					<?php
					$shortcode_str = '[calchub tool="' . $tool['slug'] . '"]';
					$search_blob   = strtolower( $tool['name'] . ' ' . $tool['slug'] . ' ' . $tool['category'] );
					?>
					<tr data-cat="<?php echo esc_attr( $tool['category'] ); ?>" data-search="<?php echo esc_attr( $search_blob ); ?>">
						<td><strong><?php echo esc_html( $tool['name'] ); ?></strong></td>
						<td><?php echo esc_html( $tool['category'] ); ?></td>
						<td><code><?php echo esc_html( $shortcode_str ); ?></code></td>
						<td>
							<button type="button" class="button button-small calchub-copy-btn" data-copy="<?php echo esc_attr( $shortcode_str ); ?>">
								<?php esc_html_e( 'Copy Shortcode', 'calc-hub-calculators' ); ?>
							</button>
							<a class="button button-small" href="<?php echo esc_url( 'https://calc-hub.xyz/c/' . rawurlencode( $tool['slug'] ) ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'Preview', 'calc-hub-calculators' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
