{
    "name": "[[ project.package ]]",
    "description": [[ project.description|default(project.title)|json_encode(320) ]],
    "type": "project",
    "license": "proprietary",
    "minimum-stability": "stable",
    "prefer-stable": true,
    "require": {
        "php": ">=[[ options.php_version ]]",
        "ext-ctype": "*",
        "ext-iconv": "*",
        "ext-pdo_[[ options.database == 'mysql' ? 'mysql' : 'pgsql' ]]": "*",
        "doctrine/doctrine-bundle": "^3.0",
        "doctrine/doctrine-migrations-bundle": "^4.0",
        "doctrine/orm": "^3.5",
        "nelmio/api-doc-bundle": "^5.0",
        "nelmio/cors-bundle": "^2.5",
        "phpdocumentor/reflection-docblock": "^5.6 || ^6.0",
        "phpstan/phpdoc-parser": "^2.0",
        "symfony/console": "[[ options.symfony_version ]].*",
        "symfony/dotenv": "[[ options.symfony_version ]].*",
        "symfony/flex": "^2",
        "symfony/asset": "[[ options.symfony_version ]].*",
        "symfony/framework-bundle": "[[ options.symfony_version ]].*",
        "symfony/monolog-bundle": "^3.10 || ^4.0",
        "symfony/property-access": "[[ options.symfony_version ]].*",
        "symfony/property-info": "[[ options.symfony_version ]].*",
        "symfony/rate-limiter": "[[ options.symfony_version ]].*",
        "symfony/runtime": "[[ options.symfony_version ]].*",
        "symfony/security-bundle": "[[ options.symfony_version ]].*",
        "symfony/serializer": "[[ options.symfony_version ]].*",
        "symfony/twig-bundle": "[[ options.symfony_version ]].*",
        "twig/twig": "^3.21",
        "symfony/uid": "[[ options.symfony_version ]].*",
        "symfony/validator": "[[ options.symfony_version ]].*",
        "symfony/yaml": "[[ options.symfony_version ]].*"
    },
    "require-dev": {
        "dama/doctrine-test-bundle": "^8.3",
        "doctrine/doctrine-fixtures-bundle": "^4.0",
[% if options.quality == 'full' %]
        "friendsofphp/php-cs-fixer": "^3.80",
        "phpstan/extension-installer": "^1.4",
        "phpstan/phpstan": "^2.1",
        "phpstan/phpstan-doctrine": "^2.0",
        "phpstan/phpstan-phpunit": "^2.0",
        "phpstan/phpstan-symfony": "^2.0",
[% endif %]
        "phpunit/phpunit": "^12.4 || ^13.0",
        "symfony/browser-kit": "[[ options.symfony_version ]].*",
        "symfony/debug-bundle": "[[ options.symfony_version ]].*"
    },
    "config": {
        "allow-plugins": {
            "php-http/discovery": true,
            "phpstan/extension-installer": true,
            "symfony/flex": true,
            "symfony/runtime": true
        },
        "platform": {
            "php": "[[ options.php_version == '8.4' ? '8.4.1' : options.php_version ~ '.0' ]]"
        },
        "sort-packages": true
    },
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "App\\Tests\\": "tests/"
        }
    },
    "replace": {
        "symfony/polyfill-ctype": "*",
        "symfony/polyfill-iconv": "*",
        "symfony/polyfill-php72": "*",
        "symfony/polyfill-php73": "*",
        "symfony/polyfill-php74": "*",
        "symfony/polyfill-php80": "*",
        "symfony/polyfill-php81": "*",
        "symfony/polyfill-php82": "*",
        "symfony/polyfill-php83": "*",
        "symfony/polyfill-php84": "*"
    },
    "scripts": {
        "auto-scripts": {
            "cache:clear": "symfony-cmd",
            "assets:install %PUBLIC_DIR%": "symfony-cmd"
        },
        "post-install-cmd": [
            "@auto-scripts",
            "sh [[ options.layout == 'separate' ? 'bin/git-setup' : '../bin/git-setup' ]] --quiet"
        ],
        "post-update-cmd": [
            "@auto-scripts"
        ],
        "test": "bin/phpunit",
[% if options.quality == 'full' %]
        "lint": [
            "php-cs-fixer check --diff",
            "phpstan analyse --memory-limit=512M"
        ],
[% endif %]
        "db:init": [
            "@php bin/console doctrine:database:create --if-not-exists",
            "@php bin/console doctrine:migrations:migrate --no-interaction",
            "@php bin/console doctrine:fixtures:load --no-interaction"
        ]
    },
    "conflict": {
        "symfony/symfony": "*"
    },
    "extra": {
        "symfony": {
            "allow-contrib": false,
            "require": "[[ options.symfony_version ]].*",
            "docker": false
        }
    }
}
