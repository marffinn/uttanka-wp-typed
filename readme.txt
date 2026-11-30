=== Typed.js Shortcodes ===
Contributors: starfix
Tags: typed, typewriter, animation, shortcode, typing
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Animated typing text powered by Typed.js. Shortcodes for every common demo: basic, fade, smart backspace, shuffle, input, HTML, pause, and terminal.

== Description ==

Adds Typed.js typing animations to any WordPress page or post via shortcodes.

**Main shortcode**

`[typed strings="Hello|World" type_speed="50" loop="true"]`

**Preset shortcodes** (ready-made demos from https://mattboldt.com/demos/typed-js/)

* `[typed_basic]` — classic looping typewriter
* `[typed_fade]` — fade between strings instead of backspace
* `[typed_smart]` — smart backspace (only deletes differing characters)
* `[typed_shuffle]` — random order each cycle
* `[typed_input]` — types into an input placeholder
* `[typed_html]...[/typed_html]` — SEO-friendly strings from enclosed HTML
* `[typed_pause]` — mid-string pauses with ^milliseconds
* `[typed_terminal]` — terminal / bulk typing style

All presets accept the same attributes as `[typed]` to override defaults.

== Attributes ==

* strings — pipe (`|`) or comma separated list of strings
* type_speed — ms per character while typing (default 50)
* back_speed — ms per character while deleting (default 30)
* start_delay — ms before typing starts (default 0)
* back_delay — ms pause before deleting (default 700)
* loop — true/false (default true)
* loop_count — number or "infinite" (default infinite)
* smart_backspace — true/false (default true)
* shuffle — true/false (default false)
* fade_out — true/false (default false)
* fade_out_delay — ms (default 500)
* show_cursor — true/false (default true)
* cursor_char — character (default |)
* content_type — html or text (default html)
* attr — e.g. "placeholder" to type into an attribute
* tag — wrapper element: span, div, p, h1–h6… (default span)
* class, id, style — standard HTML attributes
* For input mode: input_type, input_name, input_class, placeholder

== Examples ==

Basic:
`[typed strings="Design.|Build.|Ship." type_speed="60" back_speed="40"]`

With HTML:
`[typed strings="We love <strong>WordPress</strong>|We love <em>Typed.js</em>" content_type="html"]`

SEO-friendly:
```
[typed_html type_speed="40"]
<p>First sentence for search engines.</p>
<p>Second sentence with <strong>markup</strong>.</p>
[/typed_html]
```

Input placeholder:
`[typed_input strings="Search products…|Search docs…|Search blog…"]`

Terminal:
`[typed_terminal]`

Pause mid-string (use ^milliseconds inside a string):
`[typed strings="Wait for it…^1500 here it is!|Next line"]`

== Installation ==

1. Upload the `typed-js-shortcodes` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins screen
3. Add any shortcode to a post, page, or widget

== Changelog ==

= 1.0.0 =
* Initial release with full Typed.js option coverage and preset shortcodes.
