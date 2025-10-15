/**
 * HelpTooltip Component
 * Displays an info icon with tooltip on hover
 */
import { useState } from '@wordpress/element';
import { Popover, Icon } from '@wordpress/components';
import { info } from '@wordpress/icons';

const HelpTooltip = ({ text }) => {
	const [isVisible, setIsVisible] = useState(false);

	return (
		<span
			className="wpbench-help-tooltip"
			onMouseEnter={() => setIsVisible(true)}
			onMouseLeave={() => setIsVisible(false)}
			style={{
				marginLeft: '4px',
				cursor: 'help',
				display: 'inline-flex',
				alignItems: 'center',
				verticalAlign: 'middle',
				position: 'relative'
			}}
		>
			<Icon icon={info} size={16} style={{ color: '#8c8f94' }} />
			{isVisible && (
				<Popover
					position="top center"
					noArrow={false}
					offset={10}
					focusOnMount={false}
					className="wpbench-help-popover"
				>
					<div style={{
						padding: '12px 16px',
						maxWidth: '400px',
						minWidth: '280px',
						fontSize: '13px',
						lineHeight: '1.6'
					}}>
						{text}
					</div>
				</Popover>
			)}
		</span>
	);
};

export default HelpTooltip;

