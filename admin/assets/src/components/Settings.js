/**
 * Settings Component
 */
import { useState, useEffect } from '@wordpress/element';
import { Card, CardHeader, CardBody, Button, RangeControl, CheckboxControl, Spinner, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

const Settings = () => {
	const [loading, setLoading] = useState(true);
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);
	const [settings, setSettings] = useState({
		quick_iterations: 30,
		url_iterations: 20,
		dataset_size: 200,
		bypass_cache: true,
		retain_data_uninstall: false,
	});

	useEffect(() => {
		loadSettings();
	}, []);

	const loadSettings = async () => {
		setLoading(true);
		try {
			const response = await apiFetch({
				path: '/wpbench/v1/settings',
			});
			setSettings(response);
		} catch (error) {
			console.error('Error loading settings:', error);
		}
		setLoading(false);
	};

	const saveSettings = async () => {
		setSaving(true);
		setSaved(false);
		try {
			await apiFetch({
				path: '/wpbench/v1/settings',
				method: 'POST',
				data: settings,
			});
			setSaved(true);
			setTimeout(() => setSaved(false), 3000);
		} catch (error) {
			console.error('Error saving settings:', error);
			alert(__('Failed to save settings.', 'wpbench'));
		}
		setSaving(false);
	};

	const updateSetting = (key, value) => {
		setSettings((prev) => ({
			...prev,
			[key]: value,
		}));
	};

	if (loading) {
		return (
			<div className="wpbench-loading">
				<Spinner />
			</div>
		);
	}

	return (
		<div className="wpbench-settings">
			<Card>
				<CardHeader>
					<h2>{__('Default Settings', 'wpbench')}</h2>
				</CardHeader>
				<CardBody>
					<p className="wpbench-description">
						{__('Configure default values for benchmark tests.', 'wpbench')}
					</p>

					<RangeControl
						label={__('Quick Test Iterations', 'wpbench')}
						value={settings.quick_iterations}
						onChange={(value) => updateSetting('quick_iterations', value)}
						min={10}
						max={100}
						step={5}
						help={__('Default number of iterations for quick tests.', 'wpbench')}
					/>

					<RangeControl
						label={__('URL Test Iterations', 'wpbench')}
						value={settings.url_iterations}
						onChange={(value) => updateSetting('url_iterations', value)}
						min={5}
						max={50}
						step={5}
						help={__('Default number of iterations per URL in URL tests.', 'wpbench')}
					/>

					<RangeControl
						label={__('Dataset Size', 'wpbench')}
						value={settings.dataset_size}
						onChange={(value) => updateSetting('dataset_size', value)}
						min={50}
						max={500}
						step={50}
						help={__('Number of test posts to create for Quick tests.', 'wpbench')}
					/>

					<CheckboxControl
						label={__('Bypass Cache by Default', 'wpbench')}
						checked={settings.bypass_cache}
						onChange={(value) => updateSetting('bypass_cache', value)}
						help={__('Bypass page caching in URL tests by default.', 'wpbench')}
					/>

					<CheckboxControl
						label={__('Retain Data on Uninstall', 'wpbench')}
						checked={settings.retain_data_uninstall}
						onChange={(value) => updateSetting('retain_data_uninstall', value)}
						help={__('Keep benchmark data when the plugin is uninstalled.', 'wpbench')}
					/>

					{saved && (
						<Notice status="success" isDismissible={false}>
							{__('Settings saved successfully.', 'wpbench')}
						</Notice>
					)}

					<div className="wpbench-settings-actions">
						<Button
							variant="primary"
							onClick={saveSettings}
							disabled={saving}
						>
							{saving ? __('Saving...', 'wpbench') : __('Save Settings', 'wpbench')}
						</Button>
					</div>
				</CardBody>
			</Card>

			<Card className="wpbench-info-card">
				<CardHeader>
					<h2>{__('Benchmark Protocol', 'wpbench')}</h2>
				</CardHeader>
				<CardBody>
					<div className="wpbench-protocol">
						<h3>{__('Best Practices for Accurate Results', 'wpbench')}</h3>
						<ul>
							<li>{__('Keep OPcache enabled for production-like performance', 'wpbench')}</li>
							<li>{__('Run tests when the server is idle (no other traffic)', 'wpbench')}</li>
							<li>{__('Use single-thread tests (concurrency = 1) for hardware comparison', 'wpbench')}</li>
							<li>{__('Quick tests provide reproducible results across different sites', 'wpbench')}</li>
							<li>{__('URL tests show real-world performance with your actual setup', 'wpbench')}</li>
							<li>{__('Compare scores only from the same test type and similar iterations', 'wpbench')}</li>
						</ul>

						<h3>{__('Understanding Scores', 'wpbench')}</h3>
						<p>
							{__('WPBench Score is calculated as: 1000 × (baseline_time / your_time)', 'wpbench')}
							<br />
							{__('Higher scores = better performance. A score of 1000 means you match the baseline hardware.', 'wpbench')}
						</p>

						<h3>{__('Comparing Hardware', 'wpbench')}</h3>
						<ol>
							<li>{__('Deploy the same WordPress site to different VPS instances', 'wpbench')}</li>
							<li>{__('Run the same test type with the same iterations on each', 'wpbench')}</li>
							<li>{__('Compare WPBench Scores to see relative CPU performance', 'wpbench')}</li>
							<li>{__('Export and import results to view side-by-side', 'wpbench')}</li>
						</ol>
					</div>
				</CardBody>
			</Card>
		</div>
	);
};

export default Settings;

