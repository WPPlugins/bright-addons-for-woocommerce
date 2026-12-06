<?php
/**
 * Product Add-ons: the visual field builder in the product editor.
 *
 * Saves the same data as before (_bafw_addons rows), so older add-ons keep working.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Card based add-on builder.
 */
class BAFW_Addons_Builder {

	/**
	 * Types that have a list of choices.
	 *
	 * @var string[]
	 */
	const CHOICE_TYPES = array( 'select', 'radio', 'checkboxes', 'color', 'images' );

	/**
	 * Type groups for the type picker.
	 *
	 * @return array
	 */
	public static function groups() {
		return array(
			'choice' => array(
				'label' => __( 'Choices', 'bright-addons-for-woocommerce' ),
				'types' => array( 'checkbox', 'select', 'radio', 'checkboxes', 'color', 'images' ),
			),
			'text'   => array(
				'label' => __( 'Text', 'bright-addons-for-woocommerce' ),
				'types' => array( 'text', 'textarea', 'email', 'tel' ),
			),
			'number' => array(
				'label' => __( 'Numbers and dates', 'bright-addons-for-woocommerce' ),
				'types' => array( 'number', 'range', 'date', 'time' ),
			),
			'layout' => array(
				'label' => __( 'Layout', 'bright-addons-for-woocommerce' ),
				'types' => array( 'heading' ),
			),
		);
	}

	/**
	 * Short help per type.
	 *
	 * @return array
	 */
	public static function hints() {
		return array(
			'checkbox'   => __( 'One tick box, like "Add gift wrap".', 'bright-addons-for-woocommerce' ),
			'select'     => __( 'A dropdown list. Shoppers pick one choice.', 'bright-addons-for-woocommerce' ),
			'radio'      => __( 'Round buttons. Shoppers pick one choice.', 'bright-addons-for-woocommerce' ),
			'checkboxes' => __( 'Several tick boxes. Shoppers can pick more than one.', 'bright-addons-for-woocommerce' ),
			'color'      => __( 'Color dots. Shoppers pick one color.', 'bright-addons-for-woocommerce' ),
			'images'     => __( 'Picture tiles. Shoppers pick one picture.', 'bright-addons-for-woocommerce' ),
			'text'       => __( 'A one line text box, like a name to engrave.', 'bright-addons-for-woocommerce' ),
			'textarea'   => __( 'A bigger text box, like a gift message.', 'bright-addons-for-woocommerce' ),
			'email'      => __( 'An email address.', 'bright-addons-for-woocommerce' ),
			'tel'        => __( 'A phone number.', 'bright-addons-for-woocommerce' ),
			'number'     => __( 'A number box. Use "Per unit" pricing to charge for each one.', 'bright-addons-for-woocommerce' ),
			'range'      => __( 'A slider between a lowest and highest number.', 'bright-addons-for-woocommerce' ),
			'date'       => __( 'A date picker.', 'bright-addons-for-woocommerce' ),
			'time'       => __( 'A time picker.', 'bright-addons-for-woocommerce' ),
			'heading'    => __( 'A title and short text to split long forms. Shoppers fill nothing in.', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Ready made add-ons. Only the ones whose type exists are offered.
	 *
	 * @return array
	 */
	public static function presets() {
		return array(
			array(
				'name' => __( 'Gift wrap', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label' => __( 'Gift wrap', 'bright-addons-for-woocommerce' ),
					'type'  => 'checkbox',
					'price' => '3',
				),
			),
			array(
				'name' => __( 'Gift message', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label' => __( 'Gift message', 'bright-addons-for-woocommerce' ),
					'type'  => 'textarea',
					'max'   => '200',
				),
			),
			array(
				'name' => __( 'Engraving', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label'      => __( 'Engraving text', 'bright-addons-for-woocommerce' ),
					'type'       => 'text',
					'price'      => '0.5',
					'price_type' => 'char',
					'max'        => '20',
				),
			),
			array(
				'name' => __( 'Size', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label'    => __( 'Size', 'bright-addons-for-woocommerce' ),
					'type'     => 'select',
					'choices'  => __( 'Small', 'bright-addons-for-woocommerce' ) . '|0, ' . __( 'Medium', 'bright-addons-for-woocommerce' ) . '|2, ' . __( 'Large', 'bright-addons-for-woocommerce' ) . '|4',
					'required' => 'yes',
				),
			),
			array(
				'name' => __( 'Extras', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label'   => __( 'Extras', 'bright-addons-for-woocommerce' ),
					'type'    => 'checkboxes',
					'choices' => __( 'Greeting card', 'bright-addons-for-woocommerce' ) . '|2, ' . __( 'Ribbon', 'bright-addons-for-woocommerce' ) . '|1.5',
				),
			),
			array(
				'name' => __( 'Color choice', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label'   => __( 'Color', 'bright-addons-for-woocommerce' ),
					'type'    => 'color',
					'choices' => __( 'Red', 'bright-addons-for-woocommerce' ) . '|0|#e11d48, ' . __( 'Blue', 'bright-addons-for-woocommerce' ) . '|0|#2563eb, ' . __( 'Gold', 'bright-addons-for-woocommerce' ) . '|2|#d4a017',
				),
			),
			array(
				'name' => __( 'Delivery date', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label' => __( 'Delivery date', 'bright-addons-for-woocommerce' ),
					'type'  => 'date',
				),
			),
			array(
				'name' => __( 'Extra quantity', 'bright-addons-for-woocommerce' ),
				'row'  => array(
					'label'      => __( 'Extra pieces', 'bright-addons-for-woocommerce' ),
					'type'       => 'range',
					'choices'    => '0|10|1',
					'price'      => '2',
					'price_type' => 'unit',
				),
			),
		);
	}

	/**
	 * Print the builder.
	 *
	 * @param string $name    Input name.
	 * @param array  $columns Columns from BAFW_Product_Addons::columns().
	 * @param array  $types   Types.
	 * @param array  $rows    Saved rows.
	 */
	public static function render( $name, $columns, $types, $rows ) {
		$presets = array();
		foreach ( self::presets() as $preset ) {
			// Skip presets that need a price type this edition does not have (per character, per unit).
			if ( ! empty( $preset['row']['price_type'] ) && ! isset( $columns['price_type'] ) ) {
				continue;
			}
			if ( isset( $types[ $preset['row']['type'] ] ) ) {
				$presets[] = $preset;
			}
		}
		echo '<div class="bafw-ab" data-name="' . esc_attr( $name ) . '">';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '_ui" value="1">';
		echo '<div class="bafw-ab__intro"><p>' . esc_html__( 'Add the options shoppers fill in before "Add to cart", like gift wrap, engraving or a size. Each option is a card: give it a name, pick a type, then set its choices and prices. Drag the cards to change the order.', 'bright-addons-for-woocommerce' ) . '</p></div>';
		echo '<div class="bafw-ab__empty"' . ( $rows ? ' hidden' : '' ) . '><strong>' . esc_html__( 'No add-ons yet', 'bright-addons-for-woocommerce' ) . '</strong><span>' . esc_html__( 'Start with a ready made add-on below or add your own field.', 'bright-addons-for-woocommerce' ) . '</span></div>';
		echo '<div class="bafw-ab__list">';
		$i = 0;
		foreach ( $rows as $row ) {
			self::card( $name, $columns, $types, (array) $row, (string) $i, false );
			++$i;
		}
		echo '</div>';
		echo '<template class="bafw-ab__tpl">';
		self::card( $name, $columns, $types, array(), '__i__', true );
		echo '</template>';

		echo '<div class="bafw-ab__add">';
		echo '<div class="bafw-ab__addrow"><button type="button" class="button button-primary bafw-ab__new" aria-expanded="false">' . esc_html__( '+ Add field', 'bright-addons-for-woocommerce' ) . '</button>';
		if ( $presets ) {
			echo '<span class="bafw-ab__presets-label">' . esc_html__( 'or add a ready made one:', 'bright-addons-for-woocommerce' ) . '</span>';
			foreach ( $presets as $preset ) {
				echo '<button type="button" class="button bafw-ab__preset" data-row="' . esc_attr( (string) wp_json_encode( $preset['row'] ) ) . '">' . esc_html( $preset['name'] ) . '</button>';
			}
		}
		echo '</div>';
		echo '<div class="bafw-ab__picker" hidden>';
		$hints = self::hints();
		foreach ( self::grouped( $types ) as $group ) {
			echo '<div class="bafw-ab__pgroup"><span class="bafw-ab__plabel">' . esc_html( $group['label'] ) . '</span><div class="bafw-ab__pgrid">';
			foreach ( $group['types'] as $type => $label ) {
				echo '<button type="button" class="bafw-ab__ptype" data-type="' . esc_attr( $type ) . '"><span class="bafw-ab__ticon bafw-ab__ticon--' . esc_attr( $type ) . '" aria-hidden="true"></span><strong>' . esc_html( $label ) . '</strong><small>' . esc_html( isset( $hints[ $type ] ) ? $hints[ $type ] : '' ) . '</small></button>';
			}
			echo '</div></div>';
		}
		echo '</div></div>';
		echo '</div>';
	}

	/**
	 * Types sorted into groups; types from add-ons that are not known go to "Other".
	 *
	 * @param array $types Types.
	 * @return array
	 */
	protected static function grouped( $types ) {
		$out  = array();
		$seen = array();
		foreach ( self::groups() as $key => $group ) {
			$list = array();
			foreach ( $group['types'] as $type ) {
				if ( isset( $types[ $type ] ) ) {
					$list[ $type ] = $types[ $type ];
					$seen[]        = $type;
				}
			}
			if ( $list ) {
				$out[ $key ] = array(
					'label' => $group['label'],
					'types' => $list,
				);
			}
		}
		$other = array_diff_key( $types, array_flip( $seen ) );
		if ( $other ) {
			$out['other'] = array(
				'label' => __( 'Other', 'bright-addons-for-woocommerce' ),
				'types' => $other,
			);
		}
		return $out;
	}

	/**
	 * One add-on card.
	 *
	 * @param string $name    Input name.
	 * @param array  $columns Columns.
	 * @param array  $types   Types.
	 * @param array  $row     Values.
	 * @param string $index   Index.
	 * @param bool   $open    Open the card.
	 */
	protected static function card( $name, $columns, $types, $row, $index, $open ) {
		$base  = $name . '[' . $index . ']';
		$val   = static function ( $key, $fallback = '' ) use ( $row, $columns ) {
			if ( isset( $row[ $key ] ) && '' !== $row[ $key ] ) {
				return (string) $row[ $key ];
			}
			if ( '' !== $fallback ) {
				return $fallback;
			}
			return isset( $columns[ $key ]['options'] ) ? (string) key( $columns[ $key ]['options'] ) : '';
		};
		$type  = $val( 'type', 'checkbox' );
		$type  = isset( $types[ $type ] ) ? $type : (string) key( $types );
		$has   = static function ( $key ) use ( $columns ) {
			return isset( $columns[ $key ] );
		};
		$label = $val( 'label' );

		echo '<div class="bafw-ab__card' . ( $open ? ' is-open' : '' ) . '" data-type="' . esc_attr( $type ) . '">';

		// Head.
		echo '<div class="bafw-ab__head">';
		echo '<span class="bafw-ab__drag" title="' . esc_attr__( 'Drag to reorder', 'bright-addons-for-woocommerce' ) . '" aria-hidden="true"></span>';
		echo '<span class="bafw-ab__ticon bafw-ab__ticon--' . esc_attr( $type ) . '" aria-hidden="true"></span>';
		echo '<button type="button" class="bafw-ab__toggle" aria-expanded="' . ( $open ? 'true' : 'false' ) . '"><span class="bafw-ab__title">' . esc_html( '' !== $label ? $label : __( 'New field', 'bright-addons-for-woocommerce' ) ) . '</span><span class="bafw-ab__meta"></span></button>';
		echo '<button type="button" class="button-link bafw-ab__dup">' . esc_html__( 'Duplicate', 'bright-addons-for-woocommerce' ) . '</button>';
		echo '<button type="button" class="button-link bafw-ab__del">' . esc_html__( 'Delete', 'bright-addons-for-woocommerce' ) . '</button>';
		echo '</div>';

		// Body.
		echo '<div class="bafw-ab__body">';
		echo '<div class="bafw-ab__grid">';
		echo '<label class="bafw-ab__f bafw-ab__f--wide"><span>' . esc_html__( 'Field name shoppers see', 'bright-addons-for-woocommerce' ) . '</span><input type="text" class="bafw-ab__label" name="' . esc_attr( $base . '[label]' ) . '" value="' . esc_attr( $label ) . '" placeholder="' . esc_attr__( 'Gift wrap', 'bright-addons-for-woocommerce' ) . '"></label>';
		echo '<label class="bafw-ab__f"><span>' . esc_html__( 'Field type', 'bright-addons-for-woocommerce' ) . '</span><select class="bafw-ab__type" name="' . esc_attr( $base . '[type]' ) . '">';
		foreach ( self::grouped( $types ) as $group ) {
			echo '<optgroup label="' . esc_attr( $group['label'] ) . '">';
			foreach ( $group['types'] as $key => $text ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $type, $key, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</optgroup>';
		}
		echo '</select></label>';
		echo '</div>';
		echo '<p class="bafw-ab__hint"></p>';

		if ( $has( 'desc' ) ) {
			echo '<label class="bafw-ab__f bafw-ab__f--wide"><span>' . esc_html__( 'Help text under the name (optional)', 'bright-addons-for-woocommerce' ) . '</span><input type="text" name="' . esc_attr( $base . '[desc]' ) . '" value="' . esc_attr( $val( 'desc' ) ) . '" placeholder="' . esc_attr__( 'Make it a special gift', 'bright-addons-for-woocommerce' ) . '"></label>';
		}

		// Choices.
		echo '<input type="hidden" class="bafw-ab__choices" name="' . esc_attr( $base . '[choices]' ) . '" value="' . esc_attr( $val( 'choices' ) ) . '">';
		echo '<div class="bafw-ab__sec bafw-ab__opts" data-types="' . esc_attr( implode( ' ', self::CHOICE_TYPES ) ) . '">';
		echo '<div class="bafw-ab__sechead"><strong>' . esc_html__( 'Choices', 'bright-addons-for-woocommerce' ) . '</strong><span>' . esc_html__( 'The price is added when a shopper picks the choice. Leave it empty for free choices.', 'bright-addons-for-woocommerce' ) . '</span></div>';
		echo '<div class="bafw-ab__olist"></div>';
		echo '<button type="button" class="button bafw-ab__oadd">' . esc_html__( '+ Add choice', 'bright-addons-for-woocommerce' ) . '</button>';
		echo '</div>';
		echo '<div class="bafw-ab__sec bafw-ab__range" data-types="range">';
		echo '<div class="bafw-ab__sechead"><strong>' . esc_html__( 'Slider', 'bright-addons-for-woocommerce' ) . '</strong></div><div class="bafw-ab__grid bafw-ab__grid--3">';
		echo '<label class="bafw-ab__f"><span>' . esc_html__( 'Lowest', 'bright-addons-for-woocommerce' ) . '</span><input type="number" step="any" class="bafw-ab__rmin" value="0"></label>';
		echo '<label class="bafw-ab__f"><span>' . esc_html__( 'Highest', 'bright-addons-for-woocommerce' ) . '</span><input type="number" step="any" class="bafw-ab__rmax" value="10"></label>';
		echo '<label class="bafw-ab__f"><span>' . esc_html__( 'Step', 'bright-addons-for-woocommerce' ) . '</span><input type="number" step="any" min="0" class="bafw-ab__rstep" value="1"></label>';
		echo '</div></div>';

		// Price.
		if ( $has( 'price' ) || $has( 'price_type' ) ) {
			echo '<div class="bafw-ab__sec bafw-ab__price" data-types-not="heading">';
			echo '<div class="bafw-ab__sechead"><strong>' . esc_html__( 'Price', 'bright-addons-for-woocommerce' ) . '</strong><span class="bafw-ab__pricehelp"></span></div><div class="bafw-ab__grid">';
			if ( $has( 'price' ) ) {
				echo '<label class="bafw-ab__f bafw-ab__pricebox" data-types-not="' . esc_attr( implode( ' ', self::CHOICE_TYPES ) . ' heading' ) . '"><span>' . esc_html__( 'Extra price', 'bright-addons-for-woocommerce' ) . ' (' . esc_html( get_woocommerce_currency_symbol() ) . ')</span><input type="number" step="any" min="0" name="' . esc_attr( $base . '[price]' ) . '" value="' . esc_attr( $val( 'price' ) ) . '" placeholder="0"></label>';
			}
			if ( $has( 'price_type' ) ) {
				echo '<label class="bafw-ab__f"><span>' . esc_html__( 'How the price is counted', 'bright-addons-for-woocommerce' ) . '</span><select class="bafw-ab__ptypesel" name="' . esc_attr( $base . '[price_type]' ) . '">';
				foreach ( $columns['price_type']['options'] as $key => $text ) {
					echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( $val( 'price_type' ), (string) $key, false ) . '>' . esc_html( $text ) . '</option>';
				}
				echo '</select></label>';
			}
			echo '</div></div>';
		}

		// Settings.
		echo '<div class="bafw-ab__sec"><div class="bafw-ab__sechead"><strong>' . esc_html__( 'Settings', 'bright-addons-for-woocommerce' ) . '</strong></div><div class="bafw-ab__grid bafw-ab__grid--auto">';
		if ( $has( 'required' ) ) {
			echo '<label class="bafw-ab__check" data-types-not="heading"><input type="checkbox" name="' . esc_attr( $base . '[required]' ) . '" value="yes"' . checked( 'yes', $val( 'required', 'no' ), false ) . '> ' . esc_html__( 'Required (shoppers must fill it in)', 'bright-addons-for-woocommerce' ) . '</label>';
		}
		if ( $has( 'max' ) ) {
			echo '<label class="bafw-ab__f" data-types="text textarea"><span>' . esc_html__( 'Max characters', 'bright-addons-for-woocommerce' ) . '</span><input type="number" min="0" step="1" name="' . esc_attr( $base . '[max]' ) . '" value="' . esc_attr( $val( 'max' ) ) . '" placeholder="' . esc_attr__( 'No limit', 'bright-addons-for-woocommerce' ) . '"></label>';
		}
		if ( $has( 'width' ) ) {
			echo '<label class="bafw-ab__f"><span>' . esc_html__( 'Width on the product page', 'bright-addons-for-woocommerce' ) . '</span><select name="' . esc_attr( $base . '[width]' ) . '">';
			foreach ( $columns['width']['options'] as $key => $text ) {
				echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( $val( 'width' ), (string) $key, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select></label>';
		}
		if ( $has( 'icon' ) ) {
			echo '<div class="bafw-ab__f bafw-ab__icon"><span>' . esc_html__( 'Icon (optional)', 'bright-addons-for-woocommerce' ) . '</span>' . wp_kses( BAFW_Fields::icon_picker( $base . '[icon]', $val( 'icon', 'none' ), __( 'Icon', 'bright-addons-for-woocommerce' ) ), bafw_ui_kses() ) . '</div>';
		}
		echo '</div></div>';

		// Condition.
		if ( $has( 'show_if' ) ) {
			echo '<div class="bafw-ab__sec bafw-ab__cond"><div class="bafw-ab__sechead"><strong>' . esc_html__( 'Show this field', 'bright-addons-for-woocommerce' ) . '</strong><span>' . esc_html__( 'Show it all the time, or only after a shopper fills in another field.', 'bright-addons-for-woocommerce' ) . '</span></div>';
			echo '<input type="hidden" class="bafw-ab__showif" name="' . esc_attr( $base . '[show_if]' ) . '" value="' . esc_attr( $val( 'show_if' ) ) . '">';
			echo '<div class="bafw-ab__grid"><label class="bafw-ab__f"><span>' . esc_html__( 'When', 'bright-addons-for-woocommerce' ) . '</span><select class="bafw-ab__cfield"></select></label>';
			echo '<label class="bafw-ab__f bafw-ab__cvalwrap"><span>' . esc_html__( 'Is', 'bright-addons-for-woocommerce' ) . '</span><select class="bafw-ab__cval"></select><input type="text" class="bafw-ab__ctext" placeholder="' . esc_attr__( 'Any value', 'bright-addons-for-woocommerce' ) . '" hidden></label></div>';
			echo '</div>';
		}

		echo '</div></div>';
	}

	/**
	 * Builder files on the product screen.
	 *
	 * @param string $hook Screen.
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_post_type() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'bafw-addons-builder', BAFW_URL . 'assets/css/addons-builder.css', array(), BAFW_VERSION );
		wp_enqueue_script( 'bafw-addons-builder', BAFW_URL . 'assets/js/addons-builder.js', array( 'jquery', 'jquery-ui-sortable' ), BAFW_VERSION, true );
		wp_localize_script(
			'bafw-addons-builder',
			'bafwAddonsBuilder',
			array(
				'hints'  => self::hints(),
				'choice' => self::CHOICE_TYPES,
				'text'   => array(
					'newField'   => __( 'New field', 'bright-addons-for-woocommerce' ),
					'choiceName' => __( 'Choice name', 'bright-addons-for-woocommerce' ),
					'price'      => __( 'Extra price', 'bright-addons-for-woocommerce' ),
					'remove'     => __( 'Remove choice', 'bright-addons-for-woocommerce' ),
					'image'      => __( 'Choose image', 'bright-addons-for-woocommerce' ),
					'imageTitle' => __( 'Choice image', 'bright-addons-for-woocommerce' ),
					'useImage'   => __( 'Use this image', 'bright-addons-for-woocommerce' ),
					'always'     => __( 'Always show', 'bright-addons-for-woocommerce' ),
					'anyValue'   => __( 'filled in (any value)', 'bright-addons-for-woocommerce' ),
					'ticked'     => __( 'ticked', 'bright-addons-for-woocommerce' ),
					'notTicked'  => __( 'not ticked', 'bright-addons-for-woocommerce' ),
					'equals'     => __( 'this exact text', 'bright-addons-for-woocommerce' ),
					'required'   => __( 'Required', 'bright-addons-for-woocommerce' ),
					'choices'    => __( 'choices', 'bright-addons-for-woocommerce' ),
					'confirm'    => __( 'Delete this field?', 'bright-addons-for-woocommerce' ),
					'copy'       => __( '(copy)', 'bright-addons-for-woocommerce' ),
					'priceFixed' => __( 'Added once to the product price.', 'bright-addons-for-woocommerce' ),
					'pricePct'   => __( 'A percent of the product price.', 'bright-addons-for-woocommerce' ),
					'priceUnit'  => __( 'Multiplied by the number the shopper enters.', 'bright-addons-for-woocommerce' ),
					'priceChar'  => __( 'Multiplied by the number of characters typed.', 'bright-addons-for-woocommerce' ),
					'currency'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				),
			)
		);
	}
}
