Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\..\..\..\IOS\BeyondBabyNamesApple"
$iconPath = Join-Path $root "Resources\Assets.xcassets\AppIcon.appiconset\AppIcon-1024.png"
$commonDir = Join-Path $PSScriptRoot "common"
$phoneDir = Join-Path $PSScriptRoot "phone"
$tabletDir = Join-Path $PSScriptRoot "tablet"

# 1. 512x512 Icon for Google Play
if (Test-Path $iconPath) {
    $srcIcon = [System.Drawing.Image]::FromFile($iconPath)
    $icon512 = New-Object System.Drawing.Bitmap 512, 512
    $gIcon = [System.Drawing.Graphics]::FromImage($icon512)
    $gIcon.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gIcon.DrawImage($srcIcon, 0, 0, 512, 512)
    $gIcon.Dispose()
    $srcIcon.Dispose()
    $outIcon = Join-Path $commonDir "beyondbabynames-app-icon-512.png"
    $icon512.Save($outIcon, [System.Drawing.Imaging.ImageFormat]::Png)
    $icon512.Dispose()
    Write-Output "Created: $outIcon"
}

# 2. 1024x500 Feature Graphic
$featW = 1024
$featH = 500
$bmpFeat = New-Object System.Drawing.Bitmap $featW, $featH
$gFeat = [System.Drawing.Graphics]::FromImage($bmpFeat)
$gFeat.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$gFeat.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

# Gradient Background
$rectFeat = New-Object System.Drawing.Rectangle 0, 0, $featW, $featH
$c1 = [System.Drawing.Color]::FromArgb(255, 15, 23, 42)     # Slate navy
$c2 = [System.Drawing.Color]::FromArgb(255, 30, 41, 59)    # Slate dusk
$bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush $rectFeat, $c1, $c2, 45
$gFeat.FillRectangle($bgBrush, $rectFeat)
$bgBrush.Dispose()

# Glowing orb
$orbRect = New-Object System.Drawing.Rectangle 650, -50, 450, 450
$orbPath = New-Object System.Drawing.Drawing2D.GraphicsPath
$orbPath.AddEllipse($orbRect)
$pBrush = New-Object System.Drawing.Drawing2D.PathGradientBrush $orbPath
$pBrush.CenterColor = [System.Drawing.Color]::FromArgb(60, 244, 114, 182)
$pBrush.SurroundColors = @([System.Drawing.Color]::FromArgb(0, 15, 23, 42))
$gFeat.FillEllipse($pBrush, $orbRect)
$orbPath.Dispose()
$pBrush.Dispose()

# Draw App Icon on Left
if (Test-Path $iconPath) {
    $srcIcon = [System.Drawing.Image]::FromFile($iconPath)
    $iconSize = 220
    $iconX = 70
    $iconY = ($featH - $iconSize) / 2
    $gFeat.DrawImage($srcIcon, $iconX, $iconY, $iconSize, $iconSize)
    $srcIcon.Dispose()
}

$fontName = "Segoe UI"
function F([string]$name, [float]$size, [System.Drawing.FontStyle]$style = 'Regular') {
    return New-Object System.Drawing.Font($name, $size, $style)
}

$textX = 330
$textY = 110

# Tag Pill
$fTag = F $fontName 13 'Bold'
$bTagText = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
$gFeat.DrawString("NEW IN 1.2.1 • 50+ CARIBBEAN NAMES", $fTag, $bTagText, $textX, $textY)
$fTag.Dispose()
$bTagText.Dispose()

# Main Title
$fTitle = F $fontName 38 'Bold'
$bTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
$gFeat.DrawString("Beyond Baby Names", $fTitle, $bTitle, $textX, ($textY + 28))
$fTitle.Dispose()
$bTitle.Dispose()

# Subtitle
$fSub = F $fontName 19 'Regular'
$bSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
$gFeat.DrawString("First + Middle + Surname Rhythm Flow", $fSub, $bSub, $textX, ($textY + 95))
$gFeat.DrawString("Couple Match Mode • 100% Private On-Device", $fSub, $bSub, $textX, ($textY + 128))
$fSub.Dispose()
$bSub.Dispose()

# Feature Badges
$badges = @("Pairing Lab", "Syllable Meter", "Monograms", "Twin Generator")
$badgeX = $textX
$badgeY = $textY + 185
foreach ($b in $badges) {
    $fB = F $fontName 13 'Bold'
    $sz = $gFeat.MeasureString($b, $fB)
    $bW = [int]$sz.Width + 24
    $bH = 34
    
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = 16
    $path.AddArc($badgeX, $badgeY, $d, $d, 180, 90)
    $path.AddArc($badgeX + $bW - $d, $badgeY, $d, $d, 270, 90)
    $path.AddArc($badgeX + $bW - $d, $badgeY + $bH - $d, $d, $d, 0, 90)
    $path.AddArc($badgeX, $badgeY + $bH - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    
    $br = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
    $gFeat.FillPath($br, $path)
    $br.Dispose()
    
    $pen = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(80, 255, 255, 255)), 1
    $gFeat.DrawPath($pen, $path)
    $pen.Dispose()
    $path.Dispose()
    
    $bText = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
    $gFeat.DrawString($b, $fB, $bText, ($badgeX + 12), ($badgeY + 8))
    $bText.Dispose()
    $fB.Dispose()
    
    $badgeX += $bW + 12
}

$outFeat = Join-Path $commonDir "beyondbabynames-feature-graphic-1024x500.png"
$bmpFeat.Save($outFeat, [System.Drawing.Imaging.ImageFormat]::Png)
$gFeat.Dispose()
$bmpFeat.Dispose()
Write-Output "Created: $outFeat"

# 3. Copy Screenshots to phone/ and tablet/
$iosScreenDir = Join-Path $root "AppStoreAssets\Screenshots"
$phoneSrc = Join-Path $iosScreenDir "iPhone-6.1"
if (Test-Path $phoneSrc) {
    Get-ChildItem $phoneSrc -Filter "*.png" | ForEach-Object {
        Copy-Item $_.FullName (Join-Path $phoneDir $_.Name) -Force
    }
    Write-Output "Copied 5 phone screenshots to $phoneDir"
}

$tabSrc = Join-Path $iosScreenDir "iPad-11"
if (Test-Path $tabSrc) {
    Get-ChildItem $tabSrc -Filter "*.png" | ForEach-Object {
        Copy-Item $_.FullName (Join-Path $tabletDir $_.Name) -Force
    }
    Write-Output "Copied 5 tablet screenshots to $tabletDir"
}

Write-Output "Google Play assets generated successfully!"
