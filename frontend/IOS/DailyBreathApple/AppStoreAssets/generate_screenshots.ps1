Add-Type -AssemblyName System.Drawing

$root = Resolve-Path "$PSScriptRoot\.."
$iconPath = Join-Path $root "Resources\Assets.xcassets\AppIcon.appiconset\AppIcon-1024.png"
$hasIcon = Test-Path $iconPath

$devices = @(
    @{ Name = "iPhone-6.9"; Width = 1320; Height = 2868; PhoneX = 150; PhoneY = 760; PhoneW = 1020; PhoneH = 2000 },
    @{ Name = "iPhone-6.7"; Width = 1290; Height = 2796; PhoneX = 145; PhoneY = 740; PhoneW = 1000; PhoneH = 1950 },
    @{ Name = "iPhone-6.5"; Width = 1242; Height = 2688; PhoneX = 121; PhoneY = 700; PhoneW = 1000; PhoneH = 1900 },
    @{ Name = "iPhone-6.3"; Width = 1206; Height = 2622; PhoneX = 135; PhoneY = 690; PhoneW = 936;  PhoneH = 1840 },
    @{ Name = "iPhone-6.1"; Width = 1179; Height = 2556; PhoneX = 130; PhoneY = 670; PhoneW = 919;  PhoneH = 1800 },
    @{ Name = "iPad-13";    Width = 2048; Height = 2732; PhoneX = 324; PhoneY = 720; PhoneW = 1400; PhoneH = 1900 },
    @{ Name = "iPad-11";    Width = 1668; Height = 2388; PhoneX = 234; PhoneY = 640; PhoneW = 1200; PhoneH = 1650 }
)

$shots = @(
    @{
        Slug = "01-daily-breath-tv"
        Eyebrow = "THE DAY BREATH"
        Title = "Continuous Sacred TV & Daily Verse"
        Subtitle = "Stream inspiring faith programming, view daily scriptures, and center your morning."
        Screen = "tv"
    },
    @{
        Slug = "02-sacred-scriptures"
        Eyebrow = "SCRIPTURE LIBRARY"
        Title = "Complete Bible, Tanakh & Quran"
        Subtitle = "Full books & chapters in English, French, Spanish, Hebrew, and Arabic with deep search."
        Screen = "scripture"
    },
    @{
        Slug = "03-guided-breathing"
        Eyebrow = "BREATH OF THE DAY"
        Title = "Calming Guided Breath Practice"
        Subtitle = "Find peace with paced visual breathing, gentle timers, and serene ambient soundscapes."
        Screen = "breathe"
    },
    @{
        Slug = "04-reflection-journal"
        Eyebrow = "REFLECTION & PRAYER"
        Title = "Private, Encrypted Faith Journal"
        Subtitle = "Capture prayers, gratitude, and daily reflections with private on-device storage."
        Screen = "journal"
    },
    @{
        Slug = "05-academy-guides"
        Eyebrow = "FAITH ACADEMY"
        Title = "Learn with Chris, Dovi & Moe"
        Subtitle = "Structured faith journeys, recovery guidance, and celebratory completion certificates."
        Screen = "academy"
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

function Render-ScreenContent($g, $screen, $x, $y, $w, $h, $isPad) {
    $cardPad = [int]($w * 0.05)
    $innerW  = $w - ($cardPad * 2)
    $curY    = $y + [int]($h * 0.04)

    $fontFamilySerif = "Georgia"
    $fontFamilySans  = "Segoe UI"

    if ($screen -eq "tv") {
        # TV Player Header & Video Box
        $tvH = [int]($h * 0.32)
        $brushTvBg = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 18, 38, 28))
        Draw-RoundedRect $g $brushTvBg ($x + $cardPad) $curY $innerW $tvH 24
        $brushTvBg.Dispose()

        # TV Live Badge
        $brushBadge = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(220, 201, 151, 0))
        Draw-RoundedRect $g $brushBadge ($x + $cardPad + 20) ($curY + 20) 130 40 10
        $brushBadge.Dispose()

        $fontBadge = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Bold)
        $brushWhite = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $g.DrawString("DAILY TV", $fontBadge, $brushWhite, ($x + $cardPad + 36), ($curY + 28))
        $fontBadge.Dispose()

        # Play Button Center
        $playX = ($x + $cardPad + ($innerW / 2))
        $playY = ($curY + ($tvH / 2))
        $brushCircle = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(180, 255, 255, 255))
        $g.FillEllipse($brushCircle, ($playX - 45), ($playY - 45), 90, 90)
        $brushCircle.Dispose()

        $brushGold = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 40, 30))
        $playPoints = @(
            [System.Drawing.PointF]::new(($playX - 12), ($playY - 22)),
            [System.Drawing.PointF]::new(($playX + 22), $playY),
            [System.Drawing.PointF]::new(($playX - 12), ($playY + 22))
        )
        $g.FillPolygon($brushGold, $playPoints)
        $brushGold.Dispose()

        # Channel Title
        $fontTvTitle = New-Object System.Drawing.Font ($fontFamilySans, 15, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("The Day Breath TV · Continuous Faith Stream", $fontTvTitle, $brushWhite, ($x + $cardPad + 24), ($curY + $tvH - 50))
        $fontTvTitle.Dispose()
        $brushWhite.Dispose()

        $curY += $tvH + 28

        # Verse Card
        $verseH = [int]($h * 0.44)
        $brushCard = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 248, 245, 238))
        Draw-RoundedRect $g $brushCard ($x + $cardPad) $curY $innerW $verseH 24
        $brushCard.Dispose()

        $penCard = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(50, 180, 160, 130), 2)
        Draw-RoundedOutline $g $penCard ($x + $cardPad) $curY $innerW $verseH 24
        $penCard.Dispose()

        $brushGoldText = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 175, 120, 20))
        $fontEyebrow = New-Object System.Drawing.Font ($fontFamilySans, 12, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("VERSE OF THE DAY · BIBLE", $fontEyebrow, $brushGoldText, ($x + $cardPad + 28), ($curY + 28))
        $brushGoldText.Dispose()
        $fontEyebrow.Dispose()

        $brushDate = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 100, 110, 105))
        $fontDate = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
        $g.DrawString("Today · Daily Rhythm", $fontDate, $brushDate, ($x + $cardPad + 28), ($curY + 60))
        $brushDate.Dispose()
        $fontDate.Dispose()

        $brushVerse = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 24, 32, 28))
        $fontVerse = New-Object System.Drawing.Font ($fontFamilySerif, 18, [System.Drawing.FontStyle]::Regular)
        $verseRect = New-Object System.Drawing.RectangleF (($x + $cardPad + 28), ($curY + 105), ($innerW - 56), ($verseH - 190))
        $verseText = "“Be still, and know that I am God: I will be exalted among the nations, I will be exalted in the earth.”"
        $g.DrawString($verseText, $fontVerse, $brushVerse, $verseRect)
        $fontVerse.Dispose()

        $fontRef = New-Object System.Drawing.Font ($fontFamilySans, 14, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("Psalm 46:10 · WEB", $fontRef, $brushVerse, ($x + $cardPad + 28), ($curY + $verseH - 65))
        $fontRef.Dispose()
        $brushVerse.Dispose()
    }
    elseif ($screen -eq "scripture") {
        # Scripture Tab Header: Faith Tradition Segment
        $segH = 68
        $brushSegBg = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 235, 230, 220))
        Draw-RoundedRect $g $brushSegBg ($x + $cardPad) $curY $innerW $segH 18
        $brushSegBg.Dispose()

        $segW = [int]($innerW / 3)
        $brushActiveSeg = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 14, 35, 25))
        Draw-RoundedRect $g $brushActiveSeg ($x + $cardPad + 4) ($curY + 4) ($segW - 8) ($segH - 8) 14
        $brushActiveSeg.Dispose()

        $fontSeg = New-Object System.Drawing.Font ($fontFamilySans, 12, [System.Drawing.FontStyle]::Bold)
        $brushWhite = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $brushDark  = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 60, 70, 65))
        $g.DrawString("Bible", $fontSeg, $brushWhite, ($x + $cardPad + 45), ($curY + 22))
        $g.DrawString("Torah", $fontSeg, $brushDark, ($x + $cardPad + $segW + 40), ($curY + 22))
        $g.DrawString("Quran", $fontSeg, $brushDark, ($x + $cardPad + ($segW * 2) + 38), ($curY + 22))
        $brushWhite.Dispose()
        $brushDark.Dispose()
        $fontSeg.Dispose()

        $curY += $segH + 24

        # Featured Guide Banner
        $guideH = 110
        $brushGuide = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 240, 247, 242))
        Draw-RoundedRect $g $brushGuide ($x + $cardPad) $curY $innerW $guideH 18
        $brushGuide.Dispose()

        $fontGuideTitle = New-Object System.Drawing.Font ($fontFamilySans, 14, [System.Drawing.FontStyle]::Bold)
        $brushGuideText = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 18, 45, 32))
        $g.DrawString("Explore with Chris", $fontGuideTitle, $brushGuideText, ($x + $cardPad + 24), ($curY + 24))
        $fontGuideTitle.Dispose()

        $fontGuideSub = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
        $brushMuted = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 80, 95, 88))
        $g.DrawString("Begin your walk through Proverbs & the Gospels", $fontGuideSub, $brushMuted, ($x + $cardPad + 24), ($curY + 62))
        $fontGuideSub.Dispose()
        $brushGuideText.Dispose()
        $brushMuted.Dispose()

        $curY += $guideH + 20

        # Continue Reading Card
        $resumeH = 100
        $brushResume = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 255, 255, 255))
        Draw-RoundedRect $g $brushResume ($x + $cardPad) $curY $innerW $resumeH 18
        $brushResume.Dispose()
        $penResume = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(40, 0, 0, 0), 1)
        Draw-RoundedOutline $g $penResume ($x + $cardPad) $curY $innerW $resumeH 18
        $penResume.Dispose()

        $fontResumeTag = New-Object System.Drawing.Font ($fontFamilySans, 10, [System.Drawing.FontStyle]::Bold)
        $brushGold = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 180, 130, 20))
        $g.DrawString("PICK UP WHERE YOU LEFT OFF", $fontResumeTag, $brushGold, ($x + $cardPad + 24), ($curY + 20))
        $fontResumeTag.Dispose()
        $brushGold.Dispose()

        $fontResumeBook = New-Object System.Drawing.Font ($fontFamilySerif, 15, [System.Drawing.FontStyle]::Bold)
        $brushDark = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 28, 24))
        $g.DrawString("John · Chapter 1", $fontResumeBook, $brushDark, ($x + $cardPad + 24), ($curY + 52))
        $fontResumeBook.Dispose()
        $brushDark.Dispose()

        $curY += $resumeH + 20

        # Scripture Books List
        $books = @(
            @{ Title = "Genesis / Bereshit"; Chapters = "50 Chapters"; Lang = "EN · FR · ES" },
            @{ Title = "Psalms / Tehillim"; Chapters = "150 Chapters"; Lang = "Hebrew & Translation" },
            @{ Title = "The Gospel of John"; Chapters = "21 Chapters"; Lang = "World English Bible" },
            @{ Title = "Surah Al-Fatihah"; Chapters = "The Opening"; Lang = "Arabic & Pickthall" }
        )

        foreach ($b in $books) {
            $itemH = 82
            $brushItem = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 250, 248, 244))
            Draw-RoundedRect $g $brushItem ($x + $cardPad) $curY $innerW $itemH 14
            $brushItem.Dispose()

            $fontItemTitle = New-Object System.Drawing.Font ($fontFamilySerif, 14, [System.Drawing.FontStyle]::Bold)
            $brushItemText  = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 25, 35, 30))
            $g.DrawString($b.Title, $fontItemTitle, $brushItemText, ($x + $cardPad + 20), ($curY + 18))
            $fontItemTitle.Dispose()

            $fontItemSub = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
            $brushItemSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 110, 120, 115))
            $g.DrawString("$($b.Chapters) · $($b.Lang)", $fontItemSub, $brushItemSub, ($x + $cardPad + 20), ($curY + 48))
            $fontItemSub.Dispose()
            $brushItemText.Dispose()
            $brushItemSub.Dispose()

            $curY += $itemH + 12
        }
    }
    elseif ($screen -eq "breathe") {
        # Guided Breathing Screen
        $breatheH = [int]($h * 0.76)
        $brushBreatheCard = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 16, 38, 28))
        Draw-RoundedRect $g $brushBreatheCard ($x + $cardPad) $curY $innerW $breatheH 28
        $brushBreatheCard.Dispose()

        # Title
        $fontBreatheHead = New-Object System.Drawing.Font ($fontFamilySans, 16, [System.Drawing.FontStyle]::Bold)
        $brushWhite = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $g.DrawString("Breath of Peace", $fontBreatheHead, $brushWhite, ($x + $cardPad + 30), ($curY + 36))
        $fontBreatheHead.Dispose()

        $fontBreatheSub = New-Object System.Drawing.Font ($fontFamilySans, 12, [System.Drawing.FontStyle]::Regular)
        $brushSage = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 180, 205, 190))
        $g.DrawString("4s Inhale · 4s Hold · 4s Exhale · 4s Rest", $fontBreatheSub, $brushSage, ($x + $cardPad + 30), ($curY + 74))
        $fontBreatheSub.Dispose()
        $brushSage.Dispose()

        # Expanding Breath Circle Center
        $centerX = ($x + $cardPad + ($innerW / 2))
        $centerY = ($curY + [int]($breatheH * 0.44))

        # Outer Ripple
        $penRipple = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(40, 255, 255, 255), 4)
        $g.DrawEllipse($penRipple, ($centerX - 190), ($centerY - 190), 380, 380)
        $penRipple.Dispose()

        $penRipple2 = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(70, 255, 255, 255), 6)
        $g.DrawEllipse($penRipple2, ($centerX - 140), ($centerY - 140), 280, 280)
        $penRipple2.Dispose()

        # Glowing Center Ball
        $brushGlow = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(220, 200, 230, 215))
        $g.FillEllipse($brushGlow, ($centerX - 95), ($centerY - 95), 190, 190)
        $brushGlow.Dispose()

        $fontBreathState = New-Object System.Drawing.Font ($fontFamilySans, 18, [System.Drawing.FontStyle]::Bold)
        $brushDarkText   = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 15, 35, 25))
        $g.DrawString("INHALE", $fontBreathState, $brushDarkText, ($centerX - 48), ($centerY - 16))
        $fontBreathState.Dispose()
        $brushDarkText.Dispose()

        # Timer & Repeat Controls
        $btnW = [int]($innerW * 0.74)
        $btnH = 68
        $btnX = ($x + $cardPad + (($innerW - $btnW) / 2))
        $btnY = ($curY + $breatheH - 120)

        $brushBtn = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 201, 151, 0))
        Draw-RoundedRect $g $brushBtn $btnX $btnY $btnW $btnH 22
        $brushBtn.Dispose()

        $fontBtn = New-Object System.Drawing.Font ($fontFamilySans, 14, [System.Drawing.FontStyle]::Bold)
        $g.DrawString("Begin 2-Minute Rhythm", $fontBtn, $brushWhite, ($btnX + 44), ($btnY + 22))
        $fontBtn.Dispose()
        $brushWhite.Dispose()
    }
    elseif ($screen -eq "journal") {
        # Journal Header
        $headH = 90
        $fontJHead = New-Object System.Drawing.Font ($fontFamilySans, 16, [System.Drawing.FontStyle]::Bold)
        $brushJHead = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 30, 25))
        $g.DrawString("Daily Reflection & Prayers", $fontJHead, $brushJHead, ($x + $cardPad), $curY)
        $fontJHead.Dispose()

        $fontJSub = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
        $brushJSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 100, 115, 108))
        $g.DrawString("Private and secured locally on your device", $fontJSub, $brushJSub, ($x + $cardPad), ($curY + 38))
        $fontJSub.Dispose()
        $brushJHead.Dispose()
        $brushJSub.Dispose()

        $curY += 80

        # New Entry Card
        $entryH = 140
        $brushNewEntry = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 240, 245, 240))
        Draw-RoundedRect $g $brushNewEntry ($x + $cardPad) $curY $innerW $entryH 20
        $brushNewEntry.Dispose()

        $fontPrompt = New-Object System.Drawing.Font ($fontFamilySerif, 13, [System.Drawing.FontStyle]::Italic)
        $brushPrompt = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 70, 90, 80))
        $g.DrawString("“What piece of scripture spoke into your heart today?”", $fontPrompt, $brushPrompt, ($x + $cardPad + 24), ($curY + 24))
        $fontPrompt.Dispose()
        $brushPrompt.Dispose()

        $brushAddBtn = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 18, 42, 30))
        Draw-RoundedRect $g $brushAddBtn ($x + $cardPad + 24) ($curY + 70) 180 44 12
        $brushAddBtn.Dispose()

        $fontAdd = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Bold)
        $brushWhite = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $g.DrawString("+ Write Reflection", $fontAdd, $brushWhite, ($x + $cardPad + 42), ($curY + 82))
        $fontAdd.Dispose()
        $brushWhite.Dispose()

        $curY += $entryH + 24

        # Past Journal Entries
        $entries = @(
            @{ Date = "Yesterday · Peaceful Evening"; Tag = "PRAYER"; Preview = "Thankful for steady breath through the busy workday. Psalm 23 brought calm." },
            @{ Date = "Oct 19 · Morning Stillness"; Tag = "GRATITUDE"; Preview = "Starting early with the Torah reading. Focus on patience with family." },
            @{ Date = "Oct 17 · Recovery Milestone"; Tag = "STRENGTH"; Preview = "Day 42 free and clear. The daily challenge reminder kept me centered." }
        )

        foreach ($e in $entries) {
            $cardH = 110
            $brushE = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 255, 255, 255))
            Draw-RoundedRect $g $brushE ($x + $cardPad) $curY $innerW $cardH 16
            $brushE.Dispose()

            $penE = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(30, 0, 0, 0), 1)
            Draw-RoundedOutline $g $penE ($x + $cardPad) $curY $innerW $cardH 16
            $penE.Dispose()

            $fontTag = New-Object System.Drawing.Font ($fontFamilySans, 10, [System.Drawing.FontStyle]::Bold)
            $brushTag = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 180, 120, 20))
            $g.DrawString($e.Tag, $fontTag, $brushTag, ($x + $cardPad + 20), ($curY + 16))
            $fontTag.Dispose()
            $brushTag.Dispose()

            $fontEDate = New-Object System.Drawing.Font ($fontFamilySans, 10, [System.Drawing.FontStyle]::Regular)
            $brushEDate = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 120, 130, 125))
            $g.DrawString($e.Date, $fontEDate, $brushEDate, ($x + $cardPad + 110), ($curY + 16))
            $fontEDate.Dispose()
            $brushEDate.Dispose()

            $fontEText = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
            $brushEText = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 30, 40, 35))
            $eRect = New-Object System.Drawing.RectangleF (($x + $cardPad + 20), ($curY + 44), ($innerW - 40), 55)
            $g.DrawString($e.Preview, $fontEText, $brushEText, $eRect)
            $fontEText.Dispose()
            $brushEText.Dispose()

            $curY += $cardH + 16
        }
    }
    elseif ($screen -eq "academy") {
        # Academy Guides & Journeys
        $cardW = $innerW
        $guides = @(
            @{ Name = "Chris"; Tradition = "Christian Journey"; Color = [System.Drawing.Color]::FromArgb(255, 230, 240, 235); Accent = [System.Drawing.Color]::FromArgb(255, 20, 60, 40); Lessons = "Joining the Faith · Recovery Walk" },
            @{ Name = "Dovi"; Tradition = "Jewish Scripture"; Color = [System.Drawing.Color]::FromArgb(255, 235, 242, 250); Accent = [System.Drawing.Color]::FromArgb(255, 25, 55, 95); Lessons = "Tanakh Foundations · Daily Mitzvot" },
            @{ Name = "Moe"; Tradition = "Islamic Reflections"; Color = [System.Drawing.Color]::FromArgb(255, 235, 245, 240); Accent = [System.Drawing.Color]::FromArgb(255, 20, 75, 50); Lessons = "Quran Essentials · Inner Peace" }
        )

        foreach ($guide in $guides) {
            $gH = 150
            $brushGCard = New-Object System.Drawing.SolidBrush ($guide.Color)
            Draw-RoundedRect $g $brushGCard ($x + $cardPad) $curY $cardW $gH 20
            $brushGCard.Dispose()

            # Guide Initial Avatar
            $avatarX = ($x + $cardPad + 24)
            $avatarY = ($curY + 28)
            $brushAvatar = New-Object System.Drawing.SolidBrush ($guide.Accent)
            $g.FillEllipse($brushAvatar, $avatarX, $avatarY, 70, 70)
            $brushAvatar.Dispose()

            $fontAvatar = New-Object System.Drawing.Font ($fontFamilySans, 20, [System.Drawing.FontStyle]::Bold)
            $brushWhite  = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
            $g.DrawString($guide.Name.Substring(0,1), $fontAvatar, $brushWhite, ($avatarX + 22), ($avatarY + 14))
            $fontAvatar.Dispose()
            $brushWhite.Dispose()

            # Guide Details
            $fontGName = New-Object System.Drawing.Font ($fontFamilySans, 16, [System.Drawing.FontStyle]::Bold)
            $brushGName = New-Object System.Drawing.SolidBrush ($guide.Accent)
            $g.DrawString("Guide $($guide.Name)", $fontGName, $brushGName, ($avatarX + 90), ($curY + 28))
            $fontGName.Dispose()
            $brushGName.Dispose()

            $fontGTrad = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Bold)
            $brushGTrad = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 120, 130, 125))
            $g.DrawString($guide.Tradition, $fontGTrad, $brushGTrad, ($avatarX + 90), ($curY + 62))
            $fontGTrad.Dispose()
            $brushGTrad.Dispose()

            $fontGLessons = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
            $brushGLessons = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 45, 55, 50))
            $g.DrawString($guide.Lessons, $fontGLessons, $brushGLessons, ($avatarX + 90), ($curY + 92))
            $fontGLessons.Dispose()
            $brushGLessons.Dispose()

            $curY += $gH + 20
        }

        # Certificate Card
        $certH = 110
        $brushCert = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 255, 250, 240))
        Draw-RoundedRect $g $brushCert ($x + $cardPad) $curY $cardW $certH 20
        $brushCert.Dispose()

        $penCert = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(255, 210, 175, 90), 2)
        Draw-RoundedOutline $g $penCert ($x + $cardPad) $curY $cardW $certH 20
        $penCert.Dispose()

        $fontCertTitle = New-Object System.Drawing.Font ($fontFamilySerif, 14, [System.Drawing.FontStyle]::Bold)
        $brushCertGold  = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 170, 120, 20))
        $g.DrawString("Beyond Imagination Certificate", $fontCertTitle, $brushCertGold, ($x + $cardPad + 24), ($curY + 24))
        $fontCertTitle.Dispose()
        $brushCertGold.Dispose()

        $fontCertSub = New-Object System.Drawing.Font ($fontFamilySans, 11, [System.Drawing.FontStyle]::Regular)
        $brushCertMuted = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 90, 100, 95))
        $g.DrawString("Unlock after completing your faith journey and recovery check-ins.", $fontCertSub, $brushCertMuted, ($x + $cardPad + 24), ($curY + 60))
        $fontCertSub.Dispose()
        $brushCertMuted.Dispose()
    }
}

foreach ($dev in $devices) {
    $devDir = Join-Path "$PSScriptRoot\Screenshots" $dev.Name
    if (-not (Test-Path $devDir)) {
        New-Item -ItemType Directory -Path $devDir -Force | Out-Null
    }

    $scale = $dev.Width / 1290.0
    $isPad = $dev.Name.StartsWith("iPad")

    foreach ($shot in $shots) {
        $outFile = Join-Path $devDir "$($shot.Slug).png"
        $bmp = New-Object System.Drawing.Bitmap ($dev.Width, $dev.Height, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
        $g = [System.Drawing.Graphics]::FromImage($bmp)
        $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
        $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit
        $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic

        # Background Gradient: Serene Dark Forest to Sage
        $rectBg = New-Object System.Drawing.Rectangle (0, 0, $dev.Width, $dev.Height)
        $colorTop = [System.Drawing.Color]::FromArgb(255, 12, 28, 20)
        $colorBottom = [System.Drawing.Color]::FromArgb(255, 24, 48, 36)
        $brushBg = New-Object System.Drawing.Drawing2D.LinearGradientBrush ($rectBg, $colorTop, $colorBottom, 90)
        $g.FillRectangle($brushBg, $rectBg)
        $brushBg.Dispose()

        # Accent Glow Circles in background
        $brushGlow1 = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(20, 201, 151, 0))
        $g.FillEllipse($brushGlow1, [int]($dev.Width * 0.5), [int](-$dev.Width * 0.1), [int]($dev.Width * 0.7), [int]($dev.Width * 0.7))
        $brushGlow1.Dispose()

        # Header Eyebrow
        $fontEyebrow = New-Object System.Drawing.Font ("Segoe UI", [int](15 * $scale), [System.Drawing.FontStyle]::Bold)
        $brushGold = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 218, 175, 80))
        $eyebrowY = [int](100 * $scale)
        $g.DrawString($shot.Eyebrow, $fontEyebrow, $brushGold, [int](80 * $scale), $eyebrowY)
        $fontEyebrow.Dispose()
        $brushGold.Dispose()

        # Header Title
        $fontTitle = New-Object System.Drawing.Font ("Georgia", [int](36 * $scale), [System.Drawing.FontStyle]::Bold)
        $brushWhite = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
        $titleRect = New-Object System.Drawing.RectangleF ([int](80 * $scale), ($eyebrowY + [int](36 * $scale)), [int]($dev.Width - (160 * $scale)), [int](140 * $scale))
        $g.DrawString($shot.Title, $fontTitle, $brushWhite, $titleRect)
        $fontTitle.Dispose()

        # Header Subtitle
        $fontSub = New-Object System.Drawing.Font ("Segoe UI", [int](17 * $scale), [System.Drawing.FontStyle]::Regular)
        $brushSub = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(235, 200, 220, 210))
        $subRect = New-Object System.Drawing.RectangleF ([int](80 * $scale), ($eyebrowY + [int](160 * $scale)), [int]($dev.Width - (160 * $scale)), [int](100 * $scale))
        $g.DrawString($shot.Subtitle, $fontSub, $brushSub, $subRect)
        $fontSub.Dispose()
        $brushSub.Dispose()
        $brushWhite.Dispose()

        # Phone Frame Mockup
        $px = $dev.PhoneX
        $py = $dev.PhoneY
        $pw = $dev.PhoneW
        $ph = $dev.PhoneH
        $radius = if ($isPad) { 36 } else { 54 }

        # Bezel Drop Shadow
        $brushShadow = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(90, 0, 0, 0))
        Draw-RoundedRect $g $brushShadow ($px + 10) ($py + 18) $pw $ph ($radius + 4)
        $brushShadow.Dispose()

        # Outer Dark Bezel
        $brushBezel = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 10, 16, 12))
        Draw-RoundedRect $g $brushBezel $px $py $pw $ph $radius
        $brushBezel.Dispose()

        # Inner Screen Canvas
        $screenPad = if ($isPad) { 16 } else { 12 }
        $sx = $px + $screenPad
        $sy = $py + $screenPad
        $sw = $pw - ($screenPad * 2)
        $sh = $ph - ($screenPad * 2)
        $screenRadius = [Math]::Max(12, ($radius - 8))

        $brushScreenBg = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 244, 241, 234))
        Draw-RoundedRect $g $brushScreenBg $sx $sy $sw $sh $screenRadius
        $brushScreenBg.Dispose()

        # Clip Graphics to Phone Screen for safe inner rendering
        $screenPath = New-Object System.Drawing.Drawing2D.GraphicsPath
        $sd = $screenRadius * 2
        $screenPath.AddArc($sx, $sy, $sd, $sd, 180, 90)
        $screenPath.AddArc($sx + $sw - $sd, $sy, $sd, $sd, 270, 90)
        $screenPath.AddArc($sx + $sw - $sd, $sy + $sh - $sd, $sd, $sd, 0, 90)
        $screenPath.AddArc($sx, $sy + $sh - $sd, $sd, $sd, 90, 90)
        $screenPath.CloseFigure()

        $prevClip = $g.Clip
        $g.SetClip($screenPath, [System.Drawing.Drawing2D.CombineMode]::Replace)

        # Dynamic Island / Top Notch on iPhone
        if (-not $isPad) {
            $islandW = 190
            $islandH = 46
            $islandX = $sx + (($sw - $islandW) / 2)
            $islandY = $sy + 14
            $brushIsland = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 0, 0, 0))
            Draw-RoundedRect $g $brushIsland $islandX $islandY $islandW $islandH 22
            $brushIsland.Dispose()
        }

        # Status Bar Time
        $fontStatus = New-Object System.Drawing.Font ("Segoe UI", 11, [System.Drawing.FontStyle]::Bold)
        $brushStatus = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(255, 20, 20, 20))
        $g.DrawString("9:41", $fontStatus, $brushStatus, ($sx + 36), ($sy + 20))
        $fontStatus.Dispose()
        $brushStatus.Dispose()

        # Draw Screen Specific UI Content
        Render-ScreenContent $g $shot.Screen $sx ($sy + 50) $sw ($sh - 50) $isPad

        # Restore Clip
        $g.Clip = $prevClip
        $screenPath.Dispose()

        # Silver Bezel Edge Highlight
        $penBezel = New-Object System.Drawing.Pen ([System.Drawing.Color]::FromArgb(60, 255, 255, 255), 2)
        Draw-RoundedOutline $g $penBezel $px $py $pw $ph $radius
        $penBezel.Dispose()

        $g.Dispose()
        $bmp.Save($outFile, [System.Drawing.Imaging.ImageFormat]::Png)
        $bmp.Dispose()

        Write-Host "Generated: $outFile"
    }
}

Write-Host "All The Day Breath screenshots generated successfully across 7 device profiles!"
