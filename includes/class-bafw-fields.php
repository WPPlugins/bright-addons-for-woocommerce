<?php
/**
 * Extra admin field types shared by the modules: repeater tables and free HTML.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin field helpers.
 *
 * Repeater columns: key => [ 'label' => '', 'type' => text|number|textarea|select|multiselect|checkbox|color|date, 'options' => [], 'step' => '', 'placeholder' => '', 'width' => '' ].
 */
class BAFW_Fields {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_admin_field_bafw_repeater', array( __CLASS__, 'settings_repeater' ) );
		add_action( 'woocommerce_admin_field_bafw_html', array( __CLASS__, 'settings_html' ) );
		add_action( 'woocommerce_admin_field_bafw_choice', array( __CLASS__, 'settings_choice' ) );
		add_action( 'woocommerce_admin_field_bafw_media', array( __CLASS__, 'settings_media' ) );
		add_action( 'woocommerce_admin_field_bafw_icon', array( __CLASS__, 'settings_icon' ) );
		add_action( 'woocommerce_admin_field_bafw_style', array( __CLASS__, 'settings_style' ) );
		add_action( 'woocommerce_admin_field_bafw_order', array( __CLASS__, 'settings_order' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( __CLASS__, 'sanitize_option' ), 10, 3 );
	}

	/**
	 * Repeater field on WooCommerce settings screens.
	 *
	 * @param array $field Field.
	 */
	public static function settings_repeater( $field ) {
		$rows = get_option( $field['id'], isset( $field['default'] ) ? $field['default'] : array() );
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><label><?php echo esc_html( $field['title'] ); ?></label></th>
			<td class="forminp">
				<?php self::repeater( $field['id'], $field['columns'], is_array( $rows ) ? $rows : array(), isset( $field['add_label'] ) ? $field['add_label'] : '' ); ?>
				<?php if ( ! empty( $field['desc'] ) ) : ?>
					<p class="description"><?php echo wp_kses_post( $field['desc'] ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * HTML block on settings screens (lists, help). Saves nothing.
	 *
	 * @param array $field Field with a 'callback'.
	 */
	public static function settings_html( $field ) {
		echo '<tr valign="top"><th scope="row" class="titledesc">' . ( ! empty( $field['title'] ) ? '<label>' . esc_html( $field['title'] ) . '</label>' : '' ) . '</th><td class="forminp">';
		if ( ! empty( $field['callback'] ) && is_callable( $field['callback'] ) ) {
			call_user_func( $field['callback'], $field );
		}
		echo '</td></tr>';
	}

	/**
	 * Choice buttons (styles, icons, positions) on settings screens.
	 * Options: value => label, or value => array( 'label' => ..., 'icon' => bafw_icon name, 'preview' => CSS class ).
	 *
	 * @param array $field Field.
	 */
	public static function settings_choice( $field ) {
		$value   = (string) get_option( $field['id'], isset( $field['default'] ) ? $field['default'] : '' );
		$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
		$icons   = ! empty( $field['icons'] );
		echo '<tr valign="top"><th scope="row" class="titledesc"><label>' . esc_html( isset( $field['title'] ) ? $field['title'] : '' ) . '</label></th><td class="forminp">';
		echo '<div class="bafw-choice' . ( $icons ? ' bafw-choice--icons' : '' ) . '" role="radiogroup" aria-label="' . esc_attr( isset( $field['title'] ) ? $field['title'] : '' ) . '">';
		foreach ( $options as $key => $opt ) {
			$label = is_array( $opt ) ? ( isset( $opt['label'] ) ? $opt['label'] : $key ) : $opt;
			$icon  = is_array( $opt ) && ! empty( $opt['icon'] ) ? $opt['icon'] : '';
			$prev  = is_array( $opt ) && ! empty( $opt['preview'] ) ? $opt['preview'] : '';
			echo '<label class="bafw-choice__item"><input type="radio" name="' . esc_attr( $field['id'] ) . '" value="' . esc_attr( (string) $key ) . '"' . checked( $value, (string) $key, false ) . '>';
			echo '<span class="bafw-choice__box">';
			if ( $prev ) {
				echo '<span class="bafw-choice__preview ' . esc_attr( $prev ) . '" aria-hidden="true"></span>';
			}
			if ( $icon ) {
				echo wp_kses( bafw_icon( $icon ), bafw_svg_kses() );
			}
			echo '<span class="bafw-choice__label">' . esc_html( $label ) . '</span></span></label>';
		}
		echo '</div>';
		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $field['desc'] ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Image from the Media Library (saves the attachment ID).
	 *
	 * @param array $field Field.
	 */
	public static function settings_media( $field ) {
		wp_enqueue_media();
		$id  = absint( get_option( $field['id'], isset( $field['default'] ) ? $field['default'] : 0 ) );
		$img = $id ? wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'bafw-media__img' ) ) : '';
		echo '<tr valign="top"><th scope="row" class="titledesc"><label for="' . esc_attr( $field['id'] ) . '">' . esc_html( isset( $field['title'] ) ? $field['title'] : '' ) . '</label></th><td class="forminp">';
		echo wp_kses( '<div class="bafw-media' . ( $img ? ' has-image' : '' ) . '"><span class="bafw-media__preview">' . $img . '</span>', bafw_ui_kses() );
		echo '<input type="hidden" id="' . esc_attr( $field['id'] ) . '" name="' . esc_attr( $field['id'] ) . '" value="' . esc_attr( $id ? (string) $id : '' ) . '">';
		echo '<button type="button" class="button bafw-media__pick">' . esc_html__( 'Choose image', 'bright-addons-for-woocommerce' ) . '</button> ';
		echo '<button type="button" class="button-link bafw-media__clear">' . esc_html__( 'Remove', 'bright-addons-for-woocommerce' ) . '</button></div>';
		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $field['desc'] ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Sanitize our field types.
	 *
	 * @param mixed $value     Value WooCommerce prepared.
	 * @param array $option    Field.
	 * @param mixed $raw_value Raw posted value.
	 * @return mixed
	 */
	public static function sanitize_option( $value, $option, $raw_value ) {
		if ( empty( $option['type'] ) ) {
			return $value;
		}
		if ( 'bafw_html' === $option['type'] ) {
			return null;
		}
		if ( 'bafw_repeater' === $option['type'] ) {
			return self::sanitize_rows( $raw_value, $option['columns'] );
		}
		if ( 'bafw_choice' === $option['type'] ) {
			$raw  = is_scalar( $raw_value ) ? (string) $raw_value : '';
			$keys = array_map( 'strval', array_keys( isset( $option['options'] ) ? (array) $option['options'] : array() ) );
			return in_array( $raw, $keys, true ) ? $raw : ( isset( $option['default'] ) ? (string) $option['default'] : '' );
		}
		if ( 'bafw_order' === $option['type'] ) {
			$known = array_keys( isset( $option['options'] ) ? (array) $option['options'] : array() );
			$out   = array();
			foreach ( (array) $raw_value as $key ) {
				$key = sanitize_key( (string) $key );
				if ( in_array( $key, $known, true ) && ! in_array( $key, $out, true ) ) {
					$out[] = $key;
				}
			}
			return implode( ', ', array_merge( $out, array_diff( $known, $out ) ) );
		}
		if ( 'bafw_style' === $option['type'] ) {
			$raw   = is_array( $raw_value ) ? $raw_value : array();
			$clean = array();
			foreach ( bafw_style_parts( isset( $option['parts'] ) ? $option['parts'] : 'button' ) as $key => $part ) {
				$v = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? trim( (string) $raw[ $key ] ) : '';
				if ( 'color' === $part['type'] ) {
					$v = (string) sanitize_hex_color( $v );
				} else {
					$v = '' === $v ? '' : (string) min( (int) $part['max'], absint( $v ) );
				}
				if ( '' !== $v ) {
					$clean[ $key ] = $v;
				}
			}
			return $clean;
		}
		if ( 'bafw_icon' === $option['type'] ) {
			return bafw_icon_value( is_scalar( $raw_value ) ? sanitize_text_field( (string) $raw_value ) : '', isset( $option['default'] ) ? (string) $option['default'] : '' );
		}
		if ( 'bafw_media' === $option['type'] ) {
			$id = absint( $raw_value );
			return $id && wp_attachment_is_image( $id ) ? (string) $id : '';
		}
		return $value;
	}

	/**
	 * Icon picker markup: hidden input plus a button that opens the icon library.
	 *
	 * @param string $name  Input name.
	 * @param string $value Icon name.
	 * @param string $label Accessible label.
	 * @return string
	 */
	public static function icon_picker( $name, $value, $label ) {
		$value   = (string) $value;
		$preview = 'none' === $value || '' === $value ? '' : bafw_icon( $value );
		$out     = '<span class="bafw-iconpick' . ( $preview ? ' has-icon' : '' ) . '">';
		$out    .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		$out    .= '<button type="button" class="bafw-iconpick__btn" aria-label="' . esc_attr( $label ) . '"><span class="bafw-iconpick__preview">' . wp_kses( $preview, bafw_svg_kses() ) . '</span><span class="bafw-iconpick__text">' . esc_html( $preview ? __( 'Change icon', 'bright-addons-for-woocommerce' ) : __( 'Choose icon', 'bright-addons-for-woocommerce' ) ) . '</span></button>';
		$out    .= '</span>';
		return $out;
	}

	/**
	 * Settings field: icon picker.
	 *
	 * @param array $field Field.
	 */
	public static function settings_icon( $field ) {
		$value = (string) get_option( $field['id'], isset( $field['default'] ) ? $field['default'] : '' );
		echo '<tr valign="top"><th scope="row" class="titledesc"><label>' . esc_html( isset( $field['title'] ) ? $field['title'] : '' ) . '</label></th><td class="forminp">';
		echo wp_kses( self::icon_picker( $field['id'], $value, isset( $field['title'] ) ? $field['title'] : '' ), bafw_ui_kses() );
		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $field['desc'] ) . '</p>';
		}
		echo '</td></tr>';
		wp_enqueue_media();
	}

	/**
	 * Settings field: a group of colors and sizes (normal and hover), saved as one array.
	 *
	 * @param array $field Field with 'parts' (see bafw_style_parts()).
	 */
	public static function settings_style( $field ) {
		$value = get_option( $field['id'], array() );
		$value = is_array( $value ) ? $value : array();
		$parts = bafw_style_parts( isset( $field['parts'] ) ? $field['parts'] : 'button' );
		$rows  = array(
			'normal' => __( 'Normal', 'bright-addons-for-woocommerce' ),
			'hover'  => __( 'Hover', 'bright-addons-for-woocommerce' ),
		);
		echo '<tr valign="top" class="bafw-style-row"><th scope="row" class="titledesc"><label>' . esc_html( isset( $field['title'] ) ? $field['title'] : '' ) . '</label></th><td class="forminp"><div class="bafw-style">';
		foreach ( $rows as $state => $state_label ) {
			$in = array();
			foreach ( $parts as $key => $part ) {
				if ( $state === $part['state'] ) {
					$in[ $key ] = $part;
				}
			}
			if ( ! $in ) {
				continue;
			}
			echo '<div class="bafw-style__row"><span class="bafw-style__state">' . esc_html( $state_label ) . '</span><div class="bafw-style__fields">';
			foreach ( $in as $key => $part ) {
				$name = $field['id'] . '[' . $key . ']';
				$val  = isset( $value[ $key ] ) ? (string) $value[ $key ] : '';
				echo '<div class="bafw-style__field bafw-style__field--' . esc_attr( $part['type'] ) . '"><span class="bafw-style__label">' . esc_html( $part['label'] ) . '</span>';
				if ( 'color' === $part['type'] ) {
					echo '<input type="text" class="bafw-color-field" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				} else {
					echo '<span class="bafw-style__num"><input type="number" min="0" max="' . esc_attr( (string) $part['max'] ) . '" step="1" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" placeholder="' . esc_attr__( 'auto', 'bright-addons-for-woocommerce' ) . '"><em>px</em></span>';
				}
				echo '</div>';
			}
			echo '</div></div>';
		}
		echo '</div>';
		echo '<p class="description">' . esc_html( ! empty( $field['desc'] ) ? $field['desc'] : __( 'Leave a field empty to keep the default look.', 'bright-addons-for-woocommerce' ) ) . '</p>';
		echo '</td></tr>';
	}

	/**
	 * Settings field: drag items into order. Saved as a comma separated list of keys.
	 *
	 * @param array $field Field with options key => label.
	 */
	public static function settings_order( $field ) {
		$options = isset( $field['options'] ) ? (array) $field['options'] : array();
		$saved   = array_map( 'trim', explode( ',', (string) get_option( $field['id'], isset( $field['default'] ) ? $field['default'] : '' ) ) );
		$order   = array_merge( array_values( array_intersect( $saved, array_keys( $options ) ) ), array_values( array_diff( array_keys( $options ), $saved ) ) );
		wp_enqueue_script( 'jquery-ui-sortable' );
		echo '<tr valign="top"><th scope="row" class="titledesc"><label>' . esc_html( isset( $field['title'] ) ? $field['title'] : '' ) . '</label></th><td class="forminp"><ul class="bafw-order" data-bafw-order="1">';
		foreach ( $order as $key ) {
			echo '<li class="bafw-order__item"><span class="dashicons dashicons-menu" aria-hidden="true"></span><span>' . esc_html( $options[ $key ] ) . '</span><input type="hidden" name="' . esc_attr( $field['id'] ) . '[]" value="' . esc_attr( $key ) . '"></li>';
		}
		echo '</ul>';
		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . esc_html( $field['desc'] ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * Repeater table markup.
	 *
	 * @param string $name      Input name.
	 * @param array  $columns   Columns.
	 * @param array  $rows      Saved rows.
	 * @param string $add_label Add button text.
	 */
	public static function repeater( $name, $columns, $rows, $add_label = '' ) {
		wp_enqueue_script( 'jquery-ui-sortable' );
		foreach ( $columns as $col ) {
			if ( 'editor' === $col['type'] ) {
				wp_enqueue_editor();
			}
			if ( 'icon' === $col['type'] ) {
				wp_enqueue_media();
			}
		}
		$add_label = $add_label ? $add_label : __( 'Add row', 'bright-addons-for-woocommerce' );
		?>
		<div class="bafw-repeater" data-name="<?php echo esc_attr( $name ); ?>">
			<table class="widefat striped bafw-repeater__table">
				<thead>
					<tr>
						<th class="bafw-repeater__sort" aria-hidden="true"></th>
						<?php foreach ( $columns as $col ) : ?>
							<th<?php echo ! empty( $col['width'] ) ? ' style="width:' . esc_attr( $col['width'] ) . '"' : ''; ?>><?php echo esc_html( $col['label'] ); ?></th>
						<?php endforeach; ?>
						<th class="bafw-repeater__del"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'bright-addons-for-woocommerce' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$i = 0;
					foreach ( $rows as $row ) {
						self::row( $name, $columns, (array) $row, (string) $i );
						++$i;
					}
					?>
				</tbody>
			</table>
			<template class="bafw-repeater__tpl"><table><tbody><?php self::row( $name, $columns, array(), '__i__' ); ?></tbody></table></template>
			<p><button type="button" class="button bafw-repeater__add"><?php echo esc_html( $add_label ); ?></button></p>
		</div>
		<?php
	}

	/**
	 * One repeater row.
	 *
	 * @param string $name    Input name.
	 * @param array  $columns Columns.
	 * @param array  $row     Values.
	 * @param string $index   Row index.
	 */
	protected static function row( $name, $columns, $row, $index ) {
		echo '<tr class="bafw-repeater__row"><td class="bafw-repeater__sort"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>';
		foreach ( $columns as $key => $col ) {
			$value = isset( $row[ $key ] ) ? $row[ $key ] : ( isset( $col['default'] ) ? $col['default'] : '' );
			$input = $name . '[' . $index . '][' . $key . ']';
			$label = $col['label'];
			$wide  = in_array( $col['type'], array( 'textarea', 'editor', 'multiselect' ), true ) || ! empty( $col['wide'] );
			echo '<td class="' . esc_attr( 'bafw-cell bafw-cell--' . $col['type'] . ( $wide ? ' bafw-cell--wide' : '' ) ) . '"><span class="bafw-cell__label" aria-hidden="true">' . esc_html( $label ) . '</span>';
			switch ( $col['type'] ) {
				case 'editor':
					echo '<textarea class="bafw-editor" name="' . esc_attr( $input ) . '" rows="6" aria-label="' . esc_attr( $label ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
					break;
				case 'icon':
					echo wp_kses( self::icon_picker( $input, (string) $value, $label ), bafw_ui_kses() );
					break;
				case 'textarea':
					echo '<textarea name="' . esc_attr( $input ) . '" rows="3" aria-label="' . esc_attr( $label ) . '" placeholder="' . esc_attr( isset( $col['placeholder'] ) ? $col['placeholder'] : '' ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
					break;
				case 'select':
					echo '<select name="' . esc_attr( $input ) . '" aria-label="' . esc_attr( $label ) . '">';
					foreach ( $col['options'] as $opt => $opt_label ) {
						echo '<option value="' . esc_attr( (string) $opt ) . '"' . selected( (string) $value, (string) $opt, false ) . '>' . esc_html( $opt_label ) . '</option>';
					}
					echo '</select>';
					break;
				case 'multiselect':
					$value = is_array( $value ) ? array_map( 'strval', $value ) : array();
					echo '<select multiple class="bafw-multi wc-enhanced-select" style="width:100%" data-placeholder="' . esc_attr__( 'All (click to choose)', 'bright-addons-for-woocommerce' ) . '" name="' . esc_attr( $input ) . '[]" aria-label="' . esc_attr( $label ) . '">';
					foreach ( $col['options'] as $opt => $opt_label ) {
						echo '<option value="' . esc_attr( (string) $opt ) . '"' . ( in_array( (string) $opt, $value, true ) ? ' selected' : '' ) . '>' . esc_html( $opt_label ) . '</option>';
					}
					echo '</select>';
					break;
				case 'checkbox':
					echo '<input type="hidden" name="' . esc_attr( $input ) . '" value="no"><input type="checkbox" name="' . esc_attr( $input ) . '" value="yes" aria-label="' . esc_attr( $label ) . '"' . checked( 'yes', $value, false ) . '>';
					break;
				case 'number':
					echo '<input type="number" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '" step="' . esc_attr( isset( $col['step'] ) ? $col['step'] : 'any' ) . '" aria-label="' . esc_attr( $label ) . '" placeholder="' . esc_attr( isset( $col['placeholder'] ) ? $col['placeholder'] : '' ) . '">';
					break;
				case 'date':
					echo '<input type="date" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '">';
					break;
				case 'color':
					echo '<input type="text" class="bafw-color-field" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '">';
					break;
				default:
					echo '<input type="text" name="' . esc_attr( $input ) . '" value="' . esc_attr( (string) $value ) . '" aria-label="' . esc_attr( $label ) . '" placeholder="' . esc_attr( isset( $col['placeholder'] ) ? $col['placeholder'] : '' ) . '">';
			}
			echo '</td>';
		}
		echo '<td class="bafw-repeater__del"><button type="button" class="button-link bafw-repeater__remove" aria-label="' . esc_attr__( 'Remove row', 'bright-addons-for-woocommerce' ) . '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td></tr>';
	}

	/**
	 * Clean posted rows.
	 *
	 * @param mixed $raw     Raw rows.
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function sanitize_rows( $raw, $columns ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $index => $row ) {
			if ( '__i__' === (string) $index || ! is_array( $row ) ) {
				continue;
			}
			$clean = array();
			$empty = true;
			foreach ( $columns as $key => $col ) {
				$value = isset( $row[ $key ] ) ? $row[ $key ] : '';
				switch ( $col['type'] ) {
					case 'textarea':
						$value = ! empty( $col['html'] ) ? wp_kses_post( (string) $value ) : sanitize_textarea_field( (string) $value );
						break;
					case 'editor':
						$value = wp_kses_post( (string) $value );
						break;
					case 'icon':
						$value = bafw_icon_value( sanitize_text_field( (string) $value ), '' );
						break;
					case 'number':
						$value = '' === trim( (string) $value ) ? '' : wc_format_decimal( (string) $value );
						break;
					case 'select':
						$value = isset( $col['options'][ $value ] ) ? (string) $value : (string) key( $col['options'] );
						break;
					case 'multiselect':
						$value = array_values( array_intersect( array_map( 'strval', (array) $value ), array_map( 'strval', array_keys( $col['options'] ) ) ) );
						break;
					case 'checkbox':
						$value = 'yes' === $value ? 'yes' : 'no';
						break;
					case 'color':
						$value = (string) sanitize_hex_color( (string) $value );
						break;
					case 'date':
						$value = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
						break;
					default:
						$value = sanitize_text_field( (string) $value );
				}
				if ( ! in_array( $col['type'], array( 'checkbox', 'select', 'icon' ), true ) && '' !== $value && array() !== $value ) {
					$empty = false;
				}
				$clean[ $key ] = $value;
			}
			if ( ! $empty ) {
				$out[] = $clean;
			}
		}
		return array_slice( $out, 0, 200 );
	}

	/**
	 * Product search box (WooCommerce's select2 search) for the product data tab.
	 *
	 * @param string $id    Field id / name.
	 * @param string $label Label.
	 * @param int[]  $ids   Selected product ids.
	 * @param string $desc  Help text.
	 */
	public static function product_search( $id, $label, $ids, $desc = '' ) {
		?>
		<p class="form-field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<select class="wc-product-search" multiple="multiple" style="width:50%;" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>[]" data-placeholder="<?php esc_attr_e( 'Search for a product&hellip;', 'bright-addons-for-woocommerce' ); ?>" data-action="woocommerce_json_search_products_and_variations">
				<?php
				foreach ( array_filter( array_map( 'absint', (array) $ids ) ) as $pid ) {
					$p = wc_get_product( $pid );
					if ( $p ) {
						echo '<option value="' . esc_attr( (string) $pid ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
					}
				}
				?>
			</select>
			<?php if ( $desc ) : ?>
				<?php echo wp_kses_post( wc_help_tip( $desc ) ); ?>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Posted product ids from a product search box.
	 *
	 * @param string $id Field name.
	 * @return int[]
	 */
	public static function posted_ids( $id ) {
		$nonce_value = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce_value, 'woocommerce_save_data' ) ) {
			return array();
		}
		if ( ! current_user_can( 'edit_products' ) ) {
			return array();
		}
		$raw = isset( $_POST[ $id ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ $id ] ) ) : array();
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) ), 0, 50 );
	}
}
