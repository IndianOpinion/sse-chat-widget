<?php

/**
 * Script dependencies for editor.js. There is no build step, so this file is
 * written by hand. WordPress reads it when it registers the block's editor
 * script: before 6.5 a file-based script without it is not registered at
 * all, and on every version the dependencies make sure the wp globals the
 * script uses are loaded first. Keep the list in step with editor.js.
 */

declare(strict_types=1);

return [
    'dependencies' => ['wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element'],
    'version' => defined('SSE_CHAT_VERSION') ? (string) constant('SSE_CHAT_VERSION') : '0.1.0',
];
