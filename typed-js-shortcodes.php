<?php
/**
 * Plugin Name:       Typed.js Shortcodes
 * Plugin URI:        https://mattboldt.com/demos/typed-js/
 * Description:       Animated typing text shortcodes powered by Typed.js. Supports every common demo: basic loop, smart backspace, fade-out, shuffle, input placeholders, HTML strings, pauses, and bulk/terminal style.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Tomasz "Uttanka" Drozdowski
 * License:           GPL-2.0-or-later
 * Text Domain:       typed-js-shortcodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TJS_VERSION', '1.0.0' );
define( 'TJS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TJS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
final class Typed_JS_Shortcodes {

	/** @var bool */
	private static $assets_enqueued = false;

	/** @var int Unique instance counter for element IDs. */
	private static $instance = 0;

	public static function init() {
		add_shortcode( 'typed', array( __CLASS__, 'shortcode' ) );
		// Preset aliases matching Typed.js demo variants.
		add_shortcode( 'typed_basic', array( __CLASS__, 'preset_basic' ) );
		add_shortcode( 'typed_fade', array( __CLASS__, 'preset_fade' ) );
		add_shortcode( 'typed_smart', array( __CLASS__, 'preset_smart' ) );
		add_shortcode( 'typed_shuffle', array( __CLASS__, 'preset_shuffle' ) );
		add_shortcode( 'typed_input', array( __CLASS__, 'preset_input' ) );
		add_shortcode( 'typed_html', array( __CLASS__, 'preset_html' ) );
		add_shortcode( 'typed_pause', array( __CLASS__, 'preset_pause' ) );
		add_shortcode( 'typed_terminal', array( __CLASS__, 'preset_terminal' ) );

		// Optional: enqueue early on singular content that might contain shortcodes.
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register (but do not force-enqueue) scripts and styles.
	 */
	public static function register_assets() {
		wp_register_script(
			'typed-js',
			TJS_URL . 'assets/js/typed.min.js',
			array(),
			TJS_VERSION,
			true
		);
		wp_register_script(
			'typed-js-shortcodes',
			TJS_URL . 'assets/js/init.js',
			array( 'typed-js' ),
			TJS_VERSION,
			true
		);
		wp_register_style(
			'typed-js-shortcodes',
			TJS_URL . 'assets/css/typed.css',
			array(),
			TJS_VERSION
		);
	}

	/**
	 * Ensure assets load only when a shortcode is actually used.
	 */
	private static function enqueue_assets() {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::register_assets();
		wp_enqueue_script( 'typed-js' );
		wp_enqueue_script( 'typed-js-shortcodes' );
		wp_enqueue_style( 'typed-js-shortcodes' );
		self::$assets_enqueued = true;
	}

	/**
	 * Parse a pipe- or comma-separated strings list into an array.
	 * Prefer | as delimiter so commas can appear inside sentences.
	 *
	 * @param string $raw Raw attribute value.
	 * @return string[]
	 */
	private static function parse_strings( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return array( 'Typed.js is awesome.' );
		}
		// Prefer | separator; fall back to comma only if no pipes present.
		$parts = ( false !== strpos( $raw, '|' ) )
			? explode( '|', $raw )
			: explode( ',', $raw );
		$out   = array();
		foreach ( $parts as $p ) {
			$p = trim( $p );
			if ( '' !== $p ) {
				$out[] = $p;
			}
		}
		return $out ? $out : array( 'Typed.js is awesome.' );
	}

	/**
	 * Boolean attribute helper (supports "true"/"false", "1"/"0", "yes"/"no").
	 *
	 * @param mixed $val Attribute value.
	 * @param bool  $default Default.
	 * @return bool
	 */
	private static function bool_attr( $val, $default = false ) {
		if ( null === $val || '' === $val ) {
			return $default;
		}
		return filter_var( $val, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Core shortcode renderer.
	 *
	 * Attributes (all optional except strings in most cases):
	 *   strings          Pipe- or comma-separated list of strings to type.
	 *   type_speed       ms per character while typing (default 50).
	 *   back_speed       ms per character while backspacing (default 30).
	 *   start_delay      ms before typing begins (default 0).
	 *   back_delay       ms pause before backspacing (default 700).
	 *   loop             true/false (default true).
	 *   loop_count       number or "infinite" (default infinite).
	 *   smart_backspace  true/false (default true).
	 *   shuffle          true/false (default false).
	 *   fade_out         true/false — fade instead of backspace (default false).
	 *   fade_out_delay   ms (default 500).
	 *   show_cursor      true/false (default true).
	 *   cursor_char      character (default |).
	 *   content_type     html|null (default html).
	 *   attr             e.g. "placeholder" to type into an attribute.
	 *   tag              wrapper element (default span).
	 *   class            extra CSS class(es).
	 *   id               custom element id.
	 *   style            inline style string.
	 *   placeholder      for input mode: initial placeholder text.
	 *   input_type       text|search|email… when rendering an <input>.
	 *   input_name       name attribute for <input>.
	 *   input_class      classes for <input>.
	 *
	 * Content between shortcode tags can also supply HTML strings
	 * (SEO-friendly stringsElement mode) when attribute strings is empty.
	 *
	 * @param array       $atts    Shortcode attributes.
	 * @param string|null $content Enclosed content.
	 * @return string
	 */
	public static function shortcode( $atts, $content = null ) {
		self::enqueue_assets();
		self::$instance++;

		$atts = shortcode_atts(
			array(
				'strings'         => '',
				'type_speed'      => 50,
				'back_speed'      => 30,
				'start_delay'     => 0,
				'back_delay'      => 700,
				'loop'            => 'true',
				'loop_count'      => 'infinite',
				'smart_backspace' => 'true',
				'shuffle'         => 'false',
				'fade_out'        => 'false',
				'fade_out_delay'  => 500,
				'show_cursor'     => 'true',
				'cursor_char'     => '|',
				'content_type'    => 'html',
				'attr'            => '',
				'tag'             => 'span',
				'class'           => '',
				'id'              => '',
				'style'           => '',
				'placeholder'     => '',
				'input_type'      => 'text',
				'input_name'      => '',
				'input_class'     => '',
			),
			$atts,
			'typed'
		);

		$uid = $atts['id'] ? sanitize_html_class( $atts['id'] ) : 'tjs-' . self::$instance;

		// Build Typed.js options.
		$options = array(
			'typeSpeed'      => max( 0, (int) $atts['type_speed'] ),
			'backSpeed'      => max( 0, (int) $atts['back_speed'] ),
			'startDelay'     => max( 0, (int) $atts['start_delay'] ),
			'backDelay'      => max( 0, (int) $atts['back_delay'] ),
			'loop'           => self::bool_attr( $atts['loop'], true ),
			'smartBackspace' => self::bool_attr( $atts['smart_backspace'], true ),
			'shuffle'        => self::bool_attr( $atts['shuffle'], false ),
			'fadeOut'        => self::bool_attr( $atts['fade_out'], false ),
			'fadeOutDelay'   => max( 0, (int) $atts['fade_out_delay'] ),
			'showCursor'     => self::bool_attr( $atts['show_cursor'], true ),
			'cursorChar'     => (string) $atts['cursor_char'],
			'contentType'    => ( 'null' === $atts['content_type'] || 'text' === $atts['content_type'] ) ? null : 'html',
			'autoInsertCss'  => false, // We ship our own CSS.
		);

		$loop_count = strtolower( trim( (string) $atts['loop_count'] ) );
		if ( 'infinite' === $loop_count || '' === $loop_count ) {
			// Marker string — converted to Infinity in init.js (JSON cannot hold INF).
			$options['loopCount'] = 'infinite';
		} else {
			$options['loopCount'] = max( 1, (int) $loop_count );
		}

		if ( $atts['attr'] ) {
			$options['attr']                 = sanitize_key( $atts['attr'] );
			$options['bindInputFocusEvents'] = true;
			$options['showCursor']           = false; // Cursor inside inputs is odd.
		}

		// SEO-friendly mode: enclosed content becomes stringsElement.
		$content = is_string( $content ) ? trim( $content ) : '';
		$use_strings_element = ( '' === $atts['strings'] && '' !== $content );

		if ( $use_strings_element ) {
			$strings_id                = $uid . '-strings';
			$options['stringsElement'] = '#' . $strings_id;
		} else {
			$options['strings'] = self::parse_strings( $atts['strings'] ?: $content );
		}

		$json = wp_json_encode( $options );

		$classes = trim( 'tjs-typed ' . $atts['class'] );
		$style   = $atts['style'] ? ' style="' . esc_attr( $atts['style'] ) . '"' : '';

		// Input / attribute mode.
		if ( $atts['attr'] || 'input' === strtolower( $atts['tag'] ) ) {
			$input_class = trim( 'tjs-input ' . $atts['input_class'] );
			$name_attr   = $atts['input_name'] ? ' name="' . esc_attr( $atts['input_name'] ) . '"' : '';
			$ph          = $atts['placeholder'] ? ' placeholder="' . esc_attr( $atts['placeholder'] ) . '"' : '';
			$html        = sprintf(
				'<input type="%s" id="%s" class="%s"%s%s data-tjs-options="%s"%s />',
				esc_attr( $atts['input_type'] ),
				esc_attr( $uid ),
				esc_attr( $input_class ),
				$name_attr,
				$ph,
				esc_attr( $json ),
				$style
			);
			return $html;
		}

		$tag = tag_escape( $atts['tag'] );
		if ( ! in_array( $tag, array( 'span', 'div', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'em', 'li' ), true ) ) {
			$tag = 'span';
		}

		$html = '';

		if ( $use_strings_element ) {
			// Hidden source of strings for SEO / no-JS users.
			$html .= '<div id="' . esc_attr( $uid . '-strings' ) . '" class="tjs-strings">'
				. do_shortcode( $content )
				. '</div>';
		}

		$fallback = '';
		if ( ! $use_strings_element && ! empty( $options['strings'][0] ) ) {
			$fallback = ! empty( $options['contentType'] )
				? wp_kses_post( $options['strings'][0] )
				: esc_html( $options['strings'][0] );
			$fallback = '<noscript>' . $fallback . '</noscript>';
		}

		$html .= sprintf(
			'<%1$s id="%2$s" class="%3$s" data-tjs-options="%4$s"%5$s>%6$s</%1$s>',
			$tag,
			esc_attr( $uid ),
			esc_attr( $classes ),
			esc_attr( $json ),
			$style,
			$fallback
		);

		return $html;
	}

	/* ------------------------------------------------------------------ */
	/* Preset shortcodes — one for each classic Typed.js demo instance.   */
	/* ------------------------------------------------------------------ */

	/** Basic looping typewriter. */
	public static function preset_basic( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'    => 'Type your heart out.|with Typed.js.|It is that simple.',
				'type_speed' => 50,
				'back_speed' => 30,
				'loop'       => 'true',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/** Fade out between strings instead of backspacing. */
	public static function preset_fade( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'        => 'Some <i>strings</i> with|Some <strong>HTML</strong>|Chars × &amp; ©',
				'type_speed'     => 40,
				'back_speed'     => 0,
				'fade_out'       => 'true',
				'fade_out_delay' => 500,
				'loop'           => 'true',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/** Smart backspace — only deletes differing characters. */
	public static function preset_smart( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'         => 'This is a JavaScript library|This is an ES6 module|This is a Typed.js demo',
				'type_speed'      => 45,
				'back_speed'      => 25,
				'smart_backspace' => 'true',
				'loop'            => 'true',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/** Random order each cycle. */
	public static function preset_shuffle( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'         => '1 Some <i>strings</i> with|2 Some <strong>HTML</strong>|3 Chars × &amp; ©',
				'type_speed'      => 40,
				'back_speed'      => 20,
				'shuffle'         => 'true',
				'smart_backspace' => 'false',
				'cursor_char'     => '_',
				'loop'            => 'true',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/** Types into an input placeholder. */
	public static function preset_input( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'     => 'Search for recipes…|Search for restaurants…|Search for cooking tips…',
				'type_speed'  => 55,
				'back_speed'  => 30,
				'attr'        => 'placeholder',
				'tag'         => 'input',
				'input_type'  => 'search',
				'loop'        => 'true',
				'show_cursor' => 'false',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/**
	 * SEO-friendly: strings come from enclosed HTML children.
	 * Usage:
	 * [typed_html]
	 *   <p>First sentence with <strong>HTML</strong>.</p>
	 *   <p>Second sentence.</p>
	 * [/typed_html]
	 */
	public static function preset_html( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'type_speed' => 40,
				'back_speed' => 20,
				'loop'       => 'true',
			),
			$atts
		);
		// Force strings attribute empty so enclosed content is used.
		$atts['strings'] = '';
		return self::shortcode( $atts, $content );
	}

	/**
	 * Demonstrates mid-string pauses with ^milliseconds syntax.
	 * Example strings already include pauses.
	 */
	public static function preset_pause( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'    => 'First ^1000 sentence.|Second sentence with a ^1500 longer pause.|And done.',
				'type_speed' => 45,
				'back_speed' => 25,
				'loop'       => 'true',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}

	/**
	 * Terminal / bulk typing style (newlines + backtick result blocks).
	 */
	public static function preset_terminal( $atts, $content = null ) {
		$atts = (array) $atts;
		$atts = array_merge(
			array(
				'strings'     => 'npm install typed.js^800\n`added 1 package in 0.4s`^1200\nnpm run build^600\n`compiled successfully`',
				'type_speed'  => 35,
				'back_speed'  => 15,
				'back_delay'  => 1200,
				'loop'        => 'true',
				'cursor_char' => '█',
				'tag'         => 'div',
				'class'       => 'tjs-terminal',
			),
			$atts
		);
		return self::shortcode( $atts, $content );
	}
}

Typed_JS_Shortcodes::init();
