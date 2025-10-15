/**
 * ScoreDisplay Component
 * Clean score display for benchmarking - no arbitrary maximums or judgments
 */
import { __ } from '@wordpress/i18n';

const ScoreDisplay = ({ score, previousScore = null, size = 'large' }) => {
	// Calculate percentage change if we have a previous score
	let changePercent = null;
	let changeDirection = null;
	if (previousScore && previousScore > 0) {
		changePercent = ((score - previousScore) / previousScore) * 100;
		changeDirection = changePercent > 0 ? 'up' : changePercent < 0 ? 'down' : 'same';
	}
	
	const fontSize = size === 'large' ? 72 : size === 'medium' ? 48 : 36;
	
	return (
		<div className="wpbench-score-display-clean" style={{ textAlign: 'center' }}>
			{/* Main Score */}
			<div 
				className="wpbench-score-number-large" 
				style={{ 
					fontSize: `${fontSize}px`, 
					fontWeight: 700,
					color: '#ffffff',
					lineHeight: 1,
					marginBottom: '16px'
				}}
			>
				{Math.round(score)}
			</div>
			
			{/* Change Indicator */}
			{changePercent !== null && changeDirection !== 'same' && (
				<div 
					className="wpbench-score-change"
					style={{
						fontSize: '14px',
						fontWeight: 500,
						color: changeDirection === 'up' ? '#4ade80' : '#f87171',
						marginTop: '8px'
					}}
				>
					{changeDirection === 'up' ? '↑' : '↓'} {Math.abs(changePercent).toFixed(1)}% 
					{changeDirection === 'up' ? __(' faster', 'wpbench') : __(' slower', 'wpbench')}
					{size === 'large' && (
						<span style={{ color: 'rgba(255, 255, 255, 0.7)', marginLeft: '6px' }}>
							{__('vs previous', 'wpbench')}
						</span>
					)}
				</div>
			)}
		</div>
	);
};

export default ScoreDisplay;

