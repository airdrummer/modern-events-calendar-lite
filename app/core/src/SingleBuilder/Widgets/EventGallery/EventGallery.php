<?php

namespace MEC\SingleBuilder\Widgets\EventGallery;

use MEC\Base;
use MEC\SingleBuilder\Widgets\WidgetBase;

class EventGallery extends WidgetBase {

	/**
	 * Resolve gallery image URL for the selected resolution.
	 *
	 * @param int   $attachment_id
	 * @param array $atts
	 * @return string
	 */
	protected function get_gallery_image_src( $attachment_id, $atts = array() ) {

		$attachment_id = (int) $attachment_id;
		$size          = ! empty( $atts['image_size'] ) ? sanitize_key( (string) $atts['image_size'] ) : 'full';

		if ( '' === $size ) {
			$size = 'full';
		}

		if ( 'custom' === $size ) {

			$width  = (int) ( $atts['image_width'] ?? 0 );
			$height = (int) ( $atts['image_height'] ?? 0 );

			if ( $width > 0 || $height > 0 ) {

				// Prefer Elementor resizer when available so Custom crops match the Image widget.
				if ( class_exists( '\Elementor\Group_Control_Image_Size' ) ) {

					$elementor_src = \Elementor\Group_Control_Image_Size::get_attachment_image_src(
						$attachment_id,
						'image',
						[
							'image_size'             => 'custom',
							'image_custom_dimension' => [
								'width'  => $width > 0 ? $width : null,
								'height' => $height > 0 ? $height : null,
							],
						]
					);

					if ( ! empty( $elementor_src ) ) {
						return $elementor_src;
					}
				}

				$size = array( $width, $height );
			} else {
				$size = 'full';
			}
		}

		$image = wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! empty( $image[0] ) ) {
			return $image[0];
		}

		return (string) wp_get_attachment_url( $attachment_id );
	}

	public function display_gallery( $event_id, $atts = array() ) {

		if( !( isset($this->settings['event_gallery_status']) and $this->settings['event_gallery_status'] ) ) {

			return '';
		}

		$atts = shortcode_atts(
			[
				'image_size'   => 'full',
				'image_width'  => 0,
				'image_height' => 0,
			],
			$atts
		);

		$gallery = get_post_meta( $event_id, 'mec_event_gallery', true );
        if( !is_array( $gallery ) ) {

			$gallery = [];
		}

        // Gallery
        if( count( $gallery ) ) {
            // Featured Image
            $featured_image_id = get_post_thumbnail_id( $event_id );

            // Add Featured Image to Gallery
            if($featured_image_id and !in_array( $featured_image_id, $gallery ) ) {

				array_unshift( $gallery, $featured_image_id );
			}

            // First Image
            $first_image_id = $gallery[0];

            $gallery_list = '<ul class="mec-event-gallery-list">';
            foreach( $gallery as $gallery_image_id ) {

                $thumbnail = wp_get_attachment_image_src($gallery_image_id, 'thumbnail');
                if(!$thumbnail) continue;

                list($src) = $thumbnail;
                $attachment_title = get_the_title($gallery_image_id);
				$full_src = $this->get_gallery_image_src( $gallery_image_id, $atts );

                $gallery_list .= '<li><img data-full-src="'.esc_url( $full_src ).'" src="'.esc_url( $src ).'" alt="'.esc_attr( $attachment_title ).'" /></li>';
            }
            $gallery_list .= '</ul>';

            $first_attachment_title = get_the_title( $first_image_id );
			$first_image_src = $this->get_gallery_image_src( $first_image_id, $atts );

			return '<div class="mec-event-gallery-wrapper"><div class="mec-event-gallery-image-list-wrapper">'.$gallery_list.'</div><div class="mec-event-gallery-image"><img src="'.esc_url( $first_image_src ).'" alt="'.esc_attr( $first_attachment_title ).'" /></div></div>';
        }

		return '';
	}

	/**
	 *  Get HTML Output
	 *
	 * @param int $event_id
	 * @param array $atts
	 * @return string
	 */
	public function output( $event_id = 0, $atts = array() ){

		if( !$event_id ){

			$event_id = $this->get_event_id();
		}

		if(!$event_id){
			return '';
		}

		$html = '';
		$settings = $this->settings;

		$event_gallery_module = isset($this->settings['event_gallery_status']) and $this->settings['event_gallery_status'] ? true : false;
		if( $event_gallery_module ) {

			$html = $this->display_gallery( $event_id, $atts );
		}

		if ( ( true === $this->is_editor_mode || ( $atts['edit_mode'] ?? false ) ) && empty( $html ) ) {

			$html = '<div class="mec-content-notification"><p>'
				.'<span>'. esc_html__('To show this widget, you need to set "Event Gallery" for your latest event.', 'modern-events-calendar-lite').'</span>'
				. '<a href="https://webnus.net/dox/modern-events-calendar/add-event/#Event_Gallery" target="_blank">' . esc_html__('Read More', 'modern-events-calendar-lite') . ' </a>'
			.'</p></div>';
		}

		return  $html;
	}
}
