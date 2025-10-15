# Visualization Improvements

## Problem

The previous visualization used **pie/doughnut charts** to display benchmark scores, which was fundamentally flawed for a benchmarking tool:

### Why Pie Charts Don't Work for Benchmarks

1. **Arbitrary Maximum**: Charts showed score vs "remaining" with a hardcoded max of 2000
   - Why 2000? Completely arbitrary
   - Scores can go much higher - there's no real ceiling
   - Scores of 2500+ would break the visualization

2. **Wrong Mental Model**: Pie charts represent "parts of a whole"
   - Market share: ✅ (adds up to 100%)
   - Budget allocation: ✅ (finite total)
   - Benchmark scores: ❌ (not part of anything)

3. **Misleading "Remaining"**: The gray section implied you need to "fill up" to the maximum
   - But higher scores are always better
   - No inherent ceiling to performance
   - Creates false sense of "completion"

4. **Progress Bars with Arbitrary Thresholds**:
   - MetricCard used progress bars based on `score/1000 * 100%`
   - Treated 1000 as "100% complete" when it's just a threshold
   - Same conceptual problem as the pie charts

## Solution

### New ScoreDisplay Component

Created a clean, contextual score display that:

✅ **Shows Raw Score Prominently** - The actual number is what matters
✅ **Contextual Badge** - Color-coded performance tier (Excellent/Good/Needs Work)
✅ **Comparison to Previous of Same Type** - Shows % change vs last run of the same test type (Quick vs Quick, URL vs URL)
✅ **No Arbitrary Thresholds** - Removed reference scale that implied limits

### Score Thresholds

```javascript
Score >= 1000  → Excellent (Green)
Score >= 500   → Good (Yellow)
Score < 500    → Needs Work (Red)
```

These are **reference points**, not maximums. Scores can go as high as your hardware allows.

### Updated MetricCard

- Removed misleading progress bars
- Added performance badges instead (Excellent/Good/Needs Work)
- Badges provide context without implying a ceiling

## Files Changed

### Created
- `admin/assets/src/components/charts/ScoreDisplay.js` - New score visualization component

### Modified
- `admin/assets/src/components/Dashboard.js` - Uses ScoreDisplay with previous score comparison
- `admin/assets/src/components/RunDetail.js` - Uses ScoreDisplay for run details
- `admin/assets/src/components/QuickTest.js` - Uses ScoreDisplay for test results
- `admin/assets/src/components/MetricCard.js` - Replaced progress bars with performance badges

### Deleted
- `admin/assets/src/components/charts/ScoreGauge.js` - Old doughnut chart (Chart.js)
- `admin/assets/src/components/charts/ScoreGaugeChart.js` - Old pie chart (Recharts)

## What to Expect

When you test the plugin now, you'll see:

1. **Dashboard Score Card**: Large prominent score with badge and comparison to previous test **of the same type**
2. **Metric Cards**: Clean score display with performance badge (no more confusing progress bars)
3. **Run Details**: Centered score display with clear performance indicator
4. **Test Results**: Clean score presentation after running benchmarks

The visualizations now make sense for benchmarking:
- Higher is always better (no artificial ceiling)
- Comparisons are apples-to-apples (Quick vs Quick, URL vs URL)
- Performance badges provide context without arbitrary thresholds
- No misleading reference scales shown

## Latest Refinements (v2)

- **Removed reference scale** from score display (the "1000+ Excellent • 500-1000 Good" text)
- **Smart comparison logic** - Dashboard now compares runs of the same type only:
  - If latest run is Quick Test → compares to previous Quick Test
  - If latest run is URL Test → compares to previous URL Test
  - Prevents drastic/meaningless comparisons between different test types

## Latest Refinements (v3)

- **Added URL Performance Breakdown** to Dashboard
  - Previously, only Quick Tests showed Performance Breakdown (Bootstrap/Query/Template)
  - Now URL Tests show detailed breakdown table with:
    - Each tested URL with its label
    - Page Load time (median) - Total request time
    - TTFB (Time to First Byte) - Server processing time
    - P95 Latency - 95th percentile (worst-case scenarios)
    - Performance Score for each URL
  - Full-width table to show all URLs comfortably
  - Legend explaining what each metric means
  - Much more actionable data than Quick Tests for real-world optimization

## Latest Refinements (v4)

- **Unified Design: Metric Cards for Both Test Types**
  - **Quick Tests** show 3 metric cards:
    - Bootstrap Performance (score) - with star icon
    - Query + Loop Performance (score) - with chart icon
    - Template Performance (score) - with code icon
  - **URL Tests** now show 3 matching metric cards:
    - Page Load Time (ms) - with globe icon
    - Server Response/TTFB (ms) - with star icon
    - P95 Latency (ms) - with warning icon
  - Consistent card design, icons, and help tooltips across both test types
  - Detailed URL comparison table only shows when testing multiple URLs
  - Much cleaner, more professional UI

- **Performance Breakdown Chart for Both Test Types**
  - **Quick Tests**: Bar chart showing Bootstrap, Query Loop, Template scores (3 bars)
  - **URL Tests**: Bar chart showing Page Load, TTFB, P95 Latency times (3 bars)
  - Both use the same PerformanceBarChart component
  - Consistent visual design across test types
  - Single chart box displaying all key metrics together

## Latest Refinements (v5)

- **Removed All Arbitrary Quality Judgments**
  - Removed "Excellent/Good/Needs Work" badges from score displays
  - Removed performance tier labels from metric cards
  - Removed subjective targets like "500ms excellent, 1000ms good" from help texts
  - Performance is contextual - what's acceptable depends on site complexity, hosting, requirements
  - Users should judge performance based on their own goals and comparisons over time
  - Still show objective comparisons: "X% faster/slower than previous test"
  - Clean, judgment-free metric display - just the numbers

## Latest Refinements (v6)

- **Different Types of Information in URL Test Details** (Not just more response time stats!)
  - **Before**: Simple table, then tried adding percentiles (but most were null)
  - **After**: Showing DIFFERENT categories of performance data:
  
  **Resource Consumption Metrics (NEW):**
    - **Peak Memory Usage**: How much RAM each request consumes (MB per request)
    - **CPU Time**: Total CPU time (user + system) used per request
    - **Server Processing**: Pure backend time before first byte (TTFB)
    - These help identify resource leaks, inefficient code, memory bloat
  
  **Response Time Breakdown (NEW):**
    - Visual 3-box layout with colored gradients
    - **Server Processing (TTFB)**: Backend time (PHP/database) with percentage
    - **Network + Transfer**: Data transfer time with percentage  
    - **Total Response Time**: Complete request time
    - Shows exactly WHERE time is spent - optimize backend vs optimize bandwidth
  
  **Resource Efficiency Metrics (NEW):**
    - **CPU Efficiency**: CPU/Wall time ratio (% CPU utilization)
    - **Memory per Request**: Peak memory consumption  
    - **Throughput**: Requests per second during test
    - Helps understand server capacity and efficiency
  
  **Visualizations:**
    - **Response Time per Iteration Chart**: Line chart showing every request (warm-up effects, patterns)
    - **URL Comparison Chart**: Side-by-side comparison when testing multiple URLs
  
  **Enhanced Multi-URL Table:**
    - Median, Mean, TTFB, P95, Min (green), Max (red), Range, Score
    - Calculated metrics from actual sample data
  
  - URL test details now show **different dimensions** of performance (CPU, memory, efficiency, timing breakdown)
  - Perfect for resource optimization, capacity planning, identifying bottlenecks

### 8. Fixed Missing Metrics in URL Test Detail View

**Issue:** Peak Memory Usage and CPU Time metrics showed no data ("—") for URL tests

**Root Cause:** These metrics are only available with the WP-CLI driver. URL tests use the HTTP driver, which cannot measure server-side CPU or memory consumption (these are internal PHP metrics not exposed via HTTP).

**Solution:**
- Replaced unavailable resource metrics with metrics that ARE available from URL tests
- **New Key Performance Metrics:**
  - **Median Response**: Typical response time (50th percentile)
  - **Server Processing (TTFB)**: Backend time before first byte
  - **Consistency (Range)**: Difference between fastest/slowest response
- **Replaced "Resource Efficiency" with "Performance Statistics":**
  - **Best Response**: Fastest request (green)
  - **Worst Response**: Slowest request (red)
  - **P95 Latency**: 95th percentile latency
  - **Throughput**: Requests per second

**Benefit:** All metrics now show real data and provide actionable insights about response consistency, reliability, and performance distribution.

**Additional Fix:** Min/Max/Range values are now calculated directly from sample data instead of expecting them in the URL aggregate data (which doesn't store these values).

### 9. Improved Layout for Run Detail View

**Change:** Updated the layout to display the score overview and environment information side-by-side instead of stacking them vertically.

**Implementation:**
- Wrapped both components in a grid container with `1fr 2fr` column ratio (score takes 1/3, environment takes 2/3)
- Score overview now uses flexbox to vertically center content for better visual balance
- Added 24px gap between the two sections
- Three key metric cards (Median Response, TTFB, Consistency) now display in a horizontal row
- Environment information items arranged in **4-column grid (4x2 layout)** instead of 3 columns for more compact display

**Benefit:** More efficient use of screen space and better visual hierarchy, allowing users to see score and environment context at a glance. Reduced whitespace and more compact information density.

### 10. Fixed Misleading Chart Labels for Execution Time

**Issue:** The "Latency Trend" chart in Quick Test results was mislabeled:
- Chart showed raw execution time in milliseconds
- Legend incorrectly said "WPBench Score" 
- Y-axis label said "Score" instead of time units
- Users were confused about what the oscillating pattern meant

**Root Cause:** Quick Tests run 3 sequential subtests (Bootstrap, Query Loop, Template), each with different execution times. The chart shows raw `wall_ms` values for each iteration across all subtests, creating a visible pattern. However, the WPBench Score is calculated separately as `1000 × (baseline / median_latency)`.

**Solution:**
- Renamed chart from "Latency Trend" to **"Execution Time per Iteration"**
- Made `TrendLineChart` component flexible with `yAxisLabel` and `lineName` props
- Updated Y-axis label to "Time (ms)" for execution time charts
- Updated legend to "Execution Time" or "Response Time" based on context
- Added detailed help text explaining the 3-subtest pattern
- Applied same fix to URL test "Response Time per Iteration" chart

**Score Calculation Explained:**
- **Raw Data**: Each iteration's execution time in milliseconds (`wall_ms`)
- **Score Formula**: `Score = 1000 × (baseline / median_latency)`
- **Higher score = faster** (inverse relationship with latency)
- Each subtest has its own baseline reference value

**Benefit:** Users now clearly understand what the chart displays (raw execution time, not calculated score) and why the pattern oscillates between different execution time ranges.

### 11. Fixed Insight Icons Not Displaying

**Issue:** Icons in the "Insights & Recommendations" section were not appearing. The circular colored backgrounds showed but the icons inside were missing.

**Root Cause:** The code was attempting to use WordPress icon objects as image sources with `<img src={...} />`. WordPress icons from `@wordpress/icons` are React components, not image URLs, and need to be rendered using the `Icon` component from `@wordpress/components`.

**Solution:**
- Changed from `<img src={getIcon(insight.icon)} />` to `<Icon icon={getIcon(insight.icon)} size={24} />`
- Added `Icon` to imports from `@wordpress/components`

**Benefit:** Insight icons now display correctly, improving visual clarity and making it easier to distinguish between different types of recommendations (success, warning, info).

### 12. Separated Trend Charts by Test Type in Results Tab

**Issue:** The Results tab showed a single "Recent Trend" chart that mixed both Quick Tests and URL Tests together, making it hard to track performance trends for each test type separately.

**Solution:**
- Split trend data into separate arrays for Quick Tests and URL Tests
- Display two separate trend charts similar to the Dashboard layout:
  - **Quick Test Trend**: Shows only Quick Test results over time
  - **URL Test Trend**: Shows only URL Test results over time
- Each chart displays up to the last 20 runs of that type
- Charts are placed in a responsive grid **above** the results table for immediate visibility
- Added helpful tooltips explaining what each trend represents
- Charts only appear if there's data for that test type

**Implementation:**
- Replaced `TrendChart` with `TrendLineChart` component (consistent with Dashboard)
- Used `useMemo` hooks to filter and prepare separate trend datasets
- Applied same date formatting and styling as Dashboard trends

**Benefit:** Users can now clearly track Quick Test and URL Test performance separately over time, making it easier to identify trends specific to each test type and spot performance regressions.

