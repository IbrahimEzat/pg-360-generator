/**
 * Small shared controls.
 */
import {
	BaseControl,
	Button,
	ColorIndicator,
	ColorPicker,
	Dropdown,
	ToggleControl,
} from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';

/**
 * Toggle bound to a 0/1 or boolean value.
 * @param root0
 * @param root0.label
 * @param root0.help
 * @param root0.value
 * @param root0.onChange
 */
export function Toggle( { label, help, value, onChange } ) {
	return (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			checked={ !! Number( value ) || value === true }
			onChange={ onChange }
		/>
	);
}

/**
 * Colour swatch that opens a picker.
 * @param root0
 * @param root0.label
 * @param root0.value
 * @param root0.onChange
 */
export function ColorControl( { label, value, onChange } ) {
	const id = useInstanceId( ColorControl, 'pg360-color' );
	return (
		<BaseControl
			__nextHasNoMarginBottom
			id={ id }
			label={ label }
			className="pg360-color-control"
		>
			<Dropdown
				popoverProps={ { placement: 'left-start' } }
				renderToggle={ ( { isOpen, onToggle } ) => (
					<Button
						id={ id }
						variant="secondary"
						onClick={ onToggle }
						aria-expanded={ isOpen }
						className="pg360-color-button"
					>
						<ColorIndicator colorValue={ value } />
						<code>{ value }</code>
					</Button>
				) }
				renderContent={ () => (
					<ColorPicker
						color={ value }
						onChange={ onChange }
						enableAlpha={ false }
					/>
				) }
			/>
		</BaseControl>
	);
}
