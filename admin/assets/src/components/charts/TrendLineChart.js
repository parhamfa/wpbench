/**
 * TrendLineChart Component
 * Line chart for showing performance trends over time
 */
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Legend } from 'recharts';
import { __ } from '@wordpress/i18n';

const TrendLineChart = ({ data, yAxisLabel = null, lineName = null }) => {
	if (!data || data.length === 0) {
		return <p>{__('No historical data available', 'wpbench')}</p>;
	}

	const defaultYAxisLabel = yAxisLabel || __('Score', 'wpbench');
	const defaultLineName = lineName || __('WPBench Score', 'wpbench');

	return (
		<ResponsiveContainer width="100%" height={300}>
			<LineChart data={data} margin={{ top: 20, right: 30, left: 20, bottom: 5 }}>
				<CartesianGrid strokeDasharray="3 3" stroke="#f0f0f1" />
				<XAxis dataKey="date" stroke="#8c8f94" style={{ fontSize: '12px' }} />
				<YAxis stroke="#8c8f94" style={{ fontSize: '12px' }} label={{ value: defaultYAxisLabel, angle: -90, position: 'insideLeft' }} />
				<Tooltip
					contentStyle={{
						backgroundColor: '#fff',
						border: '1px solid #dcdcde',
						borderRadius: '4px',
						fontSize: '13px',
					}}
				/>
				<Legend wrapperStyle={{ fontSize: '13px' }} />
				<Line type="monotone" dataKey="score" stroke="#2271b1" strokeWidth={2} name={defaultLineName} dot={{ r: 4 }} activeDot={{ r: 6 }} />
			</LineChart>
		</ResponsiveContainer>
	);
};

export default TrendLineChart;

