#!/usr/bin/env node

/* eslint-env node */

/**
 * Copies the VS Code and Claude Code configuration from workspace/ to the workspace root,
 * the folder that contains joomla/ and joomla_components/. Existing files are kept unless --force is set.
 */

const { copyFileSync, lstatSync, mkdirSync, readdirSync } = require('fs');
const { basename, dirname, join, relative } = require('path');

const templateDir = join(__dirname, '..');
const sourceDir = join(templateDir, 'workspace');
const componentsDir = dirname(templateDir);
const workspaceRoot = dirname(componentsDir);

const usageMessage = 'Usage: node scripts/setup-workspace.js [--force] [--dry-run]';
// pnpm versions differ in whether they pass the "--" separator on to the script
const args = process.argv.slice(2).filter((arg) => arg !== '--');
const unknownArgs = args.filter((arg) => !['--force', '--dry-run'].includes(arg));
const isForced = args.includes('--force');
const isDryRun = args.includes('--dry-run');

/**
 * Recursively collects the files of a directory.
 *
 * @param {string} directory Directory to scan
 * @returns {string[]} Absolute file paths
 */
function collectFiles(directory) {
    return readdirSync(directory, { withFileTypes: true })
        .filter((entry) => entry.name !== '__pycache__')
        .flatMap((entry) => {
            const absolutePath = join(directory, entry.name);

            return entry.isDirectory() ? collectFiles(absolutePath) : [absolutePath];
        });
}

/**
 * Prints a heading with a list of files, or nothing when the list is empty.
 *
 * @param {string} heading Text above the list
 * @param {string[]} files File paths
 * @returns {void}
 */
function printList(heading, files) {
    if (files.length === 0) {
        return;
    }

    console.log(`${heading} ${files.length}`);
    files.forEach((file) => console.log(`  ${file}`));
}

if (unknownArgs.length > 0) {
    console.error(`Unknown argument: ${unknownArgs.join(', ')}`);
    console.error(usageMessage);
    process.exit(1);
}

if (basename(componentsDir) !== 'joomla_components') {
    console.error(`The template must be in a folder named "joomla_components", found "${basename(componentsDir)}".`);
    console.error('Nothing was copied.');
    process.exit(1);
}

const copied = [];
const overwritten = [];
const skipped = [];

for (const source of collectFiles(sourceDir)) {
    const file = relative(sourceDir, source);
    const target = join(workspaceRoot, file);
    // lstat also finds dangling symlinks, which must not be written through
    const exists = lstatSync(target, { throwIfNoEntry: false }) !== undefined;

    if (exists && !isForced) {
        skipped.push(file);
        continue;
    }

    (exists ? overwritten : copied).push(file);

    if (!isDryRun) {
        mkdirSync(dirname(target), { recursive: true });
        copyFileSync(source, target);
    }
}

console.log(`Workspace root: ${workspaceRoot}`);

if (isDryRun) {
    console.log('Dry run only. No files were changed.');
}

printList(isDryRun ? 'Would copy:' : 'Copied:', copied);
printList(isDryRun ? 'Would overwrite:' : 'Overwritten:', overwritten);
printList('Skipped, already exists (use --force to overwrite):', skipped);
