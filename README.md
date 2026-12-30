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

## AlphaTab Preview Images

AlphaTab scores embedded with `[alphatab uid="..."]` can use pre-generated preview images. They make the notation visible immediately and avoid rendering every score with JavaScript on page load.

### How it works

- The preview image is stored as `web/media/scores/<uid>.webp`.
- Slashes in the UID become hyphens: `riff/chameleon` → `riff-chameleon.webp`.
- `features/alphaTab/Widget.php` checks whether the file exists. If it does, the image is rendered and the live notation is loaded only when the user starts playback.
- If the file does not exist, the score is rendered live with AlphaTab.
- `web/media` is gitignored; preview images are not part of the repository.

### Debug page

`/alpha-tab/debug?key=<DEBUG_KEY>` lists all AlphaTab entries. The controller supports these query parameters:

| Parameter | Effect |
| --- | --- |
| `list=1` | Return all UIDs as a JSON array |
| `uid=<uid>` | Render only the specified score |
| `nopreview=1` | Ignore existing preview images and render the score live |

`DEBUG_KEY` is configured in `.env`.

### Generating preview images

`scripts/alphatab-screenshots.js` iterates over all AlphaTab UIDs, opens one score at a time on the debug page, waits for it to render, and saves the notation directly to `web/media/scores`. This avoids rendering all scores in one page.

Requirements:

- The local site must be running.
- `npm install` must have been run.
- Puppeteer needs a Chrome executable. Either install Chrome for Testing with `npx puppeteer browsers install chrome`, or use a system installation. On macOS the script automatically uses `/Applications/Google Chrome.app` when `PUPPETEER_EXECUTABLE_PATH` is not set. For another path:

      export PUPPETEER_EXECUTABLE_PATH="/path/to/chrome"

Usage:

    cd /path/to/project
    DEBUG_KEY=$(grep '^DEBUG_KEY=' .env | cut -d= -f2-)

    # Generate or overwrite all preview images
    node scripts/alphatab-screenshots.js "$DEBUG_KEY"

    # Only generate scores that have no preview image yet
    node scripts/alphatab-screenshots.js "$DEBUG_KEY" --missing

    # Regenerate one specific score
    node scripts/alphatab-screenshots.js "$DEBUG_KEY" --uid=riff/chameleon

The script:

- requests the UID list from the debug page
- opens each score with `uid` and `nopreview=1`
- hides the play button and player link before taking the screenshot
- shifts bar numbers that protrude past the left edge slightly to the right so they are not cut off
- saves directly to `web/media/scores`
- logs failures per score and continues with the next score
- exits with a non-zero status if any score failed

The debug endpoint defaults to `http://www.electricbass.test/alpha-tab/debug`. If the local site uses a different host, override it:

    ALPHATAB_DEBUG_URL="http://127.0.0.1:8000/alpha-tab/debug" node scripts/alphatab-screenshots.js "$DEBUG_KEY"

The Node warning `MODULE_TYPELESS_PACKAGE_JSON` is harmless. Do not add `"type": "module"` to `package.json` without checking `webpack.config.js`, which is CommonJS.

Troubleshooting:

- **HTTP 404:** the debug page or the application is not running, or the host is wrong.
- **Navigation timeout:** check that the debug page is reachable and that the score renders in the browser.
- **Chrome launch error:** install Chrome for Testing or point `PUPPETEER_EXECUTABLE_PATH` to a working Chrome executable.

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
