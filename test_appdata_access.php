<?php
// Temporary deployment check: remove from the website after testing.
// Standalone so it works before AppSettings has been configured for Peri.
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

$appdataDirectory = '/home/ku/kurshanlabdatabase.org/appdata';
$runTest = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

function escapeAccessTest($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function testAppdataDirectory($directory) {
    if (!is_dir($directory)) {
        return 'FAIL: directory is missing or PHP cannot access it.';
    }

    $testPath = null;
    $handle = false;
    $result = '';
    try {
        // Exclusive creation prevents overwriting an existing file.
        // Do not use tempnam(): it can fall back to another directory.
        $candidate = $directory . '/.peri-write-test-' . bin2hex(random_bytes(16));
        $handle = @fopen($candidate, 'x+b');
        if ($handle === false) {
            return 'FAIL: PHP could not create a file in this directory.';
        }
        $testPath = $candidate;
        $content = "Peri appdata access test\n";
        if (fwrite($handle, $content) !== strlen($content) || !fflush($handle)) {
            $result = 'FAIL: created a file but could not write all test content.';
        } elseif (!rewind($handle) || stream_get_contents($handle) !== $content) {
            $result = 'FAIL: wrote a file but could not read back the expected content.';
        } else {
            $result = 'PASS: PHP created, wrote, and read a test file.';
        }
    } catch (Throwable $exception) {
        $result = 'FAIL: ' . $exception->getMessage();
    } finally {
        if (is_resource($handle)) {
            fclose($handle);
        }
        if ($testPath !== null) {
            if (@unlink($testPath)) {
                $result .= ' Test file deleted.';
            } else {
                $result = 'FAIL: could not delete test file ' . $testPath . '. ' . $result;
            }
        }
    }
    return $result;
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Peri appdata access test</title></head>
<body>
<h1>Peri appdata access test</h1>
<p>This checks the PHP process serving this page. It does not load app settings or credentials.</p>
<p>App-data directory: <code><?= escapeAccessTest($appdataDirectory) ?></code></p>
<p>Directories must already exist. Each test creates a randomly named file, writes and reads it, then deletes it. Existing files are untouched.</p>
<form method="post"><button type="submit">Test directory access</button></form>
<?php if ($runTest): ?>
<dl>
<?php foreach (['logging_files', 'sequence_files'] as $directoryName): ?>
<dt><code><?= escapeAccessTest($appdataDirectory . '/' . $directoryName) ?></code></dt>
<dd><?= escapeAccessTest(testAppdataDirectory($appdataDirectory . '/' . $directoryName)) ?></dd>
<?php endforeach; ?>
</dl>
<?php endif; ?>
<p>Remove this PHP page from the website after testing.</p>
</body>
</html>
