<?php
// REPLACE ALL CREDITS WITH "OMMI's QUIZ"
echo "<h1>🔧 REPLACING CREDITS TO OMMI's QUIZ</h1>";

$root = __DIR__;
$replacements = [
    // Old text -> New text
    'Quiz Master Pro' => "OMMI's QUIZ",
    'Quiz System' => "OMMI's QUIZ",
    'Online Quiz Platform' => "OMMI's QUIZ",
    'Welcome to Quiz Master Pro' => "Welcome to OMMI's QUIZ",
    'Quiz Admin' => "OMMI's QUIZ Admin",
];

$files_to_fix = [];
$directories = ['', 'user', 'admin', 'includes', 'config', 'api'];

foreach ($directories as $dir) {
    $path = $dir ? "$root/$dir" : $root;
    if (is_dir($path)) {
        $files = glob("$path/*.php");
        $files_to_fix = array_merge($files_to_fix, $files);
        // Also check HTML files
        $html_files = glob("$path/*.html");
        $files_to_fix = array_merge($files_to_fix, $html_files);
    }
}

$count = 0;
foreach ($files_to_fix as $file) {
    $content = file_get_contents($file);
    $original = $content;
    
    foreach ($replacements as $old => $new) {
        $content = str_replace($old, $new, $content);
    }
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "<p style='color: green;'>✅ Updated: " . basename($file) . "</p>";
        $count++;
    }
}

echo "<h2 style='color: green;'>✅ CREDITS UPDATED IN $count FILES!</h2>";
echo "<p><strong>New Site Name:</strong> OMMI's QUIZ</p>";
echo "<p><a href='index.php' style='background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>👉 GO TO HOMEPAGE</a></p>";
?>