import { __ } from '@wordpress/i18n';

const variations = [
	{
		name: 'list',
		title: __( 'Sessions as a list', 'training-sessions' ),
		icon: 'list-view',
		attributes: { layout: 'list' },
		isActive: [ 'layout' ],
		isDefault: true,
		scope: [ 'inserter', 'transform' ],
	},
	{
		name: 'cards',
		title: __( 'Sessions as cards', 'training-sessions' ),
		icon: 'grid-view',
		attributes: { layout: 'cards' },
		isActive: [ 'layout' ],
		scope: [ 'inserter', 'transform' ],
	},
];

export default variations;
