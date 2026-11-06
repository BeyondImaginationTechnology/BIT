Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\..\..\..\IOS\BeyondBabyNamesApple"
$iconPath = Join-Path $root "Resources\Assets.xcassets\AppIcon.appiconset\AppIcon-1024.png"
$hasIcon = Test-Path $iconPath

$commonDir = Join-Path $PSScriptRoot "common"
$phoneDir = Join-Path $PSScriptRoot "phone"
$tablet7Dir = Join-Path $PSScriptRoot "tablet-7"
$tablet10Dir = Join-Path $PSScriptRoot "tablet-10"

@($commonDir, $phoneDir, $tablet7Dir, $tablet10Dir) | ForEach-Object {
    if (!(Test-Path $_)) { New-Item -ItemType Directory -Force -Path $_ | Out-Null }
}

$fontName = "Segoe UI"
function F([string]$name, [float]$size, [System.Drawing.FontStyle]$style = 'Regular') {
    return New-Object System.Drawing.Font($name, $size, $style)
}

function Draw-RoundedRect([System.Drawing.Graphics]$g, [System.Drawing.Brush]$brush, [float]$x, [float]$y, [float]$w, [float]$h, [float]$r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = ($r * 2)
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc(($x + $w - $d), $y, $d, $d, 270, 90)
    $path.AddArc(($x + $w - $d), ($y + $h - $d), $d, $d, 0, 90)
    $path.AddArc($x, ($y + $h - $d), $d, $d, 90, 90)
    $path.CloseFigure()
    $g.FillPath($brush, $path)
    $path.Dispose()
}

function Draw-RoundedOutline([System.Drawing.Graphics]$g, [System.Drawing.Pen]$pen, [float]$x, [float]$y, [float]$w, [float]$h, [float]$r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = ($r * 2)
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc(($x + $w - $d), $y, $d, $d, 270, 90)
    $path.AddArc(($x + $w - $d), ($y + $h - $d), $d, $d, 0, 90)
    $path.AddArc($x, ($y + $h - $d), $d, $d, 90, 90)
    $path.CloseFigure()
    $g.DrawPath($pen, $path)
    $path.Dispose()
}

# 1. 512x512 Icon for Google Play (32-bit PNG)
if ($hasIcon) {
    $srcIcon = [System.Drawing.Image]::FromFile($iconPath)
    $icon512 = New-Object System.Drawing.Bitmap(512, 512, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
    $gIcon = [System.Drawing.Graphics]::FromImage($icon512)
    $gIcon.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $gIcon.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
    $gIcon.DrawImage($srcIcon, 0, 0, 512, 512)
    $gIcon.Dispose()
    $srcIcon.Dispose()
    $outIcon = Join-Path $commonDir "beyondbabynames-app-icon-512.png"
    $icon512.Save($outIcon, [System.Drawing.Imaging.ImageFormat]::Png)
    $icon512.Dispose()
    Write-Output "Created Icon: $outIcon (512x512)"
}

# 2. 1024x500 Feature Graphic (Format24bppRgb - NO ALPHA for Play Store compliance)
$featW = 1024
$featH = 500
$bmpFeat = New-Object System.Drawing.Bitmap($featW, $featH, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
$gFeat = [System.Drawing.Graphics]::FromImage($bmpFeat)
$gFeat.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$gFeat.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit

# Gradient Background
$rectFeat = New-Object System.Drawing.Rectangle(0, 0, $featW, $featH)
$c1 = [System.Drawing.Color]::FromArgb(255, 15, 23, 42)
$c2 = [System.Drawing.Color]::FromArgb(255, 30, 41, 59)
$bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush($rectFeat, $c1, $c2, 45)
$gFeat.FillRectangle($bgBrush, $rectFeat)
$bgBrush.Dispose()

# Glowing orb
$orbRect = New-Object System.Drawing.Rectangle(650, -50, 450, 450)
$orbPath = New-Object System.Drawing.Drawing2D.GraphicsPath
$orbPath.AddEllipse($orbRect)
$pBrush = New-Object System.Drawing.Drawing2D.PathGradientBrush($orbPath)
$pBrush.CenterColor = [System.Drawing.Color]::FromArgb(60, 244, 114, 182)
$pBrush.SurroundColors = @([System.Drawing.Color]::FromArgb(0, 15, 23, 42))
$gFeat.FillEllipse($pBrush, $orbRect)
$orbPath.Dispose()
$pBrush.Dispose()

# Draw App Icon on Left
if ($hasIcon) {
    $srcIcon = [System.Drawing.Image]::FromFile($iconPath)
    $iconSize = 220
    $iconX = 70
    $iconY = [int](($featH - $iconSize) / 2)
    $gFeat.DrawImage($srcIcon, $iconX, $iconY, $iconSize, $iconSize)
    $srcIcon.Dispose()
}

$textX = 330
$textY = 110

# Tag Pill
$fTag = F $fontName 13 'Bold'
$bTagText = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
$gFeat.DrawString("NEW IN 1.2.1 • 50+ CARIBBEAN NAMES", $fTag, $bTagText, $textX, $textY)
$fTag.Dispose()
$bTagText.Dispose()

# Main Title
$fTitle = F $fontName 38 'Bold'
$bTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$gFeat.DrawString("Beyond Baby Names", $fTitle, $bTitle, $textX, ($textY + 28))
$fTitle.Dispose()
$bTitle.Dispose()

# Subtitle
$fSub = F $fontName 19 'Regular'
$bSub = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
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
    $bW = ($sz.Width + 24)
    $bH = 34.0
    
    $br = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
    Draw-RoundedRect $gFeat $br $badgeX $badgeY $bW $bH 16.0
    $br.Dispose()
    
    $pen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(80, 255, 255, 255)), 1
    Draw-RoundedOutline $gFeat $pen $badgeX $badgeY $bW $bH 16.0
    $pen.Dispose()
    
    $bText = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
    $gFeat.DrawString($b, $fB, $bText, ($badgeX + 12), ($badgeY + 8))
    $bText.Dispose()
    $fB.Dispose()
    
    $badgeX += $bW + 12
}

$outFeatPng = Join-Path $commonDir "beyondbabynames-feature-graphic-1024x500.png"
$bmpFeat.Save($outFeatPng, [System.Drawing.Imaging.ImageFormat]::Png)

$outFeatJpg = Join-Path $commonDir "beyondbabynames-feature-graphic-1024x500.jpg"
$bmpFeat.Save($outFeatJpg, [System.Drawing.Imaging.ImageFormat]::Jpeg)
$gFeat.Dispose()
$bmpFeat.Dispose()
Write-Output "Created Feature Graphics (PNG & JPEG): $outFeatPng"

# 3. Dedicated Android Screenshot Generation
$androidConfigs = @(
    @{
        Key = "phone"
        Dir = $phoneDir
        Width = 1080
        Height = 1920
        Margin = 80.0
        TopY = 90.0
        PhoneX = 90.0
        PhoneY = 480.0
        PhoneW = 900.0
        PhoneH = 1400.0
        PunchHole = $true
        Scale = 1.0
    },
    @{
        Key = "tablet-7"
        Dir = $tablet7Dir
        Width = 1200
        Height = 1920
        Margin = 100.0
        TopY = 100.0
        PhoneX = 120.0
        PhoneY = 500.0
        PhoneW = 960.0
        PhoneH = 1380.0
        PunchHole = $false
        Scale = 1.05
    },
    @{
        Key = "tablet-10"
        Dir = $tablet10Dir
        Width = 1600
        Height = 2560
        Margin = 140.0
        TopY = 130.0
        PhoneX = 180.0
        PhoneY = 660.0
        PhoneW = 1240.0
        PhoneH = 1840.0
        PunchHole = $false
        Scale = 1.35
    }
)

$shots = @(
    @{
        Slug = "01-discovery-search"
        Eyebrow = "BEYOND BABY NAMES"
        Title = "Discover Meaningful Baby Names"
        Subtitle = "Explore 1,000+ curated names by cultural origin, vibe, meaning, and popularity."
        Screen = "search"
    },
    @{
        Slug = "02-first-middle-pairing"
        Eyebrow = "PAIRING LAB & CADENCE"
        Title = "Perfect First & Middle Name Flow"
        Subtitle = "Preview complete name combinations, monograms, and syllable rhythm cadence in real time."
        Screen = "pairing"
    },
    @{
        Slug = "03-couple-match-mode"
        Eyebrow = "COUPLE MATCH MODE"
        Title = "Name Together Without Conflict"
        Subtitle = "Share a private room code with your partner. Swipe secretly and reveal mutual loves."
        Screen = "couple"
    },
    @{
        Slug = "04-caribbean-collection"
        Eyebrow = "CULTURAL HERITAGE"
        Title = "50+ Caribbean & Haitian Names"
        Subtitle = "Rich cultural heritage names from Haiti, Jamaica, Barbados, and across the Caribbean."
        Screen = "caribbean"
    },
    @{
        Slug = "05-private-on-device"
        Eyebrow = "100% PRIVATE & ON-DEVICE"
        Title = "Private by Design • No Tracking"
        Subtitle = "Your shortlist, family surnames, and partner matches remain securely on your device."
        Screen = "privacy"
    }
)

foreach ($cfg in $androidConfigs) {
    $w = [int]$cfg.Width
    $h = [int]$cfg.Height
    $outDir = $cfg.Dir
    $margin = [float]$cfg.Margin
    $topY = [float]$cfg.TopY
    $sf = [float]$cfg.Scale

    foreach ($shot in $shots) {
        $bmp = New-Object System.Drawing.Bitmap($w, $h, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
        $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit
        $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic

        # Background Gradient
        $rectBg = New-Object System.Drawing.Rectangle(0, 0, $w, $h)
        $cTop = [System.Drawing.Color]::FromArgb(255, 15, 23, 42)
        $cBottom = [System.Drawing.Color]::FromArgb(255, 30, 41, 59)
        $bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush($rectBg, $cTop, $cBottom, 90)
        $g.FillRectangle($bgBrush, $rectBg)
        $bgBrush.Dispose()

        # Accent Glow Orb top right
        $orbRect = New-Object System.Drawing.Rectangle(($w - 600), -150, 750, 750)
        $orbPath = New-Object System.Drawing.Drawing2D.GraphicsPath
        $orbPath.AddEllipse($orbRect)
        $pBrush = New-Object System.Drawing.Drawing2D.PathGradientBrush($orbPath)
        $pBrush.CenterColor = [System.Drawing.Color]::FromArgb(45, 244, 114, 182)
        $pBrush.SurroundColors = @([System.Drawing.Color]::FromArgb(0, 15, 23, 42))
        $g.FillEllipse($pBrush, $orbRect)
        $orbPath.Dispose()
        $pBrush.Dispose()

        # App Icon thumbnail
        if ($hasIcon) {
            $iconImg = [System.Drawing.Image]::FromFile($iconPath)
            $iconSize = [int](84 * $sf)
            $g.DrawImage($iconImg, [int]$margin, [int]$topY, $iconSize, $iconSize)
            $iconImg.Dispose()
        }

        # Eyebrow Tag
        $eyebrowFont = F $fontName ((17 * $sf)) 'Bold'
        $eyebrowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
        $iconOffset = (105 * $sf)
        $g.DrawString($shot.Eyebrow.ToUpper(), $eyebrowFont, $eyebrowBrush, ($margin + $iconOffset), ($topY + 10.0))
        $eyebrowFont.Dispose()
        $eyebrowBrush.Dispose()

        # App Name Subtitle
        $appBrandFont = F $fontName ((14 * $sf)) 'Regular'
        $appBrandBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(200, 148, 163, 184))
        $g.DrawString("Beyond Baby Names", $appBrandFont, $appBrandBrush, ($margin + $iconOffset), ($topY + (40 * $sf)))
        $appBrandFont.Dispose()
        $appBrandBrush.Dispose()

        # Headline
        $headSize = if ($cfg.Key -eq "tablet-10") { 52.0 } else { 40.0 }
        $headlineFont = F $fontName $headSize 'Bold'
        $headlineBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
        $headlineY = ($topY + (100 * $sf))
        $headlineRect = New-Object System.Drawing.RectangleF($margin, $headlineY, ($w - ($margin * 2)), (120 * $sf))
        $g.DrawString($shot.Title, $headlineFont, $headlineBrush, $headlineRect)
        $headlineFont.Dispose()
        $headlineBrush.Dispose()

        # Subtitle paragraph
        $subSize = if ($cfg.Key -eq "tablet-10") { 24.0 } else { 19.0 }
        $subFont = F $fontName $subSize 'Regular'
        $subBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(230, 203, 213, 225))
        $subY = ($headlineY + (115 * $sf))
        $subRect = New-Object System.Drawing.RectangleF($margin, $subY, ($w - ($margin * 2)), (110 * $sf))
        $g.DrawString($shot.Subtitle, $subFont, $subBrush, $subRect)
        $subFont.Dispose()
        $subBrush.Dispose()

        # DEVICE MOCKUP FRAME
        $px = [float]$cfg.PhoneX
        $py = [float]$cfg.PhoneY
        $pw = [float]$cfg.PhoneW
        $ph = [float]$cfg.PhoneH
        $pr = (46 * $sf)

        $phoneFrameBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
        Draw-RoundedRect $g $phoneFrameBrush $px $py $pw $ph $pr
        $phoneFrameBrush.Dispose()

        $phoneBorderPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(80, 255, 255, 255)), 3
        Draw-RoundedOutline $g $phoneBorderPen $px $py $pw $ph $pr
        $phoneBorderPen.Dispose()

        # Screen (Inner)
        $screenMargin = (16 * $sf)
        $sx = ($px + $screenMargin)
        $sy = ($py + $screenMargin)
        $sw = ($pw - ($screenMargin * 2))
        $sh = ($ph - ($screenMargin * 2))
        $sr = (36 * $sf)

        $screenBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 11, 15, 25))
        Draw-RoundedRect $g $screenBrush $sx $sy $sw $sh $sr
        $screenBrush.Dispose()

        # Android Camera Pinhole (punch hole)
        if ($cfg.PunchHole) {
            $holeD = 18.0
            $holeX = ($sx + (($sw - $holeD) / 2))
            $holeY = ($sy + 14.0)
            $holeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::Black)
            $g.FillEllipse($holeBrush, $holeX, $holeY, $holeD, $holeD)
            $holeBrush.Dispose()
        }

        # Content inside screen
        $contentY = ($sy + (48 * $sf))
        $contentMargin = (32 * $sf)
        $cx = ($sx + $contentMargin)
        $cw = ($sw - ($contentMargin * 2))

        switch ($shot.Screen) {
            "search" {
                # Search Bar
                $sbH = (58 * $sf)
                $sbBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $sbBrush $cx $contentY $cw $sbH (16 * $sf)
                $sbBrush.Dispose()

                $fSearch = F $fontName ((18 * $sf)) 'Regular'
                $bSearchMuted = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("Search names, origins, vibes...", $fSearch, $bSearchMuted, ($cx + 20.0), ($contentY + (16 * $sf)))
                $fSearch.Dispose()
                $bSearchMuted.Dispose()

                # Filter Pills
                $pillY = ($contentY + (74 * $sf))
                $pills = @(
                    @{ T = "All Names"; Active = $false },
                    @{ T = "Caribbean (50+)"; Active = $true },
                    @{ T = "Nature"; Active = $false },
                    @{ T = "Modern"; Active = $false }
                )
                $pillX = $cx
                foreach ($pill in $pills) {
                    $pillFont = F $fontName ((15 * $sf)) 'Bold'
                    $sizeF = $g.MeasureString($pill.T, $pillFont)
                    $pW = ($sizeF.Width + (26 * $sf))
                    $pH = (38 * $sf)
                    $pBrush = if ($pill.Active) {
                        New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    } else {
                        New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
                    }
                    Draw-RoundedRect $g $pBrush $pillX $pillY $pW $pH ($pH / 2)
                    $pBrush.Dispose()

                    $pTextBrush = if ($pill.Active) {
                        New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 15, 23, 42))
                    } else {
                        New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    }
                    $g.DrawString($pill.T, $pillFont, $pTextBrush, ($pillX + (13 * $sf)), ($pillY + (8 * $sf)))
                    $pillFont.Dispose()
                    $pTextBrush.Dispose()
                    $pillX += $pW + (12 * $sf)
                }

                # Name Cards
                $cardNames = @(
                    @{ Name = "Soleil"; Origin = "Caribbean / French • Unisex"; Meaning = "'Sun, radiant warmth, illumination'"; Match = "98% Match" },
                    @{ Name = "Tiago"; Origin = "Caribbean / Portuguese • Boy"; Meaning = "'Supplanter, resilient, protector'"; Match = "95% Match" },
                    @{ Name = "Marise"; Origin = "Haitian Creole / French • Girl"; Meaning = "'Of the sea, graceful, cherished'"; Match = "93% Match" },
                    @{ Name = "Daphcar"; Origin = "Haitian • Girl"; Meaning = "'Beloved bloom, shining light'"; Match = "91% Match" }
                )

                $cardY = ($contentY + (135 * $sf))
                foreach ($cn in $cardNames) {
                    $cardH = (148 * $sf)
                    $cardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $cardBrush $cx $cardY $cw $cardH (18 * $sf)
                    $cardBrush.Dispose()

                    $cardOutline = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(40, 255, 255, 255)), 1
                    Draw-RoundedOutline $g $cardOutline $cx $cardY $cw $cardH (18 * $sf)
                    $cardOutline.Dispose()

                    $fN = F $fontName ((26 * $sf)) 'Bold'
                    $bN = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    $g.DrawString($cn.Name, $fN, $bN, ($cx + (22 * $sf)), ($cardY + (16 * $sf)))
                    $fN.Dispose()
                    $bN.Dispose()

                    $fO = F $fontName ((15 * $sf)) 'Regular'
                    $bO = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($cn.Origin, $fO, $bO, ($cx + (22 * $sf)), ($cardY + (58 * $sf)))
                    $fO.Dispose()
                    $bO.Dispose()

                    $fM = F $fontName ((16 * $sf)) 'Italic'
                    $bM = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                    $g.DrawString($cn.Meaning, $fM, $bM, ($cx + (22 * $sf)), ($cardY + (86 * $sf)))
                    $fM.Dispose()
                    $bM.Dispose()

                    $bMatch = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $fMatch = F $fontName ((14 * $sf)) 'Bold'
                    $g.DrawString($cn.Match, $fMatch, $bMatch, ($cx + $cw - (130 * $sf)), ($cardY + (22 * $sf)))
                    $bMatch.Dispose()
                    $fMatch.Dispose()

                    $cardY += $cardH + (16 * $sf)
                }
            }

            "pairing" {
                $bTitleBadge = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $fTitleBadge = F $fontName ((15 * $sf)) 'Bold'
                $g.DrawString("FIRST + MIDDLE + SURNAME LAB", $fTitleBadge, $bTitleBadge, $cx, $contentY)
                $bTitleBadge.Dispose()
                $fTitleBadge.Dispose()

                $heroH = (280 * $sf)
                $heroY = ($contentY + (28 * $sf))
                $heroBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $heroBrush $cx $heroY $cw $heroH (24 * $sf)
                $heroBrush.Dispose()

                # Monogram
                $monoX = ($cx + (25 * $sf))
                $monoY = ($heroY + (26 * $sf))
                $monoSize = (88 * $sf)
                $monoBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $g.FillEllipse($monoBrush, $monoX, $monoY, $monoSize, $monoSize)
                $monoBrush.Dispose()

                $monoFont = F $fontName ((32 * $sf)) 'Bold'
                $monoTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 15, 23, 42))
                $g.DrawString("SMA", $monoFont, $monoTextBrush, ($monoX + (10 * $sf)), ($monoY + (20 * $sf)))
                $monoFont.Dispose()
                $monoTextBrush.Dispose()

                $fHeroName = F $fontName ((34 * $sf)) 'Bold'
                $bHeroName = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                $g.DrawString("Soleil Marie Alexandre", $fHeroName, $bHeroName, ($monoX + $monoSize + (22 * $sf)), ($monoY + (12 * $sf)))
                $fHeroName.Dispose()
                $bHeroName.Dispose()

                $fSyl = F $fontName ((17 * $sf)) 'Regular'
                $bSyl = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                $g.DrawString("So-leil (2) • Ma-rie (2) • Al-ex-an-dre (3)", $fSyl, $bSyl, ($monoX + $monoSize + (22 * $sf)), ($monoY + (54 * $sf)))
                $fSyl.Dispose()
                $bSyl.Dispose()

                $rhythmBoxY = ($heroY + (148 * $sf))
                $rhythmBoxH = (100 * $sf)
                $rhythmBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(180, 20, 28, 44))
                Draw-RoundedRect $g $rhythmBrush ($cx + (22 * $sf)) $rhythmBoxY ($cw - (44 * $sf)) $rhythmBoxH (16 * $sf)
                $rhythmBrush.Dispose()

                $fRhythmTitle = F $fontName ((14 * $sf)) 'Bold'
                $bRhythmTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                $g.DrawString("RHYTHM AND CADENCE ANALYSIS", $fRhythmTitle, $bRhythmTitle, ($cx + (40 * $sf)), ($rhythmBoxY + (14 * $sf)))
                $fRhythmTitle.Dispose()
                $bRhythmTitle.Dispose()

                $fRhythmDesc = F $fontName ((16 * $sf)) 'Regular'
                $bRhythmDesc = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                $g.DrawString("Excellent balance • 7 syllables • Gentle rising cadence with natural flow.", $fRhythmDesc, $bRhythmDesc, ($cx + (40 * $sf)), ($rhythmBoxY + (42 * $sf)))
                $fRhythmDesc.Dispose()
                $bRhythmDesc.Dispose()

                # Input Fields
                $inputsY = ($heroY + $heroH + (25 * $sf))
                $inputW = (($cw - (18 * $sf)) / 2)

                $in1Brush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $in1Brush $cx $inputsY $inputW (100 * $sf) (16 * $sf)
                $in1Brush.Dispose()

                $fInLbl = F $fontName ((13 * $sf)) 'Bold'
                $bInLbl = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("MIDDLE NAME", $fInLbl, $bInLbl, ($cx + (18 * $sf)), ($inputsY + (16 * $sf)))

                $fInVal = F $fontName ((22 * $sf)) 'Bold'
                $bInVal = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                $g.DrawString("Marie", $fInVal, $bInVal, ($cx + (18 * $sf)), ($inputsY + (46 * $sf)))

                $in2X = ($cx + $inputW + (18 * $sf))
                $in2Brush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $in2Brush $in2X $inputsY $inputW (100 * $sf) (16 * $sf)
                $in2Brush.Dispose()

                $g.DrawString("SURNAME / FAMILY", $fInLbl, $bInLbl, ($in2X + (18 * $sf)), ($inputsY + (16 * $sf)))
                $g.DrawString("Alexandre", $fInVal, $bInVal, ($in2X + (18 * $sf)), ($inputsY + (46 * $sf)))
                $fInLbl.Dispose()
                $bInLbl.Dispose()
                $fInVal.Dispose()
                $bInVal.Dispose()

                # Combinations
                $altY = ($inputsY + (125 * $sf))
                $alts = @(
                    @{ First = "Soleil"; Mid = "Rose"; Sur = "Alexandre"; Mono = "SRA"; Syl = "2-1-3 (6 syllables) • Crisp and Poetic" },
                    @{ First = "Tiago"; Mid = "Jean"; Sur = "Alexandre"; Mono = "TJA"; Syl = "3-1-3 (7 syllables) • Classic Cadence" },
                    @{ First = "Marise"; Mid = "Claire"; Sur = "Alexandre"; Mono = "MCA"; Syl = "2-1-3 (6 syllables) • Gentle and Lyrical" }
                )

                foreach ($alt in $alts) {
                    $altH = (80 * $sf)
                    $altBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $altBrush $cx $altY $cw $altH (16 * $sf)
                    $altBrush.Dispose()

                    $fAltName = F $fontName ((19 * $sf)) 'Bold'
                    $bAltName = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    $g.DrawString("$($alt.First) $($alt.Mid) $($alt.Sur)", $fAltName, $bAltName, ($cx + (22 * $sf)), ($altY + (14 * $sf)))
                    $fAltName.Dispose()
                    $bAltName.Dispose()

                    $fAltSyl = F $fontName ((14 * $sf)) 'Regular'
                    $bAltSyl = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($alt.Syl, $fAltSyl, $bAltSyl, ($cx + (22 * $sf)), ($altY + (44 * $sf)))
                    $fAltSyl.Dispose()
                    $bAltSyl.Dispose()

                    $fTag = F $fontName ((14 * $sf)) 'Bold'
                    $bTag = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $g.DrawString($alt.Mono, $fTag, $bTag, ($cx + $cw - (65 * $sf)), ($altY + (26 * $sf)))
                    $fTag.Dispose()
                    $bTag.Dispose()

                    $altY += $altH + (14 * $sf)
                }
            }

            "couple" {
                $rcH = (110 * $sf)
                $rcBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $rcBrush $cx $contentY $cw $rcH (18 * $sf)
                $rcBrush.Dispose()

                $fRcLbl = F $fontName ((14 * $sf)) 'Bold'
                $bRcLbl = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("CONNECTED ROOM CODE", $fRcLbl, $bRcLbl, ($cx + (22 * $sf)), ($contentY + (18 * $sf)))
                $fRcLbl.Dispose()
                $bRcLbl.Dispose()

                $fRcCode = F $fontName ((30 * $sf)) 'Bold'
                $bRcCode = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $g.DrawString("BABY-2026", $fRcCode, $bRcCode, ($cx + (22 * $sf)), ($contentY + (48 * $sf)))
                $fRcCode.Dispose()
                $bRcCode.Dispose()

                $fStat = F $fontName ((14 * $sf)) 'Bold'
                $bStat = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 52, 211, 153))
                $g.DrawString("2 Partners Active", $fStat, $bStat, ($cx + $cw - (175 * $sf)), ($contentY + (42 * $sf)))
                $fStat.Dispose()
                $bStat.Dispose()

                $matchBannerY = ($contentY + (130 * $sf))
                $mbH = (88 * $sf)
                $mbBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 236, 72, 153))
                Draw-RoundedRect $g $mbBrush $cx $matchBannerY $cw $mbH (18 * $sf)
                $mbBrush.Dispose()

                $fMbTitle = F $fontName ((20 * $sf)) 'Bold'
                $bMbTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                $g.DrawString("It's a Match! 8 Mutual Favorites", $fMbTitle, $bMbTitle, ($cx + (22 * $sf)), ($matchBannerY + (16 * $sf)))
                $fMbTitle.Dispose()

                $fMbSub = F $fontName ((14 * $sf)) 'Regular'
                $g.DrawString("You and your partner both loved these names privately.", $fMbSub, $bMbTitle, ($cx + (22 * $sf)), ($matchBannerY + (48 * $sf)))
                $fMbSub.Dispose()
                $bMbTitle.Dispose()

                $mListY = ($matchBannerY + (105 * $sf))
                $matches = @(
                    @{ Name = "Soleil"; Tag = "Both Loved!"; Origin = "Caribbean / French • Sun" },
                    @{ Name = "Kai"; Tag = "Both Loved!"; Origin = "Hawaiian • Ocean" },
                    @{ Name = "Mateo"; Tag = "Both Loved!"; Origin = "Spanish • Gift of God" },
                    @{ Name = "Amara"; Tag = "Both Loved!"; Origin = "Igbo / Latin • Grace" }
                )

                foreach ($m in $matches) {
                    $mH = (102 * $sf)
                    $mBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $mBrush $cx $mListY $cw $mH (16 * $sf)
                    $mBrush.Dispose()

                    $fMName = F $fontName ((24 * $sf)) 'Bold'
                    $bMName = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    $g.DrawString($m.Name, $fMName, $bMName, ($cx + (22 * $sf)), ($mListY + (18 * $sf)))
                    $fMName.Dispose()
                    $bMName.Dispose()

                    $fMOrig = F $fontName ((14 * $sf)) 'Regular'
                    $bMOrig = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                    $g.DrawString($m.Origin, $fMOrig, $bMOrig, ($cx + (22 * $sf)), ($mListY + (56 * $sf)))
                    $fMOrig.Dispose()
                    $bMOrig.Dispose()

                    $fMTag = F $fontName ((14 * $sf)) 'Bold'
                    $bMTag = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $g.DrawString($m.Tag, $fMTag, $bMTag, ($cx + $cw - (140 * $sf)), ($mListY + (36 * $sf)))
                    $fMTag.Dispose()
                    $bMTag.Dispose()

                    $mListY += $mH + (14 * $sf)
                }
            }

            "caribbean" {
                $cbH = (102 * $sf)
                $cbBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $cbBrush $cx $contentY $cw $cbH (18 * $sf)
                $cbBrush.Dispose()

                $fCbTitle = F $fontName ((20 * $sf)) 'Bold'
                $bCbTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                $g.DrawString("Caribbean & Haitian Heritage", $fCbTitle, $bCbTitle, ($cx + (22 * $sf)), ($contentY + (20 * $sf)))
                $fCbTitle.Dispose()
                $bCbTitle.Dispose()

                $fCbSub = F $fontName ((15 * $sf)) 'Regular'
                $bCbSub = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
                $g.DrawString("50+ authentic names with origins, cultural meanings, and rhythm.", $fCbSub, $bCbSub, ($cx + (22 * $sf)), ($contentY + (56 * $sf)))
                $fCbSub.Dispose()
                $bCbSub.Dispose()

                $cNames = @(
                    @{ Name = "Marise"; Country = "Haiti / French Caribbean"; Meaning = "'Of the sea, grace, tender affection'"; Vibe = "Timeless Grace" },
                    @{ Name = "Daphcar"; Country = "Haiti"; Meaning = "'Beloved blooming flower, bringer of joy'"; Vibe = "Radiant Light" },
                    @{ Name = "Lovinsky"; Country = "Haitian Diaspora"; Meaning = "'Cherished heart, full of devotion'"; Vibe = "Warm & Noble" },
                    @{ Name = "Tiago"; Country = "Caribbean / Portuguese"; Meaning = "'Supplanter, protector, strength'"; Vibe = "Modern Classic" }
                )

                $cY = ($contentY + (122 * $sf))
                foreach ($cn in $cNames) {
                    $cH = (140 * $sf)
                    $cCardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $cCardBrush $cx $cY $cw $cH (18 * $sf)
                    $cCardBrush.Dispose()

                    $fCN = F $fontName ((26 * $sf)) 'Bold'
                    $bCN = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    $g.DrawString($cn.Name, $fCN, $bCN, ($cx + (22 * $sf)), ($cY + (16 * $sf)))
                    $fCN.Dispose()
                    $bCN.Dispose()

                    $fCC = F $fontName ((14 * $sf)) 'Regular'
                    $bCC = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($cn.Country, $fCC, $bCC, ($cx + (22 * $sf)), ($cY + (54 * $sf)))
                    $fCC.Dispose()
                    $bCC.Dispose()

                    $fCM = F $fontName ((15 * $sf)) 'Italic'
                    $bCM = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                    $g.DrawString($cn.Meaning, $fCM, $bCM, ($cx + (22 * $sf)), ($cY + (82 * $sf)))
                    $fCM.Dispose()
                    $bCM.Dispose()

                    $fVibe = F $fontName ((13 * $sf)) 'Bold'
                    $bVibe = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                    $g.DrawString($cn.Vibe, $fVibe, $bVibe, ($cx + $cw - (150 * $sf)), ($cY + (24 * $sf)))
                    $fVibe.Dispose()
                    $bVibe.Dispose()

                    $cY += $cH + (16 * $sf)
                }
            }

            "privacy" {
                $psH = (270 * $sf)
                $psBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $psBrush $cx $contentY $cw $psH (22 * $sf)
                $psBrush.Dispose()

                $fPrivTitle = F $fontName ((26 * $sf)) 'Bold'
                $bPrivTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                $g.DrawString("Private by Design", $fPrivTitle, $bPrivTitle, ($cx + (30 * $sf)), ($contentY + (34 * $sf)))
                $fPrivTitle.Dispose()
                $bPrivTitle.Dispose()

                $fPrivSub = F $fontName ((16 * $sf)) 'Regular'
                $bPrivSub = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
                $privText = "Your baby name shortlist, partner matches, middle names, and family surnames are stored exclusively in local device storage.`n`n• No account creation required`n• No tracking or advertising SDKs`n• No personal data sold"
                $privRect = New-Object System.Drawing.RectangleF(($cx + (30 * $sf)), ($contentY + (85 * $sf)), ($cw - (60 * $sf)), (160 * $sf))
                $g.DrawString($privText, $fPrivSub, $bPrivSub, $privRect)
                $fPrivSub.Dispose()
                $bPrivSub.Dispose()

                $featY = ($contentY + $psH + (25 * $sf))
                $feats = @(
                    @{ Title = "Twin & Sibling Matcher"; Desc = "Generates cohesive twin pairs from your favorites" },
                    @{ Title = "Works Offline"; Desc = "Browse and discover names anywhere without an internet connection" },
                    @{ Title = "Smart Recommendations"; Desc = "Suggests names tailored to your preferred vibe and rhythm" }
                )

                foreach ($f in $feats) {
                    $fH = (98 * $sf)
                    $fCardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                    Draw-RoundedRect $g $fCardBrush $cx $featY $cw $fH (16 * $sf)
                    $fCardBrush.Dispose()

                    $fFTitle = F $fontName ((18 * $sf)) 'Bold'
                    $bFTitle = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
                    $g.DrawString($f.Title, $fFTitle, $bFTitle, ($cx + (25 * $sf)), ($featY + (18 * $sf)))
                    $fFTitle.Dispose()
                    $bFTitle.Dispose()

                    $fFDesc = F $fontName ((14 * $sf)) 'Regular'
                    $bFDesc = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                    $g.DrawString($f.Desc, $fFDesc, $bFDesc, ($cx + (25 * $sf)), ($featY + (50 * $sf)))
                    $fFDesc.Dispose()
                    $bFDesc.Dispose()

                    $featY += $fH + (14 * $sf)
                }
            }
        }

        $outFile = Join-Path $outDir "$($shot.Slug).png"
        $bmp.Save($outFile, [System.Drawing.Imaging.ImageFormat]::Png)
        $g.Dispose()
        $bmp.Dispose()
        Write-Output "Generated: $outFile ($w x $h)"
    }
}

Write-Output "All Google Play assets generated successfully!"
