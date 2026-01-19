# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a PHP backend application built with Hyperf 3.x framework, designed for high-performance microservices using Swoole 5.x coroutines.

## Framework: Hyperf 3.x

Hyperf is a coroutine-based PHP framework that provides high performance through Swoole. Key characteristics:
- **Coroutine-based**: Non-blocking I/O for high concurrency
- **Dependency Injection**: PSR-11 container with annotations
- **AOP Support**: Aspect-oriented programming capabilities
- **High Performance**: Built for microservices architecture

## Requirements

- PHP >= 8.1
- Swoole PHP extension >= 5.0 (with `swoole.use_shortname` set to `Off`)
- JSON, Pcntl, OpenSSL, PDO, Redis PHP extensions

In the Docker environment, all requirements are pre-configured in the php-fpm container.

## Development Commands

### Starting the Server

```bash
# In the Docker environment
docker-compose exec php-fpm bash
cd /data/www/erp/am-erp-php
php bin/hyperf.php start

# Or on host with PHP/Swoole installed
php bin/hyperf.php start
```

The HTTP server starts on port **9501** by default (configured in `config/autoload/server.php`).

### Common Commands

```bash
# Start the server
php bin/hyperf.php start

# Run tests
composer test

# Code style fixing
composer cs-fix

# Static analysis with PHPStan
composer analyse

# Generate database model from table
php bin/hyperf.php gen:model table_name

# Install dependencies
composer install
```

## Application Structure

```
app/
├── Controller/          # HTTP controllers
│   ├── AbstractController.php
│   └── IndexController.php
├── Exception/
│   └── Handler/        # Exception handlers
│       └── AppExceptionHandler.php
├── Listener/           # Event listeners
│   ├── DbQueryExecutedListener.php
│   └── ResumeExitCoordinatorListener.php
└── Model/              # Database models
    └── Model.php

config/
├── autoload/           # Auto-loaded configuration files
│   ├── annotations.php
│   ├── aspects.php
│   ├── cache.php
│   ├── commands.php
│   ├── databases.php  # Database connection settings
│   ├── dependencies.php
│   ├── devtool.php
│   ├── exceptions.php
│   ├── listeners.php
│   ├── logger.php
│   ├── middlewares.php
│   ├── processes.php
│   ├── redis.php      # Redis connection settings
│   └── server.php     # Swoole server settings
├── config.php         # Main application config
├── container.php      # DI container config
└── routes.php         # HTTP route definitions

bin/
└── hyperf.php         # CLI entry point

runtime/               # Auto-generated cache and runtime files (not committed)
test/                  # PHPUnit tests
vendor/               # Composer dependencies
```

## Configuration

### Environment Variables

Copy `.env.example` to `.env` and configure:

```bash
APP_NAME=skeleton
APP_ENV=dev

DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=hyperf
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8
DB_COLLATION=utf8_unicode_ci
DB_PREFIX=
```

### Key Configuration Files

- **Database**: `config/autoload/databases.php` - Connection pools, model generation settings
- **Redis**: `config/autoload/redis.php` - Redis connections
- **Server**: `config/autoload/server.php` - Swoole settings, ports, worker processes
- **Routes**: `config/routes.php` - HTTP routing
- **App Config**: `config/config.php` - Application name, environment

## Routing

Routes are defined in `config/routes.php`:

```php
use Hyperf\HttpServer\Router\Router;

// Single route
Router::get('/path', 'App\Controller\YourController@method');
Router::post('/path', 'App\Controller\YourController@method');

// Multiple methods
Router::addRoute(['GET', 'POST'], '/path', 'App\Controller\YourController@method');

// Route groups
Router::addGroup('/api', function () {
    Router::get('/users', 'App\Controller\UserController@index');
    Router::post('/users', 'App\Controller\UserController@store');
});
```

After modifying routes, restart the server (Ctrl+C then start again).

## Database

### Connection Pooling

Hyperf uses connection pooling automatically. Configuration in `config/autoload/databases.php`:

```php
'pool' => [
    'min_connections' => 1,
    'max_connections' => 10,
    'connect_timeout' => 10.0,
    'wait_timeout' => 3.0,
    'heartbeat' => -1,
    'max_idle_time' => 60,
],
```

### Generating Models

Generate model from existing database table:

```bash
php bin/hyperf.php gen:model table_name
```

Models are created in `app/Model/` directory with:
- Auto-cast attributes enabled (`force_casts: true`)
- Inherit from `App\Model\Model`
- Type hints for properties

### Using Models

```php
use App\Model\User;

// Find by ID
$user = User::find(1);

// Query
$users = User::where('status', 1)->get();

// Create
$user = User::create(['name' => 'John']);

// Update
$user->name = 'Jane';
$user->save();
```

## Controllers

Controllers are in `app/Controller/` and extend `AbstractController`:

```php
namespace App\Controller;

use Hyperf\HttpServer\Annotation\AutoController;

#[AutoController]
class UserController extends AbstractController
{
    public function index()
    {
        return $this->response->json(['users' => []]);
    }
}
```

## Dependency Injection

Use constructor injection with type hints:

```php
namespace App\Controller;

use App\Service\UserService;

class UserController extends AbstractController
{
    public function __construct(private UserService $userService)
    {
    }

    public function index()
    {
        $users = $this->userService->getAll();
        return $this->response->json($users);
    }
}
```

## Coroutines

Hyperf runs in coroutine mode. Important notes:

1. **Never use blocking operations** in coroutine context (e.g., `sleep()`, `file_get_contents()`)
2. Use coroutine-safe alternatives:
   - `\Swoole\Coroutine\System::sleep()` instead of `sleep()`
   - `Hyperf\Guzzle` instead of `curl`/`file_get_contents()` for HTTP
   - Connection pools for database/redis (built-in)

3. **Context Management**: Use `Hyperf\Context\Context` for request-scoped data

## Testing

```bash
# Run all tests
composer test

# Run specific test
./vendor/bin/co-phpunit tests/Cases/ExampleTest.php
```

Tests use co-phpunit (coroutine-enabled PHPUnit) and Mockery for mocking.

## Code Quality

```bash
# Fix code style (PHP-CS-Fixer)
composer cs-fix

# Static analysis (PHPStan)
composer analyse
```

Configuration:
- PHP-CS-Fixer: `.php-cs-fixer.php`
- PHPStan: `phpstan.neon.dist`

## Logging

Logs are configured in `config/autoload/logger.php`. Default handler writes to `runtime/logs/`.

```php
use Hyperf\Logger\LoggerFactory;

class SomeClass
{
    public function __construct(private LoggerFactory $loggerFactory)
    {
    }

    public function doSomething()
    {
        $logger = $this->loggerFactory->get('name');
        $logger->info('Something happened');
    }
}
```

## Docker Development

This project is designed to run in the docker-compose-php environment:

```bash
# Enter PHP container
cd services
docker-compose exec php-fpm bash

# Navigate to project
cd /data/www/erp/am-erp-php

# Start Hyperf server
php bin/hyperf.php start
```

The container path `/data/www` maps to host `app/` directory.

## Important Notes

- **Server Restart Required**: Changes to config files, routes, or adding new classes require restarting the Hyperf server
- **Hot Reload**: Available via `hyperf/watcher` package for development (not included by default)
- **Runtime Directory**: The `runtime/` directory contains cached container/proxy files - delete it if you encounter strange DI issues
- **Swoole Short Names**: Ensure `swoole.use_shortname=Off` in php.ini
- **Port 9501**: Default HTTP server port (change in `config/autoload/server.php`)
- **Graceful Shutdown**: Use Ctrl+C to stop the server gracefully

## Common Workflows

### Adding a New API Endpoint

1. Create controller method in `app/Controller/` or create new controller
2. Add route in `config/routes.php`
3. Restart server: Ctrl+C then `php bin/hyperf.php start`
4. Test endpoint: `curl http://localhost:9501/your-path`

### Adding Database Table Support

1. Create table in database
2. Generate model: `php bin/hyperf.php gen:model your_table`
3. Review generated model in `app/Model/`
4. Use model in controller/service

### Adding a Service Class

1. Create service class in `app/Service/`
2. Inject dependencies via constructor
3. Use service in controllers via DI
4. Restart server to clear container cache

## Database Configuration ⚠️ IMPORTANT

**MySQL runs on the HOST machine, NOT in Docker container!**

- **Host**: Windows本机（主机）
- **Access from container**: `host.docker.internal:3306`
- **Database**: `am-erp`
- **Username**: `root`
- **Password**: `321456`

**How to run migrations**:
```bash
# On Windows host (本机执行，不在容器内)
mysql -u root -p321456 am-erp < path/to/migration.sql

# Or using MySQL Workbench/phpMyAdmin on host
```

**DO NOT** try to run migrations inside PHP container - MySQL is not there!

## Project Progress

Last updated: 2026-01-14

### Completed Modules
- ✅ Identity (身份认证) - 100%
- ✅ Catalog (产品目录) - 100% (including images)
- ✅ Inventory (库存管理) - 100%
- ✅ Procurement (采购管理) - 100%
- ✅ Shipping (发货管理) - 100%

### Current State
- All backend APIs implemented with full CRUD operations
- Frontend pages created with complete UI
- CORS configured and working
- Database migrations ready

### Pending Actions
- Execute database migrations on host MySQL for new modules (Shipping tables)

## Structure Override (Modules/Common)

Current layout uses module separation:
- Business modules live under `app/Modules/<Module>/`
- Business common code lives under `app/Common/`
- Framework-level folders remain under `app/Controller`, `app/Exception`, `app/Listener`, `app/Middleware`, `app/Model`
