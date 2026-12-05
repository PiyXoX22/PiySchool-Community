; Inno Setup Script for PiySchool Community Edition v1.0.0
; Modern Odoo-Community-style 1-click self-contained Windows Installer (PHP 8.2 + Laravel 12 + SQLite)

#define MyAppName "PiySchool Community"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "PiySchool Open Source"
#define MyAppURL "https://piyschool.com"
#define MyAppExeName "PiySchool.exe"

#ifndef StageDir
  #define StageDir "staging"
#endif
#ifndef OutputDirPath
  #define OutputDirPath "dist"
#endif
#ifndef AssetsDir
  #define AssetsDir "assets"
#endif

[Setup]
AppId={{8D6B4F92-21A4-4F6B-9E1C-7A3D8210C001}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppName} v{#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL=https://github.com/PiyXoX22/PiySchool-Community/issues
AppUpdatesURL=https://github.com/PiyXoX22/PiySchool-Community/releases
DefaultDirName={localappdata}\PiySchool Community
DefaultGroupName={#MyAppName}
AllowNoIcons=yes
LicenseFile={#StageDir}\app\LICENSE
OutputDir={#OutputDirPath}
OutputBaseFilename=PiySchool-Community-Setup-v{#MyAppVersion}
SetupIconFile={#AssetsDir}\piyschool.ico
UninstallDisplayIcon={app}\{#MyAppExeName}
WizardImageFile={#AssetsDir}\wizard-sidebar.bmp
WizardSmallImageFile={#AssetsDir}\wizard-header.bmp
WizardImageStretch=yes
WizardStyle=modern
DisableWelcomePage=no
DisableProgramGroupPage=yes
Compression=lzma2/normal
SolidCompression=yes
PrivilegesRequired=lowest
PrivilegesRequiredOverridesAllowed=dialog
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Messages]
WelcomeLabel1=Selamat Datang di Installer [name]
WelcomeLabel2=Wizard ini akan memasang [name/ver] lengkap dengan runtime PHP 8.2 portabel, database SQLite siap pakai, dan Panel Kontrol modern di komputer Anda.%n%nAnda tidak perlu menginstal XAMPP, Laragon, atau Composer.%n%nKlik Next untuk melanjutkan instalasi.
FinishedHeadingLabel=Pemasangan [name] Selesai!
FinishedLabel=PiySchool Community Edition berhasil terpasang dan siap digunakan.%n%nKlik Finish untuk membuka Control Center dan otomatis menampilkan halaman login di browser Anda.

[Tasks]
Name: "desktopicon"; Description: "Buat shortcut PiySchool Community di Desktop"; GroupDescription: "Shortcut & Startup:"; Flags: checkedonce
Name: "autostart"; Description: "Jalankan PiySchool otomatis saat Windows dinyalakan"; GroupDescription: "Shortcut & Startup:"; Flags: unchecked

[Files]
Source: "{#StageDir}\PiySchool.exe"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#StageDir}\runtime\*"; DestDir: "{app}\runtime"; Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#StageDir}\app\*"; DestDir: "{app}\app"; Flags: ignoreversion recursesubdirs createallsubdirs

[Icons]
Name: "{group}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; WorkingDir: "{app}"
Name: "{group}\Uninstall {#MyAppName}"; Filename: "{uninstallexe}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; WorkingDir: "{app}"; Tasks: desktopicon
Name: "{userstartup}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; WorkingDir: "{app}"; Tasks: autostart

[Run]
Filename: "{app}\runtime\php\php.exe"; Parameters: "-c ""{app}\runtime\php\php.ini"" ""{app}\app\artisan"" key:generate --force"; WorkingDir: "{app}\app"; StatusMsg: "Membuat kunci enkripsi unik aplikasi (APP_KEY)..."; Flags: runhidden waituntilterminated
Filename: "{app}\runtime\php\php.exe"; Parameters: "-c ""{app}\runtime\php\php.ini"" ""{app}\app\artisan"" storage:link"; WorkingDir: "{app}\app"; StatusMsg: "Menautkan direktori storage publik..."; Flags: runhidden waituntilterminated
Filename: "{app}\runtime\php\php.exe"; Parameters: "-c ""{app}\runtime\php\php.ini"" ""{app}\app\artisan"" optimize:clear"; WorkingDir: "{app}\app"; StatusMsg: "Menyiapkan cache aplikasi..."; Flags: runhidden waituntilterminated
Filename: "{app}\{#MyAppExeName}"; Description: "Jalankan {#MyAppName} sekarang dan buka portal di browser"; Flags: nowait postinstall skipifsilent

[UninstallRun]
Filename: "{app}\{#MyAppExeName}"; Parameters: "--stop"; RunOnceId: "StopPiySchoolBeforeUninstall"; Flags: runhidden waituntilterminated

[UninstallDelete]
Type: files; Name: "{app}\piyschool.ini"
Type: filesandordirs; Name: "{app}\app\storage\framework\views"
Type: filesandordirs; Name: "{app}\app\storage\framework\sessions"
Type: filesandordirs; Name: "{app}\app\storage\logs"

[Code]
var
  ConfigPage: TInputQueryWizardPage;

procedure InitializeWizard;
begin
  // Odoo-style Configuration Page: Local Server Port
  ConfigPage := CreateInputQueryPage(
    wpSelectDir,
    'Konfigurasi Server Lokal',
    'Atur port server lokal yang akan digunakan PiySchool Community.',
    'Biarkan nilai bawaan (8000) jika Anda tidak yakin. Anda juga dapat mengubah port ini kapan saja melalui Control Center PiySchool.'
  );
  ConfigPage.Add('Port Server Lokal (1024 - 65535):', False);
  ConfigPage.Values[0] := '8000';
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  PortNum: Integer;
begin
  Result := True;
  if CurPageID = ConfigPage.ID then
  begin
    PortNum := StrToIntDef(Trim(ConfigPage.Values[0]), -1);
    if (PortNum < 1024) or (PortNum > 65535) then
    begin
      MsgBox('Masukkan nomor port yang valid antara 1024 hingga 65535 (disarankan: 8000).', mbError, MB_OK);
      Result := False;
    end;
  end;
end;

function UpdateReadyMemo(Space, NewLine, MemoUserInfoInfo, MemoDirInfo, MemoTypeInfo,
  MemoComponentsInfo, MemoGroupInfo, MemoTasksInfo: String): String;
var
  PortVal: String;
begin
  PortVal := Trim(ConfigPage.Values[0]);
  if PortVal = '' then PortVal := '8000';

  Result := '';
  if MemoDirInfo <> '' then
    Result := Result + MemoDirInfo + NewLine + NewLine;
  Result := Result + 'Konfigurasi Server Lokal:' + NewLine +
    Space + 'URL Portal: http://127.0.0.1:' + PortVal + '/login' + NewLine +
    Space + 'Runtime Bawaan: PHP 8.2.29 NTS (x64) + Laravel 12 + SQLite 3' + NewLine + NewLine;
  if MemoTasksInfo <> '' then
    Result := Result + MemoTasksInfo + NewLine;
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  PortVal: String;
  IniContent: String;
begin
  if CurStep = ssPostInstall then
  begin
    PortVal := Trim(ConfigPage.Values[0]);
    if PortVal = '' then
      PortVal := '8000';
    IniContent := '[Server]' + #13#10 + 'Port=' + PortVal + #13#10;
    SaveStringToFile(ExpandConstant('{app}\piyschool.ini'), IniContent, False);
  end;
end;
