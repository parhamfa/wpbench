# Installation Guide

## Quick Start (Development)

### Prerequisites
- PHP 7.4+
- WordPress 6.1+
- Node.js 18+
- npm or yarn

### Step 1: Clone Repository
```bash
cd /path/to/wordpress/wp-content/plugins/
git clone https://github.com/wpbench/wpbench.git
cd wpbench
```

### Step 2: Install Dependencies
```bash
# Install JavaScript dependencies
npm install

# (Optional) Install PHP dependencies
composer install
```

### Step 3: Build Assets
```bash
# For development (with watch mode)
npm start

# For production
npm run build
```

### Step 4: Activate Plugin
1. Go to WordPress admin
2. Navigate to **Plugins**
3. Find **WPBench** and click **Activate**

## Production Installation

### Method 1: WordPress Plugin Directory (Coming Soon)
1. Go to **Plugins > Add New**
2. Search for "WPBench"
3. Click **Install Now** and **Activate**

### Method 2: Upload ZIP
1. Download the latest release from [GitHub Releases](https://github.com/wpbench/wpbench/releases)
2. Go to **Plugins > Add New > Upload Plugin**
3. Choose the ZIP file
4. Click **Install Now** and **Activate**

### Method 3: Manual Upload
1. Download and extract the plugin
2. Upload the `wpbench` folder to `/wp-content/plugins/`
3. Activate from WordPress admin

## Verification

After installation, verify everything works:

1. Navigate to **WPBench** in WordPress admin
2. You should see the dashboard
3. Try running a Quick Test

### WP-CLI Verification
```bash
# Check if WP-CLI commands are available
wp wpbench --help

# Run a test
wp wpbench quick --iterations=10
```

## Building from Source

If you're developing or contributing:

```bash
# Clone repository
git clone https://github.com/wpbench/wpbench.git
cd wpbench

# Install dependencies
npm install
composer install  # optional

# Build assets
npm run build

# Watch for changes during development
npm start
```

### Development with wp-env

```bash
# Start local WordPress environment
npm install -g @wordpress/env
wp-env start

# Access site at http://localhost:8888
# Admin: http://localhost:8888/wp-admin (admin/password)
```

## Configuration

### Minimum Requirements
- **PHP**: 7.4 or higher
- **WordPress**: 6.1 or higher
- **OPcache**: Recommended (required for meaningful results)
- **Memory**: 128MB minimum (256MB recommended)

### Server Configuration

For best results, ensure:

```php
// php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
memory_limit=256M
```

### WordPress Configuration

No special WordPress configuration required. The plugin works out of the box.

## Troubleshooting

### Assets Not Loading

If the admin UI doesn't appear:

```bash
cd wp-content/plugins/wpbench
npm install
npm run build
```

Check that `admin/assets/build/` contains `index.js` and `index.css`.

### Permission Issues

Ensure WordPress can write to the database:

```sql
-- Check tables exist
SHOW TABLES LIKE 'wp_wpbench_%';

-- Should show:
-- wp_wpbench_runs
-- wp_wpbench_samples
-- wp_wpbench_urls
```

### WP-CLI Not Found

If `wp wpbench` command doesn't work:

1. Ensure WP-CLI is installed
2. Verify plugin is activated
3. Try: `wp plugin list` to confirm WPBench is active

### OPcache Warnings

If you see OPcache warnings:

```bash
# Check if OPcache is available
php -i | grep opcache

# Install OPcache (Ubuntu/Debian)
sudo apt-get install php-opcache
sudo service apache2 restart
```

## Uninstallation

### Keep Data

To uninstall but keep benchmark data:

1. Go to **WPBench > Settings**
2. Enable "Retain Data on Uninstall"
3. Save settings
4. Deactivate and delete plugin

### Remove Everything

To completely remove WPBench and all data:

1. Go to **WPBench > Settings**
2. Ensure "Retain Data on Uninstall" is **disabled**
3. Deactivate plugin
4. Delete plugin

This will remove:
- Plugin files
- Database tables (wp_wpbench_*)
- All benchmark results
- Plugin settings

## Next Steps

After installation:

1. Read the [README](README.md) for usage instructions
2. Check the [Settings](#) page for benchmark protocol
3. Run your first Quick Test
4. Explore WP-CLI commands

## Support

Having trouble? Check:

- [GitHub Issues](https://github.com/wpbench/wpbench/issues)
- [Documentation](https://wpbench.com/docs)
- [FAQ](readme.txt#frequently-asked-questions)

