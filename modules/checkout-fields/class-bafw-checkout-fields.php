<?php
/**
 * Checkout Field Editor module.
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Edit the default checkout fields and add your own, in the classic and the block checkout.
 */
class BAFW_Checkout_Fields extends BAFW_Module {

	/**
	 * Module id.
	 *
	 * @return string
	 */
	public function id() {
		return 'checkout_fields';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Checkout Field Editor', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description() {
		return __( 'Rename, hide, require and reorder checkout fields, and add your own. Works with the classic and the block checkout.', 'bright-addons-for-woocommerce' );
	}

	/**
	 * Icon.
	 *
	 * @return string
	 */
	public function icon() {
		return 'form';
	}

	/**
	 * Pro extras.
	 *
	 * @return string[]
	 */
	public function pro_features() {
		return array(
			__( 'Radio, date, time and multi-select fields', 'bright-addons-for-woocommerce' ),
			__( 'Show a field only when the cart has chosen products or categories', 'bright-addons-for-woocommerce' ),
			__( 'Paid options: a checked box or chosen option adds a fee', 'bright-addons-for-woocommerce' ),
		);
	}

	/**
	 * Core fields that can be edited.
	 *
	 * @return array section => [ key => default label ]
	 */
	public function core_fields() {
		return array(
			'billing'  => array(
				'first_name' => __( 'First name', 'bright-addons-for-woocommerce' ),
				'last_name'  => __( 'Last name', 'bright-addons-for-woocommerce' ),
				'company'    => __( 'Company name', 'bright-addons-for-woocommerce' ),
				'country'    => __( 'Country / Region', 'bright-addons-for-woocommerce' ),
				'address_1'  => __( 'Street address', 'bright-addons-for-woocommerce' ),
				'address_2'  => __( 'Apartment, suite, unit, etc.', 'bright-addons-for-woocommerce' ),
				'city'       => __( 'Town / City', 'bright-addons-for-woocommerce' ),
				'state'      => __( 'State / County', 'bright-addons-for-woocommerce' ),
				'postcode'   => __( 'Postcode / ZIP', 'bright-addons-for-woocommerce' ),
				'phone'      => __( 'Phone', 'bright-addons-for-woocommerce' ),
				'email'      => __( 'Email address', 'bright-addons-for-woocommerce' ),
			),
			'shipping' => array(
				'first_name' => __( 'First name', 'bright-addons-for-woocommerce' ),
				'last_name'  => __( 'Last name', 'bright-addons-for-woocommerce' ),
				'company'    => __( 'Company name', 'bright-addons-for-woocommerce' ),
				'country'    => __( 'Country / Region', 'bright-addons-for-woocommerce' ),
				'address_1'  => __( 'Street address', 'bright-addons-for-woocommerce' ),
				'address_2'  => __( 'Apartment, suite, unit, etc.', 'bright-addons-for-woocommerce' ),
				'city'       => __( 'Town / City', 'bright-addons-for-woocommerce' ),
				'state'      => __( 'State / County', 'bright-addons-for-woocommerce' ),
				'postcode'   => __( 'Postcode / ZIP', 'bright-addons-for-woocommerce' ),
			),
			'order'    => array(
				'comments' => __( 'Order notes', 'bright-addons-for-woocommerce' ),
			),
		);
	}

	/**
	 * Field types for custom fields.
	 *
	 * @return array
	 */
	public function field_types() {
		/**
		 * Custom checkout field types.
		 *
		 * @param array $types type => label.
		 */
		return apply_filters(
			'bafw_checkout_field_types',
			array(
				'text'     => __( 'Text', 'bright-addons-for-woocommerce' ),
				'textarea' => __( 'Text area', 'bright-addons-for-woocommerce' ),
				'email'    => __( 'Email', 'bright-addons-for-woocommerce' ),
				'tel'      => __( 'Phone', 'bright-addons-for-woocommerce' ),
				'number'   => __( 'Number', 'bright-addons-for-woocommerce' ),
				'select'   => __( 'Dropdown', 'bright-addons-for-woocommerce' ),
				'checkbox' => __( 'Checkbox', 'bright-addons-for-woocommerce' ),
			)
		);
	}

	/**
	 * Repeater columns for custom fields.
	 *
	 * @return array
	 */
	public function columns() {
		/**
		 * Columns of the custom checkout fields table.
		 *
		 * @param array $columns Columns.
		 */
		return apply_filters(
			'bafw_checkout_field_columns',
			array(
				'section'     => array(
					'label'   => __( 'Section', 'bright-addons-for-woocommerce' ),
					'type'    => 'select',
					'options' => array(
						'billing'  => __( 'Billing', 'bright-addons-for-woocommerce' ),
						'shipping' => __( 'Shipping', 'bright-addons-for-woocommerce' ),
						'order'    => __( 'Order', 'bright-addons-for-woocommerce' ),
					),
				),
				'key'         => array(
					'label'       => __( 'Field name', 'bright-addons-for-woocommerce' ),
					'type'        => 'text',
					'placeholder' => 'gift_note',
				),
				'label'       => array(
					'label' => __( 'Label', 'bright-addons-for-woocommerce' ),
					'type'  => 'text',
				),
				'type'        => array(
					'label'   => __( 'Type', 'bright-addons-for-woocommerce' ),
					'type'    => 'select',
					'options' => $this->field_types(),
				),
				'options'     => array(
					'label'       => __( 'Choices (comma separated)', 'bright-addons-for-woocommerce' ),
					'type'        => 'text',
					'placeholder' => 'Red, Blue',
				),
				'placeholder' => array(
					'label' => __( 'Placeholder', 'bright-addons-for-woocommerce' ),
					'type'  => 'text',
				),
				'required'    => array(
					'label' => __( 'Required', 'bright-addons-for-woocommerce' ),
					'type'  => 'checkbox',
					'width' => '70px',
				),
				'enabled'     => array(
					'label'   => __( 'On', 'bright-addons-for-woocommerce' ),
					'type'    => 'checkbox',
					'default' => 'yes',
					'width'   => '50px',
				),
			)
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	protected function fields() {
		return array(
			array(
				'title' => __( 'Default fields', 'bright-addons-for-woocommerce' ),
				'id'    => $this->opt( 'core' ),
				'type'  => 'bafw_core_fields',
			),
			array(
				'title'     => __( 'Your fields', 'bright-addons-for-woocommerce' ),
				'id'        => $this->opt( 'custom' ),
				'type'      => 'bafw_repeater',
				'columns'   => $this->columns(),
				'default'   => array(),
				'add_label' => __( 'Add field', 'bright-addons-for-woocommerce' ),
				'desc'      => __( 'Field name: lowercase letters, numbers and underscores, unique. Values are saved on the order and shown in the order screen, emails and the customer\'s order page. In the block checkout, Billing fields show in the Contact section and Shipping fields in the address forms.', 'bright-addons-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Show in emails', 'bright-addons-for-woocommerce' ),
				'desc'    => __( 'Add your fields to order emails', 'bright-addons-for-woocommerce' ),
				'id'      => $this->opt( 'in_emails' ),
				'type'    => 'checkbox',
				'default' => 'yes',
			),
		);
	}

	/**
	 * Admin field type hooks (needed on the settings screen even while the module is off).
	 */
	public function always() {
		if ( is_admin() ) {
			add_action( 'woocommerce_admin_field_bafw_core_fields', array( $this, 'core_fields_table' ) );
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $this->opt( 'core' ), array( $this, 'sanitize_core' ), 10, 3 );
		}
	}

	/**
	 * Start.
	 */
	public function init() {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'classic_fields' ), 1000 );
		add_filter( 'woocommerce_get_country_locale_default', array( $this, 'locale_default' ), 1000 );
		add_filter( 'woocommerce_get_country_locale', array( $this, 'locale_countries' ), 1000 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_order_fields' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'admin_billing' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'admin_shipping' ) );
		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'customer_view' ) );
		if ( $this->on( 'in_emails' ) ) {
			add_filter( 'woocommerce_email_order_meta_fields', array( $this, 'email_fields' ), 10, 3 );
		}
		$this->register_block_fields();
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Core field overrides: "section_key" => [ label, required (yes/no/''), hidden (yes/no), priority ].
	 *
	 * @return array
	 */
	public function core_settings() {
		$value = get_option( $this->opt( 'core' ), array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Custom fields that are on.
	 *
	 * @return array
	 */
	public function custom_fields() {
		$rows  = get_option( $this->opt( 'custom' ), array() );
		$types = $this->field_types();
		$out   = array();
		$seen  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$key = isset( $row['key'] ) ? substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $row['key'] ) ), 0, 40 ) : '';
			if ( '' === $key || isset( $seen[ $key ] ) || ( isset( $row['enabled'] ) && 'no' === $row['enabled'] ) ) {
				continue;
			}
			$seen[ $key ]   = true;
			$row['key']     = $key;
			$row['type']    = isset( $row['type'], $types[ $row['type'] ] ) ? $row['type'] : 'text';
			$row['label']   = '' !== trim( (string) ( isset( $row['label'] ) ? $row['label'] : '' ) ) ? $row['label'] : ucwords( str_replace( '_', ' ', $key ) );
			$row['section'] = isset( $row['section'] ) && in_array( $row['section'], array( 'billing', 'shipping', 'order' ), true ) ? $row['section'] : 'order';
			$out[]          = $row;
		}
		/**
		 * Custom checkout fields that will be shown.
		 *
		 * @param array $out Fields.
		 */
		return apply_filters( 'bafw_checkout_custom_fields', $out );
	}

	/**
	 * Choices of a select-like field.
	 *
	 * @param array $field Field.
	 * @return array value => label
	 */
	public function choices( $field ) {
		$out = array();
		foreach ( explode( ',', (string) ( isset( $field['options'] ) ? $field['options'] : '' ) ) as $choice ) {
			$choice = trim( $choice );
			if ( '' !== $choice ) {
				$out[ sanitize_title( $choice ) ] = $choice;
			}
		}
		return $out;
	}

	/**
	 * Classic checkout key of a custom field.
	 *
	 * @param array $field Field.
	 * @return string
	 */
	public function classic_key( $field ) {
		if ( 'order' === $field['section'] ) {
			return 'bafw_' . $field['key'];
		}
		return $field['section'] . '_bafw_' . $field['key'];
	}

	/* ------------------------------------------------------------------ */
	/* Classic checkout                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Apply edits and add fields.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function classic_fields( $fields ) {
		foreach ( $this->core_settings() as $id => $set ) {
			list( $section, $key ) = array_pad( explode( '|', $id, 2 ), 2, '' );
			$field_key             = 'order' === $section ? 'order_' . $key : $section . '_' . $key;
			if ( ! isset( $fields[ $section ][ $field_key ] ) ) {
				continue;
			}
			if ( 'yes' === $set['hidden'] && ! in_array( $key, array( 'email', 'country' ), true ) ) {
				unset( $fields[ $section ][ $field_key ] );
				continue;
			}
			if ( '' !== $set['label'] ) {
				$fields[ $section ][ $field_key ]['label'] = $set['label'];
			}
			if ( 'yes' === $set['required'] ) {
				$fields[ $section ][ $field_key ]['required'] = true;
			} elseif ( 'no' === $set['required'] && 'email' !== $key ) {
				$fields[ $section ][ $field_key ]['required'] = false;
			}
			if ( '' !== $set['priority'] ) {
				$fields[ $section ][ $field_key ]['priority'] = (int) $set['priority'];
			}
		}

		$priority = 200;
		foreach ( $this->custom_fields() as $field ) {
			$priority += 10;
			$args      = array(
				'label'       => $field['label'],
				'placeholder' => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
				'required'    => isset( $field['required'] ) && 'yes' === $field['required'],
				'class'       => array( 'form-row-wide', 'bafw-cf' ),
				'priority'    => $priority,
				'type'        => $field['type'],
			);
			if ( in_array( $field['type'], array( 'select', 'radio', 'multiselect' ), true ) ) {
				$choices         = $this->choices( $field );
				$args['options'] = 'select' === $field['type'] ? array( '' => __( 'Choose an option', 'bright-addons-for-woocommerce' ) ) + $choices : $choices;
			}
			if ( 'number' === $field['type'] ) {
				$args['custom_attributes'] = array( 'step' => 'any' );
			}
			if ( 'email' === $field['type'] ) {
				$args['validate'] = array( 'email' );
			}
			if ( 'tel' === $field['type'] ) {
				$args['validate'] = array( 'phone' );
			}
			/**
			 * Arguments of a custom field in the classic checkout.
			 *
			 * @param array|false $args  Arguments, false to skip the field.
			 * @param array       $field Field settings.
			 */
			$args = apply_filters( 'bafw_checkout_classic_field_args', $args, $field );
			if ( $args ) {
				$fields[ $field['section'] ][ $this->classic_key( $field ) ] = $args;
			}
		}

		return $fields;
	}

	/**
	 * Save order-section fields (WooCommerce saves billing_ and shipping_ fields itself).
	 *
	 * @param WC_Order $order Order.
	 * @param array    $data  Posted checkout data.
	 */
	public function save_order_fields( $order, $data ) {
		foreach ( $this->custom_fields() as $field ) {
			if ( 'order' !== $field['section'] ) {
				continue;
			}
			$key = $this->classic_key( $field );
			if ( isset( $data[ $key ] ) && '' !== $data[ $key ] && array() !== $data[ $key ] ) {
				$value = is_array( $data[ $key ] ) ? implode( ', ', array_map( 'wc_clean', $data[ $key ] ) ) : wc_clean( $data[ $key ] );
				$order->update_meta_data( '_' . $key, $value );
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/* Address locale (labels / required / hidden in both checkouts)       */
	/* ------------------------------------------------------------------ */

	/**
	 * Locale changes for address fields.
	 *
	 * @return array key => props
	 */
	protected function locale_changes() {
		$out = array();
		foreach ( $this->core_settings() as $id => $set ) {
			list( $section, $key ) = array_pad( explode( '|', $id, 2 ), 2, '' );
			if ( 'billing' !== $section || in_array( $key, array( 'email', 'phone', 'country' ), true ) ) {
				continue;
			}
			$props = array();
			if ( '' !== $set['label'] ) {
				$props['label'] = $set['label'];
			}
			if ( 'yes' === $set['required'] ) {
				$props['required'] = true;
			} elseif ( 'no' === $set['required'] ) {
				$props['required'] = false;
			}
			if ( 'yes' === $set['hidden'] ) {
				$props['hidden']   = true;
				$props['required'] = false;
			}
			if ( '' !== $set['priority'] ) {
				$props['priority'] = (int) $set['priority'];
			}
			if ( $props ) {
				$out[ $key ] = $props;
			}
		}
		return $out;
	}

	/**
	 * Default locale.
	 *
	 * @param array $locale Locale.
	 * @return array
	 */
	public function locale_default( $locale ) {
		foreach ( $this->locale_changes() as $key => $props ) {
			$locale[ $key ] = array_merge( isset( $locale[ $key ] ) ? (array) $locale[ $key ] : array(), $props );
		}
		return $locale;
	}

	/**
	 * Country locales (these override the default, so apply the changes to each).
	 *
	 * @param array $locales Locales.
	 * @return array
	 */
	public function locale_countries( $locales ) {
		$changes = $this->locale_changes();
		if ( ! $changes ) {
			return $locales;
		}
		foreach ( $locales as $country => $fields ) {
			foreach ( $changes as $key => $props ) {
				if ( isset( $fields[ $key ] ) ) {
					$locales[ $country ][ $key ] = array_merge( (array) $fields[ $key ], $props );
				}
			}
		}
		return $locales;
	}

	/* ------------------------------------------------------------------ */
	/* Block checkout                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * Register custom fields with WooCommerce's Additional Checkout Fields API.
	 */
	protected function register_block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		$map = array(
			'billing'  => 'contact',
			'shipping' => 'address',
			'order'    => 'order',
		);
		foreach ( $this->custom_fields() as $field ) {
			$type = in_array( $field['type'], array( 'select', 'radio', 'multiselect' ), true ) ? 'select' : ( 'checkbox' === $field['type'] ? 'checkbox' : ( 'date' === $field['type'] ? 'date' : 'text' ) );
			$args = array(
				'id'       => 'bafw/' . $field['key'],
				'label'    => $field['label'],
				'location' => $map[ $field['section'] ],
				'type'     => $type,
				'required' => isset( $field['required'] ) && 'yes' === $field['required'],
			);
			if ( 'select' === $type ) {
				$options = array();
				foreach ( $this->choices( $field ) as $value => $label ) {
					$options[] = array(
						'value' => (string) $value,
						'label' => $label,
					);
				}
				if ( ! $options ) {
					continue;
				}
				$args['options'] = $options;
			}
			if ( 'email' === $field['type'] ) {
				$args['attributes']        = array( 'autocomplete' => 'email' );
				$args['validate_callback'] = static function ( $value ) {
					if ( '' !== (string) $value && ! is_email( $value ) ) {
						return new WP_Error( 'bafw_invalid_email', __( 'Please enter a valid email address.', 'bright-addons-for-woocommerce' ) );
					}
					return true;
				};
			}
			if ( 'tel' === $field['type'] ) {
				$args['attributes'] = array( 'autocomplete' => 'tel' );
			}
			if ( 'number' === $field['type'] ) {
				$args['validate_callback'] = static function ( $value ) {
					if ( '' !== (string) $value && ! is_numeric( $value ) ) {
						return new WP_Error( 'bafw_invalid_number', __( 'Please enter a number.', 'bright-addons-for-woocommerce' ) );
					}
					return true;
				};
			}
			/**
			 * Arguments of a custom field in the block checkout.
			 *
			 * @param array|false $args  Arguments, false to skip.
			 * @param array       $field Field settings.
			 */
			$args = apply_filters( 'bafw_checkout_block_field_args', $args, $field );
			if ( ! $args ) {
				continue;
			}
			try {
				woocommerce_register_additional_checkout_field( $args );
			} catch ( Exception $e ) {
				// A field that WooCommerce rejects is skipped; the rest keep working.
				continue;
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/* Showing saved values                                                */
	/* ------------------------------------------------------------------ */

	/**
	 * Saved values of an order (classic orders; block orders are shown by WooCommerce itself).
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $section Section or '' for all.
	 * @return array label => value
	 */
	public function order_values( $order, $section = '' ) {
		$out = array();
		if ( ! $order instanceof WC_Order ) {
			return $out;
		}
		foreach ( $this->custom_fields() as $field ) {
			if ( $section && $field['section'] !== $section ) {
				continue;
			}
			$value = $order->get_meta( '_' . $this->classic_key( $field ) );
			if ( '' === $value || null === $value ) {
				continue;
			}
			if ( 'checkbox' === $field['type'] ) {
				$value = $value ? __( 'Yes', 'bright-addons-for-woocommerce' ) : __( 'No', 'bright-addons-for-woocommerce' );
			} elseif ( 'select' === $field['type'] || 'radio' === $field['type'] ) {
				$choices = $this->choices( $field );
				$value   = isset( $choices[ $value ] ) ? $choices[ $value ] : $value;
			}
			$out[ $field['label'] ] = (string) $value;
		}
		return $out;
	}

	/**
	 * Print label: value lines.
	 *
	 * @param array $values Values.
	 */
	protected function print_values( $values ) {
		foreach ( $values as $label => $value ) {
			echo '<p class="bafw-cf-value"><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
		}
	}

	/**
	 * Order screen: billing and order fields.
	 *
	 * @param WC_Order $order Order.
	 */
	public function admin_billing( $order ) {
		$this->print_values( $this->order_values( $order, 'billing' ) + $this->order_values( $order, 'order' ) );
	}

	/**
	 * Order screen: shipping fields.
	 *
	 * @param WC_Order $order Order.
	 */
	public function admin_shipping( $order ) {
		$this->print_values( $this->order_values( $order, 'shipping' ) );
	}

	/**
	 * Thank you page and My Account order view.
	 *
	 * @param WC_Order $order Order.
	 */
	public function customer_view( $order ) {
		$values = $this->order_values( $order );
		if ( ! $values ) {
			return;
		}
		echo '<section class="woocommerce-customer-details bafw-cf-details"><h2 class="woocommerce-column__title">' . esc_html__( 'Additional information', 'bright-addons-for-woocommerce' ) . '</h2>';
		$this->print_values( $values );
		echo '</section>';
	}

	/**
	 * Order emails.
	 *
	 * @param array    $fields        Fields.
	 * @param bool     $sent_to_admin To admin.
	 * @param WC_Order $order         Order.
	 * @return array
	 */
	public function email_fields( $fields, $sent_to_admin, $order ) {
		foreach ( $this->order_values( $order ) as $label => $value ) {
			$fields[ 'bafw_' . sanitize_key( $label ) ] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		return $fields;
	}

	/* ------------------------------------------------------------------ */
	/* Admin: default fields table                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Table of default fields.
	 *
	 * @param array $field Settings field.
	 */
	public function core_fields_table( $field ) {
		$saved    = $this->core_settings();
		$sections = array(
			'billing'  => __( 'Billing', 'bright-addons-for-woocommerce' ),
			'shipping' => __( 'Shipping', 'bright-addons-for-woocommerce' ),
			'order'    => __( 'Order', 'bright-addons-for-woocommerce' ),
		);
		?>
		<tr valign="top">
			<th scope="row" class="titledesc"><label><?php echo esc_html( $field['title'] ); ?></label></th>
			<td class="forminp">
				<table class="widefat striped bafw-records">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Field', 'bright-addons-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'New label (empty = default)', 'bright-addons-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Required', 'bright-addons-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Hide', 'bright-addons-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Order (priority)', 'bright-addons-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $this->core_fields() as $section => $list ) : ?>
							<?php foreach ( $list as $key => $label ) : ?>
								<?php
								$id   = $section . '|' . $key;
								$set  = isset( $saved[ $id ] ) ? $saved[ $id ] : array(
									'label'    => '',
									'required' => '',
									'hidden'   => 'no',
									'priority' => '',
								);
								$name = $field['id'] . '[' . $id . ']';
								$lock = in_array( $key, array( 'email', 'country' ), true );
								?>
								<tr>
									<td><strong><?php echo esc_html( $label ); ?></strong> <span class="bafw-pill"><?php echo esc_html( $sections[ $section ] ); ?></span></td>
									<td><input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $set['label'] ); ?>" placeholder="<?php echo esc_attr( $label ); ?>"></td>
									<td>
										<select name="<?php echo esc_attr( $name ); ?>[required]"<?php disabled( 'email' === $key ); ?>>
											<option value=""><?php esc_html_e( 'Default', 'bright-addons-for-woocommerce' ); ?></option>
											<option value="yes"<?php selected( $set['required'], 'yes' ); ?>><?php esc_html_e( 'Required', 'bright-addons-for-woocommerce' ); ?></option>
											<option value="no"<?php selected( $set['required'], 'no' ); ?>><?php esc_html_e( 'Optional', 'bright-addons-for-woocommerce' ); ?></option>
										</select>
									</td>
									<td><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[hidden]" value="yes"<?php checked( $set['hidden'], 'yes' ); ?><?php disabled( $lock ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field */ __( 'Hide %s', 'bright-addons-for-woocommerce' ), $label ) ); ?>"></td>
									<td><input type="number" step="1" min="0" style="width:90px" name="<?php echo esc_attr( $name ); ?>[priority]" value="<?php echo esc_attr( $set['priority'] ); ?>"></td>
								</tr>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Email address and Country can not be hidden. In the block checkout, Company, Apartment and Phone are also set in the Checkout block settings, which take priority.', 'bright-addons-for-woocommerce' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Clean the default fields table.
	 *
	 * @param mixed $value     Value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Raw.
	 * @return array
	 */
	public function sanitize_core( $value, $option, $raw_value ) {
		$out = array();
		foreach ( $this->core_fields() as $section => $list ) {
			foreach ( $list as $key => $label ) {
				$id  = $section . '|' . $key;
				$row = is_array( $raw_value ) && isset( $raw_value[ $id ] ) && is_array( $raw_value[ $id ] ) ? $raw_value[ $id ] : array();
				$set = array(
					'label'    => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
					'required' => isset( $row['required'] ) && in_array( $row['required'], array( 'yes', 'no' ), true ) ? $row['required'] : '',
					'hidden'   => isset( $row['hidden'] ) && 'yes' === $row['hidden'] && ! in_array( $key, array( 'email', 'country' ), true ) ? 'yes' : 'no',
					'priority' => isset( $row['priority'] ) && '' !== $row['priority'] ? (string) absint( $row['priority'] ) : '',
				);
				if ( '' !== $set['label'] || '' !== $set['required'] || 'yes' === $set['hidden'] || '' !== $set['priority'] ) {
					$out[ $id ] = $set;
				}
			}
		}
		return $out;
	}
}
