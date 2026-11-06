Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\.."
$outDir = Join-Path $PSScriptRoot "Screenshots"
if (-not (Test-Path $outDir)) { New-Item -ItemType Directory -Path $outDir | Out-Null }

$devices = @(
    @{ Name = "iPhone-6.7"; Width = 1290; Height = 2796; PhoneX = 145; PhoneY = 740; PhoneW = 1000; PhoneH = 1950 },
    @{ Name = "iPhone-6.5"; Width = 1242; Height = 2688; PhoneX = 121; PhoneY = 700; PhoneW = 1000; PhoneH = 1900 }
)

$shots = @(
    @{
        Slug = "01-today-homescreen"
        Eyebrow = "DAILY FRENCH"
        Title = "Conversational French, Every Day"
        Subtitle = "Start each morning with a curated daily phrase, phonetic guide, and native French speech."
    },
    @{
        Slug = "02-four-guides"
        Eyebrow = "AUTHENTIC GUIDES"
        Title = "Meet Louis, Jazzy, Pablo and Irie"
        Subtitle = "Hear authentic voices across Parisian French, Haitian Kreyol, Spanish, and Jamaican Patois."
    },
    @{
        Slug = "03-culture-spotlight"
        Eyebrow = "CULTURE SPOTLIGHT"
        Title = "165+ Real Francophone Culture Notes"
        Subtitle = "Discover Parisian cafe etiquette, bakery traditions, and cultural nuances across the French world."
    },
    @{
        Slug = "04-live-translator"
        Eyebrow = "SMART TRANSLATOR AND QA"
        Title = "Translate 12 Languages into French"
        Subtitle = "Instant real-world translation with phonetic guides, one-tap copy, and French grammar QA."
    },
    @{
        Slug = "05-academy-curriculum"
        Eyebrow = "FRENCH ACADEMY"
        Title = "Structured Lessons from Beginner to Pro"
        Subtitle = "Master Greetings, Food and Dining, Travel, and Daily Life with interactive progress tracking."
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
}

function Draw-RoundedRectBorder($g, $pen, $x, $y, $w, $h, $r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = $r * 2
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc($x + $w - $d, $y, $d, $d, 270, 90)
    $path.AddArc($x + $w - $d, $y + $h - $d, $d, $d, 0, 90)
    $path.AddArc($x, $y + $h - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    $g.DrawPath($pen, $path)
}

foreach ($dev in $devices) {
    $devDir = Join-Path $outDir $dev.Name
    if (-not (Test-Path $devDir)) { New-Item -ItemType Directory -Path $devDir | Out-Null }

    foreach ($shot in $shots) {
        $bmp = New-Object System.Drawing.Bitmap($dev.Width, $dev.Height)
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
        $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit

        # Premium Dark Background gradient
        $rect = New-Object System.Drawing.Rectangle(0, 0, $dev.Width, $dev.Height)
        $bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush(
            $rect,
            [System.Drawing.Color]::FromArgb(255, 18, 14, 28),
            [System.Drawing.Color]::FromArgb(255, 32, 22, 45),
            45
        )
        $g.FillRectangle($bgBrush, $rect)

        # Subtle gold accent aura
        $auraBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(28, 220, 160, 60))
        $g.FillEllipse($auraBrush, [int]($dev.Width * 0.4), -100, [int]($dev.Width * 0.8), 800)

        # Eyebrow Tag
        $eyebrowFont = New-Object System.Drawing.Font('Segoe UI', 26, [System.Drawing.FontStyle]::Bold)
        $eyebrowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 230, 180, 80))
        $g.DrawString($shot.Eyebrow.ToUpper(), $eyebrowFont, $eyebrowBrush, 90, 110)

        # Title
        $titleFont = New-Object System.Drawing.Font('Segoe UI', 56, [System.Drawing.FontStyle]::Bold)
        $whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
        $titleRect = New-Object System.Drawing.RectangleF(90, 170, ($dev.Width - 180), 220)
        $g.DrawString($shot.Title, $titleFont, $whiteBrush, $titleRect)

        # Subtitle
        $subFont = New-Object System.Drawing.Font('Segoe UI', 30, [System.Drawing.FontStyle]::Regular)
        $subBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 185, 180, 205))
        $subRect = New-Object System.Drawing.RectangleF(90, 390, ($dev.Width - 180), 160)
        $g.DrawString($shot.Subtitle, $subFont, $subBrush, $subRect)

        # iPhone Device Mockup Frame
        $phoneX = $dev.PhoneX
        $phoneY = $dev.PhoneY
        $phoneW = $dev.PhoneW
        $phoneH = $dev.PhoneH
        $radius = 70

        # Phone shadow
        $shadowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(80, 0, 0, 0))
        Draw-RoundedRect $g $shadowBrush ($phoneX + 10) ($phoneY + 20) $phoneW $phoneH $radius

        # Phone Body / Screen Bezel
        $bezelBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 38, 30, 50))
        Draw-RoundedRect $g $bezelBrush $phoneX $phoneY $phoneW $phoneH $radius
        $bezelPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 75, 60, 95), 6)
        Draw-RoundedRectBorder $g $bezelPen $phoneX $phoneY $phoneW $phoneH $radius

        # Inside Screen Area
        $pad = 24
        $screenX = $phoneX + $pad
        $screenY = $phoneY + $pad
        $screenW = $phoneW - ($pad * 2)
        $screenH = $phoneH - ($pad * 2)
        $screenRadius = 55
        $screenBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 24, 18, 34))
        Draw-RoundedRect $g $screenBrush $screenX $screenY $screenW $screenH $screenRadius

        # Dynamic Island Pill
        $pillW = 210
        $pillH = 46
        $pillX = $screenX + [int](($screenW - $pillW) / 2)
        $pillY = $screenY + 22
        $pillBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::Black)
        Draw-RoundedRect $g $pillBrush $pillX $pillY $pillW $pillH 23

        # Header Bar inside Screen
        $topBarY = $screenY + 85
        $logoFont = New-Object System.Drawing.Font('Segoe UI', 26, [System.Drawing.FontStyle]::Bold)
        $goldBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 235, 185, 90))
        $g.DrawString("BEYOND FRENCH", $logoFont, $goldBrush, ($screenX + 50), $topBarY)
        
        $freeBadgeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 60, 160, 90))
        Draw-RoundedRect $g $freeBadgeBrush ($screenX + $screenW - 140) ($topBarY - 2) 90 38 10
        $badgeFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("FREE", $badgeFont, $whiteBrush, ($screenX + $screenW - 120), ($topBarY + 4))

        # Main Content Card inside Mockup
        $cardY = $topBarY + 65
        $cardW = $screenW - 80
        $cardX = $screenX + 40
        $cardH = 420
        $cardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 38, 30, 52))
        Draw-RoundedRect $g $cardBrush $cardX $cardY $cardW $cardH 30
        $cardPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 95, 75, 125), 2)
        Draw-RoundedRectBorder $g $cardPen $cardX $cardY $cardW $cardH 30

        # Card Content: Today's Phrase
        $cardEyebrowFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("LESSON OF THE DAY", $cardEyebrowFont, $goldBrush, ($cardX + 35), ($cardY + 30))

        $enPhraseFont = New-Object System.Drawing.Font('Segoe UI', 28, [System.Drawing.FontStyle]::Regular)
        $g.DrawString("I am just looking.", $enPhraseFont, $whiteBrush, ($cardX + 35), ($cardY + 70))

        $frPhraseFont = New-Object System.Drawing.Font('Segoe UI', 48, [System.Drawing.FontStyle]::Bold)
        $goldPhraseBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 245, 205, 120))
        $g.DrawString("Je regarde seulement.", $frPhraseFont, $goldPhraseBrush, ($cardX + 35), ($cardY + 125))

        $phoneticFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Italic)
        $grayBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 180, 175, 195))
        $g.DrawString("Zhuh ruh-gard suhl-mahn", $phoneticFont, $grayBrush, ($cardX + 35), ($cardY + 215))

        # Listen with Louis Button inside Card
        $btnW = 320
        $btnH = 68
        $btnX = $cardX + 35
        $btnY = $cardY + 295
        $btnBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
        Draw-RoundedRect $g $btnBrush $btnX $btnY $btnW $btnH 20
        $btnFont = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
        $darkTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
        $g.DrawString("Listen with Louis", $btnFont, $darkTextBrush, ($btnX + 35), ($btnY + 18))

        # Practice Button
        $pBtnX = $btnX + $btnW + 25
        $pBtnBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 55, 45, 75))
        Draw-RoundedRect $g $pBtnBrush $pBtnX $btnY 240 $btnH 20
        $g.DrawString("Practice", $btnFont, $whiteBrush, ($pBtnX + 55), ($btnY + 18))

        # 4 Guides Grid Mockup (2x2)
        $gridY = $cardY + $cardH + 40
        $gridGap = 20
        $tileW = [int](($cardW - $gridGap) / 2)
        $tileH = 200

        $guideTiles = @(
            @{ Flag = "FR"; Name = "Louis"; Lang = "Metropolitan French"; Color = [System.Drawing.Color]::FromArgb(255, 70, 120, 240); Phrase = "Je regarde seulement." },
            @{ Flag = "HT"; Name = "Jazzy"; Lang = "Haitian Kreyol"; Color = [System.Drawing.Color]::FromArgb(255, 220, 70, 90); Phrase = "Mwen ap gade selman." },
            @{ Flag = "JM"; Name = "Irie"; Lang = "Jamaican Patois"; Color = [System.Drawing.Color]::FromArgb(255, 50, 175, 110); Phrase = "Mi just a look." },
            @{ Flag = "ES"; Name = "Pablo"; Lang = "Native Spanish"; Color = [System.Drawing.Color]::FromArgb(255, 235, 130, 40); Phrase = "Solo estoy mirando." }
        )

        for ($i = 0; $i -lt 4; $i++) {
            $col = $i % 2
            $row = [int]($i / 2)
            $tx = $cardX + ($col * ($tileW + $gridGap))
            $ty = $gridY + ($row * ($tileH + $gridGap))

            $tileBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 32, 25, 44))
            Draw-RoundedRect $g $tileBrush $tx $ty $tileW $tileH 22
            $tPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 70, 55, 90), 2)
            Draw-RoundedRectBorder $g $tPen $tx $ty $tileW $tileH 22

            $gItem = $guideTiles[$i]
            $flagBrush = New-Object System.Drawing.SolidBrush($gItem.Color)
            Draw-RoundedRect $g $flagBrush ($tx + 20) ($ty + 20) 45 45 10
            $flagFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
            $g.DrawString($gItem.Flag, $flagFont, $whiteBrush, ($tx + 26), ($ty + 28))

            $nameFont = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
            $g.DrawString($gItem.Name, $nameFont, $whiteBrush, ($tx + 75), ($ty + 22))

            $langFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Regular)
            $g.DrawString($gItem.Lang, $langFont, $grayBrush, ($tx + 75), ($ty + 52))

            $phraseFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
            $g.DrawString($gItem.Phrase, $phraseFont, $goldPhraseBrush, ($tx + 20), ($ty + 115))
        }

        # Culture Spotlight Card at bottom
        $csY = $gridY + ($tileH * 2) + $gridGap + 40
        $csH = 260
        $csBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 42, 32, 58))
        Draw-RoundedRect $g $csBrush $cardX $csY $cardW $csH 26
        $csPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 120, 95, 155), 2)
        Draw-RoundedRectBorder $g $csPen $cardX $csY $cardW $csH 26

        $csTagFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("CULTURE SPOTLIGHT - FRANCE AND BOUTIQUES", $csTagFont, $goldBrush, ($cardX + 30), ($csY + 25))

        $csTextFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Regular)
        $csRect = New-Object System.Drawing.RectangleF(($cardX + 30), ($csY + 70), ($cardW - 60), 160)
        $csNote = "In French boutiques, always greet the merchant with 'Bonjour !' upon entering. When approached, saying 'Je regarde seulement, merci !' politely grants you complete freedom to browse."
        $g.DrawString($csNote, $csTextFont, $whiteBrush, $csRect)

        # Tab Bar at bottom of screen
        $tabBarY = $screenY + $screenH - 120
        $tabBarBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 28))
        $g.FillRectangle($tabBarBrush, $screenX, $tabBarY, $screenW, 120)

        $tabs = @("Today", "Academy", "Translate", "Dictionary", "More")
        $tabW = [int]($screenW / 5)
        $tabFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
        for ($t = 0; $t -lt 5; $t++) {
            $tColor = if ($t -eq 0) { $goldBrush } else { $grayBrush }
            $g.DrawString($tabs[$t], $tabFont, $tColor, ($screenX + ($t * $tabW) + 20), ($tabBarY + 40))
        }

        # Save generated screenshot PNG
        $outPath = Join-Path $devDir "$($shot.Slug).png"
        $bmp.Save($outPath, [System.Drawing.Imaging.ImageFormat]::Png)
        $bmp.Dispose()
        $g.Dispose()
        Write-Host "Generated: $outPath"
    }
}

Write-Host "All App Store screenshots successfully generated!" -ForegroundColor Green
