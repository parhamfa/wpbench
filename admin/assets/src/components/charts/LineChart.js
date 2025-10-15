import { Line } from 'react-chartjs-2';

const LineChart = ({
	labels = [],
	series = [],
	height = 220,
}) => {
	const data = {
		labels,
		datasets: series.map((s, idx) => ({
			label: s.label || `Series ${idx + 1}`,
			data: s.data,
			borderColor: s.color || '#2271b1',
			backgroundColor: (s.color || '#2271b1') + '33',
			tension: 0.25,
			pointRadius: 1.5,
			fill: false,
		})),
	};

	const options = {
		responsive: true,
		maintainAspectRatio: false,
		plugins: { legend: { display: series.length > 1 } },
		scales: { y: { beginAtZero: false } },
	};

	return (
		<div className="wpbench-chart" style={{ height }}>
			<Line data={data} options={options} />
		</div>
	);
};

export default LineChart;


