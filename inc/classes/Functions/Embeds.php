<?php
/**
 * Lazy Load Embeds class.
 *
 * @package LLV\Functions
 */

namespace LLV\Functions;

/**
 * Class Embeds
 *
 * Handles animation utilities for Batch Assign Featured Images.
 */
class Embeds {

	/**
	 * Embeds constructor.
	 *
	 * Sets up filters and actions for embed utilities.
	 */
	public function __construct() {
		add_filter( 'render_block_core/embed', [ $this, 'render' ], 9, 2 );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_scripts' ] ); 
	}

	/**
	 * Render the embed block to lazy load and move the figcaption out of the figure.
	 *
	 * @param string $block_content The block's HTML.
	 * @param array  $block         Block parse data (name, attrs, innerBlocks...).
	 * @return string Modified (or original) block HTML.
	 */
	public function render( $block_content, $block ) {
		$accepted_types = [
			'video',
			'wp-embed',
		];
		if ( isset( $block['attrs']['type'] ) && ! in_array( $block['attrs']['type'], $accepted_types, true ) ) {
			return $block_content;
		}
	
		$attrs = $block['attrs'];
	
		$provider         = $attrs['providerNameSlug'] ?? '';
		$url              = $attrs['url'] ?? '';
		$caption          = $this->llv_get_embed_caption( $block );
		$caption_align    = $attrs['style']['typography']['textAlign'] ?? '';
		$align            = $attrs['align'] ?? '';
		$custom_thumbnail = $attrs['style']['background']['backgroundImage']['url'] ?? '';
		$video_id         = $this->llv_get_video_id( $url, $provider );
		
		// Exclude Loom from being processed.
		if ( 'loom' === $provider ) {
			return $block_content;
		}

		if ( ! $video_id ) {
			return $block_content;
		}
		$poster = $custom_thumbnail ? $custom_thumbnail : $this->llv_get_video_poster( $provider, $video_id );
	
		// Get the aspect ratio from className.
		$aspect_ratio = '';
		if ( ! empty( $attrs['className'] ) &&
			preg_match( '/wp-embed-aspect-(\d+)-(\d+)/', $attrs['className'], $m )
		) {
			$aspect_ratio = "{$m[1]} / {$m[2]}";
		}
	
	
		$styles = array_filter(
			[
				$poster ? "background-image:url($poster);" : '',
				$aspect_ratio ? "aspect-ratio:$aspect_ratio;" : '',
			]
		);
	
		$wrapper_attrs = get_block_wrapper_attributes(
			[
				'class'         => 'llv-video-placeholder ' . $align,
				'style'         => implode( ';', $styles ),
				'data-provider' => esc_attr( $provider ),
				'data-video-id' => esc_attr( $video_id ),
			]
		);
	
		ob_start();
		
		?>
		<div class="embed-wrapper">
			<figure class="wp-block-embed wp-has-aspect-ratio <?php echo esc_attr( $attrs['className'] ?? '' ); ?>"> 
				<div <?php echo wp_kses_post( $wrapper_attrs ); ?>>
					<div class="overlay"></div>
					<button aria-label="Play video">
						<svg viewBox="0 0 90 90" fill="none"><path fill="#1868DB" opacity="0.3" d="M45 90C69.8529 90 90 69.8527 90 44.9999C90 20.1471 69.8529 0 45 0C20.1472 0 0 20.1471 0 44.9999C0 69.8527 20.1472 90 45 90Z"></path><path fill="#1868DB" d="M45 85C67.0914 85 85 67.0913 85 44.9999C85 22.9086 67.0914 5 45 5C22.9086 5 5 22.9086 5 44.9999C5 67.0913 22.9086 85 45 85Z"></path><path d="M35 33.268V56.732C35 58.5212 37.0582 59.6083 38.6432 58.6344L57.8999 46.9025C59.3667 46.0192 59.3667 43.9808 57.8999 43.0749L38.6432 31.3656C37.0582 30.3917 35 31.4788 35 33.268Z" fill="white" opacity="0.8"></path></svg>
					</button>
				</div>
			</figure>
	
			<?php if ( $caption ) : ?>
				<figcaption class="wp-element-caption<?php echo $caption_align ? ' align' . esc_attr( $caption_align ) : ''; ?>">
					<?php echo wp_kses_post( $caption ); ?>
				</figcaption>
			<?php endif; ?>
		</div>
		<?php
	
		return ob_get_clean();
	}

	/**
	 * Move the figcaption out of the figure so the border styles apply correctly.
	 *
	 * @param array $block The block parse data (name, attrs, innerBlocks...).
	 * @return string      The figcaption HTML or an empty string.
	 */
	public function llv_get_embed_caption( $block ) {
		if ( empty( $block['innerContent'] ) ) {
			return '';
		}
	
		if ( preg_match(
			'/<figcaption\b[^>]*>(.*?)<\/figcaption>/is',
			$block['innerHTML'],
			$matches
		) ) {
			return $matches[0];
		}
		return '';
	}

	/**
	 * Get the video ID for a given provider and video URL.
	 *
	 * @param string $url      The video URL.
	 * @param string $provider The video provider (e.g., 'youtube', 'vimeo').
	 * @return string          The video ID or null.
	 */
	public function llv_get_video_id( $url, $provider ) {
		if ( 'youtube' === $provider ) {
			if ( preg_match( '#(youtu\.be/|v=)([^&?/]+)#', $url, $m ) ) {
				return $m[2];
			}
		}
	
		if ( 'vimeo' === $provider ) {
			if ( preg_match( '#vimeo\.com/(\d+)#', $url, $m ) ) {
				return $m[1];
			}
		}

		if ( 'loom' === $provider ) {
			if ( preg_match( '#loom\.com/share/([a-zA-Z0-9]+)#', $url, $m ) ) {
				return $m[1];
			}
		}
	
		return null;
	}
	
	
	/**
	 * Get the video poster URL for a given provider and video ID.
	 *
	 * @param string $provider The video provider (e.g., 'youtube', 'vimeo').
	 * @param string $id       The video ID.
	 * @param int    $post_id  Optional post ID to check for a custom thumbnail.
	 * @return string          The poster image URL or an empty string.
	 */
	public function llv_get_video_poster( $provider, $id, $post_id = 0 ) {
		if ( 'youtube' === $provider ) {
			$post_id = $post_id ?: get_queried_object_id();

			if ( has_post_thumbnail( $post_id ) ) {
				return wp_get_attachment_image_url( get_post_thumbnail_id( $post_id ), 'full' );
			}

			return "https://i.ytimg.com/vi/$id/maxresdefault.jpg";
		}
	
		if ( 'vimeo' === $provider ) {
			$key   = "llv_vimeo_thumb_$id";
			$thumb = get_transient( $key );
	
			if ( false === $thumb ) {
				$url  = "https://vimeo.com/api/oembed.json?url=https://vimeo.com/$id";
				$args = [ 'timeout' => 3 ];

				if ( function_exists( 'vip_safe_wp_remote_get' ) ) {
					$response = vip_safe_wp_remote_get( $url, $args );
				} else {
					$response = wp_safe_remote_get( $url, $args );
				}
	
				if ( ! is_wp_error( $response ) ) {
					$data  = json_decode( wp_remote_retrieve_body( $response ), true );
					$thumb = $data['thumbnail_url'] ?? '';
					set_transient( $key, $thumb, DAY_IN_SECONDS );
				}
			}
	
			return $thumb;
		}

		if ( 'loom' === $provider ) {
			// return "https://cdn.loom.com/sessions/thumbnails/$id-with-play.jpg";
			return "https://cdn.loom.com/sessions/thumbnails/$id-with-play.gif#t=0.1";
		}
	
		return '';
	}

	/**
	 * Enqueue editor scripts.
	 */
	public function enqueue_editor_scripts() {
		
		wp_enqueue_style(
			'llv-embeds-editor-style',
			LLV_URL . 'assets/dist/styles/editor.css',
			[],
			'1.0.0'
		);


		wp_enqueue_script(
			'editor-taxonomy-limit',
			LLV_URL . 'assets/dist/js/taxonomyPanels.js',
			[
				'wp-data',
				'wp-dom-ready',
				'wp-edit-post',
			],
			null,
			true
		);
	}


	/**
	 * Enqueue scripts.
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			'llv-embeds-lazy-load',
			LLV_URL . 'assets/dist/js/index.js',
			[],
			'1.0.0',
			true
		);

		wp_enqueue_style(
			'llv-embeds-style',
			LLV_URL . 'assets/dist/styles/index.css',
			[],
			'1.0.0'
		);
	}
}
