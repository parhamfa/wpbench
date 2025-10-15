/**
 * Header Component
 */
import { __ } from '@wordpress/i18n';

const Header = () => {
	return (
		<div className="wpbench-header">
			<div className="wpbench-header-content">
				<h1 className="wpbench-logo">
					<span className="wpbench-icon">⚡</span>
					{__('WPBench', 'wpbench')}
				</h1>
				<p className="wpbench-tagline">
					{__('Hardware-focused WordPress benchmarking', 'wpbench')}
				</p>
			</div>
			<div className="wpbench-header-version">
				v{window.wpbenchSettings?.version || '1.0.0'}
			</div>
		</div>
	);
};

export default Header;

