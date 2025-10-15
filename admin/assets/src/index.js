/**
 * WPBench Admin App
 */
import { render } from '@wordpress/element';
import App from './App';
import './style.css';

// Register Chart.js elements globally for react-chartjs-2
// This avoids per-component registrations and ensures tree-shaking-friendly usage
import {
	Chart as ChartJS,
	ArcElement,
	Tooltip,
	Legend,
	CategoryScale,
	LinearScale,
	BarElement,
	PointElement,
	LineElement,
} from 'chart.js';

ChartJS.register(
	ArcElement,
	Tooltip,
	Legend,
	CategoryScale,
	LinearScale,
	BarElement,
	PointElement,
	LineElement
);

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', () => {
	const root = document.getElementById('wpbench-admin-root');
	if (root) {
		render(<App />, root);
	}
});

