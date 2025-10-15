/**
 * Enhanced Dashboard Component
 */
import { useState, useEffect } from '@wordpress/element';
import { Card, CardHeader, CardBody, Spinner, Button } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { trendingUp, starFilled, chartBar, code, upload, globe, clock, warning } from '@wordpress/icons';
import MetricCard from './MetricCard';
import ScoreDisplay from './charts/ScoreDisplay';
import PerformanceBarChart from './charts/PerformanceBarChart';
import TrendLineChart from './charts/TrendLineChart';
import HelpTooltip from './HelpTooltip';

const Dashboard = ({ onRefresh }) => {
	const [loading, setLoading] = useState(true);
	const [latestRun, setLatestRun] = useState(null);
	const [recentRuns, setRecentRuns] = useState([]);
	const [urlData, setUrlData] = useState(null);

	useEffect(() => {
		loadData();
	}, []);

	const loadData = async () => {
		setLoading(true);
		try {
			const response = await apiFetch({
				path: '/wpbench/v1/runs?limit=10',
			});
			setRecentRuns(response.runs || []);
			if (response.runs && response.runs.length > 0) {
				const latest = response.runs[0];
				setLatestRun(latest);
				
				// Load URL data if it's a URL test
				if (latest.type === 'url') {
					try {
						const urlResponse = await apiFetch({
							path: `/wpbench/v1/runs/${latest.id}`,
						});
						setUrlData(urlResponse);
					} catch (err) {
						console.error('Error loading URL data:', err);
					}
				}
			}
		} catch (error) {
			console.error('Error loading runs:', error);
		}
		setLoading(false);
	};

	if (loading) {
		return (
			<div className="wpbench-loading">
				<Spinner />
			</div>
		);
	}

	if (!latestRun) {
		return (
			<div className="wpbench-dashboard">
				<Card className="wpbench-welcome-card">
					<CardHeader>
						<h2>{__('Welcome to WPBench', 'wpbench')}</h2>
					</CardHeader>
					<CardBody>
						<p className="wpbench-welcome-text">
							{__('Start by running your first benchmark to measure your WordPress performance.', 'wpbench')}
						</p>
						<Button variant="primary" href="#quick-test" style={{ marginTop: '16px' }}>
							{__('Run Your First Benchmark', 'wpbench')}
						</Button>
					</CardBody>
				</Card>
			</div>
		);
	}

	// Prepare chart data
	const subtestData = [];
	if (latestRun.bootstrap_score) {
		subtestData.push({ name: __('Bootstrap', 'wpbench'), score: parseFloat(latestRun.bootstrap_score) });
	}
	if (latestRun.queryloop_score) {
		subtestData.push({ name: __('Query Loop', 'wpbench'), score: parseFloat(latestRun.queryloop_score) });
	}
	if (latestRun.template_score) {
		subtestData.push({ name: __('Template', 'wpbench'), score: parseFloat(latestRun.template_score) });
	}

	// Separate quick tests and URL tests
	const quickTestRuns = recentRuns.filter(run => run.type === 'quick');
	const urlTestRuns = recentRuns.filter(run => run.type === 'url');

	// Prepare trend data for quick tests
	const quickTestTrendData = quickTestRuns
		.slice()
		.reverse()
		.map((run) => ({
			date: new Date(run.started_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
			score: parseFloat(run.wpbench_score) || 0,
		}));

	// Prepare trend data for URL tests
	const urlTestTrendData = urlTestRuns
		.slice()
		.reverse()
		.map((run) => ({
			date: new Date(run.started_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
			score: parseFloat(run.wpbench_score) || 0,
		}));

	// Calculate score progress
	const scoreProgress = Math.min(100, (latestRun.wpbench_score / 1500) * 100);

	// Get previous run of the same type for comparison
	const previousRunOfSameType = recentRuns
		.filter(run => run.type === latestRun.type && run.id !== latestRun.id)
		[0]; // First match after current run

	return (
		<div className="wpbench-dashboard">
			{/* Top Section: Score + Quick Stats */}
			<div className="wpbench-dashboard-top">
				{/* Score Card */}
				<Card className="wpbench-score-card">
					<CardBody>
						<div className="wpbench-score-display-compact">
							<ScoreDisplay 
								score={parseFloat(latestRun.wpbench_score)} 
								previousScore={previousRunOfSameType ? parseFloat(previousRunOfSameType.wpbench_score) : null}
								size="large"
							/>
							<div className="wpbench-score-info">
								<h2 className="wpbench-score-title-compact">{__('Last Run:', 'wpbench')}</h2>
								<p className="wpbench-score-meta-compact">
									{latestRun.type === 'quick' ? __('Quick Test', 'wpbench') : __('URL Test', 'wpbench')} •{' '}
									{new Date(latestRun.started_at).toLocaleDateString()}
								</p>
								
								{/* Key metrics in score card */}
								<div className="wpbench-score-metrics">
									{latestRun.type === 'quick' && (
										<>
											{latestRun.bootstrap_score && (
												<div className="wpbench-score-metric-item">
													<span className="wpbench-metric-label">{__('Bootstrap', 'wpbench')}</span>
													<span className="wpbench-metric-value">{parseFloat(latestRun.bootstrap_score).toFixed(0)}</span>
												</div>
											)}
											{latestRun.queryloop_score && (
												<div className="wpbench-score-metric-item">
													<span className="wpbench-metric-label">{__('Query Loop', 'wpbench')}</span>
													<span className="wpbench-metric-value">{parseFloat(latestRun.queryloop_score).toFixed(0)}</span>
												</div>
											)}
											{latestRun.template_score && (
												<div className="wpbench-score-metric-item">
													<span className="wpbench-metric-label">{__('Template', 'wpbench')}</span>
													<span className="wpbench-metric-value">{parseFloat(latestRun.template_score).toFixed(0)}</span>
												</div>
											)}
											<div className="wpbench-score-metric-item">
												<span className="wpbench-metric-label">{__('Driver', 'wpbench')}</span>
												<span className="wpbench-metric-value">{latestRun.driver.toUpperCase()}</span>
											</div>
										</>
									)}
									{latestRun.type === 'url' && (
										<>
											{urlData && urlData.urls && urlData.urls.length > 0 && (
												<>
													<div className="wpbench-score-metric-item">
														<span className="wpbench-metric-label">{__('Page Load', 'wpbench')}</span>
														<span className="wpbench-metric-value">{parseFloat(urlData.urls[0].median_wall_ms).toFixed(0)} ms</span>
													</div>
													{urlData.urls[0].median_ttfb_ms && (
														<div className="wpbench-score-metric-item">
															<span className="wpbench-metric-label">{__('TTFB', 'wpbench')}</span>
															<span className="wpbench-metric-value">{parseFloat(urlData.urls[0].median_ttfb_ms).toFixed(0)} ms</span>
														</div>
													)}
													<div className="wpbench-score-metric-item">
														<span className="wpbench-metric-label">{__('Iterations', 'wpbench')}</span>
														<span className="wpbench-metric-value">{latestRun.iterations}</span>
													</div>
												</>
											)}
											<div className="wpbench-score-metric-item">
												<span className="wpbench-metric-label">{__('Driver', 'wpbench')}</span>
												<span className="wpbench-metric-value">{latestRun.driver.toUpperCase()}</span>
											</div>
										</>
									)}
								</div>
								
								<Button variant="primary" href="#quick-test" size="small" style={{ marginTop: '12px' }}>
									{__('Run New Test', 'wpbench')}
								</Button>
							</div>
						</div>
					</CardBody>
				</Card>

				{/* Quick Stats */}
				<div className="wpbench-quick-stats">
					<div className="wpbench-stat-item wpbench-stat-full">
						<div className="wpbench-stat-value">{recentRuns.length}</div>
						<div className="wpbench-stat-label">{__('Total Tests', 'wpbench')}</div>
					</div>
					<div className="wpbench-stat-row-split">
						<div className="wpbench-stat-item">
							<div className="wpbench-stat-value">
								{quickTestRuns.length > 0 
									? (quickTestRuns.reduce((sum, run) => sum + (parseFloat(run.wpbench_score) || 0), 0) / quickTestRuns.length).toFixed(0)
									: '—'}
							</div>
							<div className="wpbench-stat-label">{__('Avg Quick Score', 'wpbench')}</div>
						</div>
						<div className="wpbench-stat-item">
							<div className="wpbench-stat-value">
								{urlTestRuns.length > 0 
									? (urlTestRuns.reduce((sum, run) => sum + (parseFloat(run.wpbench_score) || 0), 0) / urlTestRuns.length).toFixed(0)
									: '—'}
							</div>
							<div className="wpbench-stat-label">{__('Avg URL Score', 'wpbench')}</div>
						</div>
					</div>
				</div>
			</div>

			{/* Metric Cards */}
			<div className="wpbench-metrics-grid">
				{/* Quick Test Metric Cards */}
				{latestRun.type === 'quick' && latestRun.bootstrap_score && (
					<MetricCard
						title={__('Bootstrap Performance', 'wpbench')}
						value={parseFloat(latestRun.bootstrap_score).toFixed(0)}
						icon={starFilled}
						iconColor="primary"
						helpText={__('Measures core WordPress initialization speed: loading options, checking users, and setting up basic functionality. Higher = faster.', 'wpbench')}
					/>
				)}
				{latestRun.type === 'quick' && latestRun.queryloop_score && (
					<MetricCard
						title={__('Query + Loop Performance', 'wpbench')}
						value={parseFloat(latestRun.queryloop_score).toFixed(0)}
						icon={chartBar}
						iconColor="success"
						helpText={__('Tests database query speed and post processing: fetching posts, loading metadata, and looping through results. Critical for archive pages and content-heavy sites.', 'wpbench')}
					/>
				)}
				{latestRun.type === 'quick' && latestRun.template_score && (
					<MetricCard
						title={__('Template Performance', 'wpbench')}
						value={parseFloat(latestRun.template_score).toFixed(0)}
						icon={code}
						iconColor="warning"
						helpText={__('Evaluates theme rendering speed: executing header/footer templates, processing widgets, running navigation menus, and loading sidebars. Lower scores may indicate heavy themes or excessive widget usage.', 'wpbench')}
					/>
				)}

				{/* URL Test Metric Cards */}
				{latestRun.type === 'url' && urlData && urlData.urls && urlData.urls.length > 0 && (
					<>
						<MetricCard
							title={__('Page Load Time', 'wpbench')}
							value={parseFloat(urlData.urls[0].median_wall_ms).toFixed(0)}
							unit="ms"
							icon={globe}
							iconColor="primary"
							helpText={__('Median total page load time from request to response. This is what real users experience. Lower is better.', 'wpbench')}
						/>
						{urlData.urls[0].median_ttfb_ms && (
							<MetricCard
								title={__('Server Response (TTFB)', 'wpbench')}
								value={parseFloat(urlData.urls[0].median_ttfb_ms).toFixed(0)}
								unit="ms"
								icon={starFilled}
								iconColor="success"
								helpText={__('Time to First Byte - how long your server takes to start responding. Measures PHP processing, database queries, and server configuration. Lower is better.', 'wpbench')}
							/>
						)}
						<MetricCard
							title={__('P95 Latency', 'wpbench')}
							value={parseFloat(urlData.urls[0].p95_wall_ms).toFixed(0)}
							unit="ms"
							icon={warning}
							iconColor="warning"
							helpText={__('95th percentile load time - the worst 5% of requests are slower than this. Shows reliability and worst-case performance. Large difference from median indicates inconsistent performance (caching issues, resource contention).', 'wpbench')}
						/>
					</>
				)}
			</div>

			{/* Trend Charts Row */}
			{(quickTestTrendData.length > 0 || urlTestTrendData.length > 0) && (
				<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(500px, 1fr))', gap: '24px', marginBottom: '24px' }}>
					{/* Quick Test Trend Chart */}
					{quickTestTrendData.length > 0 && (
						<Card id="quick-test-trend-chart">
							<CardHeader>
							<div className="wpbench-card-header-flex">
								<h3>{__('Quick Test Trend', 'wpbench')}</h3>
								<HelpTooltip text={__('Track how your WordPress core performance changes over time. Tests isolated operations (bootstrap, queries, templates) without full page loads. Use this to identify if plugin updates or configuration changes impact performance. Rising trend = improving performance.', 'wpbench')} />
							</div>
							</CardHeader>
							<CardBody>
								<TrendLineChart data={quickTestTrendData} />
							</CardBody>
						</Card>
					)}

					{/* URL Test Trend Chart */}
					{urlTestTrendData.length > 0 && (
						<Card id="url-test-trend-chart">
							<CardHeader>
							<div className="wpbench-card-header-flex">
								<h3>{__('URL Test Trend', 'wpbench')}</h3>
								<HelpTooltip text={__('Monitor real-world page load performance over time. Measures complete HTTP requests with all themes, plugins, and assets loaded. Lower scores indicate slower page loads. Use this to catch performance regressions from theme changes, new plugins, or content updates. Goal: minimize downward trends.', 'wpbench')} />
							</div>
							</CardHeader>
							<CardBody>
								<TrendLineChart data={urlTestTrendData} />
							</CardBody>
						</Card>
					)}
				</div>
			)}

			{/* Performance Breakdown and Environment Row */}
			<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '24px', marginBottom: '24px' }}>
				{/* Performance Breakdown - Only for Quick Tests */}
				{subtestData.length > 0 && latestRun.type === 'quick' && (
					<Card id="performance-breakdown-chart">
						<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('Performance Breakdown', 'wpbench')}</h3>
							<HelpTooltip text={__('Shows scores for each WordPress component tested: Bootstrap (core initialization), Query Loop (database operations), and Template (theme rendering). Higher scores indicate better performance.', 'wpbench')} />
						</div>
						</CardHeader>
						<CardBody>
							<PerformanceBarChart data={subtestData} />
						</CardBody>
					</Card>
				)}

				{/* URL Performance Breakdown Chart - For URL Tests */}
				{latestRun.type === 'url' && urlData && urlData.urls && urlData.urls.length > 0 && (
					<Card id="url-performance-breakdown-chart">
						<CardHeader>
							<div className="wpbench-card-header-flex">
								<h3>{__('Performance Breakdown', 'wpbench')}</h3>
								<HelpTooltip text={__('Key performance metrics for the primary URL: Page Load (total time), TTFB (server processing), and P95 (worst-case reliability). Lower times indicate better performance.', 'wpbench')} />
							</div>
						</CardHeader>
						<CardBody>
							<PerformanceBarChart 
								data={[
									{ 
										name: __('Page Load', 'wpbench'), 
										score: parseFloat(urlData.urls[0].median_wall_ms) 
									},
									{ 
										name: __('TTFB', 'wpbench'), 
										score: parseFloat(urlData.urls[0].median_ttfb_ms || 0) 
									},
									{ 
										name: __('P95 Latency', 'wpbench'), 
										score: parseFloat(urlData.urls[0].p95_wall_ms) 
									}
								]}
							/>
						</CardBody>
					</Card>
				)}

				{/* Environment Info - Always visible */}
				<Card className="wpbench-environment-card">
					<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('Environment Information', 'wpbench')}</h3>
							<HelpTooltip text={__('System configuration snapshot from your latest test. Includes PHP version, database type, memory limit, active plugins, and WordPress version. This data helps explain performance variations and ensures test consistency. Changes here (like PHP upgrades or plugin additions) will affect benchmark scores.', 'wpbench')} />
						</div>
					</CardHeader>
					<CardBody>
						{latestRun && latestRun.fingerprint ? (
							<div className="wpbench-environment-grid">
								{latestRun.fingerprint.cpu && (
									<div className="wpbench-env-item">
										<strong>{__('CPU:', 'wpbench')}</strong>
										<span>
											{latestRun.fingerprint.cpu.model} ({latestRun.fingerprint.cpu.cores} {__('cores', 'wpbench')})
										</span>
									</div>
								)}
								{latestRun.fingerprint.php && (
									<div className="wpbench-env-item">
										<strong>{__('PHP:', 'wpbench')}</strong>
										<span>
											{latestRun.fingerprint.php.version} ({latestRun.fingerprint.php.sapi})
										</span>
									</div>
								)}
								{latestRun.fingerprint.opcache && (
									<div className="wpbench-env-item">
										<strong>{__('OPCACHE:', 'wpbench')}</strong>
										<span>{latestRun.fingerprint.opcache.enabled ? __('Enabled', 'wpbench') : __('Disabled', 'wpbench')}</span>
									</div>
								)}
								{latestRun.fingerprint.database && (
									<div className="wpbench-env-item">
										<strong>{__('DATABASE:', 'wpbench')}</strong>
										<span>{latestRun.fingerprint.database.version}</span>
									</div>
								)}
								{latestRun.fingerprint.wordpress && (
									<div className="wpbench-env-item">
										<strong>{__('WORDPRESS:', 'wpbench')}</strong>
										<span>{latestRun.fingerprint.wordpress.version}</span>
									</div>
								)}
								<div className="wpbench-env-item">
									<strong>{__('DRIVER:', 'wpbench')}</strong>
									<span>{latestRun.driver.toUpperCase()}</span>
								</div>
							</div>
						) : (
							<p>{__('No environment data available', 'wpbench')}</p>
						)}
					</CardBody>
				</Card>
			</div>

			{/* URL Comparison Table - Only for Multiple URLs */}
			{latestRun.type === 'url' && urlData && urlData.urls && urlData.urls.length > 1 && (
				<Card id="url-breakdown-chart" style={{ marginBottom: '24px' }}>
					<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('All Tested URLs', 'wpbench')}</h3>
							<HelpTooltip text={__('Detailed breakdown of performance metrics for each URL tested. Compare load times, server response, and reliability across different pages.', 'wpbench')} />
						</div>
					</CardHeader>
					<CardBody>
						{latestRun.iterations < 20 && (
							<div style={{ marginBottom: '16px', padding: '12px', background: '#fff3cd', border: '1px solid #ffc107', borderRadius: '4px', fontSize: '13px', color: '#856404' }}>
								<strong>⚠️ {__('Low Sample Size:', 'wpbench')}</strong> {__('This test used', 'wpbench')} {latestRun.iterations} {__('iterations. For reliable P95 metrics, use 20+ iterations. With few samples, P95 mostly shows your slowest request rather than meaningful percentile data.', 'wpbench')}
							</div>
						)}
						<div style={{ overflowX: 'auto' }}>
							<table className="wpbench-table">
								<thead>
									<tr>
										<th>{__('URL', 'wpbench')}</th>
										<th style={{ textAlign: 'right' }}>{__('Page Load (median)', 'wpbench')}</th>
										<th style={{ textAlign: 'right' }}>{__('TTFB (median)', 'wpbench')}</th>
										<th style={{ textAlign: 'right' }}>{__('P95 Latency', 'wpbench')}</th>
										<th style={{ textAlign: 'right' }}>{__('Score', 'wpbench')}</th>
									</tr>
								</thead>
								<tbody>
									{urlData.urls.map((url, idx) => (
										<tr key={idx}>
											<td>
												<strong>{url.label || url.url}</strong>
												{url.url !== url.label && (
													<div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>{url.url}</div>
												)}
											</td>
											<td style={{ textAlign: 'right', fontWeight: 600 }}>
												{parseFloat(url.median_wall_ms).toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span>
											</td>
											<td style={{ textAlign: 'right', fontWeight: 600 }}>
												{url.median_ttfb_ms ? (
													<>{parseFloat(url.median_ttfb_ms).toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></>
												) : (
													<span style={{ color: '#999' }}>—</span>
												)}
											</td>
											<td style={{ textAlign: 'right', fontWeight: 600 }}>
												{parseFloat(url.p95_wall_ms).toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span>
											</td>
											<td style={{ textAlign: 'right' }}>
												<span className="wpbench-score-cell">{parseFloat(url.score).toFixed(0)}</span>
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>
						<div style={{ marginTop: '16px', padding: '12px', background: '#f8f9fa', borderRadius: '4px', fontSize: '13px', color: '#666' }}>
							<strong>{__('Legend:', 'wpbench')}</strong>
							<div style={{ marginTop: '8px', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: '8px' }}>
								<div><strong>{__('Page Load:', 'wpbench')}</strong> {__('Total time from request to response', 'wpbench')}</div>
								<div><strong>{__('TTFB:', 'wpbench')}</strong> {__('Time until server responds (server processing)', 'wpbench')}</div>
								<div><strong>{__('P95:', 'wpbench')}</strong> {__('95% completed in this time or less (worst 5% are slower)', 'wpbench')}</div>
							</div>
						</div>
					</CardBody>
				</Card>
			)}


			{/* Recent Tests Table */}
			<Card id="recent-tests-table">
				<CardHeader>
					<h3>{__('Recent Tests', 'wpbench')}</h3>
				</CardHeader>
				<CardBody>
					{recentRuns.length > 0 ? (
						<table className="wpbench-table">
							<thead>
								<tr>
									<th>{__('Date', 'wpbench')}</th>
									<th>{__('Type', 'wpbench')}</th>
									<th>{__('Score', 'wpbench')}</th>
									<th>{__('Driver', 'wpbench')}</th>
									<th>{__('Status', 'wpbench')}</th>
									<th>{__('Actions', 'wpbench')}</th>
								</tr>
							</thead>
							<tbody>
								{recentRuns.map((run) => (
									<tr key={run.id}>
										<td>{new Date(run.started_at).toLocaleString()}</td>
										<td>{run.type === 'quick' ? __('Quick', 'wpbench') : __('URL', 'wpbench')}</td>
										<td className="wpbench-score-cell">{run.wpbench_score ? parseFloat(run.wpbench_score).toFixed(0) : '—'}</td>
										<td>{run.driver}</td>
										<td>
											<span className={`wpbench-status wpbench-status-${run.status}`}>{run.status}</span>
										</td>
										<td>
											<Button variant="secondary" size="small" href={`#run=${run.id}`}>
												{__('View', 'wpbench')}
											</Button>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					) : (
						<p className="wpbench-no-data">{__('No tests found.', 'wpbench')}</p>
					)}
				</CardBody>
			</Card>
		</div>
	);
};

export default Dashboard;
