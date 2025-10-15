/**
 * Enhanced Quick Test Component with Progress Tracking
 */
import { useState, useEffect } from '@wordpress/element';
import { Card, CardHeader, CardBody, Button, RangeControl, SelectControl, Spinner, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { arrowRight } from '@wordpress/icons';
import HelpTooltip from './HelpTooltip';
import ScoreDisplay from './charts/ScoreDisplay';

const QuickTest = ({ onComplete }) => {
	const [running, setRunning] = useState(false);
	const [result, setResult] = useState(null);
	const [error, setError] = useState(null);
	const [iterations, setIterations] = useState(30);
	const [driver, setDriver] = useState('wpcli');
	const [progress, setProgress] = useState(0);
	const [progressText, setProgressText] = useState('');

	// Simulate progress updates
	useEffect(() => {
		if (!running) return;

		const interval = setInterval(() => {
			setProgress((prev) => {
				if (prev >= 95) return 95;
				return prev + 5;
			});
		}, 1000);

		return () => clearInterval(interval);
	}, [running]);

	const runTest = async () => {
		setRunning(true);
		setError(null);
		setResult(null);
		setProgress(0);
		setProgressText(__('Initializing benchmark...', 'wpbench'));

		try {
			// Start progress simulation
			setTimeout(() => setProgressText(__('Warming up PHP engine...', 'wpbench')), 1000);
			setTimeout(() => setProgressText(__('Running bootstrap tests...', 'wpbench')), 3000);
			setTimeout(() => setProgressText(__('Testing database queries...', 'wpbench')), 5000);
			setTimeout(() => setProgressText(__('Measuring template performance...', 'wpbench')), 7000);
			setTimeout(() => setProgressText(__('Calculating scores...', 'wpbench')), 9000);

			const response = await apiFetch({
				path: '/wpbench/v1/test/quick',
				method: 'POST',
				data: {
					iterations,
					driver,
				},
			});

			setProgress(100);
			setProgressText(__('Complete!', 'wpbench'));
			setResult(response);
		} catch (err) {
			setError(err.message || __('An error occurred while running the test.', 'wpbench'));
		}

		setRunning(false);
	};

	return (
		<div className="wpbench-quick-test">
			<Card>
				<CardHeader>
					<h2>{__('Quick Benchmark Test', 'wpbench')}</h2>
				</CardHeader>
				<CardBody>
					<p className="wpbench-description">
						{__('Run a reproducible benchmark that tests core WordPress performance without themes and plugins. Perfect for comparing hardware across different hosting environments.', 'wpbench')}
					</p>

					<div className="wpbench-test-options">
						<div className="wpbench-option-row">
							<RangeControl
								label={
									<>
										{__('Iterations', 'wpbench')}
										<HelpTooltip text={__('Higher values provide more accurate results but take longer. Recommended: 30-50', 'wpbench')} />
									</>
								}
								value={iterations}
								onChange={setIterations}
								min={10}
								max={100}
								step={5}
								disabled={running}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						</div>

						<div className="wpbench-option-row">
							<SelectControl
								label={
									<>
										{__('Driver', 'wpbench')}
										<HelpTooltip text={__('WP-CLI tests raw PHP performance. HTTP includes web server overhead. Keep consistent when comparing.', 'wpbench')} />
									</>
								}
								value={driver}
								options={[
									{ label: __('WP-CLI (In-process)', 'wpbench'), value: 'wpcli' },
									{ label: __('HTTP (Loopback)', 'wpbench'), value: 'http' },
								]}
								onChange={setDriver}
								disabled={running}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						</div>
					</div>

					{error && (
						<Notice status="error" isDismissible={false}>
							{error}
						</Notice>
					)}

					{running && (
						<div className="wpbench-progress-container">
							<div className="wpbench-progress-status">
								<span className="wpbench-progress-text">{progressText}</span>
								<span className="wpbench-progress-percent">{progress}%</span>
							</div>
							<div className="wpbench-progress-full">
								<div className="wpbench-progress-bar-animated" style={{ width: `${progress}%` }} />
							</div>
						</div>
					)}

					<div className="wpbench-test-actions">
						<Button variant="primary" onClick={runTest} disabled={running} className="wpbench-run-button" icon={arrowRight}>
							{running ? __('Running Test...', 'wpbench') : __('Run Quick Test', 'wpbench')}
						</Button>
					</div>
				</CardBody>
			</Card>

			{result && (
				<Card className="wpbench-results-card">
					<CardHeader>
						<h2>{__('Test Results', 'wpbench')}</h2>
					</CardHeader>
					<CardBody>
						<div className="wpbench-result-score">
							<ScoreDisplay 
								score={parseFloat(result.wpbench_score)} 
								size="large"
							/>
						</div>

						<div className="wpbench-subtest-scores">
							<h3>{__('Subtest Performance', 'wpbench')}</h3>
							<div className="wpbench-scores-grid">
								{result.bootstrap_score && (
									<div className="wpbench-score-item">
										<div className="wpbench-score-name">
											{__('Bootstrap', 'wpbench')}
											<HelpTooltip text={__('Core WordPress initialization time', 'wpbench')} />
										</div>
										<div className="wpbench-score-bar">
											<div className="wpbench-score-bar-fill" style={{ width: `${Math.min(100, (result.bootstrap_score / 1500) * 100)}%` }} />
										</div>
										<div className="wpbench-score-number">{parseFloat(result.bootstrap_score).toFixed(0)}</div>
									</div>
								)}
								{result.queryloop_score && (
									<div className="wpbench-score-item">
										<div className="wpbench-score-name">
											{__('Query + Loop', 'wpbench')}
											<HelpTooltip text={__('Database queries and post loop execution', 'wpbench')} />
										</div>
										<div className="wpbench-score-bar">
											<div className="wpbench-score-bar-fill" style={{ width: `${Math.min(100, (result.queryloop_score / 1500) * 100)}%` }} />
										</div>
										<div className="wpbench-score-number">{parseFloat(result.queryloop_score).toFixed(0)}</div>
									</div>
								)}
								{result.template_score && (
									<div className="wpbench-score-item">
										<div className="wpbench-score-name">
											{__('Template', 'wpbench')}
											<HelpTooltip text={__('Template rendering performance', 'wpbench')} />
										</div>
										<div className="wpbench-score-bar">
											<div className="wpbench-score-bar-fill" style={{ width: `${Math.min(100, (result.template_score / 1500) * 100)}%` }} />
										</div>
										<div className="wpbench-score-number">{parseFloat(result.template_score).toFixed(0)}</div>
									</div>
								)}
							</div>
						</div>

						{result.warnings && result.warnings.length > 0 && (
							<div className="wpbench-warnings">
								<h3>{__('Warnings', 'wpbench')}</h3>
								{result.warnings.map((warning, index) => (
									<Notice key={index} status={warning.severity || 'warning'} isDismissible={false}>
										{warning.message}
									</Notice>
								))}
							</div>
						)}

						<div className="wpbench-test-actions">
							<Button variant="primary" href={`#run=${result.id}`}>
								{__('View Full Report', 'wpbench')}
							</Button>
							<Button 
								variant="secondary" 
								href="#dashboard" 
								onClick={() => {
									setResult(null);
									if (onComplete) {
										onComplete();
									}
								}}
							>
								{__('Go to Dashboard', 'wpbench')}
							</Button>
						</div>
					</CardBody>
				</Card>
			)}
		</div>
	);
};

export default QuickTest;
