import { Line } from 'react-chartjs-2';

const TrendChart = ({ points = [], label = 'Score', color = '#2271b1', height = 220 }) => {
	const labels = points.map((p) => p.label);
	const data = {
		labels,
		datasets: [
			{
				label,
				data: points.map((p) => p.value),
				borderColor: color,
				backgroundColor: color + '33',
				tension: 0.3,
				pointRadius: 2,
				fill: true,
			},
		],
	};

	const options = {
		responsive: true,
		maintainAspectRatio: false,
		scales: { y: { beginAtZero: true } },
		plugins: { legend: { display: false } },
	};

	return (
		<div className="wpbench-chart" style={{ height }}>
			<Line data={data} options={options} />
		</div>
	);
};

export default TrendChart;


