=== WPBench - Hardware-Focused WordPress Benchmarking ===
Contributors: wpbench
Tags: benchmark, performance, hardware, testing, optimization
Requires at least: 6.1
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hardware-focused WordPress benchmarking for comparing CPU performance across hosting environments.

== Description ==

**WPBench** is the Geekbench of WordPress — a reproducible, hardware-sensitive benchmark designed to help you compare CPU performance across different VPS and hosting providers.

Unlike typical "speed test" plugins that focus on frontend metrics, WPBench measures what really matters: **single-thread PHP execution performance** on real WordPress workloads.

### Why WPBench?

Each WordPress request runs on a single thread. Your site's performance is directly tied to single-core CPU speed. WPBench helps you:

* **Compare hardware** - Deploy your site to different VPS providers and see which gives you better CPU performance
* **Make informed decisions** - Get objective, reproducible scores instead of subjective "feels fast" impressions
* **Test accurately** - Reproducible benchmarks that isolate CPU performance from caching, CDN, and frontend optimizations

### Features

* **Quick Test** - Reproducible core WordPress benchmark (bootstrap, query+loop, template rendering)
* **URL Test** - Real-world performance testing with your actual theme, plugins, and content
* **Composite Scoring** - Single WPBench Score for easy hardware comparison
* **Two Drivers** - WP-CLI (in-process) for pure PHP, HTTP for full-stack testing
* **Environment Fingerprinting** - CPU, PHP, OPcache, database versions captured with each run
* **Compare Results** - Side-by-side comparison with percentage deltas
* **Export/Import** - JSON export for sharing and comparing across servers
* **WP-CLI Support** - Full CLI interface for automation and scripting

### Use Cases

1. **Comparing VPS Providers** - Test identical WordPress sites on different hosting to find the best CPU performance
2. **Hardware Upgrades** - Measure performance gains when upgrading server CPUs
3. **PHP Version Testing** - See how different PHP versions affect performance
4. **Before/After Benchmarks** - Establish baseline and track performance over time

### Benchmark Protocol

For accurate, comparable results:

* Keep OPcache enabled (production-like conditions)
* Run tests when server is idle (no concurrent traffic)
* Use same test type and iterations for comparison
* Quick tests are reproducible across different sites
* URL tests show real-world performance with your setup

### WP-CLI Usage

```bash
# Run quick test
wp wpbench quick --iterations=50

# Run URL test
wp wpbench urls --url="/" --iterations=30

# Export results
wp wpbench quick --output=results.json

# Test multiple URLs from file
wp wpbench urls --file=urls.txt --driver=http
```

### Understanding Scores

WPBench Score is calculated as: `1000 × (baseline_time / your_time)`

* **Score of 1000** = matches baseline hardware
* **Score > 1000** = faster than baseline (better CPU)
* **Score < 1000** = slower than baseline

Higher is better. Compare scores from the same test type for meaningful results.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/wpbench/` or install via WordPress plugin directory
2. Activate the plugin through the 'Plugins' screen
3. Navigate to **WPBench** in the admin menu
4. Run your first benchmark!

### Building from Source

If you're installing from GitHub:

```bash
npm install
npm run build
```

Pre-built assets are included in releases.

== Frequently Asked Questions ==

= Why are my scores different from someone else's? =

That's the point! WPBench measures hardware performance. Different CPUs will produce different scores. Compare scores from the same site on different servers to see which hardware is faster.

= Should I disable caching plugins before testing? =

For **Quick Tests**, caching doesn't matter (they bypass plugins). For **URL Tests**, use the "Bypass Cache" option (enabled by default) to measure raw WordPress performance, not cache performance.

= Can I use this to troubleshoot slow pages? =

WPBench is designed for hardware comparison, not troubleshooting. It won't identify slow plugins or queries. Use profiling tools like Query Monitor for debugging.

= What's the difference between Quick and URL tests? =

* **Quick Test**: Reproducible, isolated test of WordPress core performance. Great for hardware comparison.
* **URL Test**: Real-world test with your theme and plugins. Shows actual site performance on specific hardware.

= Why is OPcache required? =

Without OPcache, you're measuring the performance of PHP parsing, not execution. Production sites run with OPcache, so benchmarks should too.

= Can I compare HTTP and WP-CLI results? =

No. They measure different things. HTTP includes web server and PHP-FPM overhead. WP-CLI measures pure in-process PHP execution. Keep driver consistent when comparing.

== Screenshots ==

1. Dashboard showing latest WPBench Score and environment
2. Quick Test configuration and results
3. URL Test with multiple URLs
4. Results comparison view
5. Settings and benchmark protocol

== Changelog ==

= 1.0.0 =
* Initial release
* Quick Test with Bootstrap, Query+Loop, and Template subtests
* URL Test with configurable iterations and cache bypass
* Composite WPBench Score calculation
* WP-CLI and HTTP drivers
* Environment fingerprinting
* Export/Import functionality
* Results comparison view
* Full WP-CLI support

== Upgrade Notice ==

= 1.0.0 =
Initial release of WPBench.

== Technical Details ==

### Architecture

* Single-threaded sequential execution
* High-resolution timing (hrtime/microtime)
* CPU time measurement via getrusage()
* P50/P95 percentile calculations
* Warm-up cycles before timed iterations
* Environment guards for system load and OPcache

### Requirements

* PHP 7.4 or higher
* WordPress 6.1 or higher
* OPcache recommended (required for meaningful results)
* WP-CLI for CLI features (optional)

### Privacy

WPBench does not collect or transmit any data. All benchmarks and results are stored locally in your WordPress database.

== Support ==

For issues, questions, or contributions:

* GitHub: https://github.com/wpbench/wpbench
* Documentation: https://wpbench.com/docs

== Credits ==

WPBench is inspired by industry-standard benchmarking tools like Geekbench, with a focus on WordPress-specific workloads.

