Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\.."
$iconPath = Join-Path $root "Resources\Assets.xcassets\AppIcon.appiconset\AppIcon-1024.png"
$hasIcon = Test-Path $iconPath

$devices = @(
    @{ Name = "iPhone-6.3"; Width = 1206; Height = 2622; PhoneX = 135; PhoneY = 690; PhoneW = 936; PhoneH = 1840 },
    @{ Name = "iPhone-6.1"; Width = 1179; Height = 2556; PhoneX = 130; PhoneY = 670; PhoneW = 919; PhoneH = 1800 },
    @{ Name = "iPhone-6.9"; Width = 1320; Height = 2868; PhoneX = 150; PhoneY = 760; PhoneW = 1020; PhoneH = 2000 },
    @{ Name = "iPhone-6.7"; Width = 1290; Height = 2796; PhoneX = 145; PhoneY = 740; PhoneW = 1000; PhoneH = 1950 },
    @{ Name = "iPhone-6.5"; Width = 1242; Height = 2688; PhoneX = 121; PhoneY = 700; PhoneW = 1000; PhoneH = 1900 },
    @{ Name = "iPad-13";    Width = 2048; Height = 2732; PhoneX = 324; PhoneY = 720; PhoneW = 1400; PhoneH = 1900 },
    @{ Name = "iPad-11";    Width = 1668; Height = 2388; PhoneX = 234; PhoneY = 640; PhoneW = 1200; PhoneH = 1650 }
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
        Eyebrow = "NEW IN 1.2.1 | PAIRING LAB"
        Title = "Perfect First and Middle Name Flow"
        Subtitle = "Preview complete name combinations, monograms, and syllable rhythm cadence in real time."
        Screen = "pairing"
    },
    @{
        Slug = "03-couple-match-mode"
        Eyebrow = "COUPLE MODE"
        Title = "Name Together Without Conflict"
        Subtitle = "Share a private room code with your partner. Swipe secretly and reveal mutual loves."
        Screen = "couple"
    },
    @{
        Slug = "04-caribbean-collection"
        Eyebrow = "CULTURAL DEPTH"
        Title = "50+ Caribbean and Haitian Names"
        Subtitle = "Rich cultural heritage names from Haiti, Jamaica, Barbados, and across the Caribbean."
        Screen = "caribbean"
    },
    @{
        Slug = "05-private-on-device"
        Eyebrow = "PRIVACY FIRST"
        Title = "100% Private and On-Device"
        Subtitle = "Your shortlist, family surnames, and partner matches remain securely on your device."
        Screen = "privacy"
    }
)

function Draw-RoundedRect($g, $brush, $x, $y, $w, $h, $r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = $r * 2
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc($x + $w - $d, $y, $d, $d, 270, 90)
    $path.AddArc($x + $w - $d, $y + $h - $d, $d, $d, 0, 90)
    $path.AddArc($x, $y + $h - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    $g.FillPath($brush, $path)
    $path.Dispose()
}

function Draw-RoundedOutline($g, $pen, $x, $y, $w, $h, $r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = $r * 2
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc($x + $w - $d, $y, $d, $d, 270, 90)
    $path.AddArc($x + $w - $d, $y + $h - $d, $d, $d, 0, 90)
    $path.AddArc($x, $y + $h - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    $g.DrawPath($pen, $path)
    $path.Dispose()
}

$fontName = "Segoe UI"
function F([string]$name, [float]$size, [System.Drawing.FontStyle]$style = 'Regular') {
    return New-Object System.Drawing.Font($name, $size, $style)
}

foreach ($dev in $devices) {
    $w = $dev.Width
    $h = $dev.Height
    $outDir = Join-Path $PSScriptRoot "Screenshots\$($dev.Name)"
    if (!(Test-Path $outDir)) { New-Item -ItemType Directory -Force -Path $outDir | Out-Null }

    foreach ($shot in $shots) {
        $bmp = New-Object System.Drawing.Bitmap $w, $h
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
        $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit
        $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic

        # Background Gradient
        $rectBg = New-Object System.Drawing.Rectangle 0, 0, $w, $h
        $cTop = [System.Drawing.Color]::FromArgb(255, 15, 23, 42)
        $cBottom = [System.Drawing.Color]::FromArgb(255, 30, 41, 59)
        $bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush $rectBg, $cTop, $cBottom, 90
        $g.FillRectangle($bgBrush, $rectBg)
        $bgBrush.Dispose()

        # Accent Glow Orb top right
        $orbRect = New-Object System.Drawing.Rectangle ($w - 700), -200, 900, 900
        $orbPath = New-Object System.Drawing.Drawing2D.GraphicsPath
        $orbPath.AddEllipse($orbRect)
        $pBrush = New-Object System.Drawing.Drawing2D.PathGradientBrush $orbPath
        $pBrush.CenterColor = [System.Drawing.Color]::FromArgb(45, 244, 114, 182)
        $pBrush.SurroundColors = @([System.Drawing.Color]::FromArgb(0, 15, 23, 42))
        $g.FillEllipse($pBrush, $orbRect)
        $orbPath.Dispose()
        $pBrush.Dispose()

        # Top Header Area
        $margin = if ($dev.Name -eq "iPad-13") { 180 } else { 100 }
        $topY = if ($dev.Name -eq "iPad-13") { 140 } else { 120 }

        # App Icon thumbnail
        if ($hasIcon) {
            $iconImg = [System.Drawing.Image]::FromFile($iconPath)
            $iconSize = 100
            $g.DrawImage($iconImg, $margin, $topY, $iconSize, $iconSize)
            $iconImg.Dispose()
        }

        # Eyebrow Tag
        $eyebrowFont = F $fontName 20 'Bold'
        $eyebrowBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
        $g.DrawString($shot.Eyebrow.ToUpper(), $eyebrowFont, $eyebrowBrush, ($margin + 125), ($topY + 15))
        $eyebrowFont.Dispose()
        $eyebrowBrush.Dispose()

        # App Name Subtitle
        $appBrandFont = F $fontName 16 'Regular'
        $appBrandBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(200, 148, 163, 184))
        $g.DrawString("Beyond Baby Names", $appBrandFont, $appBrandBrush, ($margin + 125), ($topY + 52))
        $appBrandFont.Dispose()
        $appBrandBrush.Dispose()

        # Big Headline
        $headlineFont = F $fontName 52 'Bold'
        $headlineBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $headlineRect = New-Object System.Drawing.RectangleF $margin, ($topY + 130), ($w - ($margin * 2)), 160
        $g.DrawString($shot.Title, $headlineFont, $headlineBrush, $headlineRect)
        $headlineFont.Dispose()
        $headlineBrush.Dispose()

        # Subtitle paragraph
        $subFont = F $fontName 26 'Regular'
        $subBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(230, 203, 213, 225))
        $subRect = New-Object System.Drawing.RectangleF $margin, ($topY + 300), ($w - ($margin * 2)), 150
        $g.DrawString($shot.Subtitle, $subFont, $subBrush, $subRect)
        $subFont.Dispose()
        $subBrush.Dispose()

        # PHONE MOCKUP FRAME
        $px = $dev.PhoneX
        $py = $dev.PhoneY
        $pw = $dev.PhoneW
        $ph = $dev.PhoneH
        $pr = 60

        # Outer Phone Shadow / Border
        $phoneFrameBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
        Draw-RoundedRect $g $phoneFrameBrush $px $py $pw $ph $pr
        $phoneFrameBrush.Dispose()

        $phoneBorderPen = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(80, 255, 255, 255)), 4
        Draw-RoundedOutline $g $phoneBorderPen $px $py $pw $ph $pr
        $phoneBorderPen.Dispose()

        # Phone Screen (Inner)
        $screenMargin = 18
        $sx = $px + $screenMargin
        $sy = $py + $screenMargin
        $sw = $pw - ($screenMargin * 2)
        $sh = $ph - ($screenMargin * 2)
        $sr = 46

        $screenBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 11, 15, 25))
        Draw-RoundedRect $g $screenBrush $sx $sy $sw $sh $sr
        $screenBrush.Dispose()

        # Dynamic Island / Notch
        $notchW = 220
        $notchH = 40
        $notchX = $sx + ($sw - $notchW) / 2
        $notchY = $sy + 20
        $notchBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 0, 0, 0))
        Draw-RoundedRect $g $notchBrush $notchX $notchY $notchW $notchH 20
        $notchBrush.Dispose()

        # Content inside phone screen
        $contentY = $sy + 90
        $contentMargin = 40
        $cx = $sx + $contentMargin
        $cw = $sw - ($contentMargin * 2)

        # Draw specific screen mockup
        switch ($shot.Screen) {
            "search" {
                # Search Bar
                $sbH = 70
                $sbBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $sbBrush $cx $contentY $cw $sbH 20
                $sbBrush.Dispose()

                $fSearch = F $fontName 22 'Regular'
                $bSearchMuted = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("Search names, origins, vibes...", $fSearch, $bSearchMuted, ($cx + 25), ($contentY + 18))
                $fSearch.Dispose()
                $bSearchMuted.Dispose()

                # Filter Pills
                $pillY = $contentY + 95
                $pills = @(
                    @{ T = "All Names"; Active = $false },
                    @{ T = "Caribbean (50+)"; Active = $true },
                    @{ T = "Nature"; Active = $false },
                    @{ T = "Vintage"; Active = $false },
                    @{ T = "Modern"; Active = $false }
                )
                $pillX = $cx
                foreach ($pill in $pills) {
                    $pillFont = F $fontName 18 'Bold'
                    $sizeF = $g.MeasureString($pill.T, $pillFont)
                    $pW = [int]$sizeF.Width + 34
                    $pH = 46
                    $pBrush = if ($pill.Active) {
                        New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    } else {
                        New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 30, 41, 59))
                    }
                    Draw-RoundedRect $g $pBrush $pillX $pillY $pW $pH 23
                    $pBrush.Dispose()

                    $pTextBrush = if ($pill.Active) {
                        New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 15, 23, 42))
                    } else {
                        New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    }
                    $g.DrawString($pill.T, $pillFont, $pTextBrush, ($pillX + 17), ($pillY + 10))
                    $pillFont.Dispose()
                    $pTextBrush.Dispose()
                    $pillX += $pW + 16
                }

                # Name Cards
                $cardNames = @(
                    @{ Name = "Soleil"; Origin = "Caribbean / French - Unisex"; Meaning = "'Sun, radiant warmth, illumination'"; Match = "98% Match" },
                    @{ Name = "Tiago"; Origin = "Caribbean / Portuguese - Boy"; Meaning = "'Supplanter, Saint James, resilient'"; Match = "95% Match" },
                    @{ Name = "Marise"; Origin = "Haitian Creole / French - Girl"; Meaning = "'Of the sea, graceful, cherished'"; Match = "93% Match" },
                    @{ Name = "Daphcar"; Origin = "Haitian - Girl"; Meaning = "'Beloved bloom, shining light'"; Match = "91% Match" }
                )

                $cardY = $contentY + 170
                foreach ($cn in $cardNames) {
                    $cardH = 180
                    $cardBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $cardBrush $cx $cardY $cw $cardH 24
                    $cardBrush.Dispose()

                    $cardOutline = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(40, 255, 255, 255)), 2
                    Draw-RoundedOutline $g $cardOutline $cx $cardY $cw $cardH 24
                    $cardOutline.Dispose()

                    # Name title
                    $fN = F $fontName 32 'Bold'
                    $bN = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    $g.DrawString($cn.Name, $fN, $bN, ($cx + 30), ($cardY + 22))
                    $fN.Dispose()
                    $bN.Dispose()

                    # Origin
                    $fO = F $fontName 18 'Regular'
                    $bO = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($cn.Origin, $fO, $bO, ($cx + 30), ($cardY + 70))
                    $fO.Dispose()
                    $bO.Dispose()

                    # Meaning
                    $fM = F $fontName 19 'Italic'
                    $bM = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                    $g.DrawString($cn.Meaning, $fM, $bM, ($cx + 30), ($cardY + 102))
                    $fM.Dispose()
                    $bM.Dispose()

                    # Match badge
                    $bMatch = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $fMatch = F $fontName 16 'Bold'
                    $g.DrawString($cn.Match, $fMatch, $bMatch, ($cx + $cw - 150), ($cardY + 28))
                    $bMatch.Dispose()
                    $fMatch.Dispose()

                    $cardY += $cardH + 22
                }
            }

            "pairing" {
                # Title badge
                $bTitleBadge = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $fTitleBadge = F $fontName 18 'Bold'
                $g.DrawString("FIRST + MIDDLE + SURNAME LAB", $fTitleBadge, $bTitleBadge, $cx, $contentY)
                $bTitleBadge.Dispose()
                $fTitleBadge.Dispose()

                # Big Full Name Display Card
                $heroH = 360
                $heroY = $contentY + 40
                $heroBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $heroBrush $cx $heroY $cw $heroH 32
                $heroBrush.Dispose()

                # Monogram Circle Badge
                $monoX = $cx + 40
                $monoY = $heroY + 40
                $monoSize = 120
                $monoBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $g.FillEllipse($monoBrush, $monoX, $monoY, $monoSize, $monoSize)
                $monoBrush.Dispose()

                $monoFont = F $fontName 44 'Bold'
                $monoTextBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 15, 23, 42))
                $g.DrawString("SMA", $monoFont, $monoTextBrush, ($monoX + 14), ($monoY + 28))
                $monoFont.Dispose()
                $monoTextBrush.Dispose()

                # Full Name Title
                $fHeroName = F $fontName 44 'Bold'
                $bHeroName = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                $g.DrawString("Soleil Marie Alexandre", $fHeroName, $bHeroName, ($monoX + $monoSize + 30), ($monoY + 20))
                $fHeroName.Dispose()
                $bHeroName.Dispose()

                # Syllable Breakdown
                $fSyl = F $fontName 22 'Regular'
                $bSyl = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                $g.DrawString("So-leil (2)  -  Ma-rie (2)  -  Al-ex-an-dre (3)", $fSyl, $bSyl, ($monoX + $monoSize + 30), ($monoY + 80))
                $fSyl.Dispose()
                $bSyl.Dispose()

                # Rhythm Analysis Card inside Hero
                $rhythmBoxY = $heroY + 195
                $rhythmBoxH = 120
                $rhythmBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(180, 20, 28, 44))
                Draw-RoundedRect $g $rhythmBrush ($cx + 30) $rhythmBoxY ($cw - 60) $rhythmBoxH 20
                $rhythmBrush.Dispose()

                $fRhythmTitle = F $fontName 18 'Bold'
                $bRhythmTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                $g.DrawString("RHYTHM AND CADENCE ANALYSIS", $fRhythmTitle, $bRhythmTitle, ($cx + 55), ($rhythmBoxY + 20))
                $fRhythmTitle.Dispose()
                $bRhythmTitle.Dispose()

                $fRhythmDesc = F $fontName 20 'Regular'
                $bRhythmDesc = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                $g.DrawString("Excellent balance - 7 syllables total - Gentle rising cadence with natural flow.", $fRhythmDesc, $bRhythmDesc, ($cx + 55), ($rhythmBoxY + 56))
                $fRhythmDesc.Dispose()
                $bRhythmDesc.Dispose()

                # Interactive Input Fields Mockup
                $inputsY = $heroY + $heroH + 40
                $inputW = ($cw - 30) / 2

                # Input 1: Middle Name
                $in1Brush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $in1Brush $cx $inputsY $inputW 130 20
                $in1Brush.Dispose()

                $fInLbl = F $fontName 16 'Bold'
                $bInLbl = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("MIDDLE NAME", $fInLbl, $bInLbl, ($cx + 25), ($inputsY + 22))

                $fInVal = F $fontName 28 'Bold'
                $bInVal = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                $g.DrawString("Marie", $fInVal, $bInVal, ($cx + 25), ($inputsY + 60))

                # Input 2: Family Surname
                $in2X = $cx + $inputW + 30
                $in2Brush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                Draw-RoundedRect $g $in2Brush $in2X $inputsY $inputW 130 20
                $in2Brush.Dispose()

                $g.DrawString("SURNAME / FAMILY", $fInLbl, $bInLbl, ($in2X + 25), ($inputsY + 22))
                $g.DrawString("Alexandre", $fInVal, $bInVal, ($in2X + 25), ($inputsY + 60))
                $fInLbl.Dispose()
                $bInLbl.Dispose()
                $fInVal.Dispose()
                $bInVal.Dispose()

                # More Combinations List
                $altY = $inputsY + 160
                $alts = @(
                    @{ First = "Soleil"; Mid = "Rose"; Sur = "Alexandre"; Mono = "SRA"; Syl = "2-1-3 (6 total) | Crisp and Poetic" },
                    @{ First = "Tiago"; Mid = "Jean"; Sur = "Alexandre"; Mono = "TJA"; Syl = "3-1-3 (7 total) | Classic Cadence" },
                    @{ First = "Marise"; Mid = "Claire"; Sur = "Alexandre"; Mono = "MCA"; Syl = "2-1-3 (6 total) | Gentle and Lyrical" }
                )

                foreach ($alt in $alts) {
                    $altH = 100
                    $altBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $altBrush $cx $altY $cw $altH 20
                    $altBrush.Dispose()

                    $fAltName = F $fontName 24 'Bold'
                    $bAltName = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    $g.DrawString("$($alt.First) $($alt.Mid) $($alt.Sur)", $fAltName, $bAltName, ($cx + 30), ($altY + 20))
                    $fAltName.Dispose()
                    $bAltName.Dispose()

                    $fAltSyl = F $fontName 17 'Regular'
                    $bAltSyl = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($alt.Syl, $fAltSyl, $bAltSyl, ($cx + 30), ($altY + 58))
                    $fAltSyl.Dispose()
                    $bAltSyl.Dispose()

                    # Monogram Tag
                    $fTag = F $fontName 18 'Bold'
                    $bTag = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $g.DrawString($alt.Mono, $fTag, $bTag, ($cx + $cw - 80), ($altY + 36))
                    $fTag.Dispose()
                    $bTag.Dispose()

                    $altY += $altH + 18
                }
            }

            "couple" {
                # Room Code Box
                $rcH = 140
                $rcBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $rcBrush $cx $contentY $cw $rcH 24
                $rcBrush.Dispose()

                $fRcLbl = F $fontName 17 'Bold'
                $bRcLbl = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                $g.DrawString("CONNECTED ROOM CODE", $fRcLbl, $bRcLbl, ($cx + 30), ($contentY + 24))
                $fRcLbl.Dispose()
                $bRcLbl.Dispose()

                $fRcCode = F $fontName 38 'Bold'
                $bRcCode = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                $g.DrawString("BABY-2026", $fRcCode, $bRcCode, ($cx + 30), ($contentY + 62))
                $fRcCode.Dispose()
                $bRcCode.Dispose()

                # Status Badge
                $fStat = F $fontName 18 'Bold'
                $bStat = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 52, 211, 153))
                $g.DrawString("2 Partners Active", $fStat, $bStat, ($cx + $cw - 220), ($contentY + 54))
                $fStat.Dispose()
                $bStat.Dispose()

                # Match Celebration Banner
                $matchBannerY = $contentY + 170
                $mbH = 110
                $mbBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 236, 72, 153))
                Draw-RoundedRect $g $mbBrush $cx $matchBannerY $cw $mbH 24
                $mbBrush.Dispose()

                $fMbTitle = F $fontName 26 'Bold'
                $bMbTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                $g.DrawString("It's a Match! 8 Mutual Favorites", $fMbTitle, $bMbTitle, ($cx + 30), ($matchBannerY + 22))
                $fMbTitle.Dispose()

                $fMbSub = F $fontName 18 'Regular'
                $g.DrawString("You and your partner both loved these names privately.", $fMbSub, $bMbTitle, ($cx + 30), ($matchBannerY + 64))
                $fMbSub.Dispose()
                $bMbTitle.Dispose()

                # Matches list
                $mListY = $matchBannerY + 140
                $matches = @(
                    @{ Name = "Soleil"; Tag = "Both Loved!"; Origin = "Caribbean / French - Sun" },
                    @{ Name = "Kai"; Tag = "Both Loved!"; Origin = "Hawaiian - Ocean" },
                    @{ Name = "Mateo"; Tag = "Both Loved!"; Origin = "Spanish - Gift of God" },
                    @{ Name = "Amara"; Tag = "Both Loved!"; Origin = "Igbo / Latin - Grace" }
                )

                foreach ($m in $matches) {
                    $mH = 130
                    $mBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $mBrush $cx $mListY $cw $mH 22
                    $mBrush.Dispose()

                    $fMName = F $fontName 30 'Bold'
                    $bMName = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    $g.DrawString($m.Name, $fMName, $bMName, ($cx + 30), ($mListY + 24))
                    $fMName.Dispose()
                    $bMName.Dispose()

                    $fMOrig = F $fontName 18 'Regular'
                    $bMOrig = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                    $g.DrawString($m.Origin, $fMOrig, $bMOrig, ($cx + 30), ($mListY + 74))
                    $fMOrig.Dispose()
                    $bMOrig.Dispose()

                    $fMTag = F $fontName 18 'Bold'
                    $bMTag = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 114, 182))
                    $g.DrawString($m.Tag, $fMTag, $bMTag, ($cx + $cw - 180), ($mListY + 48))
                    $fMTag.Dispose()
                    $bMTag.Dispose()

                    $mListY += $mH + 20
                }
            }

            "caribbean" {
                # Caribbean collection banner
                $cbH = 130
                $cbBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $cbBrush $cx $contentY $cw $cbH 24
                $cbBrush.Dispose()

                $fCbTitle = F $fontName 26 'Bold'
                $bCbTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                $g.DrawString("Caribbean and Haitian Heritage", $fCbTitle, $bCbTitle, ($cx + 30), ($contentY + 26))
                $fCbTitle.Dispose()
                $bCbTitle.Dispose()

                $fCbSub = F $fontName 19 'Regular'
                $bCbSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
                $g.DrawString("50+ authentic names with origins, cultural meanings, and rhythm.", $fCbSub, $bCbSub, ($cx + 30), ($contentY + 74))
                $fCbSub.Dispose()
                $bCbSub.Dispose()

                # Caribbean name cards
                $cNames = @(
                    @{ Name = "Marise"; Country = "Haiti / French Caribbean"; Meaning = "'Of the sea, grace, tender affection'"; Vibe = "Timeless Grace" },
                    @{ Name = "Daphcar"; Country = "Haiti"; Meaning = "'Beloved blooming flower, bringer of joy'"; Vibe = "Radiant Light" },
                    @{ Name = "Lovinsky"; Country = "Haitian Diaspora"; Meaning = "'Cherished heart, full of devotion'"; Vibe = "Warm and Noble" },
                    @{ Name = "Tiago"; Country = "Caribbean / Portuguese"; Meaning = "'Supplanter, protector, strength'"; Vibe = "Modern Classic" }
                )

                $cY = $contentY + 160
                foreach ($cn in $cNames) {
                    $cH = 175
                    $cCardBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                    Draw-RoundedRect $g $cCardBrush $cx $cY $cw $cH 24
                    $cCardBrush.Dispose()

                    $fCN = F $fontName 32 'Bold'
                    $bCN = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    $g.DrawString($cn.Name, $fCN, $bCN, ($cx + 30), ($cY + 22))
                    $fCN.Dispose()
                    $bCN.Dispose()

                    $fCC = F $fontName 18 'Regular'
                    $bCC = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 56, 189, 248))
                    $g.DrawString($cn.Country, $fCC, $bCC, ($cx + 30), ($cY + 70))
                    $fCC.Dispose()
                    $bCC.Dispose()

                    $fCM = F $fontName 19 'Italic'
                    $bCM = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 226, 232, 240))
                    $g.DrawString($cn.Meaning, $fCM, $bCM, ($cx + 30), ($cY + 104))
                    $fCM.Dispose()
                    $bCM.Dispose()

                    # Vibe tag
                    $fVibe = F $fontName 16 'Bold'
                    $bVibe = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 251, 191, 36))
                    $g.DrawString($cn.Vibe, $fVibe, $bVibe, ($cx + $cw - 180), ($cY + 30))
                    $fVibe.Dispose()
                    $bVibe.Dispose()

                    $cY += $cH + 20
                }
            }

            "privacy" {
                # Privacy Shield Card
                $psH = 340
                $psBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 44))
                Draw-RoundedRect $g $psBrush $cx $contentY $cw $psH 28
                $psBrush.Dispose()

                $fPrivTitle = F $fontName 32 'Bold'
                $bPrivTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                $g.DrawString("Private by Design", $fPrivTitle, $bPrivTitle, ($cx + 40), ($contentY + 45))
                $fPrivTitle.Dispose()
                $bPrivTitle.Dispose()

                $fPrivSub = F $fontName 20 'Regular'
                $bPrivSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 203, 213, 225))
                $privText = "Your baby name shortlist, partner matches, middle names, and family surnames are stored exclusively in local device storage.`n`n- No account creation required`n- No tracking or advertising SDKs`n- No data sold to third parties"
                $g.DrawString($privText, $fPrivSub, $bPrivSub, (New-Object System.Drawing.RectangleF ($cx + 40), ($contentY + 115), ($cw - 80), 200))
                $fPrivSub.Dispose()
                $bPrivSub.Dispose()

                # Feature Cards below
                $featY = $contentY + $psH + 35
                $feats = @(
                    @{ Title = "Twin and Sibling Matcher"; Desc = "Generates cohesive twin pairs from your favorites" },
                    @{ Title = "Works Offline"; Desc = "Browse and discover names anywhere without an internet connection" },
                    @{ Title = "Smart Recommendations"; Desc = "Suggests names tailored to your preferred vibe and rhythm" }
                )

                foreach ($f in $feats) {
                    $fH = 125
                    $fCardBrush = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 26, 34, 52))
                    Draw-RoundedRect $g $fCardBrush $cx $featY $cw $fH 22
                    $fCardBrush.Dispose()

                    $fFTitle = F $fontName 24 'Bold'
                    $bFTitle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
                    $g.DrawString($f.Title, $fFTitle, $bFTitle, ($cx + 35), ($featY + 24))
                    $fFTitle.Dispose()
                    $bFTitle.Dispose()

                    $fFDesc = F $fontName 18 'Regular'
                    $bFDesc = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
                    $g.DrawString($f.Desc, $fFDesc, $bFDesc, ($cx + 35), ($featY + 68))
                    $fFDesc.Dispose()
                    $bFDesc.Dispose()

                    $featY += $fH + 20
                }
            }
        }

        # Save to output file
        $outFile = Join-Path $outDir "$($shot.Slug).png"
        $bmp.Save($outFile, [System.Drawing.Imaging.ImageFormat]::Png)
        Write-Output "Generated: $outFile ($w x $h)"

        # Also copy to fastlane screenshots for iPhone-6.7
        if ($dev.Name -eq "iPhone-6.7") {
            $flDir = Join-Path $root "fastlane\screenshots\en-US"
            Copy-Item -Path $outFile -Destination (Join-Path $flDir "$($shot.Slug).png") -Force
        }

        $g.Dispose()
        $bmp.Dispose()
    }
}

Write-Output "Screenshot generation complete!"
