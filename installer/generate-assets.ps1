<#
.SYNOPSIS
  Generates crisp HiDPI brand assets for the PiySchool Community Windows Installer & Launcher:
  - installer/assets/piyschool.ico (multi-size 16..256px PNG-in-ICO)
  - installer/assets/wizard-sidebar.bmp (328x628 HiDPI modern dark hero sidebar)
  - installer/assets/wizard-header.bmp (110x116 HiDPI clean header emblem)
#>
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$AssetsDir = Join-Path $PSScriptRoot 'assets'
New-Item -ItemType Directory -Path $AssetsDir -Force | Out-Null

function New-RoundedRectPath([float]$x, [float]$y, [float]$w, [float]$h, [float]$r) {
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = $r * 2
    $path.AddArc($x, $y, $d, $d, 180, 90)
    $path.AddArc($x + $w - $d, $y, $d, $d, 270, 90)
    $path.AddArc($x + $w - $d, $y + $h - $d, $d, $d, 0, 90)
    $path.AddArc($x, $y + $h - $d, $d, $d, 90, 90)
    $path.CloseFigure()
    return $path
}

function Draw-PiySchoolMark([System.Drawing.Graphics]$g, [float]$x, [float]$y, [float]$size) {
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality

    [float]$pad = $size * 0.04
    [float]$box = $size - ($pad * 2.0)
    [float]$radius = $box * 0.24

    # Squircle background gradient (Indigo 500 -> Indigo 800)
    $rect = [System.Drawing.RectangleF]::new(([float]($x + $pad)), ([float]($y + $pad)), $box, $box)
    $bgPath = New-RoundedRectPath $rect.X $rect.Y $rect.Width $rect.Height $radius
    $grad = [System.Drawing.Drawing2D.LinearGradientBrush]::new(
        [System.Drawing.PointF]::new($rect.Left, $rect.Top),
        [System.Drawing.PointF]::new($rect.Right, $rect.Bottom),
        [System.Drawing.Color]::FromArgb(255, 99, 102, 241),
        [System.Drawing.Color]::FromArgb(255, 49, 46, 129)
    )
    $g.FillPath($grad, $bgPath)
    $grad.Dispose()

    # Subtle top highlight rim
    $rimPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(70, 255, 255, 255), [math]::Max(1.0, $size * 0.02))
    $g.DrawPath($rimPen, $bgPath)
    $rimPen.Dispose()
    $bgPath.Dispose()

    # Vector Graduation Cap (Mortarboard) centered
    $cx = $x + $size * 0.50
    $cy = $y + $size * 0.43

    $whiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
    $softWhiteBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(225, 224, 231, 255))
    $emeraldBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 16, 185, 129))

    # Top diamond of graduation cap
    [System.Drawing.PointF[]]$capPoints = @(
        [System.Drawing.PointF]::new([float]$cx, [float]($cy - $size * 0.19)),
        [System.Drawing.PointF]::new([float]($cx + $size * 0.31), [float]($cy - $size * 0.03)),
        [System.Drawing.PointF]::new([float]$cx, [float]($cy + $size * 0.12)),
        [System.Drawing.PointF]::new([float]($cx - $size * 0.31), [float]($cy - $size * 0.03))
    )
    $g.FillPolygon($whiteBrush, $capPoints)

    # Cap base (curved skull cap underneath)
    $basePath = New-Object System.Drawing.Drawing2D.GraphicsPath
    [float]$bw = $size * 0.36
    [float]$bh = $size * 0.18
    [float]$bx = $cx - ($bw / 2.0)
    [float]$by = $cy + $size * 0.05
    $basePath.AddLine($bx, $by, $bx, [float]($by + $bh * 0.65))
    $basePath.AddBezier(
        $bx, [float]($by + $bh * 0.65),
        [float]($cx - $bw * 0.25), [float]($by + $bh * 1.15),
        [float]($cx + $bw * 0.25), [float]($by + $bh * 1.15),
        [float]($bx + $bw), [float]($by + $bh * 0.65)
    )
    $basePath.AddLine([float]($bx + $bw), [float]($by + $bh * 0.65), [float]($bx + $bw), $by)
    $basePath.AddLine([float]($bx + $bw), $by, $cx, [float]($by + $size * 0.09))
    $basePath.CloseFigure()
    $g.FillPath($softWhiteBrush, $basePath)
    $basePath.Dispose()

    # Emerald tassel hanging on right side
    $tasselPen = [System.Drawing.Pen]::new([System.Drawing.Color]::FromArgb(255, 52, 211, 153), [float][math]::Max(1.4, $size * 0.042))
    $tasselPen.StartCap = [System.Drawing.Drawing2D.LineCap]::Round
    $tasselPen.EndCap = [System.Drawing.Drawing2D.LineCap]::Round
    [float]$tx = $cx + $size * 0.25
    [float]$ty1 = $cy
    [float]$ty2 = $cy + $size * 0.22
    $g.DrawLine($tasselPen, $tx, $ty1, $tx, $ty2)
    $tasselPen.Dispose()

    [float]$dotR = [math]::Max(1.6, $size * 0.052)
    $g.FillEllipse($emeraldBrush, [float]($tx - $dotR), [float]($ty2 - $dotR * 0.4), [float]($dotR * 2.0), [float]($dotR * 2.0))

    $whiteBrush.Dispose()
    $softWhiteBrush.Dispose()
    $emeraldBrush.Dispose()
}

# 1. Build multi-size PNG-in-ICO (16, 24, 32, 48, 64, 128, 256)
$sizes = @(16, 24, 32, 48, 64, 128, 256)
$pngStreams = @()
foreach ($s in $sizes) {
    $bmp = New-Object System.Drawing.Bitmap($s, $s, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.Clear([System.Drawing.Color]::Transparent)
    Draw-PiySchoolMark $g 0 0 $s
    $g.Dispose()

    $ms = New-Object System.IO.MemoryStream
    $bmp.Save($ms, [System.Drawing.Imaging.ImageFormat]::Png)
    $bmp.Dispose()
    $pngStreams += ,@($s, $ms.ToArray())
    $ms.Dispose()
}

$icoPath = Join-Path $AssetsDir 'piyschool.ico'
$fs = New-Object System.IO.FileStream($icoPath, [System.IO.FileMode]::Create)
$bw = New-Object System.IO.BinaryWriter($fs)
# ICONDIR header
$bw.Write([uint16]0) # reserved
$bw.Write([uint16]1) # type: icon
$bw.Write([uint16]$pngStreams.Count)

$offset = 6 + (16 * $pngStreams.Count)
foreach ($entry in $pngStreams) {
    $s = $entry[0]
    $bytes = $entry[1]
    $dim = if ($s -ge 256) { [byte]0 } else { [byte]$s }
    $bw.Write($dim)          # width
    $bw.Write($dim)          # height
    $bw.Write([byte]0)       # color count
    $bw.Write([byte]0)       # reserved
    $bw.Write([uint16]1)     # planes
    $bw.Write([uint16]32)    # bpp
    $bw.Write([uint32]$bytes.Length)
    $bw.Write([uint32]$offset)
    $offset += $bytes.Length
}
foreach ($entry in $pngStreams) {
    $bw.Write($entry[1])
}
$bw.Close()
$fs.Close()
Write-Output "Generated $icoPath"

# 2. Build HiDPI Wizard Sidebar Banner (328x628, 24-bit BMP)
$sw = 328
$sh = 628
$sideBmp = New-Object System.Drawing.Bitmap($sw, $sh, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
$sg = [System.Drawing.Graphics]::FromImage($sideBmp)
$sg.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$sg.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::AntiAliasGridFit

# Deep Slate -> Indigo gradient background
$bgGrad = New-Object System.Drawing.Drawing2D.LinearGradientBrush(
    (New-Object System.Drawing.Point(0, 0)),
    (New-Object System.Drawing.Point($sw, $sh)),
    [System.Drawing.Color]::FromArgb(255, 15, 23, 42),
    [System.Drawing.Color]::FromArgb(255, 49, 46, 129)
)
$sg.FillRectangle($bgGrad, 0, 0, $sw, $sh)
$bgGrad.Dispose()

# Soft decorative glow orbs
$orb1 = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(35, 99, 102, 241))
$sg.FillEllipse($orb1, -90, -70, 280, 280)
$orb1.Dispose()
$orb2 = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(28, 16, 185, 129))
$sg.FillEllipse($orb2, 130, 420, 260, 260)
$orb2.Dispose()

# Subtle dot grid overlay
$dotBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(22, 255, 255, 255))
for ($gx = 24; $gx -lt $sw; $gx += 28) {
    for ($gy = 24; $gy -lt $sh; $gy += 28) {
        $sg.FillEllipse($dotBrush, $gx, $gy, 2.5, 2.5)
    }
}
$dotBrush.Dispose()

# Top brand logo mark
Draw-PiySchoolMark $sg 36 44 82

# Brand Title
$fontTitle = New-Object System.Drawing.Font('Segoe UI', 22, [System.Drawing.FontStyle]::Bold)
$fontSub   = New-Object System.Drawing.Font('Segoe UI', 11, [System.Drawing.FontStyle]::Regular)
$fontBadge = New-Object System.Drawing.Font('Segoe UI', 9, [System.Drawing.FontStyle]::Bold)
$fontFeat  = New-Object System.Drawing.Font('Segoe UI', 9.5, [System.Drawing.FontStyle]::Regular)
$fontFoot  = New-Object System.Drawing.Font('Segoe UI', 8.5, [System.Drawing.FontStyle]::Regular)

$whiteB = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::White)
$mutedB = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 199, 210, 254))
$slateB = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 148, 163, 184))
$emB    = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 52, 211, 153))

$sg.DrawString('PiySchool', $fontTitle, $whiteB, 34, 144)
$sg.DrawString('Community Edition', $fontSub, $mutedB, 36, 186)

# Version pill
$pillPath = New-RoundedRectPath 36 218 118 28 14
$pillBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(45, 16, 185, 129))
$pillPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(140, 52, 211, 153), 1.2)
$sg.FillPath($pillBg, $pillPath)
$sg.DrawPath($pillPen, $pillPath)
$sg.DrawString('v1.0.0  •  FREE', $fontBadge, $emB, 49, 224)
$pillBg.Dispose()
$pillPen.Dispose()
$pillPath.Dispose()

# Divider line
$divPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(50, 255, 255, 255), 1)
$sg.DrawLine($divPen, 36, 276, $sw - 36, 276)
$divPen.Dispose()

# Feature cards list
$features = @(
    @('1-Klik Tanpa Ribet', 'PHP 8.2 & SQLite sudah terpasang'),
    @('Panel Kontrol Modern', 'System Tray, edit port & live log'),
    @('Siap Pakai Sekolah', 'Akademik, E-Rapor, Perpus & Arsip'),
    @('100% Open Source', 'Lisensi resmi GNU AGPL-3.0')
)
$fy = 304
foreach ($feat in $features) {
    $cardP = New-RoundedRectPath 32 $fy ($sw - 64) 56 10
    $cardBg = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(24, 255, 255, 255))
    $cardPen = New-Object System.Drawing.Pen([System.Drawing.Color]::FromArgb(36, 255, 255, 255), 1)
    $sg.FillPath($cardBg, $cardP)
    $sg.DrawPath($cardPen, $cardP)
    $cardBg.Dispose()
    $cardPen.Dispose()
    $cardP.Dispose()

    $sg.FillEllipse($emB, 46, $fy + 16, 8, 8)
    $sg.DrawString($feat[0], $fontBadge, $whiteB, 62, $fy + 10)
    $sg.DrawString($feat[1], $fontFoot, $mutedB, 62, $fy + 30)
    $fy += 68
}

# Footer URL
$sg.DrawString('piyschool.com  •  Open Source', $fontFoot, $slateB, 36, $sh - 34)

$fontTitle.Dispose(); $fontSub.Dispose(); $fontBadge.Dispose(); $fontFeat.Dispose(); $fontFoot.Dispose()
$whiteB.Dispose(); $mutedB.Dispose(); $slateB.Dispose(); $emB.Dispose()
$sg.Dispose()

$sidePath = Join-Path $AssetsDir 'wizard-sidebar.bmp'
$sideBmp.Save($sidePath, [System.Drawing.Imaging.ImageFormat]::Bmp)
$sideBmp.Dispose()
Write-Output "Generated $sidePath"

# 3. Build HiDPI Wizard Header Small Image (110x116, 24-bit BMP)
$hw = 110
$hh = 116
$headBmp = New-Object System.Drawing.Bitmap($hw, $hh, [System.Drawing.Imaging.PixelFormat]::Format24bppRgb)
$hg = [System.Drawing.Graphics]::FromImage($headBmp)
$hg.Clear([System.Drawing.Color]::White)
Draw-PiySchoolMark $hg 11 14 88
$hg.Dispose()

$headPath = Join-Path $AssetsDir 'wizard-header.bmp'
$headBmp.Save($headPath, [System.Drawing.Imaging.ImageFormat]::Bmp)
$headBmp.Dispose()
Write-Output "Generated $headPath"
