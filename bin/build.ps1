#Requires -Version 7
<#
.SYNOPSIS
Builds the plugin folder and zip in dist/.

.DESCRIPTION
Copies the files that Git tracks, without the ones listed in .distignore, to
dist/taxonomy-extender and packs them as dist/taxonomy-extender.<version>.zip.
Nothing is published.
#>
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$dist = Join-Path $root 'dist'
$target = Join-Path $dist 'taxonomy-extender'

Push-Location $root
try {
	if (git status --porcelain) {
		Write-Warning 'There are changes that are not committed. They are included if Git already tracks the file.'
	}

	$version = [regex]::Match((Get-Content 'taxonomy-extender.php' -Raw), '\* Version:\s*(\S+)').Groups[1].Value
	$stable = [regex]::Match((Get-Content 'readme.txt' -Raw), 'Stable tag:\s*(\S+)').Groups[1].Value
	if (-not $version -or $version -ne $stable) {
		throw "Version '$version' in taxonomy-extender.php and stable tag '$stable' in readme.txt must be the same."
	}

	$ignored = @(git ls-files --cached --ignored --exclude-from=.distignore)
	$files = @(git ls-files --cached | Where-Object { $_ -notin $ignored })

	if (Test-Path $target) {
		Remove-Item $target -Recurse -Force
	}

	foreach ($file in $files) {
		$destination = Join-Path $target $file
		New-Item -ItemType Directory -Force (Split-Path $destination -Parent) | Out-Null
		Copy-Item -LiteralPath $file -Destination $destination
	}

	$zip = Join-Path $dist "taxonomy-extender.$version.zip"
	Compress-Archive -Path $target -DestinationPath $zip -Force
	Write-Host "Built version $version with $($files.Count) files:"
	Write-Host "  $target"
	Write-Host "  $zip"
}
finally {
	Pop-Location
}
