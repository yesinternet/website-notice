/**
 * The bar in the editor: the server's render, or a placeholder when no message shows today.
 */
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { Placeholder } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import './style.css';

/**
 * Shown in place of the bar when no message is switched on for today.
 *
 * @return {Element} The placeholder.
 */
function NoMessage() {
	return (
		<Placeholder
			icon="megaphone"
			label={ __( 'Website Notice', 'website-notice' ) }
			instructions={ __(
				'No message is shown today.',
				'website-notice'
			) }
		>
			<a href="edit.php?post_type=website_notice">
				{ __( 'Edit the messages', 'website-notice' ) }
			</a>
		</Placeholder>
	);
}

/**
 * The block's editor view.
 *
 * @return {Element} The preview.
 */
function Edit() {
	return (
		<div { ...useBlockProps() }>
			<ServerSideRender
				block={ metadata.name }
				EmptyResponsePlaceholder={ NoMessage }
			/>
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
