Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\.."
$outDir = Join-Path $PSScriptRoot "Screenshots"
if (-not (Test-Path $outDir)) { New-Item -ItemType Directory -Path $outDir | Out-Null }

$devices = @(
    @{
        Name = "iPad-13"
        Width = 2048
        Height = 2732
        DeviceW = 1660
        DeviceH = 2020
        DeviceX = 194
        DeviceY = 580
    },
    @{
        Name = "iPad-11"
        Width = 1668
        Height = 2388
        DeviceW = 1380
        DeviceH = 1750
        DeviceX = 144
        DeviceY = 530
    }
)

$shots = @(
    @{
        Slug = "01-today-homescreen"
        Eyebrow = "DAILY FRENCH"
        Title = "Conversational French, Every Day"
        Subtitle = "Start each morning with a curated daily phrase, phonetic guide, and native French speech."
        Tab = "Today"
    },
    @{
        Slug = "02-four-guides"
        Eyebrow = "AUTHENTIC VOICES"
        Title = "Meet Louis, Jazzy, Pablo and Irie"
        Subtitle = "Hear authentic native voices across Parisian French, Haitian Kreyol, Spanish, and Jamaican Patois."
        Tab = "Today"
    },
    @{
        Slug = "03-culture-spotlight"
        Eyebrow = "CULTURE SPOTLIGHT"
        Title = "165+ Real Francophone Culture Notes"
        Subtitle = "Discover Parisian cafe etiquette, bakery traditions, and cultural nuances across the French world."
        Tab = "Today"
    },
    @{
        Slug = "04-live-translator"
        Eyebrow = "SMART TRANSLATOR AND QA"
        Title = "Translate 12 Languages into French"
        Subtitle = "Instant real-world translation with phonetic guides, one-tap copy, and French grammar QA."
        Tab = "Translate"
    },
    @{
        Slug = "05-academy-curriculum"
        Eyebrow = "FRENCH ACADEMY"
        Title = "Structured Lessons from Beginner to Pro"
        Subtitle = "Master Greetings, Food and Dining, Travel, and Daily Life with interactive progress tracking."
        Tab = "Academy"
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

    $scale = $dev.Width / 2048.0

    foreach ($shot in $shots) {
        $renderBmp = New-Object System.Drawing.Bitmap($dev.Width, $dev.Height)
        $g = [System.Drawing.Graphics]::FromImage($renderBmp)
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
        $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit

        # Premium Dark Gradient
        $rect = New-Object System.Drawing.Rectangle(0, 0, $dev.Width, $dev.Height)
        $bgBrush = New-Object System.Drawing.Drawing2D.LinearGradientBrush(
            $rect,
            [System.Drawing.Color]::FromArgb(255, 18, 14, 28),
            [System.Drawing.Color]::FromArgb(255, 32, 22, 45),
            45
        )
        $g.FillRectangle($bgBrush, $rect)

        # Gold aura
        $auraBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(24, 220, 160, 60))
        $g.FillEllipse($auraBrush, [int]($dev.Width * 0.45), -120, [int]($dev.Width * 0.7), 900)

        # Eyebrow
        $eyebrowFont = New-Object System.Drawing.Font('Segoe UI', [int](30 * $scale), [System.Drawing.FontStyle]::Bold)
        $goldBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 230, 180, 80))
        $g.DrawString($shot.Eyebrow.ToUpper(), $eyebrowFont, $goldBrush, [int](140 * $scale), [int](80 * $scale))

        # Title
        $titleFont = New-Object System.Drawing.Font('Segoe UI', [int](62 * $scale), [System.Drawing.FontStyle]::Bold)
        $whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
        $titleRect = New-Object System.Drawing.RectangleF([int](140 * $scale), [int](135 * $scale), ($dev.Width - [int](280 * $scale)), [int](180 * $scale))
        $g.DrawString($shot.Title, $titleFont, $whiteBrush, $titleRect)

        # Subtitle
        $subFont = New-Object System.Drawing.Font('Segoe UI', [int](30 * $scale), [System.Drawing.FontStyle]::Regular)
        $subBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 185, 180, 205))
        $subRect = New-Object System.Drawing.RectangleF([int](140 * $scale), [int](290 * $scale), ($dev.Width - [int](280 * $scale)), [int](140 * $scale))
        $g.DrawString($shot.Subtitle, $subFont, $subBrush, $subRect)

        # iPad Bezel Frame
        $padX = $dev.DeviceX
        $padY = $dev.DeviceY
        $padW = $dev.DeviceW
        $padH = $dev.DeviceH
        $radius = 48

        # Shadow
        $shadowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(90, 0, 0, 0))
        Draw-RoundedRect $g $shadowBrush ($padX + 15) ($padY + 25) $padW $padH $radius

        # iPad Aluminum Body
        $bezelBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 36, 30, 48))
        Draw-RoundedRect $g $bezelBrush $padX $padY $padW $padH $radius
        $bezelPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 80, 65, 105), 5)
        Draw-RoundedRectBorder $g $bezelPen $padX $padY $padW $padH $radius

        # iPad Screen
        $screenPad = 26
        $sX = $padX + $screenPad
        $sY = $padY + $screenPad
        $sW = $padW - ($screenPad * 2)
        $sH = $padH - ($screenPad * 2)
        $sBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 24, 18, 34))
        Draw-RoundedRect $g $sBrush $sX $sY $sW $sH 36

        # Top Bar
        $topBarY = $sY + 40
        $logoFont = New-Object System.Drawing.Font('Segoe UI', [int](32 * $scale), [System.Drawing.FontStyle]::Bold)
        $g.DrawString("BEYOND FRENCH", $logoFont, $goldBrush, ($sX + 60), $topBarY)

        $freeBadgeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 60, 160, 90))
        Draw-RoundedRect $g $freeBadgeBrush ($sX + $sW - 160) ($topBarY - 2) 100 44 10
        $badgeFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("FREE", $badgeFont, $whiteBrush, ($sX + $sW - 138), ($topBarY + 6))

        # Content Zone
        $cY = $topBarY + 80
        $cW = $sW - 120
        $cX = $sX + 60
        $goldPhraseBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 245, 205, 120))
        $grayBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 180, 175, 195))

        if ($shot.Slug -eq "01-today-homescreen") {
            # CARD 1: LESSON OF THE DAY (Full Width)
            $cardH = [int](360 * $scale)
            $cBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 38, 30, 52))
            Draw-RoundedRect $g $cBrush $cX $cY $cW $cardH 28
            $cPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 95, 75, 125), 2)
            Draw-RoundedRectBorder $g $cPen $cX $cY $cW $cardH 28

            $cEyeFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("LESSON OF THE DAY", $cEyeFont, $goldBrush, ($cX + 40), ($cY + 30))
            $enFont = New-Object System.Drawing.Font('Segoe UI', 26, [System.Drawing.FontStyle]::Regular)
            $g.DrawString("I am just looking.", $enFont, $whiteBrush, ($cX + 40), ($cY + 70))
            $frFont = New-Object System.Drawing.Font('Segoe UI', [int](48 * $scale), [System.Drawing.FontStyle]::Bold)
            $g.DrawString("Je regarde seulement.", $frFont, $goldPhraseBrush, ($cX + 40), ($cY + [int](120 * $scale)))
            $phFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Italic)
            $g.DrawString("Zhuh ruh-gard suhl-mahn", $phFont, $grayBrush, ($cX + 40), ($cY + [int](200 * $scale)))

            $btnW = 340; $btnH = 68; $btnX = $cX + 40; $btnY = $cY + $cardH - 95
            $btnBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
            Draw-RoundedRect $g $btnBrush $btnX $btnY $btnW $btnH 18
            $btnFont = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
            $darkText = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
            $g.DrawString("Listen with Louis", $btnFont, $darkText, ($btnX + 35), ($btnY + 16))

            # 4 GUIDES GRID (4 across on iPad widescreen)
            $gGridY = $cY + $cardH + [int](35 * $scale)
            $gW = [int](($cW - 48) / 4)
            $gH = [int](280 * $scale)
            $guideTiles = @(
                @{ Flag = "FR"; Name = "Louis"; Lang = "Metropolitan French"; Color = [System.Drawing.Color]::FromArgb(255, 70, 120, 240); Phrase = "Je regarde seulement." },
                @{ Flag = "HT"; Name = "Jazzy"; Lang = "Haitian Kreyol"; Color = [System.Drawing.Color]::FromArgb(255, 220, 70, 90); Phrase = "Mwen ap gade selman." },
                @{ Flag = "JM"; Name = "Irie"; Lang = "Jamaican Patois"; Color = [System.Drawing.Color]::FromArgb(255, 50, 175, 110); Phrase = "Mi just a look." },
                @{ Flag = "ES"; Name = "Pablo"; Lang = "Native Spanish"; Color = [System.Drawing.Color]::FromArgb(255, 235, 130, 40); Phrase = "Solo estoy mirando." }
            )
            for ($k = 0; $k -lt 4; $k++) {
                $gx = $cX + ($k * ($gW + 16))
                $tBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 32, 25, 44))
                Draw-RoundedRect $g $tBrush $gx $gGridY $gW $gH 20
                $tPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 70, 55, 90), 2)
                Draw-RoundedRectBorder $g $tPen $gx $gGridY $gW $gH 20

                $item = $guideTiles[$k]
                $fBrush = New-Object System.Drawing.SolidBrush($item.Color)
                Draw-RoundedRect $g $fBrush ($gx + 20) ($gGridY + 20) 46 46 10
                $fFont = New-Object System.Drawing.Font('Segoe UI', 17, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($item.Flag, $fFont, $whiteBrush, ($gx + 26), ($gGridY + 29))

                $nFont = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($item.Name, $nFont, $whiteBrush, ($gx + 80), ($gGridY + 20))
                $lFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Regular)
                $g.DrawString($item.Lang, $lFont, $grayBrush, ($gx + 80), ($gGridY + 54))

                $pFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($item.Phrase, $pFont, $goldPhraseBrush, ($gx + 20), ($gGridY + $gH - 55))
            }

            # CULTURE SPOTLIGHT (Bottom Wide Card)
            $csY = $gGridY + $gH + [int](35 * $scale)
            $csH = [int](260 * $scale)
            $csBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 42, 32, 58))
            Draw-RoundedRect $g $csBrush $cX $csY $cW $csH 26
            $csPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 120, 95, 155), 2)
            Draw-RoundedRectBorder $g $csPen $cX $csY $cW $csH 26

            $csTagFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("CULTURE SPOTLIGHT - FRANCE & BOUTIQUES", $csTagFont, $goldBrush, ($cX + 35), ($csY + 25))
            $csTextFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Regular)
            $csRect = New-Object System.Drawing.RectangleF(($cX + 35), ($csY + 70), ($cW - 70), [int](160 * $scale))
            $csNote = "In French boutiques, always greet the merchant with 'Bonjour !' upon entering. When approached, saying 'Je regarde seulement, merci !' politely grants you complete freedom to browse without sales pressure."
            $g.DrawString($csNote, $csTextFont, $whiteBrush, $csRect)
        }
        elseif ($shot.Slug -eq "02-four-guides") {
            # 4 LARGE GUIDE CARDS (2x2 Grid on iPad)
            $gw = [int](($cW - 30) / 2)
            $gh = [int](440 * $scale)
            $guideCards = @(
                @{ Flag = "FR"; Name = "Louis"; Subtitle = "Parisian & Metropolitan French"; Accent = [System.Drawing.Color]::FromArgb(255, 70, 120, 240); Phrase = "Enchante ! Parlez avec confiance et elegance." },
                @{ Flag = "HT"; Name = "Jazzy"; Subtitle = "Haitian Kreyol Native Voice"; Accent = [System.Drawing.Color]::FromArgb(255, 220, 70, 90); Phrase = "Bonswa ! Aprann avek ke kontan chak jou." },
                @{ Flag = "JM"; Name = "Irie"; Subtitle = "Jamaican Patois Guide"; Accent = [System.Drawing.Color]::FromArgb(255, 50, 175, 110); Phrase = "Wah gwaan ! Learn di vibes and culture fi real." },
                @{ Flag = "ES"; Name = "Pablo"; Subtitle = "Native Spanish Voice"; Accent = [System.Drawing.Color]::FromArgb(255, 235, 130, 40); Phrase = "Hola amigo ! Domina el idioma paso a paso." }
            )
            for ($k = 0; $k -lt 4; $k++) {
                $col = $k % 2
                $row = [int]($k / 2)
                $gx = $cX + ($col * ($gw + 30))
                $gy = $cY + ($row * ($gh + 30))
                $gcItem = $guideCards[$k]

                $gcBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 34, 27, 46))
                Draw-RoundedRect $g $gcBrush $gx $gy $gw $gh 26
                $gcPen = New-Object System.Drawing.Pen($gcItem.Accent, 3)
                Draw-RoundedRectBorder $g $gcPen $gx $gy $gw $gh 26

                $fBrush = New-Object System.Drawing.SolidBrush($gcItem.Accent)
                Draw-RoundedRect $g $fBrush ($gx + 30) ($gy + 30) 64 64 14
                $fFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gcItem.Flag, $fFont, $whiteBrush, ($gx + 40), ($gy + 42))

                $nFont = New-Object System.Drawing.Font('Segoe UI', 32, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gcItem.Name, $nFont, $whiteBrush, ($gx + 115), ($gy + 28))

                $sFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Regular)
                $g.DrawString($gcItem.Subtitle, $sFont, $grayBrush, ($gx + 115), ($gy + 72))

                $playW = 160; $playH = 55; $playX = $gx + $gw - 195; $playY = $gy + 32
                $playBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 55, 45, 75))
                Draw-RoundedRect $g $playBrush $playX $playY $playW $playH 16
                $playFont = New-Object System.Drawing.Font('Segoe UI', 19, [System.Drawing.FontStyle]::Bold)
                $g.DrawString("PLAY", $playFont, $goldBrush, ($playX + 45), ($playY + 14))

                $quoteFont = New-Object System.Drawing.Font('Segoe UI', [int](26 * $scale), [System.Drawing.FontStyle]::Italic)
                $qRect = New-Object System.Drawing.RectangleF(($gx + 35), ($gy + [int](150 * $scale)), ($gw - 70), [int](220 * $scale))
                $g.DrawString($gcItem.Phrase, $quoteFont, $goldPhraseBrush, $qRect)
            }
        }
        elseif ($shot.Slug -eq "03-culture-spotlight") {
            # 3 WIDE CULTURE NOTE CARDS
            $cultureCards = @(
                @{ Region = "FRANCE - PARISIAN CAFES"; Title = "The Sacred 'Bonjour' Rule"; Desc = "In France, greeting with 'Bonjour monsieur/madame' before ordering is not just politeness - it establishes mutual human respect. Failing to say hello often results in cold service." },
                @{ Region = "FRANCE - BOULANGERIE TRADITIONS"; Title = "Baguette Ordinaire vs Tradition"; Desc = "Always ask for 'Une tradition, bien cuite s'il vous plait' instead of a basic baguette for slow-fermented, crispy, authentic French artisan bread." },
                @{ Region = "SENEGAL & WEST AFRICA"; Title = "Teranga & Francophone Hospitality"; Desc = "French spoken across Dakar blends classic French grammar with the spirit of Teranga, meaning community, sharing, and hospitality." }
            )
            $ch = [int](280 * $scale)
            $cgap = [int](30 * $scale)
            for ($k = 0; $k -lt 3; $k++) {
                $cyPos = $cY + ($k * ($ch + $cgap))
                $ccItem = $cultureCards[$k]

                $ccBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 36, 28, 50))
                Draw-RoundedRect $g $ccBrush $cX $cyPos $cW $ch 26
                $ccPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 120, 95, 155), 2)
                Draw-RoundedRectBorder $g $ccPen $cX $cyPos $cW $ch 26

                $rFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($ccItem.Region, $rFont, $goldBrush, ($cX + 35), ($cyPos + 25))

                $tFont = New-Object System.Drawing.Font('Segoe UI', [int](32 * $scale), [System.Drawing.FontStyle]::Bold)
                $g.DrawString($ccItem.Title, $tFont, $whiteBrush, ($cX + 35), ($cyPos + 60))

                $dFont = New-Object System.Drawing.Font('Segoe UI', [int](24 * $scale), [System.Drawing.FontStyle]::Regular)
                $dRect = New-Object System.Drawing.RectangleF(($cX + 35), ($cyPos + [int](120 * $scale)), ($cW - 70), [int](140 * $scale))
                $g.DrawString($ccItem.Desc, $dFont, $grayBrush, $dRect)
            }
        }
        elseif ($shot.Slug -eq "04-live-translator") {
            # TRANSLATOR 2-PANEL LAYOUT
            $panW = [int](($cW - 30) / 2)
            $panH = [int](520 * $scale)

            # Left Panel: Input
            $inBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 30, 24, 42))
            Draw-RoundedRect $g $inBrush $cX $cY $panW $panH 26
            $inPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 70, 55, 95), 2)
            Draw-RoundedRectBorder $g $inPen $cX $cY $panW $panH 26

            $lFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("SOURCE LANGUAGE: ENGLISH", $lFont, $goldBrush, ($cX + 35), ($cY + 30))
            $inTextFont = New-Object System.Drawing.Font('Segoe UI', [int](34 * $scale), [System.Drawing.FontStyle]::Regular)
            $g.DrawString("Where is the nearest train station?", $inTextFont, $whiteBrush, ($cX + 35), ($cY + 90))

            # Right Panel: Output
            $outX = $cX + $panW + 30
            $outBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 42, 32, 58))
            Draw-RoundedRect $g $outBrush $outX $cY $panW $panH 26
            $outPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 215, 155, 60), 2)
            Draw-RoundedRectBorder $g $outPen $outX $cY $panW $panH 26

            $g.DrawString("FRENCH TRANSLATION", $lFont, $goldBrush, ($outX + 35), ($cY + 30))
            $frResFont = New-Object System.Drawing.Font('Segoe UI', [int](38 * $scale), [System.Drawing.FontStyle]::Bold)
            $g.DrawString("Ou se trouve la gare la plus proche ?", $frResFont, $goldPhraseBrush, ($outX + 35), ($cY + 90))

            $phonFont = New-Object System.Drawing.Font('Segoe UI', [int](26 * $scale), [System.Drawing.FontStyle]::Italic)
            $g.DrawString("Oo suh troov lah gahr lah ploo prohsh ?", $phonFont, $grayBrush, ($outX + 35), ($cY + [int](190 * $scale)))

            $spkW = 240; $spkH = 65; $spkX = $outX + 35; $spkY = $cY + $panH - 100
            $spkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
            Draw-RoundedRect $g $spkBrush $spkX $spkY $spkW $spkH 18
            $btnText = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
            $darkText = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
            $g.DrawString("Speak Audio", $btnText, $darkText, ($spkX + 45), ($spkY + 16))

            # Grammar QA Tip below
            $qaY = $cY + $panH + [int](35 * $scale)
            $qaH = [int](240 * $scale)
            $qaBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 32, 25, 44))
            Draw-RoundedRect $g $qaBrush $cX $qaY $cW $qaH 24
            $qaTag = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("FRENCH GRAMMAR QA INSIGHT", $qaTag, $goldBrush, ($cX + 35), ($qaY + 25))
            $qaDescFont = New-Object System.Drawing.Font('Segoe UI', [int](23 * $scale), [System.Drawing.FontStyle]::Regular)
            $qaRect = New-Object System.Drawing.RectangleF(($cX + 35), ($qaY + 70), ($cW - 70), [int](150 * $scale))
            $qaText = "Using 'se trouve' is significantly more natural in spoken French than 'est'. In French train stations, look for 'Voie' (Platform) and 'Compostage' (Ticket Validation) before boarding."
            $g.DrawString($qaText, $qaDescFont, $grayBrush, $qaRect)
        }
        elseif ($shot.Slug -eq "05-academy-curriculum") {
            # 4 ACADEMY MODULES
            $academyCards = @(
                @{ Icon = "1"; Title = "Greetings & Polite Etiquette"; Lessons = "25 Lessons - Essential introductions, handshakes, and polite courtesies"; Progress = 100; Status = "MASTERED" },
                @{ Icon = "2"; Title = "Cafe, Bistro & Boulangerie"; Lessons = "30 Lessons - Ordering coffee, table seating, wine etiquette, and bread"; Progress = 75; Status = "IN PROGRESS" },
                @{ Icon = "3"; Title = "Train, Metro & Getting Around"; Lessons = "35 Lessons - Purchasing tickets, asking directions, navigating Paris"; Progress = 40; Status = "IN PROGRESS" },
                @{ Icon = "4"; Title = "Emergency, Pharmacy & Healthcare"; Lessons = "20 Lessons - Finding a doctor, pharmacy vocabulary, urgent situations"; Progress = 10; Status = "NEW" }
            )
            $ah = [int](200 * $scale)
            $agap = [int](25 * $scale)
            for ($k = 0; $k -lt 4; $k++) {
                $ay = $cY + ($k * ($ah + $agap))
                $acItem = $academyCards[$k]

                $acBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 34, 27, 46))
                Draw-RoundedRect $g $acBrush $cX $ay $cW $ah 24
                $acPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 80, 65, 105), 2)
                Draw-RoundedRectBorder $g $acPen $cX $ay $cW $ah 24

                $mbBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
                Draw-RoundedRect $g $mbBrush ($cX + 30) ($ay + 25) 54 54 14
                $mbFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Bold)
                $darkTxt = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
                $g.DrawString($acItem.Icon, $mbFont, $darkTxt, ($cX + 47), ($ay + 34))

                $aTitleFont = New-Object System.Drawing.Font('Segoe UI', [int](28 * $scale), [System.Drawing.FontStyle]::Bold)
                $g.DrawString($acItem.Title, $aTitleFont, $whiteBrush, ($cX + 110), ($ay + 22))

                $aLessFont = New-Object System.Drawing.Font('Segoe UI', 19, [System.Drawing.FontStyle]::Regular)
                $g.DrawString($acItem.Lessons, $aLessFont, $grayBrush, ($cX + 110), ($ay + 62))

                $statusFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($acItem.Status, $statusFont, $goldBrush, ($cX + $cW - 200), ($ay + 25))

                $barW = $cW - 70; $barH = 14; $barX = $cX + 35; $barY = $ay + $ah - 40
                $trackBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 50, 40, 65))
                Draw-RoundedRect $g $trackBrush $barX $barY $barW $barH 7
                $fillW = [int]($barW * ($acItem.Progress / 100))
                if ($fillW -gt 0) {
                    $fillBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
                    Draw-RoundedRect $g $fillBrush $barX $barY $fillW $barH 7
                }
            }
        }

        # Tab Bar at bottom of screen
        $tabBarY = $sY + $sH - 120
        $tabBarBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 28))
        $g.FillRectangle($tabBarBrush, $sX, $tabBarY, $sW, 120)

        $tabs = @("Today", "Academy", "Translate", "Dictionary", "More")
        $tabW = [int]($sW / 5)
        $tabFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
        for ($t = 0; $t -lt 5; $t++) {
            $tColor = if ($tabs[$t] -eq $shot.Tab) { $goldBrush } else { $grayBrush }
            $g.DrawString($tabs[$t], $tabFont, $tColor, ($sX + ($t * $tabW) + 50), ($tabBarY + 42))
        }

        # CONVERT TO STRICT 24BPP RGB (ColorType 2, NO ALPHA CHANNEL)
        $final24Bmp = New-Object System.Drawing.Bitmap($dev.Width, $dev.Height, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
        $g24 = [System.Drawing.Graphics]::FromImage($final24Bmp)
        $g24.DrawImage($renderBmp, 0, 0, $dev.Width, $dev.Height)

        $outPath = Join-Path $devDir "$($shot.Slug).png"
        $final24Bmp.Save($outPath, [System.Drawing.Imaging.ImageFormat]::Png)

        # Cleanup memory
        $g24.Dispose()
        $final24Bmp.Dispose()
        $g.Dispose()
        $renderBmp.Dispose()

        Write-Host "Generated: $outPath ($($dev.Width)x$($dev.Height), 24bpp RGB, No Alpha)" -ForegroundColor Cyan
    }
}

Write-Host "`nAll iPad App Store screenshots successfully generated!" -ForegroundColor Green