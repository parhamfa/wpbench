/**
 * Enhanced URL Test Component with Progress Tracking
 */
import { useState, useEffect } from '@wordpress/element';
import { Card, CardHeader, CardBody, Button, TextareaControl, RangeControl, SelectControl, CheckboxControl, Spinner, Notice, Modal } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { arrowRight } from '@wordpress/icons';
import HelpTooltip from './HelpTooltip';

const UrlTest = ({ onComplete }) => {
	const [running, setRunning] = useState(false);
	const [result, setResult] = useState(null);
	const [error, setError] = useState(null);
	const [urlsText, setUrlsText] = useState('/');
	const [iterations, setIterations] = useState(20);
	const [driver, setDriver] = useState('http');
	const [bypassCache, setBypassCache] = useState(true);
	const [showSummary, setShowSummary] = useState(false);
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
		// Parse URLs
		const urls = urlsText
			.split('\n')
			.map((line) => line.trim())
			.filter((line) => line && !line.startsWith('#'));

		if (urls.length === 0) {
			setError(__('Please enter at least one URL.', 'wpbench'));
			return;
		}

		setRunning(true);
		setError(null);
		setResult(null);
		setProgress(0);
		setProgressText(__('Initializing URL tests...', 'wpbench'));

		try {
			// Progress updates
			setTimeout(() => setProgressText(__('Testing URLs with your theme and plugins...', 'wpbench')), 1500);
			setTimeout(() => setProgressText(__('Measuring page load times...', 'wpbench')), 4000);
			setTimeout(() => setProgressText(__('Analyzing performance metrics...', 'wpbench')), 6000);
			setTimeout(() => setProgressText(__('Calculating final scores...', 'wpbench')), 8000);

			const response = await apiFetch({
				path: '/wpbench/v1/test/url',
				method: 'POST',
				data: {
					urls,
					iterations,
					driver,
					bypass_cache: bypassCache,
				},
			});

			setProgress(100);
			setProgressText(__('Complete!', 'wpbench'));
			setResult(response);
			setShowSummary(true);
		} catch (err) {
			setError(err.message || __('An error occurred while running the test.', 'wpbench'));
		}

		setRunning(false);
	};

	return (
		<div className="wpbench-url-test">
			<Card>
				<CardHeader>
					<h2>{__('URL Benchmark Test', 'wpbench')}</h2>
				</CardHeader>
				<CardBody>
				<p className="wpbench-description">
					{__('Test real-world performance with your actual theme, plugins, and content. Enter URLs to benchmark (one per line).', 'wpbench')}
				</p>

				<div className="wpbench-test-options">
					<div className="wpbench-option-row">
						<TextareaControl
							label={
								<>
									{__('URLs to Test', 'wpbench')}
									<HelpTooltip text={__('Enter one URL per line. Use relative paths like "/" or "/blog". Lines starting with # are ignored.', 'wpbench')} />
								</>
							}
							value={urlsText}
							onChange={setUrlsText}
							rows={6}
							disabled={running}
							__nextHasNoMarginBottom
						/>
					</div>

					<div className="wpbench-option-row">
						<RangeControl
							label={
								<>
									{__('Iterations per URL', 'wpbench')}
									<HelpTooltip text={__('Higher values provide more accurate results but take longer. Minimum 20 for reliable P95 percentile data. Recommended: 20-30 for testing, 50+ for production analysis.', 'wpbench')} />
								</>
							}
							value={iterations}
							onChange={setIterations}
							min={5}
							max={50}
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
									<HelpTooltip text={__('HTTP tests through your web server (recommended for URL tests). WP-CLI tests raw PHP performance.', 'wpbench')} />
								</>
							}
							value={driver}
							options={[
								{ label: __('HTTP (Recommended)', 'wpbench'), value: 'http' },
								{ label: __('WP-CLI (In-process)', 'wpbench'), value: 'wpcli' },
							]}
							onChange={setDriver}
							disabled={running}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					</div>

					<div className="wpbench-option-row">
						<CheckboxControl
							label={
								<>
									{__('Bypass Caches', 'wpbench')}
									<HelpTooltip text={__('Bypass page caching to measure raw WordPress performance. Recommended for hardware comparison.', 'wpbench')} />
								</>
							}
							checked={bypassCache}
							onChange={setBypassCache}
							disabled={running}
							__nextHasNoMarginBottom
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
						{running ? __('Running Test...', 'wpbench') : __('Run URL Test', 'wpbench')}
					</Button>
				</div>
				</CardBody>
			</Card>

		{result && result.id && <UrlTestResults runId={result.id} />}

		{showSummary && result && (
			<Modal
				title={__('Benchmark Complete', 'wpbench')}
				onRequestClose={() => {
					setShowSummary(false);
					if (onComplete) {
						onComplete();
					}
				}}
			>
				<div className="wpbench-result-score">
					<div className="wpbench-score-big">
						<div className="wpbench-score-label">{__('URL Score', 'wpbench')}</div>
						<div className="wpbench-score-value-large">
							{parseFloat(result.url_score || result.wpbench_score).toFixed(0)}
						</div>
					</div>
				</div>

				<div className="wpbench-test-actions" style={{ justifyContent: 'flex-end' }}>
					<Button
						variant="primary"
						onClick={() => {
							setShowSummary(false);
							if (result && result.id) {
								window.location.hash = `#run=${result.id}`;
							}
						}}
					>
						{__('View Full Report', 'wpbench')}
					</Button>
				</div>
			</Modal>
		)}
		</div>
	);
};

const UrlTestResults = ({ runId }) => {
	const [loading, setLoading] = useState(true);
	const [data, setData] = useState(null);

	useEffect(() => {
		loadResults();
	}, [runId]);

	const loadResults = async () => {
		try {
			const response = await apiFetch({
				path: `/wpbench/v1/runs/${runId}`,
			});
			setData(response);
		} catch (error) {
			console.error('Error loading results:', error);
		}
		setLoading(false);
	};

	if (loading) {
		return (
			<Card>
				<CardBody>
					<div className="wpbench-loading">
						<Spinner />
					</div>
				</CardBody>
			</Card>
		);
	}

	if (!data) {
		return null;
	}

	return (
		<Card className="wpbench-results-card">
			<CardHeader>
				<h2>{__('Test Results', 'wpbench')}</h2>
			</CardHeader>
			<CardBody>
				<div className="wpbench-result-score">
					<div className="wpbench-score-big">
						<div className="wpbench-score-label">{__('URL Score', 'wpbench')}</div>
						<div className="wpbench-score-value-large">
							{parseFloat(data.run.url_score).toFixed(0)}
						</div>
					</div>
				</div>

				{data.urls && data.urls.length > 0 && (
					<div className="wpbench-url-results">
						<h3>{__('Per-URL Results', 'wpbench')}</h3>
						<table className="wpbench-table">
							<thead>
								<tr>
									<th>{__('URL', 'wpbench')}</th>
									<th>{__('Median', 'wpbench')}</th>
									<th>{__('P95', 'wpbench')}</th>
									<th>{__('Score', 'wpbench')}</th>
								</tr>
							</thead>
							<tbody>
								{data.urls.map((url) => (
									<tr key={url.id}>
										<td>{url.label}</td>
										<td>{parseFloat(url.median_wall_ms).toFixed(2)} ms</td>
										<td>{parseFloat(url.p95_wall_ms).toFixed(2)} ms</td>
										<td className="wpbench-score-cell">
											{parseFloat(url.score).toFixed(0)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}

				{data.run.warnings && data.run.warnings.length > 0 && (
					<div className="wpbench-warnings">
						<h3>{__('Warnings', 'wpbench')}</h3>
						{data.run.warnings.map((warning, index) => (
							<Notice key={index} status={warning.severity || 'warning'} isDismissible={false}>
								{warning.message}
							</Notice>
						))}
					</div>
				)}
			</CardBody>
		</Card>
	);
};

export default UrlTest;

