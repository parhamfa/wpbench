/**
 * Main App Component
 */
import { useEffect, useMemo, useState } from '@wordpress/element';
import { TabPanel, Card } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import Dashboard from './components/Dashboard';
import QuickTest from './components/QuickTest';
import UrlTest from './components/UrlTest';
import Results from './components/Results';
import Settings from './components/Settings';
import Header from './components/Header';

const App = () => {
    const [refresh, setRefresh] = useState(0);
    const [runToOpen, setRunToOpen] = useState(null);

    const initialTabName = useMemo(() => {
        const hash = window.location.hash || '';
        return /run=(\d+)/.test(hash) ? 'results' : 'dashboard';
    }, []);

	const tabs = [
		{
			name: 'dashboard',
			title: __('Dashboard', 'wpbench'),
			className: 'wpbench-tab-dashboard',
		},
		{
			name: 'quick-test',
			title: __('Quick Test', 'wpbench'),
			className: 'wpbench-tab-quick',
		},
		{
			name: 'url-test',
			title: __('URL Test', 'wpbench'),
			className: 'wpbench-tab-url',
		},
		{
			name: 'results',
			title: __('Results & Compare', 'wpbench'),
			className: 'wpbench-tab-results',
		},
		{
			name: 'settings',
			title: __('Settings', 'wpbench'),
			className: 'wpbench-tab-settings',
		},
	];

	const handleRefresh = () => {
		setRefresh((prev) => prev + 1);
	};

    useEffect(() => {
        // Hash deeplink: #run=123 → pass to Results to open modal
        const updateFromHash = () => {
            const hash = window.location.hash || '';
            const match = hash.match(/run=(\d+)/);
            if (match) {
                setRunToOpen(parseInt(match[1], 10));
            } else {
                setRunToOpen(null);
            }
        };
        updateFromHash();
        window.addEventListener('hashchange', updateFromHash);
        return () => window.removeEventListener('hashchange', updateFromHash);
    }, []);

	return (
		<div className="wpbench-admin">
			<Header />
			<div className="wpbench-content">
                <TabPanel
					className="wpbench-tabs"
					activeClass="is-active"
                    tabs={tabs}
                    initialTabName={initialTabName}
				>
					{(tab) => {
						// Respect initialTab when first render
						const name = tab.name;
						switch (name) {
							case 'dashboard':
								return <Dashboard key={refresh} onRefresh={handleRefresh} />;
							case 'quick-test':
								return <QuickTest key={refresh} onComplete={handleRefresh} />;
							case 'url-test':
								return <UrlTest key={refresh} onComplete={handleRefresh} />;
							case 'results':
								return <Results key={refresh} openRunId={runToOpen} />;
							case 'settings':
								return <Settings key={refresh} />;
							default:
								return null;
						}
					}}
				</TabPanel>
			</div>
		</div>
	);
};

export default App;

