[Setup]
; Basic Application Information
AppName=Loon Service Providers Multi-Purpose Cooperative
AppVersion=1.0.0
AppPublisher=Loon Service Providers MPC
AppPublisherURL=http://www.loonserviceproviders.com
AppSupportURL=http://www.loonserviceproviders.com/support
AppUpdatesURL=http://www.loonserviceproviders.com/updates
DefaultDirName={autopf}\LSP-MPC
DefaultGroupName=LSP-MPC
OutputDir=.\installer
OutputBaseFilename=LSP-MPC-Setup-v1.0.0
SetupIconFile=LSP-MPC.ico
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
ArchitecturesAllowed=x64
ArchitecturesInstallIn64BitMode=x64

; License and Information
LicenseFile=.\www\README.md
InfoBeforeFile=.\www\README.md

; Uninstall
UninstallDisplayIcon={app}\LSP-MPC.ico
CreateUninstallRegKey=yes
UninstallDisplayName=Loon Service Providers Multi-Purpose Cooperative

; Privileges
PrivilegesRequired=admin
PrivilegesRequiredOverridesAllowed=dialog

; Visual - Using default images
; WizardImageFile=compiler:WizModernImage-IS.bmp
; WizardSmallImageFile=compiler:WizModernSmallImage-IS.bmp

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked
Name: "quicklaunchicon"; Description: "{cm:CreateQuickLaunchIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked; OnlyBelowVersion: 6.1

[Files]
; Main executable
Source: "phpdesktop-chrome.exe"; DestDir: "{app}"; Flags: ignoreversion
Source: "LSP-MPC.ico"; DestDir: "{app}"; Flags: ignoreversion
Source: "settings.json"; DestDir: "{app}"; Flags: ignoreversion

; Chrome/Chromium files
Source: "chrome_100_percent.pak"; DestDir: "{app}"; Flags: ignoreversion
Source: "chrome_200_percent.pak"; DestDir: "{app}"; Flags: ignoreversion
Source: "chrome_elf.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "d3dcompiler_47.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "dxcompiler.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "dxil.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "icudtl.dat"; DestDir: "{app}"; Flags: ignoreversion
Source: "libcef.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "libEGL.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "libGLESv2.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "resources.pak"; DestDir: "{app}"; Flags: ignoreversion
Source: "snapshot_blob.bin"; DestDir: "{app}"; Flags: ignoreversion
Source: "v8_context_snapshot.bin"; DestDir: "{app}"; Flags: ignoreversion
Source: "vk_swiftshader_icd.json"; DestDir: "{app}"; Flags: ignoreversion
Source: "vk_swiftshader.dll"; DestDir: "{app}"; Flags: ignoreversion
Source: "vulkan-1.dll"; DestDir: "{app}"; Flags: ignoreversion

; Locales directory
Source: "locales\*"; DestDir: "{app}\locales"; Flags: ignoreversion recursesubdirs createallsubdirs

; PHP runtime and extensions
Source: "php\*"; DestDir: "{app}\php"; Flags: ignoreversion recursesubdirs createallsubdirs

; Laravel application
Source: "www\*"; DestDir: "{app}\www"; Flags: ignoreversion recursesubdirs createallsubdirs; Excludes: "node_modules\*,storage\logs\*,storage\framework\cache\*,storage\framework\sessions\*,storage\framework\views\*,.env"

; Exclude development files but keep necessary ones
Source: "www\.env"; DestDir: "{app}\www"; Flags: ignoreversion
Source: "www\storage\*"; DestDir: "{app}\storage"; Flags: ignoreversion recursesubdirs createallsubdirs skipifsourcedoesntexist; Excludes: "logs\*,framework\cache\*,framework\sessions\*,framework\views\*"

[Dirs]
; Create necessary directories with proper permissions
Name: "{app}\www\storage\logs"; Permissions: everyone-full
Name: "{app}\www\storage\framework\cache"; Permissions: everyone-full
Name: "{app}\www\storage\framework\sessions"; Permissions: everyone-full
Name: "{app}\www\storage\framework\views"; Permissions: everyone-full
Name: "{app}\www\storage\app"; Permissions: everyone-full
Name: "{app}\webcache"; Permissions: everyone-full

[Icons]
Name: "{group}\LSP-MPC"; Filename: "{app}\phpdesktop-chrome.exe"; IconFilename: "{app}\LSP-MPC.ico"; WorkingDir: "{app}"
Name: "{group}\{cm:UninstallProgram,LSP-MPC}"; Filename: "{uninstallexe}"
Name: "{autodesktop}\LSP-MPC"; Filename: "{app}\phpdesktop-chrome.exe"; IconFilename: "{app}\LSP-MPC.ico"; WorkingDir: "{app}"; Tasks: desktopicon
Name: "{userappdata}\Microsoft\Internet Explorer\Quick Launch\LSP-MPC"; Filename: "{app}\phpdesktop-chrome.exe"; IconFilename: "{app}\LSP-MPC.ico"; WorkingDir: "{app}"; Tasks: quicklaunchicon

[Run]
Filename: "{app}\phpdesktop-chrome.exe"; Description: "{cm:LaunchProgram,LSP-MPC}"; Flags: nowait postinstall skipifsilent; WorkingDir: "{app}"

[UninstallDelete]
Type: dirifempty; Name: "{app}\webcache"
Type: dirifempty; Name: "{app}\www\storage\logs"
Type: dirifempty; Name: "{app}\www\storage\framework\cache"
Type: dirifempty; Name: "{app}\www\www\storage\framework\sessions"
Type: dirifempty; Name: "{app}\www\storage\framework\views"

[Code]
function InitializeSetup(): Boolean;
begin
  Result := True;
  // Check if Visual C++ Redistributable is installed (recommended for PHP Desktop)
  if not RegKeyExists(HKEY_LOCAL_MACHINE, 'SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\x64') then
  begin
    if MsgBox('Microsoft Visual C++ Redistributable 2015-2022 x64 is recommended for optimal performance. Would you like to continue installation anyway?', mbConfirmation, MB_YESNO) = IDNO then
      Result := False;
  end;
end;

procedure CurStepChanged(CurStep: TSetupStep);
var
  ResultCode: Integer;
begin
  if CurStep = ssPostInstall then
  begin
    // Set up Laravel application
    Exec(ExpandConstant('{app}\php\php.exe'), ExpandConstant('artisan config:cache'), ExpandConstant('{app}\www'), SW_HIDE, ewWaitUntilTerminated, ResultCode);
    Exec(ExpandConstant('{app}\php\php.exe'), ExpandConstant('artisan route:cache'), ExpandConstant('{app}\www'), SW_HIDE, ewWaitUntilTerminated, ResultCode);
    Exec(ExpandConstant('{app}\php\php.exe'), ExpandConstant('artisan view:cache'), ExpandConstant('{app}\www'), SW_HIDE, ewWaitUntilTerminated, ResultCode);
  end;
end;

[Registry]
; File associations (optional)
Root: HKCR; Subkey: ".lspmpc"; ValueType: string; ValueName: ""; ValueData: "LSPMPCFile"; Flags: uninsdeletevalue
Root: HKCR; Subkey: "LSPMPCFile"; ValueType: string; ValueName: ""; ValueData: "LSP-MPC Data File"; Flags: uninsdeletekey
Root: HKCR; Subkey: "LSPMPCFile\DefaultIcon"; ValueType: string; ValueName: ""; ValueData: "{app}\LSP-MPC.ico"
Root: HKCR; Subkey: "LSPMPCFile\shell\open\command"; ValueType: string; ValueName: ""; ValueData: """{app}\phpdesktop-chrome.exe"""

; Application paths
Root: HKLM; Subkey: "SOFTWARE\Microsoft\Windows\CurrentVersion\App Paths\phpdesktop-chrome.exe"; ValueType: string; ValueName: ""; ValueData: "{app}\phpdesktop-chrome.exe"; Flags: uninsdeletekey
Root: HKLM; Subkey: "SOFTWARE\Microsoft\Windows\CurrentVersion\App Paths\phpdesktop-chrome.exe"; ValueType: string; ValueName: "Path"; ValueData: "{app}"; Flags: uninsdeletekey
