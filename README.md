<p align="center">
  <strong>M-BiTsy</strong><br>
  <strong>A BitTorrent System – A Pure PHP Tracker</strong><br>
  <em>Framework-free • PHP • MySQL • BitTorrent Protocol</em>
</p>

# M-BiTsy

M-BiTsy is a community-focused BitTorrent tracker built with plain PHP, HTML and CSS. It is designed to demonstrate how BitTorrent tracker functionality and protocol interactions can be implemented directly in PHP, without relying on a PHP framework or a Bootstrap-based interface.

The project includes the core tracker features alongside community tools such as a forum, shoutbox, private messaging and a staff panel. It supports torrent v1, v2 and hybrid hash handling.

## Project aims

M-BiTsy is intended both as a usable community tracker and as a practical showcase of BitTorrent protocol interaction in PHP. The code covers areas such as torrent metadata, bencoding, announce and scrape requests, peer tracking and communication with other trackers.

The project uses:
- Plain PHP (no MVC framework).
- Plain HTML and CSS for the interface.
- PDO for database access.
- MySQL or MariaDB for data storage.
- PHP 8.6 as the target version, with PHP 8.2 as the minimum requirement.

There is no framework or Composer installation step required. Supporting code included with the project is supplied in the repository.

## Features

- BitTorrent tracker announce handling.
- BitTorrent scrape handling.
- Bencoding and torrent-file handling.
- Support for v1, v2 and hybrid torrent hashes.
- Peer, seeder and leecher tracking.
- External tracker scraping.
- PDO database access and prepared statements.
- Password hashing.
- User accounts and community features.
- Forums, shoutbox and private messaging.
- Snatchlist and Hit & Run tracking.
- Magnet links.
- Staff panel and site administration.
- Optional external media information integration.

## Requirements

- A web server with URL rewriting enabled (Apache with `mod_rewrite` is supported by the supplied `.htaccess` files).
- PHP 8.2 or newer. PHP 8.6 is the target version.
- MySQL 8 or MariaDB 10 or newer.
- PHP PDO and the PDO MySQL driver.
- Write permissions for the application storage directories that need to create files, such as logs, cache, attachments and torrent storage.

Your PHP installation and web server must be configured to allow the application to run. If you are unsure which PHP extensions are enabled, ask your hosting provider to confirm PDO MySQL is available.

## Installation

### 1. Upload the application

Download or clone the repository.

The application files are supplied in the `M-BiTsy` directory. Upload the **contents of this directory** into your website's document root. This is commonly named `public_html`, `www` or `public`, depending on your hosting provider.

For example, your web root should contain the application entry point:

```text
your-document-root/
├── index.php
├── announce.php
├── scrape.php
├── .htaccess
├── Backend/
├── page/
└── storage/
```

Avoid placing the application inside an additional nested directory unless you deliberately want it to run from a subdirectory. If you do use a subdirectory, make sure the site URL configured in the next step matches it.

### 2. Create the database

1. Create a new MySQL or MariaDB database.
2. Create a database user and grant it the required permissions for that database.
3. Import the supplied `Full Database.sql` file into the new database.

The SQL file is at the top level of the downloaded repository, alongside this README.

### 3. Configure the database and site URL

Open:

```text
Backend/config/config.php
```

Update the database connection details:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'your_database_name');
define('DB_CHAR', 'utf8mb4');
```

Set `URLROOT` to the full public URL where M-BiTsy will be accessed:

```php
define('URLROOT', 'https://www.example.com');
```

If you installed the application in a subdirectory, include that subdirectory in the URL, for example:

```php
define('URLROOT', 'https://www.example.com/mbitsy');
```

Use your actual database credentials and site address. Do not leave example or development credentials on a live installation.

### 4. Check the web server configuration

The supplied `.htaccess` files provide URL rewriting and help prevent direct web access to internal application directories.

Make sure:
- Apache has `mod_rewrite` enabled.
- `.htaccess` files are permitted by the hosting configuration (`AllowOverride`).
- The website's document root points to the directory containing the application's `index.php`.

If your hosting provider uses a different web server or does not support `.htaccess`, you will need equivalent rewrite and access rules configured by the server administrator.

### 5. Complete setup in the staff panel

Visit your website and sign in using your staff account.

Open the staff panel and verify the site configuration. Review the available settings and complete any remaining site setup before opening the tracker to users.

Also check that:
- The database connection works.
- The site URL and tracker URLs are correct.
- Required storage directories are writable.
- Announce and scrape endpoints are reachable.
- Your mail settings are configured if you intend to use email features.

## BitTorrent tracker endpoints

The application includes dedicated tracker endpoints:

- `announce.php` – handles BitTorrent announce requests.
- `scrape.php` – handles BitTorrent scrape requests.

Clients should use the announce URL configured for your installation. The exact URL depends on whether M-BiTsy is installed at the domain root or in a subdirectory, and on the tracker settings configured by the staff.

## Support

For help, questions and community support, visit the support forum:

[https://torrenttrader.uk](https://torrenttrader.uk)

## Notes

- M-BiTsy is provided as a PHP project for learning, development and community tracker use.
- Review your server security, backups, file permissions and tracker configuration before running a public production site.
- Keep your database credentials private and use HTTPS for your website.
