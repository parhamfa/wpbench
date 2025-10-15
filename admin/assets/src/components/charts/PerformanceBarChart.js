/**
 * PerformanceBarChart Component
 * Bar chart for subtest performance breakdown
 */
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Cell } from 'recharts';
import { __ } from '@wordpress/i18n';

const COLORS = ['#2271b1', '#00a32a', '#dba617', '#d63638', '#2271b1', '#26a69a'];

const PerformanceBarChart = ({ data }) => {
	if (!data || data.length === 0) {
		return <p>{__('No data available', 'wpbench')}</p>;
	}

	return (
		<ResponsiveContainer width="100%" height={300}>
			<BarChart data={data} margin={{ top: 20, right: 30, left: 20, bottom: 5 }}>
				<CartesianGrid strokeDasharray="3 3" stroke="#f0f0f1" />
				<XAxis dataKey="name" stroke="#8c8f94" style={{ fontSize: '12px' }} />
				<YAxis stroke="#8c8f94" style={{ fontSize: '12px' }} label={{ value: __('Score', 'wpbench'), angle: -90, position: 'insideLeft' }} />
				<Tooltip
					contentStyle={{
						backgroundColor: '#fff',
						border: '1px solid #dcdcde',
						borderRadius: '4px',
						fontSize: '13px',
					}}
					formatter={(value) => [value.toFixed(0), __('Score', 'wpbench')]}
				/>
				<Bar dataKey="score" radius={[4, 4, 0, 0]}>
					{data.map((entry, index) => (
						<Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
					))}
				</Bar>
			</BarChart>
		</ResponsiveContainer>
	);
};

export default PerformanceBarChart;

