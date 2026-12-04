Add-Type -AssemblyName System.IO.Compression.FileSystem

$src = "c:\xampp\htdocs\Magang\Checklist QC\template\BA.docx"
$tmp = "c:\xampp\htdocs\Magang\Checklist QC\template\BA_copy3.docx"
$outFile = "c:\xampp\htdocs\Magang\Checklist QC\template\extracted_text.txt"

Copy-Item $src $tmp -Force
$zip = [System.IO.Compression.ZipFile]::OpenRead($tmp)

$entry = $zip.GetEntry("word/document.xml")
$stream = $entry.Open()
$reader = New-Object System.IO.StreamReader($stream)
$xmlContent = $reader.ReadToEnd()
$reader.Close()
$stream.Close()

[xml]$doc = $xmlContent
$ns = New-Object System.Xml.XmlNamespaceManager($doc.NameTable)
$ns.AddNamespace("w", "http://schemas.openxmlformats.org/wordprocessingml/2006/main")

$result = New-Object System.Text.StringBuilder

# Extract paragraphs
$paragraphs = $doc.SelectNodes("//w:p", $ns)
foreach ($p in $paragraphs) {
    $texts = $p.SelectNodes(".//w:t", $ns)
    $line = ""
    foreach ($t in $texts) {
        $line += $t.InnerText
    }
    if ($line.Trim() -ne "") {
        [void]$result.AppendLine($line)
    } else {
        [void]$result.AppendLine("[empty]")
    }
}

$result.AppendLine("")
$result.AppendLine("=== TABLE STRUCTURE ===")
$result.AppendLine("")

$tables = $doc.SelectNodes("//w:tbl", $ns)
$result.AppendLine("Found $($tables.Count) tables")

$ti = 0
foreach ($table in $tables) {
    $ti++
    $result.AppendLine("")
    $result.AppendLine("--- TABLE $ti ---")
    $rows = $table.SelectNodes(".//w:tr", $ns)
    $ri = 0
    foreach ($row in $rows) {
        $ri++
        $cells = $row.SelectNodes(".//w:tc", $ns)
        $cellTexts = @()
        foreach ($cell in $cells) {
            $tNodes = $cell.SelectNodes(".//w:t", $ns)
            $cellText = ""
            foreach ($t in $tNodes) {
                $cellText += $t.InnerText
            }
            if ($cellText.Trim() -eq "") {
                $cellTexts += "(empty)"
            } else {
                $cellTexts += $cellText.Trim()
            }
        }
        $joinedCells = $cellTexts -join ' | '
        [void]$result.AppendLine("Row ${ri}: ${joinedCells}")
    }
}

[System.IO.File]::WriteAllText($outFile, $result.ToString(), [System.Text.Encoding]::UTF8)
Write-Host "Text extracted to extracted_text.txt"

$zip.Dispose()
Remove-Item $tmp -Force
