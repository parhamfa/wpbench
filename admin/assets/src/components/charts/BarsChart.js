import { Bar } from 'react-chartjs-2';

const BarsChart = ({ labels = [], datasets = [], stacked = false, height = 240 }) => {
	const data = { labels, datasets };
	const options = {
		responsive: true,
		maintainAspectRatio: false,
		scales: {
			x: { stacked },
			y: { stacked, beginAtZero: true },
		},
		plugins: { legend: { display: datasets.length > 1 } },
	};
	return (
		<div className="wpbench-chart" style={{ height }}>
			<Bar data={data} options={options} />
		</div>
	);
};

export default BarsChart;


