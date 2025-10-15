/**
 * Enhanced RunDetail Component
 */
import { useEffect, useState, Fragment } from '@wordpress/element';
import { Modal, Button, Spinner, Notice, Card, CardHeader, CardBody, Icon } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { download, trash, info, plugins as pluginsIcon, warning, globe, starFilled, trendingUp, chartBar } from '@wordpress/icons';
import ScoreDisplay from './charts/ScoreDisplay';
import PerformanceBarChart from './charts/PerformanceBarChart';
import TrendLineChart from './charts/TrendLineChart';
import ExportButton from './ExportButton';
import HelpTooltip from './HelpTooltip';
import MetricCard from './MetricCard';

const formatDateTime = (ts) => (ts ? new Date(ts).toLocaleString() : '—');

const RunDetail = ({ runId, onRequestClose }) => {
	const [loading, setLoading] = useState(true);
	const [data, setData] = useState(null);
	const [error, setError] = useState(null);

	useEffect(() => {
		let isMounted = true;
		(async () => {
			try {
				const response = await apiFetch({ path: `/wpbench/v1/runs/${runId}` });
				if (isMounted) setData(response);
			} catch (e) {
				if (isMounted) {
					// Handle 404 specifically
					if (e?.code === 'rest_no_route' || e?.data?.status === 404) {
						setError(__('This benchmark run no longer exists. It may have been deleted.', 'wpbench'));
					} else {
						setError(e?.message || __('Failed to load run details.', 'wpbench'));
					}
				}
			}
			if (isMounted) setLoading(false);
		})();
		return () => {
			isMounted = false;
		};
	}, [runId]);

	const handleExport = async () => {
		try {
			const response = await apiFetch({ path: `/wpbench/v1/runs/${runId}/export` });
			const blob = new Blob([JSON.stringify(response, null, 2)], { type: 'application/json' });
			const url = window.URL.createObjectURL(blob);
			const a = document.createElement('a');
			a.href = url;
			a.download = `wpbench-run-${runId}-${Date.now()}.json`;
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
			window.URL.revokeObjectURL(url);
		} catch (e) {
			// eslint-disable-next-line no-alert
			alert(__('Export failed.', 'wpbench'));
		}
	};

	const handleDelete = async () => {
		// eslint-disable-next-line no-alert
		if (!confirm(__('Are you sure you want to delete this run?', 'wpbench'))) return;
		try {
			await apiFetch({ path: `/wpbench/v1/runs/${runId}`, method: 'DELETE' });
			onRequestClose?.({ deleted: true });
		} catch (e) {
			// eslint-disable-next-line no-alert
			alert(__('Delete failed.', 'wpbench'));
		}
	};

	const renderScoreSection = (run) => {
		return (
			<div className="wpbench-score-overview" style={{ padding: '40px', background: 'linear-gradient(135deg, #2271b1 0%, #135e96 100%)', borderRadius: '8px', height: '100%', display: 'flex', flexDirection: 'column', justifyContent: 'center' }}>
				<ScoreDisplay 
					score={Number(run.wpbench_score || 0)} 
					size="large"
				/>
				<div style={{ textAlign: 'center', marginTop: '16px', color: 'rgba(255, 255, 255, 0.9)' }}>
					<p style={{ margin: 0, fontSize: '14px' }}>
						{run.type === 'quick' ? __('Quick Test', 'wpbench') : __('URL Test', 'wpbench')} • {run.driver.toUpperCase()} •{' '}
						{run.iterations} {__('iterations', 'wpbench')}
					</p>
				</div>
			</div>
		);
	};

	const renderQuickCharts = (run, samples) => {
		const subtestData = [];
		if (run.bootstrap_score) {
			subtestData.push({ name: __('Bootstrap', 'wpbench'), score: parseFloat(run.bootstrap_score) });
		}
		if (run.queryloop_score) {
			subtestData.push({ name: __('Query Loop', 'wpbench'), score: parseFloat(run.queryloop_score) });
		}
		if (run.template_score) {
			subtestData.push({ name: __('Template', 'wpbench'), score: parseFloat(run.template_score) });
		}

		// Prepare latency trend data
		const iterations = samples.map((s, idx) => ({ iteration: idx + 1, latency: s.wall_ms }));
		const trendData = iterations.map((item) => ({
			date: `#${item.iteration}`,
			score: item.latency,
		}));

		return (
			<div className="wpbench-charts-grid">
				<Card id="subtest-scores-chart">
					<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('Subtest Scores', 'wpbench')}</h3>
							<div className="wpbench-card-actions">
								<HelpTooltip text={__('Performance scores for each subtest component', 'wpbench')} />
								<ExportButton elementId="subtest-scores-chart" filename="wpbench-subtest-scores" type="chart" />
							</div>
						</div>
					</CardHeader>
					<CardBody>
						<PerformanceBarChart data={subtestData} />
					</CardBody>
				</Card>

				<Card id="latency-trend-chart">
					<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('Execution Time per Iteration', 'wpbench')}</h3>
							<div className="wpbench-card-actions">
								<HelpTooltip text={__('Raw execution time (ms) for each test iteration. Shows 3 sequential subtests: Bootstrap (WordPress init), Query Loop (database), and Template (theme rendering). Each has different execution times, creating the visible pattern.', 'wpbench')} />
								<ExportButton elementId="latency-trend-chart" filename="wpbench-latency-trend" type="chart" />
							</div>
						</div>
					</CardHeader>
					<CardBody>
						<TrendLineChart 
							data={trendData} 
							yAxisLabel={__('Time (ms)', 'wpbench')}
							lineName={__('Execution Time', 'wpbench')}
						/>
					</CardBody>
				</Card>
			</div>
		);
	};

	const renderUrlCharts = (urls, samples, run) => {
		if (!urls || urls.length === 0) return null;
		
		const primaryUrl = urls[0];
		const primarySamples = samples?.filter(s => s.url_id === primaryUrl.id) || [];
		
		// Calculate TTFB vs full response
		const avgTtfb = primaryUrl.median_ttfb_ms ? parseFloat(primaryUrl.median_ttfb_ms) : null;
		const avgWall = parseFloat(primaryUrl.median_wall_ms);
		const networkTime = avgTtfb ? avgWall - avgTtfb : null;
		
		// Calculate min/max/range from actual samples
		const wallTimes = primarySamples.map(s => parseFloat(s.wall_ms)).filter(t => !isNaN(t));
		const minWall = wallTimes.length > 0 ? Math.min(...wallTimes) : null;
		const maxWall = wallTimes.length > 0 ? Math.max(...wallTimes) : null;
		const range = minWall !== null && maxWall !== null ? maxWall - minWall : null;
		const p95Wall = primaryUrl.p95_wall_ms ? parseFloat(primaryUrl.p95_wall_ms) : null;
		
		// Calculate throughput
		const throughput = run.started_at && run.ended_at 
			? primarySamples.length / ((new Date(run.ended_at) - new Date(run.started_at)) / 1000)
			: null;

		return (
			<>
				{/* Key Performance Metrics */}
				<div className="wpbench-metrics-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '16px', marginBottom: '24px' }}>
					<MetricCard
						title={__('Median Response', 'wpbench')}
						value={avgWall.toFixed(0)}
						unit="ms"
						icon={globe}
						iconColor="primary"
						helpText={__('Typical response time - middle value of all requests. Half are faster, half are slower.', 'wpbench')}
					/>
					<MetricCard
						title={__('Server Processing (TTFB)', 'wpbench')}
						value={avgTtfb ? avgTtfb.toFixed(0) : '—'}
						unit={avgTtfb ? 'ms' : ''}
						icon={starFilled}
						iconColor="success"
						helpText={__('Time spent in PHP/WordPress before first byte sent. Pure backend performance (database, theme, plugins).', 'wpbench')}
					/>
					<MetricCard
						title={__('Consistency (Range)', 'wpbench')}
						value={range ? range.toFixed(0) : '—'}
						unit={range ? 'ms' : ''}
						icon={chartBar}
						iconColor="warning"
						helpText={__('Difference between fastest and slowest response. Lower = more consistent performance. High range suggests caching issues or resource contention.', 'wpbench')}
					/>
				</div>

				{/* Charts Grid */}
				<div className="wpbench-charts-grid">
					{/* Response Time Distribution */}
					{primarySamples.length > 0 && (
						<Card id="response-distribution-chart">
							<CardHeader>
								<div className="wpbench-card-header-flex">
									<h3>{__('Response Time per Iteration', 'wpbench')}</h3>
									<div className="wpbench-card-actions">
										<HelpTooltip text={__('Shows response time for each test iteration. Helps identify patterns, warm-up effects, and outliers.', 'wpbench')} />
										<ExportButton elementId="response-distribution-chart" filename="wpbench-response-distribution" type="chart" />
									</div>
								</div>
							</CardHeader>
							<CardBody>
								<TrendLineChart 
									data={primarySamples.map((sample, idx) => ({
										date: `#${idx + 1}`,
										score: sample.wall_ms
									}))}
									yAxisLabel={__('Time (ms)', 'wpbench')}
									lineName={__('Response Time', 'wpbench')}
								/>
							</CardBody>
						</Card>
					)}

					{/* URL Comparison Chart (if multiple URLs) */}
					{urls.length > 1 && (
						<Card id="url-comparison-chart">
							<CardHeader>
								<div className="wpbench-card-header-flex">
									<h3>{__('URL Comparison', 'wpbench')}</h3>
									<div className="wpbench-card-actions">
										<HelpTooltip text={__('Compare median response times across all tested URLs', 'wpbench')} />
										<ExportButton elementId="url-comparison-chart" filename="wpbench-url-comparison" type="chart" />
									</div>
								</div>
							</CardHeader>
							<CardBody>
								<PerformanceBarChart 
									data={urls.map((url) => ({
										name: url.label,
										score: parseFloat(url.median_wall_ms)
									}))}
								/>
							</CardBody>
						</Card>
					)}
				</div>

				{/* Response Time Breakdown */}
				{avgTtfb && (
					<Card style={{ marginBottom: '24px' }}>
						<CardHeader>
							<div className="wpbench-card-header-flex">
								<h3>{__('Response Time Breakdown', 'wpbench')}</h3>
								<HelpTooltip text={__('How total response time is divided between server processing and network/transfer.', 'wpbench')} />
							</div>
						</CardHeader>
						<CardBody>
							<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '20px' }}>
								<div style={{ 
									padding: '20px', 
									background: 'linear-gradient(135deg, #2271b1 0%, #135e96 100%)', 
									borderRadius: '8px',
									color: '#fff'
								}}>
									<div style={{ fontSize: '12px', marginBottom: '8px', opacity: 0.9, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
										{__('Server Processing (TTFB)', 'wpbench')}
									</div>
									<div style={{ fontSize: '32px', fontWeight: 700, marginBottom: '4px' }}>
										{avgTtfb.toFixed(0)} <span style={{ fontSize: '18px', opacity: 0.8 }}>ms</span>
									</div>
									<div style={{ fontSize: '13px', opacity: 0.8 }}>
										{((avgTtfb / avgWall) * 100).toFixed(1)}% {__('of total', 'wpbench')}
									</div>
								</div>
								
								<div style={{ 
									padding: '20px', 
									background: 'linear-gradient(135deg, #00a32a 0%, #008a20 100%)', 
									borderRadius: '8px',
									color: '#fff'
								}}>
									<div style={{ fontSize: '12px', marginBottom: '8px', opacity: 0.9, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
										{__('Network + Transfer', 'wpbench')}
									</div>
									<div style={{ fontSize: '32px', fontWeight: 700, marginBottom: '4px' }}>
										{networkTime ? networkTime.toFixed(0) : '—'} <span style={{ fontSize: '18px', opacity: 0.8 }}>ms</span>
									</div>
									<div style={{ fontSize: '13px', opacity: 0.8 }}>
										{networkTime ? ((networkTime / avgWall) * 100).toFixed(1) : '—'}% {__('of total', 'wpbench')}
									</div>
								</div>
								
								<div style={{ 
									padding: '20px', 
									background: 'linear-gradient(135deg, #dba617 0%, #c48c05 100%)', 
									borderRadius: '8px',
									color: '#fff'
								}}>
									<div style={{ fontSize: '12px', marginBottom: '8px', opacity: 0.9, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
										{__('Total Response Time', 'wpbench')}
									</div>
									<div style={{ fontSize: '32px', fontWeight: 700, marginBottom: '4px' }}>
										{avgWall.toFixed(0)} <span style={{ fontSize: '18px', opacity: 0.8 }}>ms</span>
									</div>
									<div style={{ fontSize: '13px', opacity: 0.8 }}>
										{__('Median', 'wpbench')}
									</div>
								</div>
							</div>
							<div style={{ marginTop: '16px', padding: '12px', background: '#f8f9fa', borderRadius: '4px', fontSize: '13px', color: '#666' }}>
								<strong>{__('Understanding the breakdown:', 'wpbench')}</strong> {__('TTFB shows pure backend time (PHP, database). Network time is data transfer. If TTFB is high, optimize backend. If network time is high, reduce response size or improve bandwidth.', 'wpbench')}
							</div>
						</CardBody>
					</Card>
				)}

				{/* Performance Statistics */}
				<Card style={{ marginBottom: '24px' }}>
					<CardHeader>
						<div className="wpbench-card-header-flex">
							<h3>{__('Performance Statistics', 'wpbench')}</h3>
							<HelpTooltip text={__('Statistical breakdown showing consistency and reliability of your site performance.', 'wpbench')} />
						</div>
					</CardHeader>
					<CardBody>
						<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: '16px' }}>
							<div style={{ padding: '16px', background: '#f8f9fa', borderRadius: '6px', textAlign: 'center' }}>
								<div style={{ fontSize: '11px', color: '#666', marginBottom: '6px', fontWeight: 600, textTransform: 'uppercase' }}>
									{__('Best Response', 'wpbench')}
								</div>
								<div style={{ fontSize: '24px', fontWeight: 700, color: '#00a32a' }}>
									{minWall ? minWall.toFixed(0) : '—'}<span style={{ fontSize: '14px', color: '#666', marginLeft: '2px' }}>ms</span>
								</div>
								<div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>
									{__('Fastest request', 'wpbench')}
								</div>
							</div>
							<div style={{ padding: '16px', background: '#f8f9fa', borderRadius: '6px', textAlign: 'center' }}>
								<div style={{ fontSize: '11px', color: '#666', marginBottom: '6px', fontWeight: 600, textTransform: 'uppercase' }}>
									{__('Worst Response', 'wpbench')}
								</div>
								<div style={{ fontSize: '24px', fontWeight: 700, color: '#d63638' }}>
									{maxWall ? maxWall.toFixed(0) : '—'}<span style={{ fontSize: '14px', color: '#666', marginLeft: '2px' }}>ms</span>
								</div>
								<div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>
									{__('Slowest request', 'wpbench')}
								</div>
							</div>
							<div style={{ padding: '16px', background: '#f8f9fa', borderRadius: '6px', textAlign: 'center' }}>
								<div style={{ fontSize: '11px', color: '#666', marginBottom: '6px', fontWeight: 600, textTransform: 'uppercase' }}>
									{__('P95 Latency', 'wpbench')}
								</div>
								<div style={{ fontSize: '24px', fontWeight: 700, color: '#2271b1' }}>
									{p95Wall ? p95Wall.toFixed(0) : '—'}<span style={{ fontSize: '14px', color: '#666', marginLeft: '2px' }}>ms</span>
								</div>
								<div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>
									{__('95th percentile', 'wpbench')}
								</div>
							</div>
							{throughput && (
								<div style={{ padding: '16px', background: '#f8f9fa', borderRadius: '6px', textAlign: 'center' }}>
									<div style={{ fontSize: '11px', color: '#666', marginBottom: '6px', fontWeight: 600, textTransform: 'uppercase' }}>
										{__('Throughput', 'wpbench')}
									</div>
									<div style={{ fontSize: '24px', fontWeight: 700, color: '#2271b1' }}>
										{throughput.toFixed(2)}<span style={{ fontSize: '14px', color: '#666', marginLeft: '2px' }}>req/s</span>
									</div>
									<div style={{ fontSize: '12px', color: '#666', marginTop: '4px' }}>
										{__('Requests per second', 'wpbench')}
									</div>
								</div>
							)}
						</div>
					</CardBody>
				</Card>

				{/* Multi-URL Comparison Table (only if multiple URLs) */}
				{urls.length > 1 && (
					<Card id="url-detailed-table">
						<CardHeader>
							<div className="wpbench-card-header-flex">
								<h3>{__('All URLs - Detailed Comparison', 'wpbench')}</h3>
								<div className="wpbench-card-actions">
									<HelpTooltip text={__('Side-by-side comparison of all tested URLs with complete metrics', 'wpbench')} />
									<ExportButton elementId="url-detailed-table" filename="wpbench-url-comparison" type="csv" />
								</div>
							</div>
						</CardHeader>
						<CardBody>
							<div style={{ overflowX: 'auto' }}>
								<table className="wpbench-table">
									<thead>
										<tr>
											<th>{__('URL', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Median', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Mean', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('TTFB', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('P95', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Min', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Max', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Range', 'wpbench')}</th>
											<th style={{ textAlign: 'right' }}>{__('Score', 'wpbench')}</th>
										</tr>
									</thead>
									<tbody>
										{urls.map((url, idx) => {
											const urlSamples = samples?.filter(s => s.url_id === url.url_id) || [];
											const urlMean = urlSamples.length > 0 ? urlSamples.reduce((sum, s) => sum + s.wall_ms, 0) / urlSamples.length : null;
											
											// Calculate min/max/range from samples
											const urlWallTimes = urlSamples.map(s => parseFloat(s.wall_ms)).filter(t => !isNaN(t));
											const urlMinWall = urlWallTimes.length > 0 ? Math.min(...urlWallTimes) : null;
											const urlMaxWall = urlWallTimes.length > 0 ? Math.max(...urlWallTimes) : null;
											const range = urlMinWall !== null && urlMaxWall !== null ? urlMaxWall - urlMinWall : null;
											
											return (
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
													<td style={{ textAlign: 'right' }}>
														{urlMean ? <>{urlMean.toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></> : '—'}
													</td>
													<td style={{ textAlign: 'right' }}>
														{url.median_ttfb_ms ? (
															<>{parseFloat(url.median_ttfb_ms).toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></>
														) : (
															<span style={{ color: '#999' }}>—</span>
														)}
													</td>
													<td style={{ textAlign: 'right' }}>
														{parseFloat(url.p95_wall_ms).toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span>
													</td>
													<td style={{ textAlign: 'right', color: '#00a32a' }}>
														{urlMinWall !== null ? <>{urlMinWall.toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></> : '—'}
													</td>
													<td style={{ textAlign: 'right', color: '#d63638' }}>
														{urlMaxWall !== null ? <>{urlMaxWall.toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></> : '—'}
													</td>
													<td style={{ textAlign: 'right' }}>
														{range !== null ? <>{range.toFixed(0)} <span style={{ fontSize: '12px', color: '#666' }}>ms</span></> : '—'}
													</td>
													<td style={{ textAlign: 'right' }}>
														<span className="wpbench-score-cell">{parseFloat(url.score).toFixed(0)}</span>
													</td>
												</tr>
											);
										})}
									</tbody>
								</table>
							</div>
						</CardBody>
					</Card>
				)}

				{/* Test Configuration Summary */}
				<Card>
					<CardHeader>
						<h3>{__('Test Configuration', 'wpbench')}</h3>
					</CardHeader>
					<CardBody>
						<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '16px' }}>
							<div className="wpbench-env-item">
								<strong>{__('Total Iterations', 'wpbench')}</strong>
								<span>{run.iterations}</span>
							</div>
							<div className="wpbench-env-item">
								<strong>{__('Driver', 'wpbench')}</strong>
								<span>{run.driver.toUpperCase()}</span>
							</div>
							<div className="wpbench-env-item">
								<strong>{__('URLs Tested', 'wpbench')}</strong>
								<span>{urls.length}</span>
							</div>
							<div className="wpbench-env-item">
								<strong>{__('Total Samples', 'wpbench')}</strong>
								<span>{primarySamples.length}</span>
							</div>
							{run.bypass_cache !== undefined && (
								<div className="wpbench-env-item">
									<strong>{__('Cache Bypass', 'wpbench')}</strong>
									<span>{run.bypass_cache ? __('Enabled', 'wpbench') : __('Disabled', 'wpbench')}</span>
								</div>
							)}
							<div className="wpbench-env-item">
								<strong>{__('Duration', 'wpbench')}</strong>
								<span>
									{run.started_at && run.ended_at 
										? `${Math.round((new Date(run.ended_at) - new Date(run.started_at)) / 1000)}s`
										: '—'
									}
								</span>
							</div>
						</div>
					</CardBody>
				</Card>
			</>
		);
	};

	const renderInsights = (insights) => {
		if (!insights || insights.length === 0) return null;

		const getIconColor = (type) => {
			switch (type) {
				case 'danger':
					return 'wpbench-icon-danger';
				case 'warning':
					return 'wpbench-icon-warning';
				case 'success':
					return 'wpbench-icon-success';
				default:
					return 'wpbench-icon-info';
			}
		};

		const getIcon = (iconType) => {
			switch (iconType) {
				case 'lightbulb':
					return info;
				case 'warning':
					return warning;
				default:
					return info;
			}
		};

		return (
			<Card>
				<CardHeader>
					<h3>{__('Insights & Recommendations', 'wpbench')}</h3>
				</CardHeader>
				<CardBody>
					<div className="wpbench-insights">
						{insights.map((insight, idx) => (
							<div key={idx} className="wpbench-insight-item">
								<div className={`wpbench-insight-icon ${getIconColor(insight.type)}`}>
									<Icon icon={getIcon(insight.icon)} size={24} />
								</div>
								<div className="wpbench-insight-content">
									<h4>{insight.title}</h4>
									<p>{insight.description}</p>
								</div>
							</div>
						))}
					</div>
				</CardBody>
			</Card>
		);
	};

	const renderPluginPerformance = (pluginData) => {
		if (!pluginData || pluginData.length === 0) return null;

		return (
			<Card id="plugin-performance-table">
				<CardHeader>
					<div className="wpbench-card-header-flex">
						<h3>{__('Plugin Performance Impact', 'wpbench')}</h3>
						<div className="wpbench-card-actions">
							<HelpTooltip text={__('Performance impact analysis for each active plugin', 'wpbench')} />
							<ExportButton elementId="plugin-performance-table" filename="wpbench-plugin-performance" type="csv" />
						</div>
					</div>
				</CardHeader>
				<CardBody>
					<table className="wpbench-table">
						<thead>
							<tr>
								<th>{__('Plugin', 'wpbench')}</th>
								<th>{__('Load Time', 'wpbench')}</th>
								<th>{__('Memory', 'wpbench')}</th>
								<th>{__('Hooks', 'wpbench')}</th>
								<th>{__('Impact', 'wpbench')}</th>
							</tr>
						</thead>
						<tbody>
							{pluginData.map((plugin, idx) => (
								<tr key={idx}>
									<td>{plugin.name}</td>
									<td>{plugin.load_time ? `${plugin.load_time.toFixed(2)} ms` : '—'}</td>
									<td>{plugin.memory ? `${(plugin.memory / 1024 / 1024).toFixed(2)} MB` : '—'}</td>
									<td>{plugin.hooks_count || '—'}</td>
									<td>
										<span className={`wpbench-impact-badge wpbench-impact-${plugin.impact}`}>{plugin.impact}</span>
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardBody>
			</Card>
		);
	};

	return (
		<Modal
			title={__('Run Details', 'wpbench')}
			onRequestClose={() => onRequestClose?.()}
			shouldCloseOnClickOutside={true}
			style={{ maxWidth: '1200px' }}
		>
			{loading && (
				<div className="wpbench-loading">
					<Spinner />
				</div>
			)}
			{error && (
				<div>
					<Notice status="error" isDismissible={false}>{error}</Notice>
					<div className="wpbench-test-actions" style={{ marginTop: '20px' }}>
						<Button 
							variant="primary" 
							onClick={() => {
								window.location.hash = '#results';
								onRequestClose?.();
							}}
						>
							{__('Back to Results', 'wpbench')}
						</Button>
					</div>
				</div>
			)}
			{!loading && data && (
				<div className="wpbench-run-detail">
					{/* Score and Environment Grid */}
					<div style={{ display: 'grid', gridTemplateColumns: '1fr 2fr', gap: '24px', marginBottom: '24px' }}>
						{renderScoreSection(data.run)}

						{/* Environment Information */}
						<Card className="wpbench-environment-card">
							<CardHeader>
								<h3>{__('Environment Information', 'wpbench')}</h3>
							</CardHeader>
							<CardBody>
								<div className="wpbench-environment-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '12px' }}>
									<div className="wpbench-env-item">
										<strong>{__('Status', 'wpbench')}</strong>
										<span>{data.run.status}</span>
									</div>
									<div className="wpbench-env-item">
										<strong>{__('Started', 'wpbench')}</strong>
										<span>{formatDateTime(data.run.started_at)}</span>
									</div>
									<div className="wpbench-env-item">
										<strong>{__('Ended', 'wpbench')}</strong>
										<span>{formatDateTime(data.run.ended_at)}</span>
									</div>
									<div className="wpbench-env-item">
										<strong>{__('Test Type', 'wpbench')}</strong>
										<span>{data.run.type}</span>
									</div>
									{data.run.fingerprint?.cpu && (
										<div className="wpbench-env-item">
											<strong>{__('CPU', 'wpbench')}</strong>
											<span>
												{data.run.fingerprint.cpu.model} ({data.run.fingerprint.cpu.cores} {__('cores', 'wpbench')})
											</span>
										</div>
									)}
									{data.run.fingerprint?.php && (
										<div className="wpbench-env-item">
											<strong>{__('PHP', 'wpbench')}</strong>
											<span>
												{data.run.fingerprint.php.version} ({data.run.fingerprint.php.sapi})
											</span>
										</div>
									)}
									{data.run.fingerprint?.database && (
										<div className="wpbench-env-item">
											<strong>{__('Database', 'wpbench')}</strong>
											<span>{data.run.fingerprint.database.version}</span>
										</div>
									)}
									{data.run.fingerprint?.wordpress && (
										<div className="wpbench-env-item">
											<strong>{__('WordPress', 'wpbench')}</strong>
											<span>
												{data.run.fingerprint.wordpress.version} • {data.run.fingerprint.wordpress.plugins_count} {__('plugins', 'wpbench')}
											</span>
										</div>
									)}
								</div>
							</CardBody>
						</Card>
					</div>

					{/* Charts */}
					{data.run.type === 'quick' && renderQuickCharts(data.run, data.samples || [])}
					{data.run.type === 'url' && renderUrlCharts(data.urls || [], data.samples || [], data.run)}

					{/* Plugin Performance */}
					{data.run.plugin_performance && renderPluginPerformance(data.run.plugin_performance)}

					{/* Insights */}
					{data.run.insights && renderInsights(data.run.insights)}

					{/* Warnings */}
					{data.run.warnings && data.run.warnings.length > 0 && (
						<Card>
							<CardHeader>
								<h3>{__('Warnings', 'wpbench')}</h3>
							</CardHeader>
							<CardBody>
								{data.run.warnings.map((w, i) => (
									<Notice key={i} status={w.severity || 'warning'} isDismissible={false}>
										{w.message}
									</Notice>
								))}
							</CardBody>
						</Card>
					)}

					{/* Actions */}
					<div className="wpbench-test-actions" style={{ justifyContent: 'flex-end', marginTop: '24px' }}>
						<Button variant="secondary" icon={download} onClick={handleExport}>
							{__('Export JSON', 'wpbench')}
						</Button>
						<Button variant="secondary" icon={trash} isDestructive onClick={handleDelete}>
							{__('Delete', 'wpbench')}
						</Button>
					</div>
				</div>
			)}
		</Modal>
	);
};

export default RunDetail;
