/**
 * Design Tokens Builder
 *
 * Converts W3C Design Tokens JSON to CSS Custom Properties.
 * Usage: node src/tokens/build-tokens.js
 *
 * @package Lemur
 */

import { readFileSync, writeFileSync, existsSync, mkdirSync } from 'fs';
import { join, dirname } from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = dirname(__filename);

const CONFIG = {
  tokensPath: join(__dirname, 'tokens.json'),
  outputPath: join(__dirname, '../css/design-system/_tokens.css'),
};

function flattenTokens(obj, prefix = '') {
  let result = {};

  for (const [key, value] of Object.entries(obj)) {
    // $-prefixed keys ($schema, $type...) are metadata, not tokens.
    if (key.startsWith('$')) {
      continue;
    }

    const newKey = prefix ? `${prefix}-${key}` : key;

    if (value !== null && typeof value === 'object') {
      if (value.$value !== undefined) {
        result[newKey] = value.$value;
      } else {
        result = { ...result, ...flattenTokens(value, newKey) };
      }
    }
  }

  return result;
}

function generateCSS(tokens) {
  const lines = [
    '/* ============================================',
    ' * Design Tokens - Generated automatically',
    ' * DO NOT EDIT MANUALLY',
    ' * ',
    ' * Source: src/tokens/tokens.json',
    ' * Run: npm run tokens:build',
    ' * ============================================ */',
    '',
    ':root {',
  ];

  const categories = {};

  for (const [key, value] of Object.entries(tokens)) {
    const category = key.split('-')[0];
    if (!categories[category]) {
      categories[category] = [];
    }
    categories[category].push({ key, value });
  }

  for (const [category, categoryTokens] of Object.entries(categories)) {
    lines.push(`  /* ${category} */`);
    for (const { key, value } of categoryTokens) {
      lines.push(`  --${key}: ${value};`);
    }
    lines.push('');
  }

  if (lines[lines.length - 1] === '') {
    lines.pop();
  }

  lines.push('}');
  lines.push('');

  return lines.join('\n');
}

function build() {
  console.log('[tokens] Starting build...');

  if (!existsSync(CONFIG.tokensPath)) {
    console.error(`[tokens] Error: Tokens file not found at ${CONFIG.tokensPath}`);
    process.exit(1);
  }

  let tokensRaw;
  let tokens;

  try {
    tokensRaw = readFileSync(CONFIG.tokensPath, 'utf8');
  } catch (error) {
    console.error(`[tokens] Error reading file: ${error.message}`);
    process.exit(1);
  }

  try {
    tokens = JSON.parse(tokensRaw);
  } catch (error) {
    console.error(`[tokens] Error parsing JSON: ${error.message}`);
    process.exit(1);
  }

  const flatTokens = flattenTokens(tokens);
  const tokenCount = Object.keys(flatTokens).length;

  if (tokenCount === 0) {
    console.error('[tokens] Error: No tokens found in file');
    process.exit(1);
  }

  const css = generateCSS(flatTokens);

  const outputDir = dirname(CONFIG.outputPath);
  if (!existsSync(outputDir)) {
    mkdirSync(outputDir, { recursive: true });
  }

  try {
    writeFileSync(CONFIG.outputPath, css);
  } catch (error) {
    console.error(`[tokens] Error writing file: ${error.message}`);
    process.exit(1);
  }

  console.log(`[tokens] Success: ${CONFIG.outputPath}`);
  console.log(`[tokens] Generated ${tokenCount} CSS custom properties`);
}

build();
