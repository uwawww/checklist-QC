<?php
// Extract text from BA.docx template
$zipPath = __DIR__ . '/template/BA.docx';
$tmpPath = __DIR__ . '/template/BA_tmp.docx';
copy($zipPath, $tmpPath);

$zip = new ZipArchive();
if ($zip->open($tmpPath) === TRUE) {
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    
    // Parse XML and extract text
    $dom = new DOMDocument();
    $dom->loadXML($xml);
    
    // Save pretty-printed XML
    $dom->formatOutput = true;
    file_put_contents(__DIR__ . '/template/document_extracted.xml', $dom->saveXML());
    
    // Extract all text runs
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    
    $paragraphs = $xpath->query('//w:p');
    echo "=== TEXT CONTENT ===\n\n";
    foreach ($paragraphs as $p) {
        $texts = $xpath->query('.//w:t', $p);
        $line = '';
        foreach ($texts as $t) {
            $line .= $t->textContent;
        }
        if (trim($line) !== '') {
            echo trim($line) . "\n";
        } else {
            echo "[empty paragraph]\n";
        }
    }
    
    // Also extract table structure
    echo "\n=== TABLE STRUCTURE ===\n\n";
    $tables = $xpath->query('//w:tbl');
    echo "Found " . $tables->length . " tables\n\n";
    
    foreach ($tables as $ti => $table) {
        echo "--- TABLE " . ($ti + 1) . " ---\n";
        $rows = $xpath->query('.//w:tr', $table);
        foreach ($rows as $ri => $row) {
            $cells = $xpath->query('.//w:tc', $row);
            $cellTexts = [];
            foreach ($cells as $cell) {
                $tNodes = $xpath->query('.//w:t', $cell);
                $cellText = '';
                foreach ($tNodes as $t) {
                    $cellText .= $t->textContent;
                }
                $cellTexts[] = trim($cellText) ?: '(empty)';
            }
            echo "Row " . ($ri + 1) . ": " . implode(' | ', $cellTexts) . "\n";
        }
        echo "\n";
    }
} else {
    echo "Failed to open docx\n";
}

unlink($tmpPath);
