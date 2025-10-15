/**
 * MetricCard Component
 * Reusable card for displaying metrics
 */
import { Card, CardBody } from '@wordpress/components';
import { Icon } from '@wordpress/components';
import HelpTooltip from './HelpTooltip';

const MetricCard = ({ title, value, unit, icon, iconColor, helpText }) => {
	return (
		<Card className="wpbench-metric-card">
			<CardBody>
				<div className="wpbench-card-header">
					<div className={`wpbench-card-icon wpbench-icon-${iconColor}`}>
						{icon && <Icon icon={icon} size={24} />}
					</div>
					{helpText && <HelpTooltip text={helpText} />}
				</div>
				<div className="wpbench-card-value">
					{value}
					{unit && <span className="wpbench-card-unit">{unit}</span>}
				</div>
				<div className="wpbench-card-label">{title}</div>
			</CardBody>
		</Card>
	);
};

export default MetricCard;

