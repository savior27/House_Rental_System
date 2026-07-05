<?php
$logFile = 'C:/Users/User/.gemini/antigravity/brain/1b46dbb0-89c9-4d1a-ba34-d44d94ac34bc/.system_generated/logs/transcript_full.jsonl';
$lines = file($logFile);
foreach ($lines as $line) {
    $data = json_decode($line, true);
    if (isset($data['type']) && $data['type'] === 'VIEW_FILE' && isset($data['content'])) {
        // Find the "File Path: `file:///c:/xampp/htdocs/rent/..."
        if (preg_match('/File Path: `file:\/\/\/[a-z]:\/xampp\/htdocs\/rent\/([^`]+)`/i', $data['content'], $matches)) {
            $path = $matches[1];
            // Extract lines
            // "1: <?php"
            $content = $data['content'];
            $fileLines = explode("\n", $content);
            $extracted = "";
            $recording = false;
            foreach ($fileLines as $fl) {
                if (preg_match('/^1: /', $fl)) {
                    $recording = true;
                }
                if (strpos($fl, 'The above content shows the entire') !== false) {
                    $recording = false;
                }
                if ($recording) {
                    // strip "1: "
                    $extracted .= preg_replace('/^[0-9]+: /', '', $fl) . "\n";
                }
            }
            if ($extracted !== "") {
                $outPath = 'c:/xampp/htdocs/rent/recover/' . $path;
                @mkdir(dirname($outPath), 0777, true);
                file_put_contents($outPath, trim($extracted));
                echo "Recovered: $path\n";
            }
        }
    }
}
