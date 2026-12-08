function Get-PluginVersion {
    $file_data = Get-Content ./src/version.php | Where-Object {$_ -like "*$plugin->release*"}

	$CharArray = $file_data.Split("=")

	$result = $CharArray[1].replace("'", "").replace(";","").trim()
	
	return $result
}

function Create-Zipfile($zipName, $pluginName, $pluginVersion){
	Add-Type -AssemblyName System.IO.Compression
	Add-Type -AssemblyName System.IO.Compression.FileSystem

	#use absolute paths: .NET does not follow the PowerShell current location
	$srcDir = (Resolve-Path "$PSScriptRoot\src").Path.TrimEnd('\')
	$zipFile = Join-Path $PSScriptRoot "$($zipName)-$($pluginVersion).zip"

	#remove the current zip file
	if(Test-Path -Path $zipFile -PathType Leaf){
		Remove-Item -Path $zipFile
	}

	#paths (relative to src) to leave out of the zip
	$excluded = @("react\.cache", "react\.parcel-cache", "react\node_modules", "react\package-lock.json")

	$zip = [System.IO.Compression.ZipFile]::Open($zipFile, [System.IO.Compression.ZipArchiveMode]::Create)
	try {
		#walk the tree by hand: Get-ChildItem -Recurse does not go into junctions (e.g. src\editor)
		$pending = New-Object System.Collections.Generic.Queue[string]
		$pending.Enqueue($srcDir)

		while($pending.Count -gt 0){
			Get-ChildItem -LiteralPath $pending.Dequeue() -Force | ForEach-Object {
				$relative = $_.FullName.Substring($srcDir.Length + 1)

				foreach($ex in $excluded){
					if($relative -eq $ex -or $relative.StartsWith("$ex\")){ return }
				}

				#the plugin folder name replaces "src"; Moodle needs forward slashes in entry names
				$entryName = "$pluginName/" + $relative.Replace('\', '/')

				if($_.PSIsContainer){
					$null = $zip.CreateEntry("$entryName/")
					$pending.Enqueue($_.FullName)
				}
				else {
					$null = [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $entryName, [System.IO.Compression.CompressionLevel]::Optimal)
				}
			}
		}
	}
	finally {
		$zip.Dispose()
	}

	Write-Host "Created $zipFile"
}

$zipName="tool_htmlbootstrapeditor"
$pluginName="htmlbootstrapeditor"
$pluginVersion = Get-PluginVersion

Create-Zipfile $zipName $pluginName $pluginVersion
