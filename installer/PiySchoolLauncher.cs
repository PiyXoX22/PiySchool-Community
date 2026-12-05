using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Net;
using System.Net.Sockets;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;

namespace PiySchoolLauncher
{
    internal static class Program
    {
        private const string MutexName = "Local\\PiySchoolCommunityLauncher_v1";

        [STAThread]
        private static void Main(string[] args)
        {
            string baseDir = AppDomain.CurrentDomain.BaseDirectory;

            // Support silent shutdown invoked by installer/uninstaller: PiySchool.exe --stop
            if (args != null && args.Length > 0 && string.Equals(args[0], "--stop", StringComparison.OrdinalIgnoreCase))
            {
                StopBundledProcesses(baseDir);
                return;
            }

            bool createdNew;
            using (var mutex = new Mutex(true, MutexName, out createdNew))
            {
                if (!createdNew)
                {
                    // Already running: simply open the active URL in browser
                    int activePort = ReadConfiguredPort(baseDir);
                    OpenBrowser("http://127.0.0.1:" + activePort + "/login");
                    return;
                }

                Application.EnableVisualStyles();
                Application.SetCompatibleTextRenderingDefault(false);
                Application.Run(new MainForm(baseDir));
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
            catch
            {
                // Fall back to default port
            }
            return 8000;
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
            catch
            {
                // Ignore browser launch errors
            }
        }

        internal static void StopBundledProcesses(string baseDir)
        {
            string normalizedPhp = Path.GetFullPath(Path.Combine(baseDir, "runtime", "php", "php.exe"));
            string normalizedSelf = Path.GetFullPath(Path.Combine(baseDir, "PiySchool.exe"));
            int myPid = Process.GetCurrentProcess().Id;

            foreach (Process p in Process.GetProcessesByName("php"))
            {
                try
                {
                    if (p.MainModule != null &&
                        string.Equals(Path.GetFullPath(p.MainModule.FileName), normalizedPhp, StringComparison.OrdinalIgnoreCase))
                    {
                        p.Kill();
                        p.WaitForExit(3000);
                    }
                }
                catch { }
            }

            foreach (Process p in Process.GetProcessesByName("PiySchool"))
            {
                try
                {
                    if (p.Id != myPid && p.MainModule != null &&
                        string.Equals(Path.GetFullPath(p.MainModule.FileName), normalizedSelf, StringComparison.OrdinalIgnoreCase))
                    {
                        p.Kill();
                        p.WaitForExit(3000);
                    }
                }
                catch { }
            }
        }
    }

    internal sealed class MainForm : Form
    {
        private readonly string _baseDir;
        private readonly string _appDir;
        private readonly string _phpExe;
        private readonly string _phpIni;

        private Process _serverProcess;
        private int _port;
        private bool _isExiting;
        private bool _trayHintShown;

        private readonly Label _lblStatus;
        private readonly Label _lblUrl;
        private readonly Button _btnOpenBrowser;
        private readonly Button _btnToggleServer;
        private readonly Button _btnRestart;
        private readonly Button _btnOpenFolder;
        private readonly Button _btnCopyEmail;
        private readonly Button _btnExit;
        private readonly NotifyIcon _trayIcon;

        public MainForm(string baseDir)
        {
            _baseDir = baseDir;
            _appDir = Path.Combine(baseDir, "app");
            _phpExe = Path.Combine(baseDir, "runtime", "php", "php.exe");
            _phpIni = Path.Combine(baseDir, "runtime", "php", "php.ini");
            _port = Program.ReadConfiguredPort(baseDir);

            Text = "PiySchool Community Edition v1.0";
            ClientSize = new Size(460, 355);
            FormBorderStyle = FormBorderStyle.FixedSingle;
            MaximizeBox = false;
            StartPosition = FormStartPosition.CenterScreen;
            BackColor = Color.FromArgb(248, 250, 252);
            Font = new Font("Segoe UI", 9.5f, FontStyle.Regular);

            try
            {
                string icoPath = Path.Combine(_appDir, "public", "favicon.ico");
                if (File.Exists(icoPath))
                {
                    Icon = new Icon(icoPath);
                }
            }
            catch { }

            // Header Banner
            var header = new Panel
            {
                Dock = DockStyle.Top,
                Height = 76,
                BackColor = Color.FromArgb(30, 58, 138)
            };

            var lblTitle = new Label
            {
                Text = "PiySchool Community Edition",
                ForeColor = Color.White,
                Font = new Font("Segoe UI", 14f, FontStyle.Bold),
                AutoSize = true,
                Location = new Point(20, 14)
            };

            var lblSub = new Label
            {
                Text = "Sistem Informasi Manajemen Sekolah • Open Source (AGPL-3.0)",
                ForeColor = Color.FromArgb(191, 219, 254),
                Font = new Font("Segoe UI", 8.5f, FontStyle.Regular),
                AutoSize = true,
                Location = new Point(21, 44)
            };

            header.Controls.Add(lblTitle);
            header.Controls.Add(lblSub);
            Controls.Add(header);

            // Status Card
            var statusCard = new Panel
            {
                Location = new Point(20, 92),
                Size = new Size(420, 68),
                BackColor = Color.White,
                BorderStyle = BorderStyle.FixedSingle
            };

            _lblStatus = new Label
            {
                Text = "● Menyalakan server lokal...",
                ForeColor = Color.FromArgb(217, 119, 6),
                Font = new Font("Segoe UI", 10f, FontStyle.Bold),
                AutoSize = true,
                Location = new Point(14, 12)
            };

            _lblUrl = new Label
            {
                Text = "http://127.0.0.1:" + _port + "/login",
                ForeColor = Color.FromArgb(71, 85, 105),
                Font = new Font("Consolas", 9.5f, FontStyle.Regular),
                AutoSize = true,
                Location = new Point(16, 37)
            };

            statusCard.Controls.Add(_lblStatus);
            statusCard.Controls.Add(_lblUrl);
            Controls.Add(statusCard);

            // Primary Open Browser Button
            _btnOpenBrowser = new Button
            {
                Text = "Buka PiySchool di Browser",
                Location = new Point(20, 172),
                Size = new Size(420, 40),
                BackColor = Color.FromArgb(37, 99, 235),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 10f, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
            _btnOpenBrowser.FlatAppearance.BorderSize = 0;
            _btnOpenBrowser.Click += (s, e) => OpenLoginPage();
            Controls.Add(_btnOpenBrowser);

            // Control Row
            _btnToggleServer = new Button
            {
                Text = "Hentikan Server",
                Location = new Point(20, 222),
                Size = new Size(134, 32),
                BackColor = Color.White,
                ForeColor = Color.FromArgb(30, 41, 59),
                FlatStyle = FlatStyle.Flat,
                Cursor = Cursors.Hand
            };
            _btnToggleServer.FlatAppearance.BorderColor = Color.FromArgb(203, 213, 225);
            _btnToggleServer.Click += (s, e) => ToggleServer();
            Controls.Add(_btnToggleServer);

            _btnRestart = new Button
            {
                Text = "Restart Server",
                Location = new Point(163, 222),
                Size = new Size(134, 32),
                BackColor = Color.White,
                ForeColor = Color.FromArgb(30, 41, 59),
                FlatStyle = FlatStyle.Flat,
                Cursor = Cursors.Hand
            };
            _btnRestart.FlatAppearance.BorderColor = Color.FromArgb(203, 213, 225);
            _btnRestart.Click += (s, e) => RestartServer();
            Controls.Add(_btnRestart);

            _btnOpenFolder = new Button
            {
                Text = "Folder Instalasi",
                Location = new Point(306, 222),
                Size = new Size(134, 32),
                BackColor = Color.White,
                ForeColor = Color.FromArgb(30, 41, 59),
                FlatStyle = FlatStyle.Flat,
                Cursor = Cursors.Hand
            };
            _btnOpenFolder.FlatAppearance.BorderColor = Color.FromArgb(203, 213, 225);
            _btnOpenFolder.Click += (s, e) =>
            {
                try { Process.Start("explorer.exe", _baseDir); } catch { }
            };
            Controls.Add(_btnOpenFolder);

            // Demo Account Info Card
            var infoCard = new Panel
            {
                Location = new Point(20, 266),
                Size = new Size(420, 44),
                BackColor = Color.FromArgb(239, 246, 255),
                BorderStyle = BorderStyle.FixedSingle
            };

            var lblDemo = new Label
            {
                Text = "Login Demo: kepsek@nusantara.sch.id  |  Sandi: password",
                ForeColor = Color.FromArgb(30, 64, 175),
                Font = new Font("Segoe UI", 8.5f, FontStyle.Bold),
                AutoSize = true,
                Location = new Point(10, 14)
            };

            _btnCopyEmail = new Button
            {
                Text = "Salin",
                Location = new Point(358, 9),
                Size = new Size(52, 24),
                BackColor = Color.FromArgb(37, 99, 235),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8f, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
            _btnCopyEmail.FlatAppearance.BorderSize = 0;
            _btnCopyEmail.Click += (s, e) =>
            {
                try
                {
                    Clipboard.SetText("kepsek@nusantara.sch.id");
                    _btnCopyEmail.Text = "OK!";
                }
                catch { }
            };

            infoCard.Controls.Add(lblDemo);
            infoCard.Controls.Add(_btnCopyEmail);
            Controls.Add(infoCard);

            // Exit Button
            _btnExit = new Button
            {
                Text = "Keluar & Hentikan Server",
                Location = new Point(280, 318),
                Size = new Size(160, 28),
                BackColor = Color.FromArgb(225, 29, 72),
                ForeColor = Color.White,
                FlatStyle = FlatStyle.Flat,
                Font = new Font("Segoe UI", 8.5f, FontStyle.Bold),
                Cursor = Cursors.Hand
            };
            _btnExit.FlatAppearance.BorderSize = 0;
            _btnExit.Click += (s, e) => ExitApplication();
            Controls.Add(_btnExit);

            // System Tray Icon
            var trayMenu = new ContextMenuStrip();
            trayMenu.Items.Add("Buka PiySchool di Browser", null, (s, e) => OpenLoginPage());
            trayMenu.Items.Add("Tampilkan Panel Kontrol", null, (s, e) => RestoreWindow());
            trayMenu.Items.Add("Restart Server", null, (s, e) => RestartServer());
            trayMenu.Items.Add(new ToolStripSeparator());
            trayMenu.Items.Add("Keluar & Hentikan Server", null, (s, e) => ExitApplication());

            _trayIcon = new NotifyIcon
            {
                Icon = Icon ?? SystemIcons.Application,
                Text = "PiySchool Community Edition",
                ContextMenuStrip = trayMenu,
                Visible = true
            };
            _trayIcon.DoubleClick += (s, e) => RestoreWindow();

            FormClosing += OnFormClosing;
            Shown += (s, e) => StartServerAsync(true);
        }

        private void RestoreWindow()
        {
            Show();
            WindowState = FormWindowState.Normal;
            Activate();
        }

        private void OnFormClosing(object sender, FormClosingEventArgs e)
        {
            if (!_isExiting && e.CloseReason == CloseReason.UserClosing)
            {
                e.Cancel = true;
                Hide();
                if (!_trayHintShown)
                {
                    _trayHintShown = true;
                    _trayIcon.ShowBalloonTip(
                        2500,
                        "PiySchool Community",
                        "Server tetap berjalan di latar belakang. Klik kanan ikon di taskbar untuk keluar.",
                        ToolTipIcon.Info
                    );
                }
                return;
            }

            StopServer();
            _trayIcon.Visible = false;
            _trayIcon.Dispose();
        }

        private void ExitApplication()
        {
            _isExiting = true;
            StopServer();
            _trayIcon.Visible = false;
            Application.Exit();
        }

        private void OpenLoginPage()
        {
            Program.OpenBrowser("http://127.0.0.1:" + _port + "/login");
        }

        private void ToggleServer()
        {
            if (IsServerRunning())
            {
                StopServer();
                UpdateStatus(false, "● Server dihentikan");
            }
            else
            {
                StartServerAsync(false);
            }
        }

        private void RestartServer()
        {
            StopServer();
            StartServerAsync(false);
        }

        private bool IsServerRunning()
        {
            return _serverProcess != null && !_serverProcess.HasExited;
        }

        private static bool IsPortInUse(int port)
        {
            try
            {
                using (var client = new TcpClient())
                {
                    var result = client.BeginConnect(IPAddress.Loopback, port, null, null);
                    bool connected = result.AsyncWaitHandle.WaitOne(150);
                    if (connected)
                    {
                        client.EndConnect(result);
                        return true;
                    }
                    return false;
                }
            }
            catch
            {
                return false;
            }
        }

        private int FindAvailablePort(int preferred)
        {
            for (int p = preferred; p <= Math.Min(preferred + 50, 65535); p++)
            {
                if (!IsPortInUse(p))
                {
                    return p;
                }
            }
            return preferred;
        }

        private void StartServerAsync(bool openBrowserWhenReady)
        {
            if (IsServerRunning())
            {
                if (openBrowserWhenReady) OpenLoginPage();
                return;
            }

            if (!File.Exists(_phpExe))
            {
                UpdateStatus(false, "● Error: runtime PHP tidak ditemukan");
                MessageBox.Show("Runtime PHP tidak ditemukan di:\n" + _phpExe, "PiySchool Community", MessageBoxButtons.OK, MessageBoxIcon.Error);
                return;
            }

            _port = FindAvailablePort(Program.ReadConfiguredPort(_baseDir));
            _lblUrl.Text = "http://127.0.0.1:" + _port + "/login";
            UpdateStatus(false, "● Menyalakan server lokal...");

            Task.Run(() =>
            {
                try
                {
                    var psi = new ProcessStartInfo
                    {
                        FileName = _phpExe,
                        Arguments = string.Format("-c \"{0}\" -S 127.0.0.1:{1} -t public server.php", _phpIni, _port),
                        WorkingDirectory = _appDir,
                        UseShellExecute = false,
                        CreateNoWindow = true,
                        WindowStyle = ProcessWindowStyle.Hidden
                    };

                    _serverProcess = Process.Start(psi);

                    bool ready = false;
                    for (int i = 0; i < 40; i++)
                    {
                        if (_serverProcess == null || _serverProcess.HasExited)
                        {
                            break;
                        }
                        if (IsPortInUse(_port))
                        {
                            ready = true;
                            break;
                        }
                        Thread.Sleep(200);
                    }

                    BeginInvoke((Action)(() =>
                    {
                        if (ready)
                        {
                            UpdateStatus(true, "● Server Aktif (Port " + _port + ")");
                            if (openBrowserWhenReady)
                            {
                                OpenLoginPage();
                            }
                        }
                        else
                        {
                            UpdateStatus(false, "● Gagal menyalakan server");
                        }
                    }));
                }
                catch (Exception ex)
                {
                    BeginInvoke((Action)(() =>
                    {
                        UpdateStatus(false, "● Gagal: " + ex.Message);
                    }));
                }
            });
        }

        private void StopServer()
        {
            try
            {
                if (_serverProcess != null && !_serverProcess.HasExited)
                {
                    _serverProcess.Kill();
                    _serverProcess.WaitForExit(3000);
                }
            }
            catch { }
            finally
            {
                _serverProcess = null;
            }
        }

        private void UpdateStatus(bool running, string message)
        {
            _lblStatus.Text = message;
            _lblStatus.ForeColor = running
                ? Color.FromArgb(5, 150, 105)
                : (message.Contains("Menyalakan") ? Color.FromArgb(217, 119, 6) : Color.FromArgb(220, 38, 38));
            _btnToggleServer.Text = running ? "Hentikan Server" : "Jalankan Server";
            _btnOpenBrowser.Enabled = running;
        }
    }
}

