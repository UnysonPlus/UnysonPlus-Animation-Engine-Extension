<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * Animation Engine extension.
 *
 * The home for UnysonPlus's animation capabilities. Its first module is WebGL — the
 * `[webgl_object]` leaf shortcode under shortcodes/webgl-object/, which the shortcodes
 * loader auto-discovers for any active extension. Future modules (more shaders, hover
 * effects, scroll motion) plug in the same way.
 *
 * Also adds an "Animations" section to Appearance → Theme Settings (available under
 * any active theme) — the home for the engine's global options.
 */
class FW_Extension_Animation_Engine extends FW_Extension {

	/**
	 * @internal
	 */
	public function _init() {
		// AI Assistant abilities (only registered while that extension is active).
		require_once dirname( __FILE__ ) . '/includes/ai-abilities.php';

		// The WebGL shortcode is auto-discovered; here we register the engine's Theme
		// Settings "Animations" section. Loaded always — the fw_settings_options filter
		// is consumed on the front end too, not just in admin.
		require_once dirname( __FILE__ ) . '/includes/theme-settings.php';

		// Allow .glb / .gltf model uploads in the Media Library (for [model_viewer]).
		require_once dirname( __FILE__ ) . '/includes/glb-upload.php';

		// Allow .riv (Rive animation) uploads in the Media Library — for the [rive] element.
		require_once dirname( __FILE__ ) . '/includes/riv-upload.php';

		// Allow Lottie (.json) uploads for administrators: the Preloader's animated logo, the Lottie element.
		require_once dirname( __FILE__ ) . '/includes/lottie-upload.php';

		// Shared on-demand, per-style asset loader (a style's CSS/JS ships only on
		// pages that use it). Loaded before modules so they can register at load.
		require_once dirname( __FILE__ ) . '/includes/asset-loader.php';

		// Shared module helpers (upw_anim_slider, …) — before the modules so their settings can use them.
		require_once dirname( __FILE__ ) . '/includes/module-helpers.php';

		// Elements that moved to the Shortcodes Library: keep the ones this site uses (before the shortcodes load).
		require_once dirname( __FILE__ ) . '/includes/moved-elements.php';
		upw_anim_hand_over_elements();

		// Reveal Packs — clutter-free asset store for Interactive Reveal / Image Sequence.
		require_once dirname( __FILE__ ) . '/includes/reveal-packs.php';

		// Frame zips — Image Sequence frames uploaded as one .zip and unpacked once.
		require_once dirname( __FILE__ ) . '/includes/frame-zip.php';

		// Product Builder: signs its prices and puts finished builds in the WooCommerce cart.
		require_once dirname( __FILE__ ) . '/includes/product-builder-cart.php';

		// Footer Watermark Text effects (Image Fill, Marquee, Parallax, Sheen, Ripple Up, Split, Write On)
		// for the parent theme's Watermark Text Effect picker.
		require_once dirname( __FILE__ ) . '/includes/footer-wordmark-effects.php';
		// Effects Library (12j): the curated, ready-made effects opened from the page builder's toolbar.
		if ( is_admin() ) { require_once dirname( __FILE__ ) . '/includes/effects-library.php'; }

		// `gallery-3d-preview` option type: a live, in-modal preview of the Motion Gallery designs
		// (admin-only; value-less — renders nothing on the front end). Registered on the option-types
		// init action, matching the shortcodes extension's own custom option types.
		add_action( 'fw_option_types_init', function () {
			require_once dirname( __FILE__ ) . '/includes/option-types/gallery-3d-preview/class-fw-option-type-gallery-3d-preview.php';
			// `gsap-code-preview`: the read-only "Show generated GSAP" teaching panel inside Scroll
			// Motion's effect groups (admin-only; value-less — renders nothing on the front end).
			require_once dirname( __FILE__ ) . '/includes/option-types/gsap-code-preview/class-fw-option-type-gsap-code-preview.php';
		} );

		// Modules. Each plugs into the shared Animations tab / wrapper / Theme Settings.
		require_once dirname( __FILE__ ) . '/modules/scroll-motion/scroll-motion.php'; // Scroll Motion (GSAP)
		require_once dirname( __FILE__ ) . '/modules/motion-sequence/motion-sequence.php'; // Motion Sequence (choreographs Scroll Motion children on one timeline)
		require_once dirname( __FILE__ ) . '/modules/hover/hover.php';                  // Hover Interactions
		require_once dirname( __FILE__ ) . '/modules/physics/physics.php';              // Physics Effects (per-element)
		require_once dirname( __FILE__ ) . '/modules/parallax/parallax.php';            // Parallax Depth Layers (per-element)
		require_once dirname( __FILE__ ) . '/modules/marquee/marquee.php';              // Marquee (per-element seamless ticker)
		require_once dirname( __FILE__ ) . '/modules/cursor/cursor.php';                // Custom Cursor (site-wide)
		require_once dirname( __FILE__ ) . '/modules/text-effects/text-effects.php';    // Text Effects (per-element)
		require_once dirname( __FILE__ ) . '/modules/backgrounds/backgrounds.php';      // Animated Backgrounds (sections/rows)
		require_once dirname( __FILE__ ) . '/modules/page-transitions/page-transitions.php'; // Page Transitions (site-wide)
		require_once dirname( __FILE__ ) . '/modules/scroll-loop/scroll-loop.php';      // Seamless / Infinite Scroll Loop (Lenis)
		require_once dirname( __FILE__ ) . '/modules/smooth-scroll/smooth-scroll.php';  // Smooth (inertia) Scroll (site-wide, Lenis)
		require_once dirname( __FILE__ ) . '/modules/viewport-units/viewport-units.php'; // Viewport Units (site-wide — stable --vh/--vw custom properties)
		require_once dirname( __FILE__ ) . '/modules/scroll-var/scroll-var.php';        // Scroll Variable (per-element — publish in-view progress to a CSS var)
		require_once dirname( __FILE__ ) . '/modules/scroll-progress/scroll-progress.php'; // Scroll Progress indicator (site-wide)
		require_once dirname( __FILE__ ) . '/modules/scroll-ruler/scroll-ruler.php';     // Scroll Ruler (admin-only author tool)
		require_once dirname( __FILE__ ) . '/modules/scroll-timeline-editor/scroll-timeline-editor.php'; // Scroll Timeline Editor (admin-only — visual timeline + live scrub)
		require_once dirname( __FILE__ ) . '/modules/sticky-stack/sticky-stack.php';    // Sticky Card Stack (Section-level, scroll)
		require_once dirname( __FILE__ ) . '/modules/interactions/interactions.php';    // Interactions (per-element triggers that animate other elements)
		require_once dirname( __FILE__ ) . '/modules/layout-animation/layout-animation.php'; // Layout Animation (per-element — items glide to their new places)
		require_once dirname( __FILE__ ) . '/modules/horizontal-scroll/horizontal-scroll.php'; // Horizontal Scroll Section (Section-level, scroll)
		require_once dirname( __FILE__ ) . '/modules/scroll-reveal/scroll-reveal.php';    // Scroll Reveal (per-element clip wipe)
		require_once dirname( __FILE__ ) . '/modules/flip-card/flip-card.php';          // 3D Flip Card (per-element, pointer)
		require_once dirname( __FILE__ ) . '/modules/scroll-text-highlight/scroll-text-highlight.php'; // Scroll Text Highlight (per-element, scroll)
		require_once dirname( __FILE__ ) . '/modules/scroll-color-shift/scroll-color-shift.php'; // Scroll Color Shift (Section-level, scroll)
		require_once dirname( __FILE__ ) . '/modules/scroll-keyframes/scroll-keyframes.php'; // Scroll Keyframes (per-element motion timeline, scroll)
		require_once dirname( __FILE__ ) . '/modules/scrollytelling/scrollytelling.php'; // Scrollytelling / Pinned Steps (Section-level, scroll)
		require_once dirname( __FILE__ ) . '/modules/page-timelines/page-timelines.php'; // Page timelines (Animation Creator: saved on the page, played for visitors)
		require_once dirname( __FILE__ ) . '/modules/preloader/preloader.php';                 // Preloader / Page Loader (site-wide)
		require_once dirname( __FILE__ ) . '/modules/motion-path/motion-path.php';       // Motion Path (per-element — element travels a path)
		require_once dirname( __FILE__ ) . '/modules/confetti/confetti.php';             // Confetti (per-element — celebratory particle burst)
		require_once dirname( __FILE__ ) . '/modules/kinetic-preset/kinetic-preset.php'; // Kinetic Scenes Preset (per-element — the Studio's presets on page elements)
		require_once dirname( __FILE__ ) . '/modules/painted/painted.php';               // Painted (per-element — real brush marks and watercolour, painted on in view; p5.brush)

		// Central effects control — consolidates the per-module enable switches into one
		// "Effects" tab and hides a disabled module's options. Loaded last (after modules).
		require_once dirname( __FILE__ ) . '/includes/effects-control.php';

		// Tools → Animation Diagnostics — inspect/reset a page's saved per-element animation values.
		require_once dirname( __FILE__ ) . '/includes/animation-diagnostics.php';
	}
}
