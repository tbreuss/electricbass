# Electricbass

> My long time hobby project about bass playing and more.

<https://www.electricbass.ch>

## Note

This project does not contain a database. 
Without one, it cannot be started locally.
However, the project can serve as an illustrative example for a Yii2 web application.
I hope this is helpful for one or the other.

## Local Development

Requirements: Docker, PHP 8.3 (via Docker image `yiisoftware/yii2-php:8.3-apache`, same as production), MySQL database reachable from the container.

1. Create the external Docker network (once): `docker network create local-dev`
2. Copy `.env.dist` to `.env` and fill in the values, especially `MYSQL_HOST`, `MYSQL_DB`, `MYSQL_USER` and `MYSQL_PASS`. The database itself is not part of the Compose setup and must already exist.
3. Start the application:

       docker compose up -d

4. Open <https://electricbass.test> (requires a local Traefik routing that host to the container) or <http://localhost:8000>

Stop the application with `docker compose down`, view logs with `docker compose logs -f php`.

## Tests

Run the Codeception test suites inside the PHP container:

    docker compose exec php vendor/bin/codecept build
    docker compose exec php vendor/bin/codecept run unit
    docker compose exec php vendor/bin/codecept run functional

Run `codecept build` after adding or removing modules in a suite configuration. The functional tests need a reachable database as configured in `.env`.

## Static Code Analysis

To analyse code base using PHPStan run the following command.

    docker compose run php vendor/bin/phpstan analyse --memory-limit=256M

## PHP CodeSniffer

Analyse

    docker compose run php vendor/bin/phpcs

Fix

    docker compose run php vendor/bin/phpcbf

## Build Asset Files

Install NPM modules

    npm install

Build CSS

    npm run build-css

Build minified CSS

    npm run build-min-css

Build JavaScript

    npm run build-js

Build minified JavaScript

    npm run build-min-js

Generated asset files are stored in folder `layouts/assets/dist`.

## cURL Calls (for local development)

Normal call
    
    curl https://www.electricbass.test --insecure

Test redirection

    curl -L --max-redirs 5 http://electricbass.test/blog/ --insecure


## Google YouTube API

https://www.googleapis.com/youtube/v3/playlistItems?key=API_KEY&playlistId=PLsJsWn3-KmsqhFcERx2TjNH0VnUEk1lyG&part=snippet&maxResults=50
