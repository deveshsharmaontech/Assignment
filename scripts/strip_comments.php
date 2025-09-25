<?php
declare(strict_types=1);

/*
 Strips comments from code files across the project.
 - PHP: tokenizer-based (safe), removes T_COMMENT and T_DOC_COMMENT
 - JS/CSS: removes block comments and line comments (ignores http/https URLs)
 - HTML: removes HTML comments
 - SQL: removes line comments (--) and block comments
*/

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    fwrite(STDERR, "Could not resolve project root.\n");
    exit(1);
}

$targets = [
    $root . '/admin',
    $root . '/api',
    $root . '/includes',
    $root . '/public',
    $root . '/assets/js',
    $root . '/assets/css',
    $root . '/database.sql',
];

$processed = 0;

foreach ($targets as $path) {
    if (is_dir($path)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $fileInfo) {
            $ext = strtolower(pathinfo($fileInfo->getFilename(), PATHINFO_EXTENSION));
            if (in_array($ext, ['php','js','css','html','htm'], true)) {
                stripFile($fileInfo->getPathname(), $ext);
                $processed++;
            }
        }
    } elseif (is_file($path)) {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['sql'], true)) {
            stripFile($path, $ext);
            $processed++;
        }
    }
}

fwrite(STDOUT, "Processed files: $processed\n");

function stripFile(string $file, string $ext): void {
    $code = file_get_contents($file);
    if ($code === false) return;

    switch ($ext) {
        case 'php':
            $stripped = stripPhpComments($code);
            break;
        case 'js':
        case 'css':
            $stripped = stripJsCssComments($code);
            break;
        case 'html':
        case 'htm':
            $stripped = stripHtmlComments($code);
            break;
        case 'sql':
            $stripped = stripSqlComments($code);
            break;
        default:
            $stripped = $code;
    }

    if ($stripped !== $code) {
        file_put_contents($file, $stripped);
    }
}

function stripPhpComments(string $code): string {
    $tokens = token_get_all($code);
    $out = '';
    foreach ($tokens as $token) {
        if (is_array($token)) {
            [$id, $text] = $token;
            if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
                // replace comments with equivalent newlines to preserve line numbers
                $out .= str_repeat("\n", substr_count($text, "\n"));
            } else {
                $out .= $text;
            }
        } else {
            $out .= $token;
        }
    }
    return $out;
}

function stripJsCssComments(string $code): string {
    // Remove block comments /* ... */
    $code = preg_replace('#/\*[^*]*\*+(?:[^/*][^*]*\*+)*/#s', '', $code);
    // Remove line comments that start at line-begin (ignoring leading spaces), avoid URLs (http:// https://)
    $lines = preg_split("/(\r\n|\r|\n)/", $code);
    foreach ($lines as &$line) {
        if (preg_match('/^\s*\/\//', $line) && !preg_match('/^\s*\/\/(https?:)?\//', $line)) {
            $line = '';
        }
    }
    return implode("\n", $lines);
}

function stripHtmlComments(string $code): string {
    // Remove <!-- ... --> including multiline
    return preg_replace('/<!--([\s\S]*?)-->/', '', $code);
}

function stripSqlComments(string $code): string {
    // Remove /* ... */
    $code = preg_replace('#/\*[^*]*\*+(?:[^/*][^*]*\*+)*/#s', '', $code);
    // Remove lines starting with -- (ignoring leading spaces)
    $lines = preg_split("/(\r\n|\r|\n)/", $code);
    $out = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*--/', $line)) {
            continue;
        }
        $out[] = $line;
    }
    return implode("\n", $out);
}


