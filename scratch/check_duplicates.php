<?php
exec('git diff --name-only', $files1);
exec('git diff --cached --name-only', $files2);
$files = array_unique(array_merge($files1 ?? [], $files2 ?? []));

foreach ($files as $file) {
    if (!file_exists($file) || is_dir($file)) continue;
    $content = file_get_contents($file);
    // Check for duplicated blocks (between 2 and 100 lines)
    if (preg_match('/((?:.*?\n){2,100}?)\1/', $content, $matches, PREG_OFFSET_CAPTURE)) {
        // filter out empty lines or spaces duplication
        $block = trim($matches[1][0]);
        if (strlen($block) > 20 && substr_count($block, "\n") >= 1) {
            $offset = $matches[0][1];
            $line = substr_count(substr($content, 0, $offset), "\n") + 1;
            echo "Possible duplication in $file at line $line\n";
            echo "Snippet:\n" . substr($block, 0, 100) . "...\n\n";
        }
    }
}
echo "Done.\n";
