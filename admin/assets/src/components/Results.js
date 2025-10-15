/**
 * Results Component
 */
import { useState, useEffect } from '@wordpress/element';
import { Card, CardHeader, CardBody, Button, Spinner, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { download, trash } from '@wordpress/icons';
import apiFetch from '@wordpress/api-fetch';
import { useMemo, useState as useReactState } from '@wordpress/element';
import TrendLineChart from './charts/TrendLineChart';
import HelpTooltip from './HelpTooltip';
import RunDetail from './RunDetail';

const Results = ({ openRunId = null }) => {
	const [loading, setLoading] = useState(true);
	const [runs, setRuns] = useState([]);
	const [selectedRuns, setSelectedRuns] = useState([]);
	const [compareMode, setCompareMode] = useState(false);
	const [viewRunId, setViewRunId] = useReactState(null);

	useEffect(() => {
		loadRuns();
	}, []);

	useEffect(() => {
		// Only open the run if it exists in our runs list
		if (openRunId && runs.length > 0) {
			const runExists = runs.some(run => run.id === openRunId);
			if (runExists) {
				setViewRunId(openRunId);
			} else {
				// Clear the hash if run doesn't exist
				window.location.hash = '#results';
			}
		}
	}, [openRunId, runs]);

	const loadRuns = async () => {
		setLoading(true);
		try {
			const response = await apiFetch({
				path: '/wpbench/v1/runs?limit=50',
			});
			setRuns(response.runs || []);
		} catch (error) {
			console.error('Error loading runs:', error);
		}
		setLoading(false);
	};

	const deleteRun = async (runId) => {
		if (!confirm(__('Are you sure you want to delete this run?', 'wpbench'))) {
			return;
		}

		try {
			await apiFetch({
				path: `/wpbench/v1/runs/${runId}`,
				method: 'DELETE',
			});
			loadRuns();
		} catch (error) {
			console.error('Error deleting run:', error);
			alert(__('Failed to delete run.', 'wpbench'));
		}
	};

	const exportRun = async (runId) => {
		try {
			const response = await apiFetch({
				path: `/wpbench/v1/runs/${runId}/export`,
			});

			const blob = new Blob([JSON.stringify(response, null, 2)], { type: 'application/json' });
			const url = window.URL.createObjectURL(blob);
			const a = document.createElement('a');
			a.href = url;
			a.download = `wpbench-run-${runId}-${Date.now()}.json`;
			document.body.appendChild(a);
			a.click();
			document.body.removeChild(a);
			window.URL.revokeObjectURL(url);
		} catch (error) {
			console.error('Error exporting run:', error);
			alert(__('Failed to export run.', 'wpbench'));
		}
	};

	// Separate quick tests and URL tests for trend data
	const quickTestRuns = useMemo(() => {
		return (runs || []).filter(run => run.type === 'quick');
	}, [runs]);

	const urlTestRuns = useMemo(() => {
		return (runs || []).filter(run => run.type === 'url');
	}, [runs]);

	const quickTestTrendData = useMemo(() => {
		return quickTestRuns
			.slice()
			.reverse()
			.slice(-20)
			.map((run) => ({
				date: new Date(run.started_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
				score: parseFloat(run.wpbench_score) || 0,
			}));
	}, [quickTestRuns]);

	const urlTestTrendData = useMemo(() => {
		return urlTestRuns
			.slice()
			.reverse()
			.slice(-20)
			.map((run) => ({
				date: new Date(run.started_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
				score: parseFloat(run.wpbench_score) || 0,
			}));
	}, [urlTestRuns]);

	const toggleCompare = (runId) => {
		setSelectedRuns((prev) => {
			if (prev.includes(runId)) {
				return prev.filter((id) => id !== runId);
			}
			if (prev.length >= 3) {
				alert(__('You can compare up to 3 runs at a time.', 'wpbench'));
				return prev;
			}
			return [...prev, runId];
		});
	};

	if (loading) {
		return (
			<div className="wpbench-loading">
				<Spinner />
			</div>
		);
	}

	const selectedRunsData = runs.filter((run) => selectedRuns.includes(run.id));

	return (
		<div className="wpbench-results">
			{/* Trend Charts */}
			{runs.length > 0 && (quickTestTrendData.length > 0 || urlTestTrendData.length > 0) && (
				<div className="wpbench-charts-grid" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(500px, 1fr))', gap: '24px', marginBottom: '24px' }}>
					{/* Quick Test Trend */}
					{quickTestTrendData.length > 0 && (
						<Card>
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

					{/* URL Test Trend */}
					{urlTestTrendData.length > 0 && (
						<Card>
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

			<Card>
				<CardHeader>
					<h2>{__('Test Results', 'wpbench')}</h2>
					<div className="wpbench-card-actions">
						{selectedRuns.length > 1 && (
							<Button
								variant={compareMode ? 'secondary' : 'primary'}
								onClick={() => setCompareMode(!compareMode)}
							>
								{compareMode ? __('Hide Comparison', 'wpbench') : __('Compare Selected', 'wpbench')}
							</Button>
						)}
					</div>
				</CardHeader>
				<CardBody>
					{runs.length === 0 ? (
						<Notice status="info" isDismissible={false}>
							{__('No test results yet. Run a benchmark to get started!', 'wpbench')}
						</Notice>
					) : (
						<>
							<table className="wpbench-table wpbench-results-table">
								<thead>
									<tr>
										<th className="wpbench-col-select">
											{__('Compare', 'wpbench')}
										</th>
										<th>{__('Type', 'wpbench')}</th>
										<th>{__('Score', 'wpbench')}</th>
										<th>{__('Driver', 'wpbench')}</th>
										<th>{__('Iterations', 'wpbench')}</th>
										<th>{__('Date', 'wpbench')}</th>
										<th>{__('Actions', 'wpbench')}</th>
									</tr>
								</thead>
								<tbody>
									{runs.map((run) => (
										<tr key={run.id} className={selectedRuns.includes(run.id) ? 'wpbench-selected' : ''}>
											<td>
												<input
													type="checkbox"
													checked={selectedRuns.includes(run.id)}
													onChange={() => toggleCompare(run.id)}
												/>
											</td>
											<td>
												{run.type === 'quick' ? __('Quick', 'wpbench') : __('URL', 'wpbench')}
											</td>
											<td className="wpbench-score-cell">
												{run.wpbench_score ? parseFloat(run.wpbench_score).toFixed(0) : '—'}
											</td>
											<td>{run.driver}</td>
											<td>{run.iterations}</td>
											<td>{new Date(run.started_at).toLocaleString()}</td>
											<td className="wpbench-actions-cell">
												<Button
													variant="secondary"
													onClick={() => setViewRunId(run.id)}
													isSmall
													label={__('View', 'wpbench')}
												>
													{__('View', 'wpbench')}
												</Button>
												<Button
													icon={download}
													onClick={() => exportRun(run.id)}
													isSmall
													label={__('Export', 'wpbench')}
												/>
												<Button
													icon={trash}
													onClick={() => deleteRun(run.id)}
													isSmall
													isDestructive
													label={__('Delete', 'wpbench')}
												/>
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</>
					)}
				</CardBody>
			</Card>

			{compareMode && selectedRunsData.length > 1 && (
				<Card className="wpbench-compare-card">
					<CardHeader>
						<h2>{__('Comparison', 'wpbench')}</h2>
					</CardHeader>
					<CardBody>
						<CompareView runs={selectedRunsData} />
					</CardBody>
				</Card>
			)}

			{viewRunId && (
				<RunDetail runId={viewRunId} onRequestClose={(evt) => {
					setViewRunId(null);
					if (evt?.deleted) {
						loadRuns();
					}
				}} />
			)}
		</div>
	);
};

const CompareView = ({ runs }) => {
	const baseRun = runs[0];

	return (
		<div className="wpbench-compare">
			<table className="wpbench-table wpbench-compare-table">
				<thead>
					<tr>
						<th>{__('Metric', 'wpbench')}</th>
						{runs.map((run) => (
							<th key={run.id}>
								{run.type === 'quick' ? __('Quick', 'wpbench') : __('URL', 'wpbench')} #{run.id}
								<br />
								<small>{new Date(run.started_at).toLocaleDateString()}</small>
							</th>
						))}
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><strong>{__('WPBench Score', 'wpbench')}</strong></td>
						{runs.map((run) => {
							const score = parseFloat(run.wpbench_score);
							const baseScore = parseFloat(baseRun.wpbench_score);
							const diff = ((score - baseScore) / baseScore) * 100;
							const isBase = run.id === baseRun.id;

							return (
								<td key={run.id} className="wpbench-compare-score">
									<div className="wpbench-score-value">{score.toFixed(0)}</div>
									{!isBase && (
										<div className={`wpbench-score-diff ${diff >= 0 ? 'positive' : 'negative'}`}>
											{diff >= 0 ? '+' : ''}{diff.toFixed(1)}%
										</div>
									)}
								</td>
							);
						})}
					</tr>
					{runs[0].type === 'quick' && (
						<>
							<tr>
								<td>{__('Bootstrap', 'wpbench')}</td>
								{runs.map((run) => (
									<td key={run.id}>{run.bootstrap_score ? parseFloat(run.bootstrap_score).toFixed(0) : '—'}</td>
								))}
							</tr>
							<tr>
								<td>{__('Query + Loop', 'wpbench')}</td>
								{runs.map((run) => (
									<td key={run.id}>{run.queryloop_score ? parseFloat(run.queryloop_score).toFixed(0) : '—'}</td>
								))}
							</tr>
							<tr>
								<td>{__('Template', 'wpbench')}</td>
								{runs.map((run) => (
									<td key={run.id}>{run.template_score ? parseFloat(run.template_score).toFixed(0) : '—'}</td>
								))}
							</tr>
						</>
					)}
					<tr>
						<td>{__('Driver', 'wpbench')}</td>
						{runs.map((run) => (
							<td key={run.id}>{run.driver}</td>
						))}
					</tr>
					<tr>
						<td>{__('Iterations', 'wpbench')}</td>
						{runs.map((run) => (
							<td key={run.id}>{run.iterations}</td>
						))}
					</tr>
				</tbody>
			</table>
		</div>
	);
};

export default Results;

