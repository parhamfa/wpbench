/**
 * ExportButton Component
 * Handles exporting charts and tables
 */
import { Button } from '@wordpress/components';
import { download } from '@wordpress/icons';
import { __ } from '@wordpress/i18n';
import html2canvas from 'html2canvas';
import { saveAs } from 'file-saver';

const ExportButton = ({ elementId, filename, type = 'chart', variant = 'secondary' }) => {
	const handleExport = async () => {
		const element = document.getElementById(elementId);
		if (!element) return;

		if (type === 'chart') {
			// Export chart as PNG
			try {
				const canvas = await html2canvas(element, {
					backgroundColor: '#ffffff',
					scale: 2,
				});
				canvas.toBlob((blob) => {
					saveAs(blob, `${filename}.png`);
				});
			} catch (error) {
				console.error('Export failed:', error);
			}
		} else if (type === 'csv') {
			// Export table as CSV
			const table = element.querySelector('table');
			if (!table) return;

			let csv = [];
			const rows = table.querySelectorAll('tr');

			rows.forEach((row) => {
				const cols = row.querySelectorAll('td, th');
				const rowData = Array.from(cols).map((col) => {
					const text = col.textContent.trim().replace(/"/g, '""');
					return `"${text}"`;
				});
				csv.push(rowData.join(','));
			});

			const csvString = csv.join('\n');
			const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
			saveAs(blob, `${filename}.csv`);
		}
	};

	return (
		<Button variant={variant} icon={download} onClick={handleExport} size="small">
			{__('Export', 'wpbench')}
		</Button>
	);
};

export default ExportButton;

