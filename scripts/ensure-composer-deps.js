#!/usr/bin/env node

/* eslint-env node */

/**
 * Runs `composer install` before a dev build when packages from composer.json are missing
 * in the vendor folder, e.g. the dev tools after `pnpm build` (composer install --no-dev).
 * A failed install only warns: webpack does not need these packages.
 */

const { spawnSync } = require('child_process');
const { existsSync, readFileSync } = require('fs');
const { join } = require('path');
const chalk = require('chalk');
const logSymbols = require('log-symbols');

const rootDir = join(__dirname, '..');

/**
 * Lists the Composer packages that are required but not installed.
 *
 * @returns {string[]} Package names, e.g. "squizlabs/php_codesniffer"
 */
function getMissingPackages() {
    const composer = JSON.parse(readFileSync(join(rootDir, 'composer.json'), 'utf8'));
    const vendorDir = join(rootDir, composer.config?.['vendor-dir'] ?? 'vendor');

    // Platform requirements such as "php" or "ext-json" have no vendor prefix
    return Object.keys({ ...composer.require, ...composer['require-dev'] })
        .filter((name) => name.includes('/'))
        .filter((name) => !existsSync(join(vendorDir, name)));
}

const missing = getMissingPackages();

if (missing.length > 0) {
    console.log(
        chalk.blue(
            `${logSymbols.info} Composer packages missing: ${missing.join(', ')}. Running composer install...`,
        ),
    );

    const result = spawnSync('composer', ['install', '--no-interaction'], {
        cwd: rootDir,
        stdio: 'inherit',
    });

    if (result.status !== 0) {
        const reason = result.error ? ` (${result.error.message})` : '';

        console.warn(
            chalk.yellow(
                `${logSymbols.warning} composer install failed${reason}. The dev build continues without these packages.`,
            ),
        );
    }
}
