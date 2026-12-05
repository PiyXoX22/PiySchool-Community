using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.Drawing.Drawing2D;
using System.Drawing.Text;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Runtime.InteropServices;
using System.Text;
using System.Threading;
using System.Windows.Forms;

namespace PiySchoolLauncher
{
    internal static class NativeMethods
    {
        [DllImport("user32.dll")]
        internal static extern bool SetProcessDPIAware();
    }

    internal static class DrawUtil
    {
        public static GraphicsPath RoundedRect(RectangleF bounds, float radius)
        {
            float d = radius * 2f;
            var path = new GraphicsPath();
            path.AddArc(bounds.X, bounds.Y, d, d, 180, 90);
            path.AddArc(bounds.Right - d, bounds.Y, d, d, 270, 90);
            path.AddArc(bounds.Right - d, bounds.Bottom - d, d, d, 0, 90);
            path.AddArc(bounds.X, bounds.Bottom - d, d, d, 90, 90);
            path.CloseFigure();
            return path;
        }

        public static void DrawBrandMark(Graphics g, float x, float y, float size)
        {
            g.SmoothingMode = SmoothingMode.AntiAlias;
            float pad = size * 0.04f;
            float box = size - pad * 2f;
            float radius = box * 0.24f;
            var rect = new RectangleF(x + pad, y + pad, box, box);

            using (var bgPath = RoundedRect(rect, radius))
            using (var grad = new LinearGradientBrush(
                new PointF(rect.Left, rect.Top),
                new PointF(rect.Right, rect.Bottom),
                Color.FromArgb(99, 102, 241),
                Color.FromArgb(49, 46, 129)))
            using (var rim = new Pen(Color.FromArgb(80, 255, 255, 255), 1.2f))
            {
                g.FillPath(grad, bgPath);
                g.DrawPath(rim, bgPath);
            }

            float cx = x + size * 0.50f;
            float cy = y + size * 0.43f;
            using (var white = new SolidBrush(Color.White))
            using (var soft = new SolidBrush(Color.FromArgb(225, 224, 231, 255)))
            using (var emerald = new SolidBrush(Color.FromArgb(16, 185, 129)))
            using (var tasselPen = new Pen(Color.FromArgb(52, 211, 153), Math.Max(1.6f, size * 0.045f)))
            {
                var cap = new PointF[]
                {
                    new PointF(cx, cy - size * 0.19f),
                    new PointF(cx + size * 0.31f, cy - size * 0.03f),
                    new PointF(cx, cy + size * 0.12f),
                    new PointF(cx - size * 0.31f, cy - size * 0.03f)
                };
                g.FillPolygon(white, cap);

                float bw = size * 0.36f;
                float bh = size * 0.18f;
                float bx = cx - bw / 2f;
                float by = cy + size * 0.05f;
                using (var basePath = new GraphicsPath())
                {
                    basePath.AddLine(bx, by, bx, by + bh * 0.65f);
                    basePath.AddBezier(
                        bx, by + bh * 0.65f,
                        cx - bw * 0.25f, by + bh * 1.15f,
                        cx + bw * 0.25f, by + bh * 1.15f,
                        bx + bw, by + bh * 0.65f);
                    basePath.AddLine(bx + bw, by + bh * 0.65f, bx + bw, by);
                    basePath.AddLine(bx + bw, by, cx, by + size * 0.09f);
                    basePath.CloseFigure();
                    g.FillPath(soft, basePath);
                }

                tasselPen.StartCap = LineCap.Round;
                tasselPen.EndCap = LineCap.Round;
                float tx = cx + size * 0.25f;
                float ty1 = cy;
                float ty2 = cy + size * 0.22f;
                g.DrawLine(tasselPen, tx, ty1, tx, ty2);
                float r = Math.Max(1.8f, size * 0.052f);
                g.FillEllipse(emerald, tx - r, ty2 - r * 0.4f, r * 2f, r * 2f);
            }
        }
    }

    internal class ModernCard : Panel
    {
        public int CornerRadius { get; set; }
        public Color FillColor { get; set; }
        public Color BorderColor { get; set; }

        public ModernCard()
        {
            CornerRadius = 12;
            FillColor = Color.White;
            BorderColor = Color.FromArgb(226, 232, 240);
            DoubleBuffered = true;
            BackColor = Color.Transparent;
        }

        protected override void OnPaint(PaintEventArgs e)
        {
            e.Graphics.SmoothingMode = SmoothingMode.AntiAlias;
            var rect = new RectangleF(0.5f, 0.5f, Width - 2f, Height - 2f);
            using (var path = DrawUtil.RoundedRect(rect, CornerRadius))
            using (var fill = new SolidBrush(FillColor))
            using (var pen = new Pen(BorderColor, 1f))
            {
                e.Graphics.FillPath(fill, path);
                e.Graphics.DrawPath(pen, path);
            }
            base.OnPaint(e);
        }
    }

    internal class ModernButton : Control
    {
        public Color NormalBg { get; set; }
        public Color HoverBg { get; set; }
        public Color PressBg { get; set; }
        public Color NormalFg { get; set; }
        public Color BorderColor { get; set; }
        public int CornerRadius { get; set; }

        private bool _hover;
        private bool _pressed;

        public ModernButton()
        {
            CornerRadius = 8;
            NormalBg = Color.FromArgb(79, 70, 229);
            HoverBg = Color.FromArgb(67, 56, 202);
            PressBg = Color.FromArgb(55, 48, 163);
            NormalFg = Color.White;
            BorderColor = Color.Transparent;
            Cursor = Cursors.Hand;
            Font = new Font("Segoe UI", 9.5f, FontStyle.Bold);
            SetStyle(ControlStyles.AllPaintingInWmPaint | ControlStyles.UserPaint |
                     ControlStyles.OptimizedDoubleBuffer | ControlStyles.SupportsTransparentBackColor, true);
            BackColor = Color.Transparent;
        }

        protected override void OnMouseEnter(EventArgs e) { _hover = true; Invalidate(); base.OnMouseEnter(e); }
        protected override void OnMouseLeave(EventArgs e) { _hover = false; _pressed = false; Invalidate(); base.OnMouseLeave(e); }
        protected override void OnMouseDown(MouseEventArgs e)
        {
            if (e.Button == MouseButtons.Left) { _pressed = true; Invalidate(); }
            base.OnMouseDown(e);
        }
        protected override void OnMouseUp(MouseEventArgs e)
        {
            _pressed = false;
            Invalidate();
            base.OnMouseUp(e);
        }

        protected override void OnPaint(PaintEventArgs e)
        {
            e.Graphics.SmoothingMode = SmoothingMode.AntiAlias;
            e.Graphics.TextRenderingHint = TextRenderingHint.ClearTypeGridFit;

            Color bg = !Enabled
                ? Color.FromArgb(203, 213, 225)
                : (_pressed ? PressBg : (_hover ? HoverBg : NormalBg));
            Color fg = !Enabled ? Color.FromArgb(100, 116, 139) : NormalFg;

            var rect = new RectangleF(0.5f, 0.5f, Width - 2f, Height - 2f);
            using (var path = DrawUtil.RoundedRect(rect, CornerRadius))
            using (var brush = new SolidBrush(bg))
            {
                e.Graphics.FillPath(brush, path);
                if (BorderColor != Color.Transparent)
                {
                    using (var pen = new Pen(BorderColor, 1f))
                        e.Graphics.DrawPath(pen, path);
                }
            }

            TextRenderer.DrawText(
                e.Graphics,
                Text,
                Font,
                new Rectangle(0, 0, Width, Height),
                fg,
                TextFormatFlags.HorizontalCenter | TextFormatFlags.VerticalCenter | TextFormatFlags.EndEllipsis);
        }
    }

    internal class StatusPill : Control
    {
        public Color DotColor { get; set; }
        public Color PillBg { get; set; }
        public Color PillBorder { get; set; }
        public Color PillText { get; set; }

        public StatusPill()
        {
            DotColor = Color.FromArgb(245, 158, 11);
            PillBg = Color.FromArgb(45, 245, 158, 11);
            PillBorder = Color.FromArgb(130, 245, 158, 11);
            PillText = Color.FromArgb(253, 230, 138);
            Font = new Font("Segoe UI", 8.5f, FontStyle.Bold);
            SetStyle(ControlStyles.AllPaintingInWmPaint | ControlStyles.UserPaint |
                     ControlStyles.OptimizedDoubleBuffer | ControlStyles.SupportsTransparentBackColor, true);
            BackColor = Color.Transparent;
        }

        protected override void OnPaint(PaintEventArgs e)
        {
            e.Graphics.SmoothingMode = SmoothingMode.AntiAlias;
            e.Graphics.TextRenderingHint = TextRenderingHint.ClearTypeGridFit;

            var rect = new RectangleF(0.5f, 0.5f, Width - 2f, Height - 2f);
            float r = (Height - 2f) / 2f;
            using (var path = DrawUtil.RoundedRect(rect, r))
            using (var bg = new SolidBrush(PillBg))
            using (var pen = new Pen(PillBorder, 1.1f))
            using (var dot = new SolidBrush(DotColor))
            {
                e.Graphics.FillPath(bg, path);
                e.Graphics.DrawPath(pen, path);
                float dotSize = 8f;
                e.Graphics.FillEllipse(dot, 11f, (Height - dotSize) / 2f, dotSize, dotSize);
            }

            TextRenderer.DrawText(
                e.Graphics,
                Text,
                Font,
                new Rectangle(24, 0, Width - 28, Height),
                PillText,
                TextFormatFlags.Left | TextFormatFlags.VerticalCenter);
        }
    }

    internal static class Program
    {
        private const string MutexName = "Global\\PiySchoolCommunityLauncherMutex";

        [STAThread]
        private static void Main(string[] args)
        {
            try { NativeMethods.SetProcessDPIAware(); } catch { }

            string baseDir = AppDomain.CurrentDomain.BaseDirectory;

            // Support --stop flag (used by Inno Setup Uninstaller)
            if (args.Length > 0 && string.Equals(args[0], "--stop", StringComparison.OrdinalIgnoreCase))
            {
                StopBundledPhpProcesses(baseDir);
                return;
            }

            bool createdNew;
            using (var mutex = new Mutex(true, MutexName, out createdNew))
            {
                if (!createdNew)
                {
                    int port = ReadConfiguredPort(baseDir);
                    OpenBrowser("http://127.0.0.1:" + port + "/login");
                    return;
                }

                Application.EnableVisualStyles();
                Application.SetCompatibleTextRenderingDefault(false);
                Application.Run(new LauncherForm(baseDir));
            }
        }

        internal static int ReadConfiguredPort(string baseDir)
        {
            try
            {
                string iniPath = Path.Combine(baseDir, "piyschool.ini");
                if (File.Exists(iniPath))
                {
                    foreach (string line in File.ReadAllLines(iniPath))
                    {
                        string trimmed = line.Trim();
                        if (trimmed.StartsWith("Port=", StringComparison.OrdinalIgnoreCase))
                        {
                            int parsed;
                            if (int.TryParse(trimmed.Substring(5).Trim(), out parsed) && parsed >= 1024 && parsed <= 65535)
                            {
                                return parsed;
                            }
                        }
                    }
                }
            }
            catch { }
            return 8000;
        }

        internal static void SaveConfiguredPort(string baseDir, int port)
        {
            try
            {
                string iniPath = Path.Combine(baseDir, "piyschool.ini");
                File.WriteAllText(iniPath, "[Server]\r\nPort=" + port + "\r\n", Encoding.UTF8);
            }
            catch { }
        }

        internal static void OpenBrowser(string url)
        {
            try
            {
                Process.Start(new ProcessStartInfo
                {
                    FileName = url,
                    UseShellExecute = true
                });
            }
            catch { }
        }

        internal static void StopBundledPhpProcesses(string baseDir)
        {
            string expectedPhp = Path.Combine(baseDir, "runtime", "php", "php.exe");
            try
            {
                foreach (var proc in Process.GetProcessesByName("php"))
                {
                    try
                    {
                        if (proc.MainModule != null &&
                            string.Equals(proc.MainModule.FileName, expectedPhp, StringComparison.OrdinalIgnoreCase))
                        {
                            proc.Kill();
                            proc.WaitForExit(3000);
                        }
                    }
                    catch { }
                }
            }
            catch { }
        }
    }

    internal sealed class LauncherForm : Form
    {
        private readonly string _baseDir;
        private readonly string _phpExe;
        private readonly string _phpIni;
        private readonly string _appDir;
        private readonly string _publicDir;
        private readonly string _routerScript;

        private Process _phpProcess;
        private int _port = 8000;
        private bool _isExiting;
        private bool _logExpanded;
        private DateTime? _startedAt;
        private readonly object _logLock = new object();
        private readonly Queue<string> _logLines = new Queue<string>();

        private NotifyIcon _trayIcon;
        private Panel _headerPanel;
        private StatusPill _statusPill;
        private Label _lblUptime;
        private LinkLabel _lnkUrl;
        private TextBox _txtPort;
        private ModernButton _btnApplyPort;
        private ModernButton _btnOpenBrowser;
        private ModernButton _btnStartStop;
        private ModernButton _btnRestart;
        private ModernButton _btnOpenFolder;
        private ModernButton _btnToggleLog;
        private Label _lblToast;
        private Panel _logCard;
        private RichTextBox _rtbLog;
        private Label _lblFooterHint;
        private ModernButton _btnExit;

        private System.Windows.Forms.Timer _uptimeTimer;
        private System.Windows.Forms.Timer _toastTimer;

        private const int CompactHeight = 528;
        private const int ExpandedHeight = 742;

        public LauncherForm(string baseDir)
        {
            _baseDir = baseDir;
            _phpExe = Path.Combine(_baseDir, "runtime", "php", "php.exe");
            _phpIni = Path.Combine(_baseDir, "runtime", "php", "php.ini");
            _appDir = Path.Combine(_baseDir, "app");
            _publicDir = Path.Combine(_appDir, "public");
            _routerScript = Path.Combine(_appDir, "server.php");
            _port = Program.ReadConfiguredPort(_baseDir);

            InitializeUi();
            InitializeTray();
            StartServer(true);
        }

        private void InitializeUi()
        {
            Text = "PiySchool Community — Control Center";
            FormBorderStyle = FormBorderStyle.FixedSingle;
            MaximizeBox = false;
            StartPosition = FormStartPosition.CenterScreen;
            ClientSize = new Size(560, CompactHeight);
            BackColor = Color.FromArgb(241, 245, 249);
            Font = new Font("Segoe UI", 9.5f, FontStyle.Regular);
            DoubleBuffered = true;

            try
            {
                Icon = Icon.ExtractAssociatedIcon(Application.ExecutablePath);
            }
            catch { }

            // === 1. HERO HEADER ===
            _headerPanel = new Panel
            {
                Dock = DockStyle.Top,
                Height = 96
            };
            _headerPanel.Paint += HeaderPanel_Paint;

            _statusPill = new StatusPill
            {
                Text = "Memulai...",
                Location = new Point(406, 22),
                Size = new Size(134, 26)
            };
            _headerPanel.Controls.Add(_statusPill);

            _lblUptime = new Label
            {
                Text = "Menyiapkan server...",
                ForeColor = Color.FromArgb(148, 163, 184),
                BackColor = Color.Transparent,
                Font = new Font("Segoe UI", 8.2f, FontStyle.Regular),
                Location = new Point(370, 54),
                Size = new Size(170, 18),
                TextAlign = ContentAlignment.MiddleRight
            };
            _headerPanel.Controls.Add(_lblUptime);
            Controls.Add(_headerPanel);

            // === 2. CARD 1: SERVER & PORT CONFIGURATION ===
            var cardServer = new ModernCard
            {
                Location = new Point(20, 112),
                Size = new Size(520, 118)
            };

            var lblCard1 = new Label
            {
                Text = "SERVER LOKAL & KONFIGURASI PORT",
                Font = new Font("Segoe UI", 7.8f, FontStyle.Bold),
                ForeColor = Color.FromArgb(100, 116, 139),
                Location = new Point(16, 12),
                AutoSize = true
            };
            cardServer.Controls.Add(lblCard1);

            _lnkUrl = new LinkLabel
            {
                Text = "http://127.0.0.1:" + _port + "/login",
                Font = new Font("Segoe UI Semibold", 11.5f, FontStyle.Bold),
                LinkColor = Color.FromArgb(79, 70, 229),
                ActiveLinkColor = Color.FromArgb(55, 48, 163),
                LinkBehavior = LinkBehavior.HoverUnderline,
                Location = new Point(14, 34),
                AutoSize = true
            };
            _lnkUrl.LinkClicked += (s, e) => Program.OpenBrowser(GetPortalUrl());
            cardServer.Controls.Add(_lnkUrl);

            var btnCopyUrl = new ModernButton
            {
                Text = "Salin URL",
                Font = new Font("Segoe UI", 8.2f, FontStyle.Bold),
                NormalBg = Color.FromArgb(241, 245, 249),
                HoverBg = Color.FromArgb(226, 232, 240),
                PressBg = Color.FromArgb(203, 213, 225),
                NormalFg = Color.FromArgb(51, 65, 85),
                BorderColor = Color.FromArgb(203, 213, 225),
                CornerRadius = 6,
                Location = new Point(428, 32),
                Size = new Size(76, 26)
            };
            btnCopyUrl.Click += (s, e) => CopyWithToast(GetPortalUrl(), "URL portal disalin ke clipboard!");
            cardServer.Controls.Add(btnCopyUrl);

            // Port editor row
            var lblPort = new Label
            {
                Text = "Port Server:",
                Font = new Font("Segoe UI", 8.8f, FontStyle.Regular),
                ForeColor = Color.FromArgb(71, 85, 105),
                Location = new Point(16, 75),
                AutoSize = true
            };
            cardServer.Controls.Add(lblPort);

            _txtPort = new TextBox
            {
                Text = _port.ToString(),
                Font = new Font("Consolas", 10f, FontStyle.Bold),
                Location = new Point(92, 71),
                Size = new Size(72, 25),
                MaxLength = 5,
                TextAlign = HorizontalAlignment.Center,
                BorderStyle = BorderStyle.FixedSingle
            };
            cardServer.Controls.Add(_txtPort);

            _btnApplyPort = new ModernButton
            {
                Text = "Terapkan",
                Font = new Font("Segoe UI", 8.3f, FontStyle.Bold),
                NormalBg = Color.FromArgb(15, 23, 42),
                HoverBg = Color.FromArgb(30, 41, 59),
                PressBg = Color.FromArgb(51, 65, 85),
                NormalFg = Color.White,
                CornerRadius = 6,
                Location = new Point(172, 70),
                Size = new Size(76, 26)
            };
            _btnApplyPort.Click += (s, e) => ApplyNewPort();
            cardServer.Controls.Add(_btnApplyPort);

            var lblRuntime = new Label
            {
                Text = "PHP 8.2 NTS  •  Laravel 12  •  SQLite 3",
                Font = new Font("Segoe UI", 8.2f, FontStyle.Regular),
                ForeColor = Color.FromArgb(100, 116, 139),
                Location = new Point(258, 75),
                Size = new Size(246, 18),
                TextAlign = ContentAlignment.MiddleRight
            };
            cardServer.Controls.Add(lblRuntime);
            Controls.Add(cardServer);

            // === 3. CARD 2: QUICK ACTIONS ===
            var cardActions = new ModernCard
            {
                Location = new Point(20, 242),
                Size = new Size(520, 112)
            };

            _btnOpenBrowser = new ModernButton
            {
                Text = "Buka PiySchool di Browser",
                Font = new Font("Segoe UI", 10f, FontStyle.Bold),
                NormalBg = Color.FromArgb(79, 70, 229),
                HoverBg = Color.FromArgb(67, 56, 202),
                PressBg = Color.FromArgb(55, 48, 163),
                NormalFg = Color.White,
                CornerRadius = 8,
                Location = new Point(16, 16),
                Size = new Size(488, 38)
            };
            _btnOpenBrowser.Click += (s, e) => Program.OpenBrowser(GetPortalUrl());
            cardActions.Controls.Add(_btnOpenBrowser);

            _btnStartStop = new ModernButton
            {
                Text = "Hentikan",
                Font = new Font("Segoe UI", 8.8f, FontStyle.Bold),
                NormalBg = Color.White,
                HoverBg = Color.FromArgb(254, 242, 242),
                PressBg = Color.FromArgb(254, 226, 226),
                NormalFg = Color.FromArgb(185, 28, 28),
                BorderColor = Color.FromArgb(252, 165, 165),
                CornerRadius = 7,
                Location = new Point(16, 64),
                Size = new Size(116, 32)
            };
            _btnStartStop.Click += (s, e) =>
            {
                if (IsServerRunning()) StopServer();
                else StartServer(false);
            };
            cardActions.Controls.Add(_btnStartStop);

            _btnRestart = new ModernButton
            {
                Text = "Restart",
                Font = new Font("Segoe UI", 8.8f, FontStyle.Bold),
                NormalBg = Color.White,
                HoverBg = Color.FromArgb(241, 245, 249),
                PressBg = Color.FromArgb(226, 232, 240),
                NormalFg = Color.FromArgb(30, 41, 59),
                BorderColor = Color.FromArgb(203, 213, 225),
                CornerRadius = 7,
                Location = new Point(140, 64),
                Size = new Size(116, 32)
            };
            _btnRestart.Click += (s, e) =>
            {
                StopServer();
                StartServer(false);
            };
            cardActions.Controls.Add(_btnRestart);

            _btnOpenFolder = new ModernButton
            {
                Text = "Folder App",
                Font = new Font("Segoe UI", 8.8f, FontStyle.Bold),
                NormalBg = Color.White,
                HoverBg = Color.FromArgb(241, 245, 249),
                PressBg = Color.FromArgb(226, 232, 240),
                NormalFg = Color.FromArgb(30, 41, 59),
                BorderColor = Color.FromArgb(203, 213, 225),
                CornerRadius = 7,
                Location = new Point(264, 64),
                Size = new Size(116, 32)
            };
            _btnOpenFolder.Click += (s, e) =>
            {
                try { Process.Start("explorer.exe", _appDir); } catch { }
            };
            cardActions.Controls.Add(_btnOpenFolder);

            _btnToggleLog = new ModernButton
            {
                Text = "Live Log ▾",
                Font = new Font("Segoe UI", 8.8f, FontStyle.Bold),
                NormalBg = Color.FromArgb(15, 23, 42),
                HoverBg = Color.FromArgb(30, 41, 59),
                PressBg = Color.FromArgb(51, 65, 85),
                NormalFg = Color.FromArgb(226, 232, 240),
                CornerRadius = 7,
                Location = new Point(388, 64),
                Size = new Size(116, 32)
            };
            _btnToggleLog.Click += (s, e) => ToggleLogDrawer();
            cardActions.Controls.Add(_btnToggleLog);
            Controls.Add(cardActions);

            // === 4. CARD 3: 1-CLICK DEMO ACCOUNTS ===
            var cardDemo = new ModernCard
            {
                Location = new Point(20, 366),
                Size = new Size(520, 108)
            };

            var lblDemoTitle = new Label
            {
                Text = "AKUN DEMO BAWAAN (KLIK UNTUK SALIN EMAIL  •  PASSWORD: password)",
                Font = new Font("Segoe UI", 7.6f, FontStyle.Bold),
                ForeColor = Color.FromArgb(100, 116, 139),
                Location = new Point(16, 12),
                AutoSize = true
            };
            cardDemo.Controls.Add(lblDemoTitle);

            var roles = new[]
            {
                new[] { "Admin", "admin@smanusantara.sch.id" },
                new[] { "Guru", "budi@smanusantara.sch.id" },
                new[] { "Siswa", "siswa@smanusantara.sch.id" },
                new[] { "Orang Tua", "orangtua@smanusantara.sch.id" },
                new[] { "Salin Pass", "password" }
            };

            int rx = 16;
            for (int i = 0; i < roles.Length; i++)
            {
                string roleName = roles[i][0];
                string val = roles[i][1];
                bool isPass = (i == roles.Length - 1);
                var btnRole = new ModernButton
                {
                    Text = roleName,
                    Font = new Font("Segoe UI", 8.4f, FontStyle.Bold),
                    NormalBg = isPass ? Color.FromArgb(236, 253, 245) : Color.FromArgb(238, 242, 255),
                    HoverBg = isPass ? Color.FromArgb(209, 250, 229) : Color.FromArgb(224, 231, 255),
                    PressBg = isPass ? Color.FromArgb(167, 243, 208) : Color.FromArgb(199, 210, 254),
                    NormalFg = isPass ? Color.FromArgb(4, 120, 87) : Color.FromArgb(67, 56, 202),
                    BorderColor = isPass ? Color.FromArgb(110, 231, 183) : Color.FromArgb(199, 210, 254),
                    CornerRadius = 6,
                    Location = new Point(rx, 36),
                    Size = new Size(92, 30)
                };
                btnRole.Click += (s, e) => CopyWithToast(val, isPass
                    ? "Password 'password' disalin ke clipboard!"
                    : roleName + " (" + val + ") disalin!");
                cardDemo.Controls.Add(btnRole);
                rx += 99;
            }

            _lblToast = new Label
            {
                Text = "Sekolah demo: SMA Nusantara Community  •  Semua role siap login",
                Font = new Font("Segoe UI", 8.2f, FontStyle.Regular),
                ForeColor = Color.FromArgb(100, 116, 139),
                Location = new Point(16, 76),
                Size = new Size(488, 20)
            };
            cardDemo.Controls.Add(_lblToast);
            Controls.Add(cardDemo);

            // === 5. COLLAPSIBLE DARK LIVE LOG DRAWER ===
            _logCard = new ModernCard
            {
                Location = new Point(20, 486),
                Size = new Size(520, 202),
                FillColor = Color.FromArgb(11, 17, 32),
                BorderColor = Color.FromArgb(30, 41, 59),
                Visible = false
            };

            var lblLogHeader = new Label
            {
                Text = "LIVE SERVER CONSOLE (PHP 8.2 BUILT-IN SERVER)",
                Font = new Font("Segoe UI", 7.6f, FontStyle.Bold),
                ForeColor = Color.FromArgb(148, 163, 184),
                BackColor = Color.Transparent,
                Location = new Point(14, 10),
                AutoSize = true
            };
            _logCard.Controls.Add(lblLogHeader);

            var btnCopyLog = new ModernButton
            {
                Text = "Salin",
                Font = new Font("Segoe UI", 7.8f, FontStyle.Bold),
                NormalBg = Color.FromArgb(30, 41, 59),
                HoverBg = Color.FromArgb(51, 65, 85),
                PressBg = Color.FromArgb(71, 85, 105),
                NormalFg = Color.FromArgb(226, 232, 240),
                CornerRadius = 5,
                Location = new Point(386, 6),
                Size = new Size(56, 22)
            };
            btnCopyLog.Click += (s, e) => CopyWithToast(_rtbLog.Text, "Log server disalin ke clipboard!");
            _logCard.Controls.Add(btnCopyLog);

            var btnClearLog = new ModernButton
            {
                Text = "Bersihkan",
                Font = new Font("Segoe UI", 7.8f, FontStyle.Bold),
                NormalBg = Color.FromArgb(30, 41, 59),
                HoverBg = Color.FromArgb(51, 65, 85),
                PressBg = Color.FromArgb(71, 85, 105),
                NormalFg = Color.FromArgb(226, 232, 240),
                CornerRadius = 5,
                Location = new Point(448, 6),
                Size = new Size(60, 22)
            };
            btnClearLog.Click += (s, e) =>
            {
                lock (_logLock) { _logLines.Clear(); }
                _rtbLog.Clear();
            };
            _logCard.Controls.Add(btnClearLog);

            _rtbLog = new RichTextBox
            {
                Location = new Point(12, 34),
                Size = new Size(496, 156),
                BackColor = Color.FromArgb(11, 17, 32),
                ForeColor = Color.FromArgb(203, 213, 225),
                BorderStyle = BorderStyle.None,
                Font = new Font("Consolas", 8.5f, FontStyle.Regular),
                ReadOnly = true,
                WordWrap = false,
                ScrollBars = RichTextBoxScrollBars.Vertical
            };
            _logCard.Controls.Add(_rtbLog);
            Controls.Add(_logCard);

            // === 6. FOOTER BAR ===
            _lblFooterHint = new Label
            {
                Text = "Tutup jendela (X) untuk minimize ke System Tray",
                Font = new Font("Segoe UI", 8.2f, FontStyle.Regular),
                ForeColor = Color.FromArgb(100, 116, 139),
                Location = new Point(22, 492),
                AutoSize = true
            };
            Controls.Add(_lblFooterHint);

            _btnExit = new ModernButton
            {
                Text = "Keluar & Hentikan",
                Font = new Font("Segoe UI", 8.4f, FontStyle.Bold),
                NormalBg = Color.Transparent,
                HoverBg = Color.FromArgb(254, 226, 226),
                PressBg = Color.FromArgb(252, 165, 165),
                NormalFg = Color.FromArgb(185, 28, 28),
                BorderColor = Color.FromArgb(252, 165, 165),
                CornerRadius = 6,
                Location = new Point(408, 486),
                Size = new Size(132, 28)
            };
            _btnExit.Click += (s, e) => ExitApplication();
            Controls.Add(_btnExit);

            // Timers
            _uptimeTimer = new System.Windows.Forms.Timer { Interval = 1000 };
            _uptimeTimer.Tick += (s, e) => UpdateUptimeLabel();
            _uptimeTimer.Start();

            _toastTimer = new System.Windows.Forms.Timer { Interval = 3200 };
            _toastTimer.Tick += (s, e) =>
            {
                _toastTimer.Stop();
                _lblToast.ForeColor = Color.FromArgb(100, 116, 139);
                _lblToast.Text = "Sekolah demo: SMA Nusantara Community  •  Semua role siap login";
            };

            FormClosing += LauncherForm_FormClosing;
        }

        private void HeaderPanel_Paint(object sender, PaintEventArgs e)
        {
            var g = e.Graphics;
            g.SmoothingMode = SmoothingMode.AntiAlias;
            g.TextRenderingHint = TextRenderingHint.ClearTypeGridFit;

            using (var grad = new LinearGradientBrush(
                new Point(0, 0),
                new Point(_headerPanel.Width, _headerPanel.Height),
                Color.FromArgb(15, 23, 42),
                Color.FromArgb(49, 46, 129)))
            {
                g.FillRectangle(grad, 0, 0, _headerPanel.Width, _headerPanel.Height);
            }

            // Subtle emerald bottom accent line
            using (var accent = new LinearGradientBrush(
                new Point(0, 0),
                new Point(_headerPanel.Width, 0),
                Color.FromArgb(99, 102, 241),
                Color.FromArgb(16, 185, 129)))
            {
                g.FillRectangle(accent, 0, _headerPanel.Height - 3, _headerPanel.Width, 3);
            }

            DrawUtil.DrawBrandMark(g, 20, 22, 48);

            using (var fTitle = new Font("Segoe UI", 14.5f, FontStyle.Bold))
            using (var fSub = new Font("Segoe UI", 8.8f, FontStyle.Regular))
            using (var white = new SolidBrush(Color.White))
            using (var muted = new SolidBrush(Color.FromArgb(199, 210, 254)))
            {
                g.DrawString("PiySchool Community", fTitle, white, 80, 21);
                g.DrawString("Local Server Control Center  •  v1.0.0", fSub, muted, 82, 50);
            }
        }

        private void ToggleLogDrawer()
        {
            _logExpanded = !_logExpanded;
            _logCard.Visible = _logExpanded;
            _btnToggleLog.Text = _logExpanded ? "Live Log ▴" : "Live Log ▾";
            int footerY = _logExpanded ? 700 : 486;
            _lblFooterHint.Location = new Point(22, footerY + 6);
            _btnExit.Location = new Point(408, footerY);
            ClientSize = new Size(560, _logExpanded ? ExpandedHeight : CompactHeight);
        }

        private void CopyWithToast(string text, string message)
        {
            try
            {
                if (!string.IsNullOrEmpty(text))
                    Clipboard.SetText(text);
                _lblToast.ForeColor = Color.FromArgb(4, 120, 87);
                _lblToast.Text = "✓  " + message;
                _toastTimer.Stop();
                _toastTimer.Start();
            }
            catch { }
        }

        private void ApplyNewPort()
        {
            int newPort;
            if (!int.TryParse(_txtPort.Text.Trim(), out newPort) || newPort < 1024 || newPort > 65535)
            {
                MessageBox.Show(
                    "Masukkan nomor port yang valid antara 1024 sampai 65535.",
                    "Port Tidak Valid",
                    MessageBoxButtons.OK,
                    MessageBoxIcon.Warning);
                _txtPort.Text = _port.ToString();
                return;
            }

            if (newPort == _port && IsServerRunning())
            {
                CopyWithToast(GetPortalUrl(), "Port " + _port + " sudah aktif.");
                return;
            }

            AppendLog("Mengubah port server ke " + newPort + "...");
            _port = newPort;
            Program.SaveConfiguredPort(_baseDir, _port);
            StopServer();
            StartServer(false);
            CopyWithToast(GetPortalUrl(), "Port diubah ke " + _port + " dan server dimulai ulang!");
        }

        private void InitializeTray()
        {
            var menu = new ContextMenuStrip();
            menu.Items.Add("Buka PiySchool di Browser", null, (s, e) => Program.OpenBrowser(GetPortalUrl()));
            menu.Items.Add("Tampilkan Control Center", null, (s, e) => ShowWindow());
            menu.Items.Add(new ToolStripSeparator());
            menu.Items.Add("Restart Server", null, (s, e) => { StopServer(); StartServer(false); });
            menu.Items.Add("Keluar & Hentikan Server", null, (s, e) => ExitApplication());

            _trayIcon = new NotifyIcon
            {
                Text = "PiySchool Community (Port " + _port + ")",
                Icon = Icon ?? SystemIcons.Application,
                ContextMenuStrip = menu,
                Visible = true
            };
            _trayIcon.DoubleClick += (s, e) => ShowWindow();
        }

        private void ShowWindow()
        {
            Show();
            WindowState = FormWindowState.Normal;
            Activate();
        }

        private string GetPortalUrl()
        {
            return "http://127.0.0.1:" + _port + "/login";
        }

        private bool IsServerRunning()
        {
            return _phpProcess != null && !_phpProcess.HasExited;
        }

        private int FindAvailablePort(int preferred)
        {
            for (int p = preferred; p < preferred + 25; p++)
            {
                try
                {
                    var listener = new TcpListener(IPAddress.Loopback, p);
                    listener.Start();
                    listener.Stop();
                    return p;
                }
                catch { }
            }
            return preferred;
        }

        private void StartServer(bool openBrowserOnReady)
        {
            if (IsServerRunning())
            {
                if (openBrowserOnReady) Program.OpenBrowser(GetPortalUrl());
                return;
            }

            if (!File.Exists(_phpExe) || !File.Exists(_routerScript))
            {
                SetStatusError("Runtime PHP tidak ditemukan");
                AppendLog("ERROR: File php.exe atau server.php tidak ditemukan.");
                return;
            }

            int chosenPort = FindAvailablePort(_port);
            if (chosenPort != _port)
            {
                AppendLog("Port " + _port + " sedang dipakai, beralih otomatis ke port " + chosenPort + ".");
                _port = chosenPort;
            }

            _txtPort.Text = _port.ToString();
            _lnkUrl.Text = GetPortalUrl();
            if (_trayIcon != null) _trayIcon.Text = "PiySchool Community (Port " + _port + ")";

            SetStatusStarting();
            AppendLog("Menjalankan PHP 8.2 server di http://127.0.0.1:" + _port + " ...");

            var psi = new ProcessStartInfo
            {
                FileName = _phpExe,
                Arguments = string.Format("-c \"{0}\" -S 127.0.0.1:{1} -t \"{2}\" \"{3}\"",
                    _phpIni, _port, _publicDir, _routerScript),
                WorkingDirectory = _appDir,
                UseShellExecute = false,
                CreateNoWindow = true,
                RedirectStandardOutput = true,
                RedirectStandardError = true,
                StandardOutputEncoding = Encoding.UTF8,
                StandardErrorEncoding = Encoding.UTF8
            };

            try
            {
                _phpProcess = new Process { StartInfo = psi, EnableRaisingEvents = true };
                _phpProcess.OutputDataReceived += (s, ev) => { if (!string.IsNullOrEmpty(ev.Data)) AppendLog(ev.Data); };
                _phpProcess.ErrorDataReceived += (s, ev) => { if (!string.IsNullOrEmpty(ev.Data)) AppendLog(ev.Data); };
                _phpProcess.Exited += (s, ev) =>
                {
                    if (!IsDisposed && IsHandleCreated)
                    {
                        BeginInvoke((Action)(() =>
                        {
                            _startedAt = null;
                            SetStatusStopped();
                            AppendLog("Proses PHP server berhenti.");
                        }));
                    }
                };
                _phpProcess.Start();
                _phpProcess.BeginOutputReadLine();
                _phpProcess.BeginErrorReadLine();
            }
            catch (Exception ex)
            {
                SetStatusError("Gagal memulai server");
                AppendLog("ERROR: " + ex.Message);
                return;
            }

            ThreadPool.QueueUserWorkItem(_ =>
            {
                bool ready = false;
                for (int i = 0; i < 40; i++)
                {
                    Thread.Sleep(250);
                    if (_phpProcess == null || _phpProcess.HasExited) break;
                    try
                    {
                        using (var client = new TcpClient())
                        {
                            client.Connect(IPAddress.Loopback, _port);
                            ready = true;
                            break;
                        }
                    }
                    catch { }
                }

                if (!IsDisposed && IsHandleCreated)
                {
                    BeginInvoke((Action)(() =>
                    {
                        if (ready && IsServerRunning())
                        {
                            _startedAt = DateTime.Now;
                            SetStatusRunning();
                            AppendLog("Server aktif dan siap menerima koneksi di " + GetPortalUrl());
                            if (openBrowserOnReady)
                            {
                                Program.OpenBrowser(GetPortalUrl());
                            }
                        }
                        else if (!IsServerRunning())
                        {
                            SetStatusError("Server berhenti tak terduga");
                        }
                    }));
                }
            });
        }

        private void StopServer()
        {
            _startedAt = null;
            try
            {
                if (_phpProcess != null && !_phpProcess.HasExited)
                {
                    _phpProcess.Kill();
                    _phpProcess.WaitForExit(3000);
                }
            }
            catch { }
            finally
            {
                if (_phpProcess != null)
                {
                    _phpProcess.Dispose();
                    _phpProcess = null;
                }
            }
            SetStatusStopped();
        }

        private void SetStatusStarting()
        {
            _statusPill.Text = "Memulai...";
            _statusPill.DotColor = Color.FromArgb(245, 158, 11);
            _statusPill.PillBg = Color.FromArgb(45, 245, 158, 11);
            _statusPill.PillBorder = Color.FromArgb(140, 245, 158, 11);
            _statusPill.PillText = Color.FromArgb(253, 230, 138);
            _statusPill.Invalidate();
            _lblUptime.Text = "Menghubungkan port " + _port + "...";
            _btnOpenBrowser.Enabled = false;
            _btnStartStop.Text = "Hentikan";
        }

        private void SetStatusRunning()
        {
            _statusPill.Text = "Server Aktif";
            _statusPill.DotColor = Color.FromArgb(16, 185, 129);
            _statusPill.PillBg = Color.FromArgb(45, 16, 185, 129);
            _statusPill.PillBorder = Color.FromArgb(140, 52, 211, 153);
            _statusPill.PillText = Color.FromArgb(167, 243, 208);
            _statusPill.Invalidate();
            _btnOpenBrowser.Enabled = true;
            _btnStartStop.Text = "Hentikan";
            _btnStartStop.NormalFg = Color.FromArgb(185, 28, 28);
            _btnStartStop.BorderColor = Color.FromArgb(252, 165, 165);
            _btnStartStop.Invalidate();
            UpdateUptimeLabel();
        }

        private void SetStatusStopped()
        {
            _statusPill.Text = "Berhenti";
            _statusPill.DotColor = Color.FromArgb(239, 68, 68);
            _statusPill.PillBg = Color.FromArgb(45, 239, 68, 68);
            _statusPill.PillBorder = Color.FromArgb(140, 248, 113, 113);
            _statusPill.PillText = Color.FromArgb(254, 202, 202);
            _statusPill.Invalidate();
            _lblUptime.Text = "Server tidak aktif";
            _btnOpenBrowser.Enabled = false;
            _btnStartStop.Text = "Jalankan";
            _btnStartStop.NormalFg = Color.FromArgb(4, 120, 87);
            _btnStartStop.BorderColor = Color.FromArgb(110, 231, 183);
            _btnStartStop.Invalidate();
        }

        private void SetStatusError(string reason)
        {
            SetStatusStopped();
            _lblUptime.Text = reason;
        }

        private void UpdateUptimeLabel()
        {
            if (_startedAt.HasValue && IsServerRunning())
            {
                var span = DateTime.Now - _startedAt.Value;
                _lblUptime.Text = string.Format("Aktif: {0:D2}:{1:D2}:{2:D2}  •  Port {3}",
                    (int)span.TotalHours, span.Minutes, span.Seconds, _port);
            }
        }

        private void AppendLog(string message)
        {
            string entry = string.Format("[{0:HH:mm:ss}] {1}", DateTime.Now, message);
            lock (_logLock)
            {
                _logLines.Enqueue(entry);
                while (_logLines.Count > 350) _logLines.Dequeue();
            }

            if (!IsDisposed && IsHandleCreated)
            {
                BeginInvoke((Action)(() =>
                {
                    if (_rtbLog.Lines.Length > 350)
                    {
                        lock (_logLock)
                        {
                            _rtbLog.Text = string.Join(Environment.NewLine, _logLines.ToArray());
                        }
                    }
                    else
                    {
                        if (_rtbLog.TextLength > 0) _rtbLog.AppendText(Environment.NewLine);
                        _rtbLog.AppendText(entry);
                    }
                    _rtbLog.SelectionStart = _rtbLog.TextLength;
                    _rtbLog.ScrollToCaret();
                }));
            }
        }

        private void LauncherForm_FormClosing(object sender, FormClosingEventArgs e)
        {
            if (!_isExiting && e.CloseReason == CloseReason.UserClosing)
            {
                e.Cancel = true;
                Hide();
                _trayIcon.ShowBalloonTip(
                    2200,
                    "PiySchool Community Aktif",
                    "Server tetap berjalan di latar belakang pada port " + _port + ". Klik ganda ikon tray untuk membuka Control Center.",
                    ToolTipIcon.Info);
            }
            else
            {
                StopServer();
                if (_trayIcon != null) _trayIcon.Visible = false;
            }
        }

        private void ExitApplication()
        {
            _isExiting = true;
            StopServer();
            if (_trayIcon != null)
            {
                _trayIcon.Visible = false;
                _trayIcon.Dispose();
            }
            Application.Exit();
        }
    }
}
