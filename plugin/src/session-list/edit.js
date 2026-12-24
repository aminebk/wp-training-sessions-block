import { __ } from '@wordpress/i18n';
import {
	BlockControls,
	HeadingLevelDropdown,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const {
		format,
		count,
		headingLevel,
		showDuration,
		showRegistration,
		emptyMessage,
	} = attributes;

	return (
		<>
			<BlockControls group="block">
				<HeadingLevelDropdown
					value={ headingLevel }
					options={ [ 2, 3, 4 ] }
					onChange={ ( value ) =>
						setAttributes( { headingLevel: value } )
					}
				/>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'training-sessions' ) }>
					<SelectControl
						label={ __( 'Format', 'training-sessions' ) }
						value={ format }
						options={ [
							{
								label: __( 'All', 'training-sessions' ),
								value: 'all',
							},
							{
								label: __( 'On site', 'training-sessions' ),
								value: 'onsite',
							},
							{
								label: __( 'Remote', 'training-sessions' ),
								value: 'remote',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { format: value } )
						}
					/>
					<RangeControl
						label={ __(
							'Number of sessions',
							'training-sessions'
						) }
						min={ metadata.attributes.count.minimum }
						max={ metadata.attributes.count.maximum }
						value={ count }
						onChange={ ( value ) =>
							setAttributes( { count: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show the duration', 'training-sessions' ) }
						checked={ showDuration }
						onChange={ ( value ) =>
							setAttributes( { showDuration: value } )
						}
					/>
					<ToggleControl
						label={ __(
							'Allow online registration',
							'training-sessions'
						) }
						help={ __(
							'Shows the seats left and a button that opens the form.',
							'training-sessions'
						) }
						checked={ showRegistration }
						onChange={ ( value ) =>
							setAttributes( { showRegistration: value } )
						}
					/>
					<TextControl
						label={ __(
							'Message when there is no session',
							'training-sessions'
						) }
						help={ __(
							'Displayed only when no session matches the settings.',
							'training-sessions'
						) }
						value={ emptyMessage }
						onChange={ ( value ) =>
							setAttributes( { emptyMessage: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			{ /* The preview uses render.php: one template for the editor and the site. */ }
			<div { ...useBlockProps() }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						skipBlockSupportAttributes
					/>
				</Disabled>
			</div>
		</>
	);
}
