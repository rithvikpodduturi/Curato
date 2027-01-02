<?php
/**
 * Generate languages/curato.pot using PHP's native tokenizer.
 */

$rootDir = dirname(__DIR__);
$potFile = $rootDir . '/languages/curato.pot';

$singleArgFuncs = ['__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e'];
$contextFuncs   = ['_x', '_ex', 'esc_html_x', 'esc_attr_x'];
$pluralFuncs    = ['_n', '_nx'];

$entries = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $rel = str_replace($rootDir . '/', '', $file->getPathname());
    if (preg_match('#^(vendor|node_modules|dist|scripts)/#', $rel)) {
        continue;
    }
    $files[] = [$file->getPathname(), $rel];
}

sort($files);

function unquotePhpString(string $tokenText): string
{
    $quote = $tokenText[0];
    $inner = substr($tokenText, 1, -1);
    if ($quote === "'") {
        return str_replace(["\\'", "\\\\"], ["'", "\\"], $inner);
    }
    return stripcslashes($inner);
}

function escapePotString(string $str): string
{
    $str = str_replace(["\\", "\"", "\r", "\n", "\t"], ["\\\\", "\\\"", "", "\\n", "\\t"], $str);
    return '"' . $str . '"';
}

foreach ($files as [$fullPath, $relPath]) {
    $code   = file_get_contents($fullPath);
    $tokens = token_get_all($code);
    $count  = count($tokens);

    for ($i = 0; $i < $count; $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_STRING) {
            continue;
        }

        $funcName = $tokens[$i][1];
        $line     = $tokens[$i][2];

        $isSingle  = in_array($funcName, $singleArgFuncs, true);
        $isContext = in_array($funcName, $contextFuncs, true);
        $isPlural  = in_array($funcName, $pluralFuncs, true);

        if (!$isSingle && !$isContext && !$isPlural) {
            continue;
        }

        // Find opening parenthesis
        $j = $i + 1;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if ($j >= $count || $tokens[$j] !== '(') {
            continue;
        }

        // Collect top-level string arguments inside (...)
        $args  = [];
        $depth = 0;
        $argIdx = 0;
        $valid = true;

        for ($k = $j; $k < $count; $k++) {
            $tok = $tokens[$k];
            if ($tok === '(') {
                $depth++;
                continue;
            }
            if ($tok === ')') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
                continue;
            }
            if ($depth === 1 && $tok === ',') {
                $argIdx++;
                continue;
            }
            if ($depth === 1 && is_array($tok) && $tok[0] === T_CONSTANT_ENCAPSED_STRING) {
                $args[$argIdx] = ($args[$argIdx] ?? '') . unquotePhpString($tok[1]);
            } elseif ($depth === 1 && is_array($tok) && $tok[0] !== T_WHITESPACE) {
                // Non-literal argument on the primary text/context/plural slots
                if ($argIdx === 0 || ($isPlural && $argIdx === 1) || ($isContext && $argIdx === 1)) {
                    $valid = false;
                }
            }
        }

        if (!$valid || empty($args[0])) {
            continue;
        }

        $msgid   = $args[0];
        $plural  = $isPlural ? ($args[1] ?? '') : '';
        $msgctxt = $isContext ? ($args[1] ?? '') : ($funcName === '_nx' ? ($args[3] ?? '') : '');
        $domain  = $isSingle ? ($args[1] ?? '') : ($isContext ? ($args[2] ?? '') : ($funcName === '_n' ? ($args[3] ?? '') : ($args[4] ?? '')));

        if ($domain !== '' && $domain !== 'curato') {
            continue;
        }

        $key = $msgctxt . "\x04" . $msgid . "\x04" . $plural;
        if (!isset($entries[$key])) {
            $entries[$key] = [
                'msgctxt' => $msgctxt,
                'msgid'   => $msgid,
                'plural'  => $plural,
                'refs'    => [],
            ];
        }
        $entries[$key]['refs'][] = "{$relPath}:{$line}";
    }
}

$date = gmdate('Y-m-d H:i+0000');
$out  = <<<POT
# Copyright (C) 2027 Curato Theme
# This file is distributed under the GNU General Public License v3.0.
msgid ""
msgstr ""
"Project-Id-Version: Curato\\n"
"Report-Msgid-Bugs-To: https://github.com/rithvikpodduturi/Curato/issues\\n"
"POT-Creation-Date: {$date}\\n"
"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n"
"Last-Translator: FULL NAME <EMAIL@ADDRESS>\\n"
"Language-Team: LANGUAGE <LL@li.org>\\n"
"Language: \\n"
"MIME-Version: 1.0\\n"
"Content-Type: text/plain; charset=UTF-8\\n"
"Content-Transfer-Encoding: 8bit\\n"
"Plural-Forms: nplurals=2; plural=(n != 1);\\n"
"X-Domain: curato\\n"

POT;

foreach ($entries as $entry) {
    $out .= "\n";
    foreach (array_unique($entry['refs']) as $ref) {
        $out .= "#: {$ref}\n";
    }
    if ($entry['msgctxt'] !== '') {
        $out .= 'msgctxt ' . escapePotString($entry['msgctxt']) . "\n";
    }
    $out .= 'msgid ' . escapePotString($entry['msgid']) . "\n";
    if ($entry['plural'] !== '') {
        $out .= 'msgid_plural ' . escapePotString($entry['plural']) . "\n";
        $out .= "msgstr[0] \"\"\n";
        $out .= "msgstr[1] \"\"\n";
    } else {
        $out .= "msgstr \"\"\n";
    }
}

file_put_contents($potFile, $out);
echo 'Generated ' . count($entries) . " translation entries in languages/curato.pot\n";
