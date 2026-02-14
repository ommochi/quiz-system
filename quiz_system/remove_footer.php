<?php
// REMOVE FOOTER FROM ALL FILES
echo "<h1>🔧 REMOVING FOOTER FROM ALL FILES</h1>";

$root = __DIR__;
$files_to_fix = [];

// Find all PHP files
$directories = ['', 'user', 'admin', 'includes'];
foreach ($directories as $dir) {
    $path = $dir ? "$root/$dir" : $root;
    if (is_dir($path)) {
        $files = glob("$path/*.php");
        $files_to_fix = array_merge($files_to_fix, $files);
    }
}

$count = 0;
foreach ($files_to_fix as $file) {
    $content = file_get_contents($file);
    $original = $content;
    
    // Remove footer include lines
    $content = preg_replace('/\s*<\?php\s+include\s+[\'"]\.\.\/includes\/footer\.php[\'"]\s*;\s*\?>\s*/', '', $content);
    $content = preg_replace('/\s*<\?php\s+include\s+[\'"]includes\/footer\.php[\'"]\s*;\s*\?>\s*/', '', $content);
    $content = preg_replace('/\s*<\?php\s+include_once\s+[\'"]\.\.\/includes\/footer\.php[\'"]\s*;\s*\?>\s*/', '', $content);
    
    // Remove footer HTML section from index.php
    if (basename($file) == 'index.php') {
        // Remove footer section
        $content = preg_replace('/<footer class="footer">.*?<\/footer>\s*/s', '', $content);
        // Remove footer CSS
        $content = preg_replace('/\/\* Footer \*\/.*?\}/s', '', $content);
    }
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "<p style='color: green;'>✅ Removed footer from: " . basename($file) . "</p>";
        $count++;
    }
}

echo "<h2 style='color: green;'>✅ FOOTER REMOVED FROM $count FILES!</h2>";
echo "<p><a href='index.php' style='background: #4361ee; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px;'>👉 GO TO HOMEPAGE</a></p>";
?>