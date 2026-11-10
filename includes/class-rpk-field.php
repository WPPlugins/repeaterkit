<?php
/**
 * RepeaterKit - Custom Field Type Definition
 *
 * Implements the acf_field subclass for `repeaterkit_repeater`.
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'RepeaterKit_Field' ) && class_exists( 'acf_field' ) ) :

	/**
	 * Class RepeaterKit_Field.
	 *
	 * Subclasses acf_field for repeaterkit_repeater.
	 */
	class RepeaterKit_Field extends \acf_field {

		/**
		 * Initialize the field type.
		 */
		public function initialize() {
			$this->name         = Schema::FIELD_TYPE;
			$this->label        = __( 'RepeaterKit Repeater', 'repeaterkit' );
			$this->category     = 'layout';
			$this->description  = __( 'A flexible, accessible repeater field for repeatable groups of subfields.', 'repeaterkit' );
			$this->defaults     = Schema::get_field_defaults();
			$this->show_in_rest = true;
			$this->supports     = array(
				'required'      => false,
				'bindings'      => false,
				'escaping_html' => true,
			);

			// Handle export & import of field definitions.
			$this->add_field_filter( 'acf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
			$this->add_field_filter( 'acf/prepare_field_for_import', array( $this, 'prepare_field_for_import' ) );
		}

		/**
		 * Prepare field settings for JSON / PHP export (RPK-D-001).
		 *
		 * @param array $field Field configuration.
		 * @return array
		 */
		public function prepare_field_for_export( array $field ): array {
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				if ( function_exists( 'acf_prepare_fields_for_export' ) ) {
					$field['sub_fields'] = acf_prepare_fields_for_export( $field['sub_fields'] );
				}
			}
			return $field;
		}

		/**
		 * Prepare field settings for import (RPK-D-001).
		 *
		 * @param array $field Field configuration.
		 * @return array
		 */
		public function prepare_field_for_import( array $field ): array {
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				if ( function_exists( 'acf_prepare_fields_for_import' ) ) {
					$field['sub_fields'] = acf_prepare_fields_for_import( $field['sub_fields'] );
				}
			}
			return Schema::normalize_field( $field );
		}

		/**
		 * Renders the field settings on the "General" settings tab (ACF 6+) and fallback (ACF 5).
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_general_settings( array $field ): void {
			$this->render_subfields_builder_setting( $field );
			$this->render_layout_setting( $field );
			$this->render_button_label_setting( $field );
		}

		/**
		 * Fallback settings renderer for ACF 5.
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_settings( $field ) {
			$this->render_field_general_settings( $field );
			$this->render_field_validation_settings( $field );
			$this->render_field_presentation_settings( $field );
		}

		/**
		 * Renders the field settings on the "Validation" settings tab (ACF 6+).
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_validation_settings( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Minimum Rows', 'repeaterkit' ),
					'instructions' => __( 'Set the minimum number of rows required.', 'repeaterkit' ),
					'type'         => 'number',
					'name'         => 'min',
					'min'          => 0,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Maximum Rows', 'repeaterkit' ),
					'instructions' => __( 'Set the maximum number of rows allowed (0 for unlimited).', 'repeaterkit' ),
					'type'         => 'number',
					'name'         => 'max',
					'min'          => 0,
				)
			);
		}

		/**
		 * Renders the field settings on the "Presentation" settings tab (ACF 6+).
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_presentation_settings( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}

			$choices = array( '' => __( 'Default (None)', 'repeaterkit' ) );
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sf ) {
					$choices[ $sf['name'] ] = esc_html( $sf['label'] );
				}
			}

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Collapsed Row Summary Field', 'repeaterkit' ),
					'instructions' => __( 'Choose a subfield whose value will be displayed in the header when collapsed.', 'repeaterkit' ),
					'type'         => 'select',
					'name'         => 'collapsed',
					'choices'      => $choices,
				)
			);
		}

		/**
		 * Subfields builder configuration setting.
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		protected function render_subfields_builder_setting( array $field ): void {
			$field           = Schema::normalize_field( $field );
			$supported_types = Subfields::get_supported_types();

			echo '<div class="acf-field acf-field-setting-subfields rpk-subfields-setting" data-name="sub_fields">';
			echo '<div class="acf-label"><label>' . esc_html__( 'Sub Fields', 'repeaterkit' ) . '</label>';
			echo '<p class="description">' . esc_html__( 'Configure the fields that will appear inside each repeater row.', 'repeaterkit' ) . '</p></div>';
			echo '<div class="acf-input">';

			echo '<div class="rpk-subfields-table-wrap">';
			echo '<table class="rpk-subfields-table wp-list-table widefat striped">';
			echo '<thead><tr>';
			echo '<th class="rpk-col-handle" style="width: 30px;"><span class="screen-reader-text">' . esc_html__( 'Reorder', 'repeaterkit' ) . '</span></th>';
			echo '<th class="rpk-col-label">' . esc_html__( 'Label', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-name">' . esc_html__( 'Name', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-type">' . esc_html__( 'Type', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-required" style="width: 80px;">' . esc_html__( 'Required', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-actions" style="width: 80px;">' . esc_html__( 'Actions', 'repeaterkit' ) . '</th>';
			echo '</tr></thead>';
			echo '<tbody class="rpk-subfields-list">';

			$index = 0;
			if ( ! empty( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sf ) {
					$this->render_subfield_setting_row( $sf, $index, $field['prefix'] ?? 'acf_fields', $supported_types );
					++$index;
				}
			}

			echo '</tbody></table>';

			echo '<div class="rpk-subfields-actions" style="margin-top: 10px;">';
			echo '<button type="button" class="button button-secondary rpk-add-subfield">' . esc_html__( '+ Add Subfield', 'repeaterkit' ) . '</button>';
			echo '</div>';

			// Hidden template for new subfield row.
			echo '<template class="rpk-subfield-template">';
			$blank_sf = array(
				'key'      => 'field_rpk_{id}',
				'label'    => '',
				'name'     => '',
				'type'     => 'text',
				'required' => 0,
			);
			$this->render_subfield_setting_row( $blank_sf, '{index}', $field['prefix'] ?? 'acf_fields', $supported_types );
			echo '</template>';

			echo '</div></div></div>';
		}

		/**
		 * Helper to render one row in the subfield settings table.
		 *
		 * @param array      $sf              Subfield configuration.
		 * @param int|string $index           Row index.
		 * @param string     $prefix          Field name prefix.
		 * @param array      $supported_types Supported field types.
		 * @return void
		 */
		protected function render_subfield_setting_row( array $sf, $index, string $prefix, array $supported_types ): void {
			$row_prefix = "{$prefix}[sub_fields][{$index}]";
			echo '<tr class="rpk-subfield-row" data-index="' . esc_attr( (string) $index ) . '">';
			echo '<td class="rpk-col-handle" style="cursor: move; text-align: center;"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>';

			// Label.
			echo '<td>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[label]" value="' . esc_attr( $sf['label'] ?? '' ) . '" class="rpk-sf-label" placeholder="' . esc_attr__( 'Field Label', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Subfield Label', 'repeaterkit' ) . '" required />';
			echo '<input type="hidden" name="' . esc_attr( $row_prefix ) . '[key]" value="' . esc_attr( $sf['key'] ?? '' ) . '" class="rpk-sf-key" />';
			echo '</td>';

			// Name.
			echo '<td>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[name]" value="' . esc_attr( $sf['name'] ?? '' ) . '" class="rpk-sf-name" placeholder="' . esc_attr__( 'field_name', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Subfield Name', 'repeaterkit' ) . '" pattern="[a-zA-Z0-9_-]+" required />';
			echo '</td>';

			// Type.
			echo '<td>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[type]" class="rpk-sf-type" aria-label="' . esc_attr__( 'Subfield Type', 'repeaterkit' ) . '">';
			foreach ( $supported_types as $type_slug => $type_label ) {
				echo '<option value="' . esc_attr( $type_slug ) . '" ' . selected( ( $sf['type'] ?? 'text' ), $type_slug, false ) . '>' . esc_html( $type_label ) . '</option>';
			}
			echo '</select>';
			echo '</td>';

			// Required.
			echo '<td style="text-align: center;">';
			echo '<input type="checkbox" name="' . esc_attr( $row_prefix ) . '[required]" value="1" ' . checked( ! empty( $sf['required'] ), true, false ) . ' aria-label="' . esc_attr__( 'Subfield Required', 'repeaterkit' ) . '" />';
			echo '</td>';

			// Actions.
			echo '<td style="text-align: center;">';
			echo '<button type="button" class="button-link button-link-delete rpk-delete-subfield" title="' . esc_attr__( 'Delete Subfield', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Delete Subfield', 'repeaterkit' ) . '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>';
			echo '</td>';

			echo '</tr>';
		}

		/**
		 * Layout setting.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		protected function render_layout_setting( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Layout', 'repeaterkit' ),
					'instructions' => __( 'Choose how repeater rows are arranged in the editor.', 'repeaterkit' ),
					'type'         => 'radio',
					'name'         => 'layout',
					'layout'       => 'horizontal',
					'choices'      => array(
						'table' => __( 'Table', 'repeaterkit' ),
						'block' => __( 'Block', 'repeaterkit' ),
						'row'   => __( 'Row', 'repeaterkit' ),
					),
				)
			);
		}

		/**
		 * Button label setting.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		protected function render_button_label_setting( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Button Label', 'repeaterkit' ),
					'instructions' => __( 'Text displayed on the button to add a new row.', 'repeaterkit' ),
					'type'         => 'text',
					'name'         => 'button_label',
					'placeholder'  => __( 'Add Row', 'repeaterkit' ),
				)
			);
		}

		/**
		 * Load repeater values from database meta (Single-Meta Model).
		 *
		 * @param mixed $value   Value from DB.
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array Clean array of rows.
		 */
		public function load_value( $value, $post_id, $field ) {
			return Storage::load_rows( $value, $field );
		}

		/**
		 * Update repeater values to single meta row.
		 *
		 * @param mixed $value   Submitted data from $_POST['acf'][$field['key']].
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array
		 */
		public function update_value( $value, $post_id, $field ) {
			return Storage::save_rows( $value, $post_id, $field );
		}

		/**
		 * Format value for template output.
		 *
		 * @param mixed $value   Stored array of rows.
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array Formatted rows.
		 */
		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) || ! is_array( $value ) ) {
				return array();
			}

			$field         = Schema::normalize_field( $field );
			$subfields_map = array();
			foreach ( $field['sub_fields'] as $sf ) {
				$subfields_map[ $sf['name'] ] = $sf;
			}

			$formatted = array();
			foreach ( $value as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$formatted_row = array(
					'_rpk_id' => $row['_rpk_id'] ?? '',
				);
				foreach ( $subfields_map as $name => $sf ) {
					$raw_val                = $row[ $name ] ?? ( $sf['default_value'] ?? '' );
					$formatted_row[ $name ] = Subfields::format_value( $raw_val, $sf, $post_id );
				}
				$formatted[] = $formatted_row;
			}

			return (array) apply_filters( 'repeaterkit/format_rows', $formatted, $post_id, $field );
		}

		/**
		 * Validate repeater value on submission.
		 *
		 * @param bool|string $valid Validity status.
		 * @param mixed       $value Submitted array of rows.
		 * @param array       $field Field definition.
		 * @param string      $input Input name attribute (e.g. acf[field_xxx]).
		 * @return bool|string
		 */
		public function validate_value( $valid, $value, $field, $input ) {
			$field = Schema::normalize_field( $field );
			$count = is_array( $value ) ? count( $value ) : 0;

			$min = (int) $field['min'];
			$max = (int) $field['max'];

			// Minimum rows validation.
			if ( $min > 0 && $count < $min ) {
				return sprintf(
				/* translators: 1: Field label, 2: Minimum rows, 3: Current rows */
					__( '%1$s requires at least %2$d rows (current: %3$d).', 'repeaterkit' ),
					$field['label'],
					$min,
					$count
				);
			}

			// Maximum rows validation.
			if ( $max > 0 && $count > $max ) {
				return sprintf(
				/* translators: 1: Field label, 2: Maximum rows, 3: Current rows */
					__( '%1$s allows a maximum of %2$d rows (current: %3$d).', 'repeaterkit' ),
					$field['label'],
					$max,
					$count
				);
			}

			// Validate required subfields per row.
			if ( is_array( $value ) && ! empty( $field['sub_fields'] ) ) {
				$row_number = 1;
				foreach ( $value as $row_id => $row_data ) {
					if ( ! is_array( $row_data ) ) {
						continue;
					}

					foreach ( $field['sub_fields'] as $sf ) {
						if ( empty( $sf['required'] ) ) {
							continue;
						}

						$sf_val = null;
						if ( isset( $row_data[ $sf['key'] ] ) ) {
							$sf_val = $row_data[ $sf['key'] ];
						} elseif ( isset( $row_data[ $sf['name'] ] ) ) {
							$sf_val = $row_data[ $sf['name'] ];
						}

						if ( null === $sf_val || '' === $sf_val || ( is_array( $sf_val ) && empty( $sf_val ) ) ) {
							$subfield_input_name = "{$input}[{$row_id}][{$sf['key']}]";
							$err_msg             = sprintf(
							/* translators: 1: Row index, 2: Subfield label */
								__( 'Row %1$d: %2$s is required.', 'repeaterkit' ),
								$row_number,
								$sf['label']
							);

							if ( function_exists( 'acf_add_validation_error' ) ) {
								acf_add_validation_error( $subfield_input_name, $err_msg );
							}
							$valid = false;
						}
					}
					++$row_number;
				}
			}

			return $valid;
		}

		/**
		 * Render the repeater field input interface in the post/taxonomy/user edit screen.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		public function render_field( $field ) {
			$field  = Schema::normalize_field( $field );
			$rows   = is_array( $field['value'] ) ? $field['value'] : array();
			$layout = $field['layout'];
			$min    = (int) $field['min'];
			$max    = (int) $field['max'];
			$count  = count( $rows );

			$wrapper_attrs = array(
				'class'                => 'rpk-repeater rpk-repeater--' . esc_attr( $layout ),
				'data-rpk-repeater'    => '1',
				'data-min'             => esc_attr( (string) $min ),
				'data-max'             => esc_attr( (string) $max ),
				'data-layout'          => esc_attr( $layout ),
				'data-field-key'       => esc_attr( $field['key'] ),
				'data-button-label'    => esc_attr( $field['button_label'] ),
				'data-collapsed-field' => esc_attr( $field['collapsed'] ),
			);

			$attrs_string = '';
			foreach ( $wrapper_attrs as $attr => $val ) {
				$attrs_string .= ' ' . $attr . '="' . $val . '"';
			}

			echo '<div' . $attrs_string . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			// Top toolbar: collapse/expand all and JSON export/import.
			echo '<div class="rpk-toolbar">';
			echo '<div class="rpk-toolbar__left">';
			echo '<button type="button" class="button-link rpk-action-collapse-all" aria-expanded="true">' . esc_html__( 'Collapse all', 'repeaterkit' ) . '</button>';
			echo ' &middot; ';
			echo '<button type="button" class="button-link rpk-action-expand-all">' . esc_html__( 'Expand all', 'repeaterkit' ) . '</button>';
			echo '</div>';
			echo '<div class="rpk-toolbar__right">';
			echo '<button type="button" class="button-link rpk-action-export" title="' . esc_attr__( 'Export rows as JSON', 'repeaterkit' ) . '">' . esc_html__( 'Export JSON', 'repeaterkit' ) . '</button>';
			echo ' &middot; ';
			echo '<button type="button" class="button-link rpk-action-import" title="' . esc_attr__( 'Import rows from JSON', 'repeaterkit' ) . '">' . esc_html__( 'Import JSON', 'repeaterkit' ) . '</button>';
			echo '</div>';
			echo '</div>';

			// Rows container (table or div).
			if ( 'table' === $layout ) {
				echo '<table class="rpk-table widefat">';
				echo '<thead><tr>';
				echo '<th class="rpk-table__col-order" style="width: 40px;">#</th>';
				foreach ( $field['sub_fields'] as $sf ) {
					echo '<th class="rpk-table__col-header"';
					if ( ! empty( $sf['wrapper']['width'] ) ) {
						echo ' style="width:' . esc_attr( $sf['wrapper']['width'] ) . '%;"';
					}
					echo '>' . esc_html( $sf['label'] );
					if ( ! empty( $sf['required'] ) ) {
						echo ' <span class="acf-required">*</span>';
					}
					echo '</th>';
				}
				echo '<th class="rpk-table__col-actions" style="width: 140px;">' . esc_html__( 'Actions', 'repeaterkit' ) . '</th>';
				echo '</tr></thead>';
				echo '<tbody class="rpk-rows-list">';
			} else {
				echo '<div class="rpk-rows-list">';
			}

			// Render active rows.
			$idx = 1;
			foreach ( $rows as $row ) {
				$row_id = $row['_rpk_id'] ?? ( 'r_' . substr( md5( (string) $idx . microtime() ), 0, 8 ) );
				$this->render_row( $field, $row, $row_id, $idx, false );
				++$idx;
			}

			if ( 'table' === $layout ) {
				echo '</tbody></table>';
			} else {
				echo '</div>';
			}

			// Empty State message.
			echo '<div class="rpk-empty-state"';
			if ( $count > 0 ) {
				echo ' style="display: none;"';
			}
			echo '>';
			echo '<p class="rpk-empty-state__msg">' . esc_html__( 'No rows yet. Click below to add the first row.', 'repeaterkit' ) . '</p>';
			echo '</div>';

			// Footer controls.
			echo '<div class="rpk-footer">';
			$is_max_reached = ( $max > 0 && $count >= $max );
			echo '<button type="button" class="button button-primary rpk-action-add"';
			if ( $is_max_reached ) {
				echo ' disabled="disabled"';
			}
			echo '>';
			echo '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html( $field['button_label'] );
			echo '</button>';

			echo '<span class="rpk-row-counter" aria-live="polite">';
			$this->render_row_counter_text( $count, $max );
			echo '</span>';
			echo '</div>';

			// Hidden template for client-side dynamic addition (RPK-R-001).
			echo '<template class="rpk-row-template">';
			$this->render_row( $field, array(), '{row-id}', '{row-num}', true );
			echo '</template>';

			echo '</div>'; // .rpk-repeater
		}

		/**
		 * Render a single repeater row.
		 *
		 * @param array      $field       Field definition array.
		 * @param array      $values      Row values.
		 * @param string     $row_id      Unique row identifier.
		 * @param int|string $row_num     Row display number.
		 * @param bool       $is_template Whether this is a hidden client-side template.
		 * @return void
		 */
		protected function render_row( array $field, array $values, string $row_id, $row_num, bool $is_template = false ): void {
			$layout       = $field['layout'];
			$input_prefix = "{$field['name']}[{$row_id}]";

			// Row summary for collapsed state.
			$summary_text = '';
			if ( ! empty( $field['collapsed'] ) && ! empty( $values[ $field['collapsed'] ] ) ) {
				$raw_summary  = $values[ $field['collapsed'] ];
				$summary_text = is_string( $raw_summary ) ? wp_trim_words( $raw_summary, 6, '...' ) : '';
			}

			if ( 'table' === $layout ) {
				/* translators: %s: Row number */
				$row_aria_label = sprintf( __( 'Row %s', 'repeaterkit' ), $row_num );
				echo '<tr class="rpk-row" data-rpk-row="1" data-id="' . esc_attr( $row_id ) . '" role="group" aria-label="' . esc_attr( $row_aria_label ) . '">';
				echo '<td class="rpk-table__col-order rpk-row__handle" title="' . esc_attr__( 'Drag to reorder', 'repeaterkit' ) . '">';
				echo '<span class="rpk-row__order">' . esc_html( (string) $row_num ) . '</span>';
				echo '<input type="hidden" name="' . esc_attr( $input_prefix ) . '[_rpk_id]" value="' . esc_attr( $row_id ) . '" />';
				echo '</td>';

				foreach ( $field['sub_fields'] as $sf ) {
					$val = $values[ $sf['name'] ] ?? ( $sf['default_value'] ?? '' );
					Subfields::render_subfield( $sf, $input_prefix, $val, 'table', $row_id );
				}

				echo '<td class="rpk-table__col-actions">';
				$this->render_row_action_buttons( $row_num );
				echo '</td>';
				echo '</tr>';
			} else {
				// Block or row layout.
				/* translators: %s: Row number */
				$row_aria_label = sprintf( __( 'Row %s', 'repeaterkit' ), $row_num );
				echo '<div class="rpk-row rpk-row--' . esc_attr( $layout ) . '" data-rpk-row="1" data-id="' . esc_attr( $row_id ) . '" role="group" aria-label="' . esc_attr( $row_aria_label ) . '">';
				echo '<div class="rpk-row__header">';
				echo '<div class="rpk-row__header-left">';
				echo '<button type="button" class="rpk-row__handle" aria-label="' . esc_attr__( 'Drag to reorder', 'repeaterkit' ) . '"><span class="dashicons dashicons-menu"></span></button>';
				echo '<button type="button" class="rpk-row__toggle" aria-expanded="true" aria-controls="rpk-content-' . esc_attr( $row_id ) . '">';
				echo '<span class="dashicons dashicons-arrow-down-alt2 rpk-row__toggle-icon" aria-hidden="true"></span>';
				/* translators: %s: Row order markup */
				$row_title_text = sprintf( esc_html__( 'Row %s', 'repeaterkit' ), '<span class="rpk-row__order">' . esc_html( (string) $row_num ) . '</span>' );
				echo '<span class="rpk-row__title">' . wp_kses_post( $row_title_text ) . '</span>';
				echo '<span class="rpk-row__summary">' . esc_html( $summary_text ) . '</span>';
				echo '</button>';
				echo '</div>'; // .rpk-row__header-left

				echo '<div class="rpk-row__header-right">';
				$this->render_row_action_buttons( $row_num );
				echo '</div>';
				echo '</div>'; // .rpk-row__header

				echo '<div class="rpk-row__body" id="rpk-content-' . esc_attr( $row_id ) . '">';
				echo '<input type="hidden" name="' . esc_attr( $input_prefix ) . '[_rpk_id]" value="' . esc_attr( $row_id ) . '" />';

				echo '<div class="rpk-row__fields acf-fields -border">';
				foreach ( $field['sub_fields'] as $sf ) {
					$val = $values[ $sf['name'] ] ?? ( $sf['default_value'] ?? '' );
					Subfields::render_subfield( $sf, $input_prefix, $val, 'block', $row_id );
				}
				echo '</div>'; // .rpk-row__fields
				echo '</div>'; // .rpk-row__body
				echo '</div>'; // .rpk-row
			}
		}

		/**
		 * Render row actions (Move Up, Move Down, Duplicate, Remove).
		 *
		 * @param int|string $row_num Row position number.
		 */
		protected function render_row_action_buttons( $row_num ): void {
			/* translators: %s: Row number */
			$up_label = sprintf( __( 'Move row %s up', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$down_label = sprintf( __( 'Move row %s down', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$dup_label = sprintf( __( 'Duplicate row %s', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$del_label = sprintf( __( 'Remove row %s', 'repeaterkit' ), $row_num );

			echo '<div class="rpk-row__actions">';
			echo '<button type="button" class="rpk-btn-action rpk-action-move-up" title="' . esc_attr__( 'Move row up', 'repeaterkit' ) . '" aria-label="' . esc_attr( $up_label ) . '"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-move-down" title="' . esc_attr__( 'Move row down', 'repeaterkit' ) . '" aria-label="' . esc_attr( $down_label ) . '"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-duplicate" title="' . esc_attr__( 'Duplicate row', 'repeaterkit' ) . '" aria-label="' . esc_attr( $dup_label ) . '"><span class="dashicons dashicons-admin-page"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-delete button-link-delete" title="' . esc_attr__( 'Remove row', 'repeaterkit' ) . '" aria-label="' . esc_attr( $del_label ) . '"><span class="dashicons dashicons-no-alt"></span></button>';
			echo '</div>';
		}

		/**
		 * Helper to print live row count text.
		 *
		 * @param int $count Current row count.
		 * @param int $max   Maximum allowed rows.
		 */
		protected function render_row_counter_text( int $count, int $max ): void {
			if ( $max > 0 ) {
				/* translators: 1: Current row count, 2: Maximum allowed rows */
				echo esc_html( sprintf( __( '%1$d of %2$d rows', 'repeaterkit' ), $count, $max ) );
			} else {
				/* translators: %d: Current row count */
				echo esc_html( sprintf( _n( '%d row', '%d rows', $count, 'repeaterkit' ), $count ) );
			}
		}

		/**
		 * Return REST schema.
		 *
		 * @param array $field Field configuration array.
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			return Schema::get_rest_schema( $field );
		}
	}

endif;
