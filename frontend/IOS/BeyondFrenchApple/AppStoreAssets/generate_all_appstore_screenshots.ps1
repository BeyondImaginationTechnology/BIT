Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\.."
$outDir = Join-Path $PSScriptRoot "Screenshots"
if (-not (Test-Path $outDir)) { New-Item -ItemType Directory -Path $outDir | Out-Null }

$devices = @(
    @{
        Name = "iPhone-6.9"
        Width = 1320
        Height = 2868
        PhoneX = 150
        PhoneY = 760
        PhoneW = 1020
        PhoneH = 2000
    },
    @{
        Name = "iPhone-6.7"
        Width = 1290
        Height = 2796
        PhoneX = 145
        PhoneY = 740
        PhoneW = 1000
        PhoneH = 1950
    },
    @{
        Name = "iPhone-6.3"
        Width = 1206
        Height = 2622
        PhoneX = 135
        PhoneY = 690
        PhoneW = 936
        PhoneH = 1820
    },
    @{
        Name = "iPhone-6.1"
        Width = 1179
        Height = 2556
        PhoneX = 130
        PhoneY = 675
        PhoneW = 919
        PhoneH = 1780
    },
    @{
        Name = "iPhone-6.5-1284"
        Width = 1284
        Height = 2778
        PhoneX = 142
        PhoneY = 735
        PhoneW = 1000
        PhoneH = 1940
    },
    @{
        Name = "iPhone-6.5-1242"
        Width = 1242
        Height = 2688
        PhoneX = 121
        PhoneY = 700
        PhoneW = 1000
        PhoneH = 1900
    },
    @{
        Name = "iPhone-5.5"
        Width = 1242
        Height = 2208
        PhoneX = 140
        PhoneY = 600
        PhoneW = 962
        PhoneH = 1550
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

    foreach ($shot in $shots) {
        # Create standard 32bpp canvas to render antialiased graphics
        $renderBmp = New-Object System.Drawing.Bitmap($dev.Width, $dev.Height)
        $g = [System.Drawing.Graphics]::FromImage($renderBmp)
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

        # Scale layout elements for 5.5" screen vs modern tall screens
        $scaleY = if ($dev.Height -lt 2500) { 0.82 } else { 1.0 }

        # Eyebrow Tag
        $eyebrowY = [int](95 * $scaleY)
        $eyebrowFont = New-Object System.Drawing.Font('Segoe UI', [int](25 * $scaleY), [System.Drawing.FontStyle]::Bold)
        $eyebrowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 230, 180, 80))
        $g.DrawString($shot.Eyebrow.ToUpper(), $eyebrowFont, $eyebrowBrush, 90, $eyebrowY)

        # Title
        $titleY = [int](150 * $scaleY)
        $titleFont = New-Object System.Drawing.Font('Segoe UI', [int](52 * $scaleY), [System.Drawing.FontStyle]::Bold)
        $whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
        $titleRect = New-Object System.Drawing.RectangleF(90, $titleY, ($dev.Width - 180), [int](210 * $scaleY))
        $g.DrawString($shot.Title, $titleFont, $whiteBrush, $titleRect)

        # Subtitle
        $subY = $titleY + [int](180 * $scaleY)
        $subFont = New-Object System.Drawing.Font('Segoe UI', [int](27 * $scaleY), [System.Drawing.FontStyle]::Regular)
        $subBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 185, 180, 205))
        $subRect = New-Object System.Drawing.RectangleF(90, $subY, ($dev.Width - 180), [int](140 * $scaleY))
        $g.DrawString($shot.Subtitle, $subFont, $subBrush, $subRect)

        # iPhone Device Mockup Frame
        $phoneX = $dev.PhoneX
        $phoneY = $dev.PhoneY
        $phoneW = $dev.PhoneW
        $phoneH = $dev.PhoneH
        $radius = 65

        # Phone shadow
        $shadowBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(80, 0, 0, 0))
        Draw-RoundedRect $g $shadowBrush ($phoneX + 10) ($phoneY + 20) $phoneW $phoneH $radius

        # Phone Body / Screen Bezel
        $bezelBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 38, 30, 50))
        Draw-RoundedRect $g $bezelBrush $phoneX $phoneY $phoneW $phoneH $radius
        $bezelPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 75, 60, 95), 6)
        Draw-RoundedRectBorder $g $bezelPen $phoneX $phoneY $phoneW $phoneH $radius

        # Inside Screen Area
        $pad = 22
        $screenX = $phoneX + $pad
        $screenY = $phoneY + $pad
        $screenW = $phoneW - ($pad * 2)
        $screenH = $phoneH - ($pad * 2)
        $screenRadius = 50
        $screenBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 24, 18, 34))
        Draw-RoundedRect $g $screenBrush $screenX $screenY $screenW $screenH $screenRadius

        # Dynamic Island Pill (only on modern tall screens)
        if ($dev.Height -gt 2500) {
            $pillW = 210
            $pillH = 46
            $pillX = $screenX + [int](($screenW - $pillW) / 2)
            $pillY = $screenY + 20
            $pillBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::Black)
            Draw-RoundedRect $g $pillBrush $pillX $pillY $pillW $pillH 23
        }

        # Header Bar inside Screen
        $topBarOffset = if ($dev.Height -gt 2500) { 80 } else { 45 }
        $topBarY = $screenY + $topBarOffset
        $logoFont = New-Object System.Drawing.Font('Segoe UI', 26, [System.Drawing.FontStyle]::Bold)
        $goldBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 235, 185, 90))
        $g.DrawString("BEYOND FRENCH", $logoFont, $goldBrush, ($screenX + 50), $topBarY)
        
        $freeBadgeBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 60, 160, 90))
        Draw-RoundedRect $g $freeBadgeBrush ($screenX + $screenW - 140) ($topBarY - 2) 90 38 10
        $badgeFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("FREE", $badgeFont, $whiteBrush, ($screenX + $screenW - 120), ($topBarY + 4))

        $contentStartY = $topBarY + 65
        $cardW = $screenW - 80
        $cardX = $screenX + 40
        $goldPhraseBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 245, 205, 120))
        $grayBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 180, 175, 195))

        # RENDER SCREEN CONTENTS BASED ON SCREENSHOT TYPE
        if ($shot.Slug -eq "01-today-homescreen") {
            # CARD 1: TODAY'S PHRASE
            $cardH = [int](370 * $scaleY)
            $cardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 38, 30, 52))
            Draw-RoundedRect $g $cardBrush $cardX $contentStartY $cardW $cardH 28
            $cardPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 95, 75, 125), 2)
            Draw-RoundedRectBorder $g $cardPen $cardX $contentStartY $cardW $cardH 28

            $cEyebrowFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("LESSON OF THE DAY", $cEyebrowFont, $goldBrush, ($cardX + 35), ($contentStartY + 25))
            $enPhraseFont = New-Object System.Drawing.Font('Segoe UI', 24, [System.Drawing.FontStyle]::Regular)
            $g.DrawString("I am just looking.", $enPhraseFont, $whiteBrush, ($cardX + 35), ($contentStartY + 60))
            $frPhraseFont = New-Object System.Drawing.Font('Segoe UI', [int](44 * $scaleY), [System.Drawing.FontStyle]::Bold)
            $g.DrawString("Je regarde seulement.", $frPhraseFont, $goldPhraseBrush, ($cardX + 35), ($contentStartY + [int](100 * $scaleY)))
            $phoneticFont = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Italic)
            $g.DrawString("Zhuh ruh-gard suhl-mahn", $phoneticFont, $grayBrush, ($cardX + 35), ($contentStartY + [int](180 * $scaleY)))

            # Listen with Louis Button
            $btnW = 310; $btnH = 64; $btnX = $cardX + 35; $btnY = $contentStartY + $cardH - 85
            $btnBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
            Draw-RoundedRect $g $btnBrush $btnX $btnY $btnW $btnH 18
            $btnFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
            $darkTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
            $g.DrawString("Listen with Louis", $btnFont, $darkTextBrush, ($btnX + 30), ($btnY + 16))

            # Practice Button
            $pBtnX = $btnX + $btnW + 20
            $pBtnBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 55, 45, 75))
            Draw-RoundedRect $g $pBtnBrush $pBtnX $btnY 220 $btnH 18
            $g.DrawString("Practice", $btnFont, $whiteBrush, ($pBtnX + 45), ($btnY + 16))

            # 4 Guides Mini Preview
            $gridY = $contentStartY + $cardH + [int](25 * $scaleY)
            $guideTiles = @(
                @{ Flag = "FR"; Name = "Louis"; Lang = "French"; Color = [System.Drawing.Color]::FromArgb(255, 70, 120, 240); Phrase = "Je regarde seulement." },
                @{ Flag = "HT"; Name = "Jazzy"; Lang = "Kreyol"; Color = [System.Drawing.Color]::FromArgb(255, 220, 70, 90); Phrase = "Mwen ap gade selman." }
            )
            for ($i = 0; $i -lt 2; $i++) {
                $tx = $cardX + ($i * [int]($cardW / 2 + 8))
                $tw = [int]($cardW / 2 - 8)
                $th = [int](140 * $scaleY)
                $tBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 32, 25, 44))
                Draw-RoundedRect $g $tBrush $tx $gridY $tw $th 18
                $gItem = $guideTiles[$i]
                $fBrush = New-Object System.Drawing.SolidBrush($gItem.Color)
                Draw-RoundedRect $g $fBrush ($tx + 16) ($gridY + 16) 38 38 8
                $fFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gItem.Flag, $fFont, $whiteBrush, ($tx + 21), ($gridY + 23))
                $nFont = New-Object System.Drawing.Font('Segoe UI', 19, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gItem.Name, $nFont, $whiteBrush, ($tx + 65), ($gridY + 16))
                $pFont = New-Object System.Drawing.Font('Segoe UI', 17, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gItem.Phrase, $pFont, $goldPhraseBrush, ($tx + 16), ($gridY + $th - 45))
            }

            # Culture Spotlight Card
            $csY = $gridY + [int](160 * $scaleY)
            $csH = [int](220 * $scaleY)
            $csBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 42, 32, 58))
            Draw-RoundedRect $g $csBrush $cardX $csY $cardW $csH 22
            $csPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 120, 95, 155), 2)
            Draw-RoundedRectBorder $g $csPen $cardX $csY $cardW $csH 22
            $csTagFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("CULTURE SPOTLIGHT - FRANCE & BOUTIQUES", $csTagFont, $goldBrush, ($cardX + 25), ($csY + 20))
            $csTextFont = New-Object System.Drawing.Font('Segoe UI', [int](21 * $scaleY), [System.Drawing.FontStyle]::Regular)
            $csRect = New-Object System.Drawing.RectangleF(($cardX + 25), ($csY + 58), ($cardW - 50), [int](140 * $scaleY))
            $csNote = "In French boutiques, always greet the merchant with 'Bonjour !' upon entering. Saying 'Je regarde seulement, merci !' politely grants you complete freedom to browse."
            $g.DrawString($csNote, $csTextFont, $whiteBrush, $csRect)
        }
        elseif ($shot.Slug -eq "02-four-guides") {
            # 4 LARGE NATIVE GUIDE PROFILES
            $guideCards = @(
                @{ Flag = "FR"; Name = "Louis"; Subtitle = "Parisian & Metropolitan French"; Accent = [System.Drawing.Color]::FromArgb(255, 70, 120, 240); Phrase = "Enchante ! Parlez avec confiance et elegance." },
                @{ Flag = "HT"; Name = "Jazzy"; Subtitle = "Haitian Kreyol Native Voice"; Accent = [System.Drawing.Color]::FromArgb(255, 220, 70, 90); Phrase = "Bonswa ! Aprann avek ke kontan chak jou." },
                @{ Flag = "JM"; Name = "Irie"; Subtitle = "Jamaican Patois Guide"; Accent = [System.Drawing.Color]::FromArgb(255, 50, 175, 110); Phrase = "Wah gwaan ! Learn di vibes and culture fi real." },
                @{ Flag = "ES"; Name = "Pablo"; Subtitle = "Native Spanish Voice"; Accent = [System.Drawing.Color]::FromArgb(255, 235, 130, 40); Phrase = "Hola amigo ! Domina el idioma paso a paso." }
            )

            $gCardH = [int](195 * $scaleY)
            $gGap = [int](18 * $scaleY)
            for ($k = 0; $k -lt 4; $k++) {
                $gcY = $contentStartY + ($k * ($gCardH + $gGap))
                $gcItem = $guideCards[$k]

                $gcBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 34, 27, 46))
                Draw-RoundedRect $g $gcBrush $cardX $gcY $cardW $gCardH 22
                $gcPen = New-Object System.Drawing.Pen($gcItem.Accent, 2)
                Draw-RoundedRectBorder $g $gcPen $cardX $gcY $cardW $gCardH 22

                $fBrush = New-Object System.Drawing.SolidBrush($gcItem.Accent)
                Draw-RoundedRect $g $fBrush ($cardX + 24) ($gcY + 24) 52 52 12
                $fFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gcItem.Flag, $fFont, $whiteBrush, ($cardX + 32), ($gcY + 34))

                $nFont = New-Object System.Drawing.Font('Segoe UI', 26, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($gcItem.Name, $nFont, $whiteBrush, ($cardX + 92), ($gcY + 22))

                $sFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Regular)
                $g.DrawString($gcItem.Subtitle, $sFont, $grayBrush, ($cardX + 92), ($gcY + 58))

                # Play Audio Button
                $playW = 120; $playH = 42; $playX = $cardX + $cardW - 145; $playY = $gcY + 28
                $playBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 50, 40, 70))
                Draw-RoundedRect $g $playBrush $playX $playY $playW $playH 12
                $playFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Bold)
                $g.DrawString("PLAY", $playFont, $goldBrush, ($playX + 34), ($playY + 10))

                $quoteFont = New-Object System.Drawing.Font('Segoe UI', [int](20 * $scaleY), [System.Drawing.FontStyle]::Italic)
                $g.DrawString($gcItem.Phrase, $quoteFont, $goldPhraseBrush, ($cardX + 28), ($gcY + [int](105 * $scaleY)))
            }
        }
        elseif ($shot.Slug -eq "03-culture-spotlight") {
            # 3 RICH CULTURE NOTE CARDS
            $cultureCards = @(
                @{
                    Region = "FRANCE - PARISIAN CAFES"
                    Title = "The Sacred 'Bonjour' Rule"
                    Desc = "In France, greeting with 'Bonjour monsieur/madame' before ordering is not just politeness - it establishes mutual human respect."
                },
                @{
                    Region = "FRANCE - BOULANGERIE TRADITIONS"
                    Title = "Baguette Ordinaire vs Tradition"
                    Desc = "Always order 'Une tradition s'il vous plait' instead of a basic baguette for authentic artisanal slow-fermented French bread."
                },
                @{
                    Region = "SENEGAL & WEST AFRICA"
                    Title = "Teranga & Francophone Hospitality"
                    Desc = "French spoken across Dakar blends French grammar with the spirit of Teranga, hospitality, community, and warmth."
                }
            )

            $cCardH = [int](245 * $scaleY)
            $cGap = [int](20 * $scaleY)
            for ($k = 0; $k -lt 3; $k++) {
                $ccY = $contentStartY + ($k * ($cCardH + $cGap))
                $ccItem = $cultureCards[$k]

                $ccBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 36, 28, 50))
                Draw-RoundedRect $g $ccBrush $cardX $ccY $cardW $cCardH 24
                $ccPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 120, 95, 155), 2)
                Draw-RoundedRectBorder $g $ccPen $cardX $ccY $cardW $cCardH 24

                $rFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($ccItem.Region, $rFont, $goldBrush, ($cardX + 28), ($ccY + 22))

                $tFont = New-Object System.Drawing.Font('Segoe UI', [int](25 * $scaleY), [System.Drawing.FontStyle]::Bold)
                $g.DrawString($ccItem.Title, $tFont, $whiteBrush, ($cardX + 28), ($ccY + 54))

                $dFont = New-Object System.Drawing.Font('Segoe UI', [int](20 * $scaleY), [System.Drawing.FontStyle]::Regular)
                $dRect = New-Object System.Drawing.RectangleF(($cardX + 28), ($ccY + [int](105 * $scaleY)), ($cardW - 56), [int](120 * $scaleY))
                $g.DrawString($ccItem.Desc, $dFont, $grayBrush, $dRect)
            }
        }
        elseif ($shot.Slug -eq "04-live-translator") {
            # LIVE TRANSLATOR VIEW
            $inputCardH = [int](220 * $scaleY)
            $inputBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 30, 24, 42))
            Draw-RoundedRect $g $inputBrush $cardX $contentStartY $cardW $inputCardH 24
            $inPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 70, 55, 95), 2)
            Draw-RoundedRectBorder $g $inPen $cardX $contentStartY $cardW $inputCardH 24

            $langSelectFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("ENGLISH  ->  FRENCH (FRANCAIS)", $langSelectFont, $goldBrush, ($cardX + 28), ($contentStartY + 20))

            $inTextFont = New-Object System.Drawing.Font('Segoe UI', [int](26 * $scaleY), [System.Drawing.FontStyle]::Regular)
            $g.DrawString("Where is the nearest train station?", $inTextFont, $whiteBrush, ($cardX + 28), ($contentStartY + 65))

            # Output Card
            $outCardY = $contentStartY + $inputCardH + [int](22 * $scaleY)
            $outCardH = [int](320 * $scaleY)
            $outCardBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 42, 32, 58))
            Draw-RoundedRect $g $outCardBrush $cardX $outCardY $cardW $outCardH 24
            $outPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 215, 155, 60), 2)
            Draw-RoundedRectBorder $g $outPen $cardX $outCardY $cardW $outCardH 24

            $resTagFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("FRENCH TRANSLATION", $resTagFont, $goldBrush, ($cardX + 28), ($outCardY + 22))

            $frResFont = New-Object System.Drawing.Font('Segoe UI', [int](34 * $scaleY), [System.Drawing.FontStyle]::Bold)
            $g.DrawString("Ou se trouve la gare la plus proche ?", $frResFont, $goldPhraseBrush, ($cardX + 28), ($outCardY + 62))

            $phonResFont = New-Object System.Drawing.Font('Segoe UI', [int](22 * $scaleY), [System.Drawing.FontStyle]::Italic)
            $g.DrawString("Oo suh troov lah gahr lah ploo prohsh ?", $phonResFont, $grayBrush, ($cardX + 28), ($outCardY + [int](135 * $scaleY)))

            # Speak and Copy Buttons
            $spkW = 200; $spkH = 55; $spkX = $cardX + 28; $spkY = $outCardY + $outCardH - 75
            $spkBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
            Draw-RoundedRect $g $spkBrush $spkX $spkY $spkW $spkH 16
            $btnTextFont = New-Object System.Drawing.Font('Segoe UI', 18, [System.Drawing.FontStyle]::Bold)
            $darkTextBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
            $g.DrawString("Speak Audio", $btnTextFont, $darkTextBrush, ($spkX + 32), ($spkY + 14))

            $cpW = 160; $cpX = $spkX + $spkW + 16
            $cpBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 55, 45, 75))
            Draw-RoundedRect $g $cpBrush $cpX $spkY $cpW $spkH 16
            $g.DrawString("Copy", $btnTextFont, $whiteBrush, ($cpX + 50), ($spkY + 14))

            # Grammar QA Tip
            $qaY = $outCardY + $outCardH + [int](22 * $scaleY)
            $qaH = [int](180 * $scaleY)
            $qaBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 32, 25, 44))
            Draw-RoundedRect $g $qaBrush $cardX $qaY $cardW $qaH 22
            $qaTagFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Bold)
            $g.DrawString("FRENCH GRAMMAR QA INSIGHT", $qaTagFont, $goldBrush, ($cardX + 25), ($qaY + 20))
            $qaDescFont = New-Object System.Drawing.Font('Segoe UI', [int](19 * $scaleY), [System.Drawing.FontStyle]::Regular)
            $qaRect = New-Object System.Drawing.RectangleF(($cardX + 25), ($qaY + 54), ($cardW - 50), [int](110 * $scaleY))
            $qaDesc = "Using 'se trouve' is more natural in spoken French than 'est'. In train stations, look for 'Voie' (Platform) and 'Compostage' (Ticket Validation)."
            $g.DrawString($qaDesc, $qaDescFont, $grayBrush, $qaRect)
        }
        elseif ($shot.Slug -eq "05-academy-curriculum") {
            # ACADEMY CURRICULUM VIEW
            $academyCards = @(
                @{ Icon = "1"; Title = "Greetings & Polite Etiquette"; Lessons = "25 Lessons"; Progress = 100; Status = "MASTERED" },
                @{ Icon = "2"; Title = "Cafe, Bistro & Boulangerie"; Lessons = "30 Lessons"; Progress = 75; Status = "IN PROGRESS" },
                @{ Icon = "3"; Title = "Train, Metro & Getting Around"; Lessons = "35 Lessons"; Progress = 40; Status = "IN PROGRESS" },
                @{ Icon = "4"; Title = "Emergency, Pharmacy & Doctors"; Lessons = "20 Lessons"; Progress = 10; Status = "NEW" }
            )

            $aCardH = [int](185 * $scaleY)
            $aGap = [int](18 * $scaleY)
            for ($k = 0; $k -lt 4; $k++) {
                $acY = $contentStartY + ($k * ($aCardH + $aGap))
                $acItem = $academyCards[$k]

                $acBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 34, 27, 46))
                Draw-RoundedRect $g $acBrush $cardX $acY $cardW $aCardH 22
                $acPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(255, 80, 65, 105), 2)
                Draw-RoundedRectBorder $g $acPen $cardX $acY $cardW $aCardH 22

                # Module number badge
                $mbBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
                Draw-RoundedRect $g $mbBrush ($cardX + 22) ($acY + 22) 48 48 12
                $mbFont = New-Object System.Drawing.Font('Segoe UI', 20, [System.Drawing.FontStyle]::Bold)
                $darkTxt = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 30))
                $g.DrawString($acItem.Icon, $mbFont, $darkTxt, ($cardX + 37), ($acY + 30))

                $aTitleFont = New-Object System.Drawing.Font('Segoe UI', [int](23 * $scaleY), [System.Drawing.FontStyle]::Bold)
                $g.DrawString($acItem.Title, $aTitleFont, $whiteBrush, ($cardX + 88), ($acY + 20))

                $aLessFont = New-Object System.Drawing.Font('Segoe UI', 16, [System.Drawing.FontStyle]::Regular)
                $g.DrawString($acItem.Lessons, $aLessFont, $grayBrush, ($cardX + 88), ($acY + 54))

                $statusFont = New-Object System.Drawing.Font('Segoe UI', 15, [System.Drawing.FontStyle]::Bold)
                $g.DrawString($acItem.Status, $statusFont, $goldBrush, ($cardX + $cardW - 160), ($acY + 24))

                # Progress Bar Track
                $barW = $cardW - 50; $barH = 12; $barX = $cardX + 25; $barY = $acY + $aCardH - 35
                $trackBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 50, 40, 65))
                Draw-RoundedRect $g $trackBrush $barX $barY $barW $barH 6
                # Progress Bar Fill
                $fillW = [int]($barW * ($acItem.Progress / 100))
                if ($fillW -gt 0) {
                    $fillBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 215, 155, 60))
                    Draw-RoundedRect $g $fillBrush $barX $barY $fillW $barH 6
                }
            }
        }

        # Tab Bar at bottom of screen
        $tabBarY = $screenY + $screenH - 110
        $tabBarBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 20, 15, 28))
        $g.FillRectangle($tabBarBrush, $screenX, $tabBarY, $screenW, 110)

        $tabs = @("Today", "Academy", "Translate", "Dictionary", "More")
        $tabW = [int]($screenW / 5)
        $tabFont = New-Object System.Drawing.Font('Segoe UI', 17, [System.Drawing.FontStyle]::Bold)
        for ($t = 0; $t -lt 5; $t++) {
            $tColor = if ($tabs[$t] -eq $shot.Tab) { $goldBrush } else { $grayBrush }
            $g.DrawString($tabs[$t], $tabFont, $tColor, ($screenX + ($t * $tabW) + 18), ($tabBarY + 36))
        }

        # CONVERT TO STRICT 24BPP RGB (ColorType 2, NO ALPHA CHANNEL) FOR APPLE COMPLIANCE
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

Write-Host "`nAll App Store screenshots for all 4 Apple display sizes successfully generated!" -ForegroundColor Green