// Prevents additional console window on Windows in release
#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use std::fs;
use std::path::{Path, PathBuf};
use std::process::{Child, Command, Stdio};
use std::sync::Mutex;
use serde::{Deserialize, Serialize};

struct PhpServerState {
    child: Mutex<Option<Child>>,
    url: Mutex<Option<String>>,
}

impl Default for PhpServerState {
    fn default() -> Self {
        Self {
            child: Mutex::new(None),
            url: Mutex::new(None),
        }
    }
}

fn find_php_binary() -> Option<PathBuf> {
    #[cfg(target_os = "windows")]
    {
        if let Ok(out) = Command::new("where").arg("php").output() {
            if out.status.success() {
                if let Some(first) = String::from_utf8_lossy(&out.stdout).lines().next() {
                    let p = PathBuf::from(first.trim());
                    if p.exists() {
                        return Some(p);
                    }
                }
            }
        }
        if let Ok(local_app) = std::env::var("LOCALAPPDATA") {
            let pkg_root = PathBuf::from(local_app).join("Microsoft").join("WinGet").join("Packages");
            if let Ok(entries) = fs::read_dir(pkg_root) {
                for entry in entries.flatten() {
                    let name = entry.file_name().to_string_lossy().to_string();
                    if name.starts_with("PHP.") {
                        let candidate = entry.path().join("php.exe");
                        if candidate.exists() {
                            return Some(candidate);
                        }
                    }
                }
            }
        }
        for candidate in ["C:\\php\\php.exe", "C:\\xampp\\php\\php.exe"] {
            let p = PathBuf::from(candidate);
            if p.exists() {
                return Some(p);
            }
        }
        None
    }
    #[cfg(not(target_os = "windows"))]
    {
        Some(PathBuf::from("php"))
    }
}

#[derive(Serialize, Deserialize, Debug)]
struct FileNode {
    id: String,
    name: String,
    path: String,
    #[serde(rename = "isFolder")]
    is_folder: bool,
    extension: Option<String>,
    children: Option<Vec<FileNode>>,
}

#[tauri::command]
async fn execute_cmd(command: String, cwd: Option<String>) -> Result<String, String> {
    tauri::async_runtime::spawn_blocking(move || {
        #[cfg(target_os = "windows")]
        let mut cmd = Command::new("cmd");
        #[cfg(target_os = "windows")]
        cmd.args(["/C", &command]);

        #[cfg(not(target_os = "windows"))]
        let mut cmd = Command::new("sh");
        #[cfg(not(target_os = "windows"))]
        cmd.args(["-c", &command]);

        if let Some(dir) = cwd {
            if !dir.is_empty() && Path::new(&dir).exists() {
                cmd.current_dir(dir);
            }
        }

        match cmd.output() {
            Ok(output) => {
                let stdout = String::from_utf8_lossy(&output.stdout).to_string();
                let stderr = String::from_utf8_lossy(&output.stderr).to_string();
                if output.status.success() {
                    Ok(stdout)
                } else {
                    Ok(format!("{}\n{}", stdout, stderr))
                }
            }
            Err(e) => Err(format!("Command execution failed: {}", e)),
        }
    })
    .await
    .map_err(|e| format!("Command task failed: {}", e))?
}

static BROWSER_PROXY_PORT: std::sync::OnceLock<u16> = std::sync::OnceLock::new();

#[tauri::command]
async fn start_browser_proxy() -> Result<u16, String> {
    if let Some(&port) = BROWSER_PROXY_PORT.get() {
        return Ok(port);
    }
    let listener = std::net::TcpListener::bind("127.0.0.1:0")
        .map_err(|e| format!("Failed to bind local browser proxy: {}", e))?;
    let port = listener
        .local_addr()
        .map_err(|e| format!("Failed to read proxy port: {}", e))?
        .port();
    let _ = BROWSER_PROXY_PORT.set(port);

    std::thread::spawn(move || {
        use std::io::{Read, Write};
        for stream in listener.incoming().flatten() {
            std::thread::spawn(move || {
                let mut stream = stream;
                let mut buf = [0u8; 4096];
                let n = match stream.read(&mut buf) {
                    Ok(n) if n > 0 => n,
                    _ => return,
                };
                let req = String::from_utf8_lossy(&buf[..n]);
                let first_line = req.lines().next().unwrap_or("");
                let path = first_line.split_whitespace().nth(1).unwrap_or("/");
                let decode_pct = |enc: &str| -> String {
                    let mut out = String::new();
                    let bytes = enc.as_bytes();
                    let mut i = 0;
                    while i < bytes.len() {
                        if bytes[i] == b'%' && i + 2 < bytes.len() {
                            if let Ok(hex) = u8::from_str_radix(
                                std::str::from_utf8(&bytes[i + 1..i + 3]).unwrap_or(""),
                                16,
                            ) {
                                out.push(hex as char);
                                i += 3;
                                continue;
                            }
                        } else if bytes[i] == b'+' {
                            out.push(' ');
                            i += 1;
                            continue;
                        }
                        out.push(bytes[i] as char);
                        i += 1;
                    }
                    out
                };

                let mut target_url = path
                    .split("url=")
                    .nth(1)
                    .map(|raw| decode_pct(raw.split('&').next().unwrap_or("")))
                    .unwrap_or_default();

                if target_url.is_empty() {
                    let referer_url = req
                        .lines()
                        .find(|l| l.to_ascii_lowercase().starts_with("referer:"))
                        .and_then(|l| l.split("url=").nth(1))
                        .map(|raw| decode_pct(raw.split('&').next().unwrap_or("")))
                        .unwrap_or_default();
                    if let Some(scheme_end) = referer_url.find("://") {
                        let rest = &referer_url[scheme_end + 3..];
                        let origin_end = rest.find('/').map(|i| scheme_end + 3 + i).unwrap_or(referer_url.len());
                        let origin = &referer_url[..origin_end];
                        let rel = if path.starts_with('/') { path.to_string() } else { format!("/{}", path) };
                        target_url = format!("{}{}", origin, rel);
                    }
                }

                if !target_url.starts_with("http://") && !target_url.starts_with("https://") {
                    let _ = stream.write_all(b"HTTP/1.1 400 Bad Request\r\nContent-Length: 11\r\n\r\nInvalid URL");
                    return;
                }

                let mut cmd = std::process::Command::new("curl.exe");
                #[cfg(target_os = "windows")]
                {
                    use std::os::windows::process::CommandExt;
                    cmd.creation_flags(0x08000000);
                }
                let output = cmd
                    .args([
                        "-sL",
                        "-D",
                        "-",
                        "-A",
                        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36",
                        &target_url,
                    ])
                    .output();

                let Ok(out) = output else {
                    let _ = stream.write_all(b"HTTP/1.1 502 Bad Gateway\r\nContent-Length: 11\r\n\r\nProxy Error");
                    return;
                };

                let raw = out.stdout;
                let split_pos = raw
                    .windows(4)
                    .rposition(|w| w == b"\r\n\r\n")
                    .map(|p| (p, 4))
                    .or_else(|| raw.windows(2).rposition(|w| w == b"\n\n").map(|p| (p, 2)));

                let (headers_str, body) = match split_pos {
                    Some((pos, sep_len)) => (
                        String::from_utf8_lossy(&raw[..pos]).to_string(),
                        &raw[pos + sep_len..],
                    ),
                    None => (String::new(), raw.as_slice()),
                };

                let mut content_type = "text/html; charset=utf-8".to_string();
                for line in headers_str.lines() {
                    if let Some((k, v)) = line.split_once(':') {
                        if k.trim().eq_ignore_ascii_case("content-type") {
                            content_type = v.trim().to_string();
                        }
                    }
                }

                let final_body: Vec<u8> = if content_type.to_lowercase().contains("text/html") {
                    let html = String::from_utf8_lossy(body);
                    let base_tag = format!("<base href=\"{}\">", target_url.replace('"', "&quot;"));
                    if let Some(idx) = html.to_lowercase().find("<head>") {
                        let mut patched = String::with_capacity(html.len() + base_tag.len());
                        patched.push_str(&html[..idx + 6]);
                        patched.push_str(&base_tag);
                        patched.push_str(&html[idx + 6..]);
                        patched.into_bytes()
                    } else {
                        format!("{}{}", base_tag, html).into_bytes()
                    }
                } else {
                    body.to_vec()
                };

                let resp_headers = format!(
                    "HTTP/1.1 200 OK\r\nContent-Type: {}\r\nContent-Length: {}\r\nAccess-Control-Allow-Origin: *\r\nConnection: close\r\n\r\n",
                    content_type,
                    final_body.len()
                );
                let _ = stream.write_all(resp_headers.as_bytes());
                let _ = stream.write_all(&final_body);
            });
        }
    });

    Ok(port)
}

#[tauri::command]
async fn open_beyond_webview(app: tauri::AppHandle, url: String) -> Result<bool, String> {
    use tauri::Manager;
    let target = url.trim().to_string();
    let parsed: tauri::Url = target
        .parse()
        .map_err(|e| format!("Invalid URL for Beyond WebView: {}", e))?;
    if let Some(win) = app.get_webview_window("beyond-browser-view") {
        let _ = win.navigate(parsed);
        let _ = win.show();
        let _ = win.set_focus();
        return Ok(true);
    }
    tauri::WebviewWindowBuilder::new(
        &app,
        "beyond-browser-view",
        tauri::WebviewUrl::External(parsed),
    )
    .title("Beyond Browser")
    .inner_size(1200.0, 800.0)
    .resizable(true)
    .build()
    .map_err(|e| format!("Failed to open Beyond WebView: {}", e))?;
    Ok(true)
}

#[tauri::command]
async fn open_in_browser(path: String) -> Result<bool, String> {
    tauri::async_runtime::spawn_blocking(move || {
        let target = path.trim().to_string();
        if target.is_empty() {
            return Err("No file or URL provided to preview".into());
        }
        #[cfg(target_os = "windows")]
        {
            use std::os::windows::process::CommandExt;
            const CREATE_NO_WINDOW: u32 = 0x08000000;
            Command::new("cmd")
                .creation_flags(CREATE_NO_WINDOW)
                .args(["/C", "start", "", &target])
                .spawn()
                .map(|_| true)
                .map_err(|e| format!("Failed to open browser: {}", e))
        }
        #[cfg(target_os = "macos")]
        {
            Command::new("open")
                .arg(&target)
                .spawn()
                .map(|_| true)
                .map_err(|e| format!("Failed to open browser: {}", e))
        }
        #[cfg(all(not(target_os = "windows"), not(target_os = "macos")))]
        {
            Command::new("xdg-open")
                .arg(&target)
                .spawn()
                .map(|_| true)
                .map_err(|e| format!("Failed to open browser: {}", e))
        }
    })
    .await
    .map_err(|e| format!("Browser preview task failed: {}", e))?
}

#[tauri::command]
async fn read_text_file(path: String) -> Result<String, String> {
    fs::read_to_string(&path).map_err(|e| format!("Could not read file: {}", e))
}

#[tauri::command]
async fn write_text_file(path: String, content: String) -> Result<bool, String> {
    tauri::async_runtime::spawn_blocking(move || {
        if let Some(parent) = Path::new(&path).parent() {
            if !parent.exists() {
                let _ = fs::create_dir_all(parent);
            }
        }
        fs::write(&path, content)
            .map(|_| true)
            .map_err(|e| format!("Could not write file: {}", e))
    })
    .await
    .map_err(|e| format!("Write file task failed: {}", e))?
}

#[tauri::command]
async fn create_folder(path: String) -> Result<bool, String> {
    tauri::async_runtime::spawn_blocking(move || {
        fs::create_dir_all(&path)
            .map(|_| true)
            .map_err(|e| format!("Could not create folder: {}", e))
    })
    .await
    .map_err(|e| format!("Create folder task failed: {}", e))?
}

fn encode_base64(bytes: &[u8]) -> String {
    const TABLE: &[u8; 64] = b"ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";
    let mut out = String::with_capacity((bytes.len() + 2) / 3 * 4);
    for chunk in bytes.chunks(3) {
        let b0 = chunk[0] as u32;
        let b1 = if chunk.len() > 1 { chunk[1] as u32 } else { 0 };
        let b2 = if chunk.len() > 2 { chunk[2] as u32 } else { 0 };
        let triple = (b0 << 16) | (b1 << 8) | b2;
        out.push(TABLE[((triple >> 18) & 0x3F) as usize] as char);
        out.push(TABLE[((triple >> 12) & 0x3F) as usize] as char);
        out.push(if chunk.len() > 1 { TABLE[((triple >> 6) & 0x3F) as usize] as char } else { '=' });
        out.push(if chunk.len() > 2 { TABLE[(triple & 0x3F) as usize] as char } else { '=' });
    }
    out
}

#[tauri::command]
async fn read_file_data_url(path: String) -> Result<String, String> {
    tauri::async_runtime::spawn_blocking(move || {
        let p = Path::new(&path);
        let bytes = fs::read(p).map_err(|e| format!("Could not read file: {}", e))?;
        if bytes.len() > 15 * 1024 * 1024 {
            return Err("Image is larger than 15 MB preview limit.".into());
        }
        let ext = p.extension().and_then(|e| e.to_str()).unwrap_or("").to_lowercase();
        let mime = match ext.as_str() {
            "png" => "image/png",
            "jpg" | "jpeg" => "image/jpeg",
            "webp" => "image/webp",
            "gif" => "image/gif",
            "svg" => "image/svg+xml",
            "ico" => "image/x-icon",
            "bmp" => "image/bmp",
            _ => "application/octet-stream",
        };
        Ok(format!("data:{};base64,{}", mime, encode_base64(&bytes)))
    })
    .await
    .map_err(|e| format!("Read image task failed: {}", e))?
}

#[tauri::command]
async fn rename_path(old_path: String, new_path: String) -> Result<bool, String> {
    tauri::async_runtime::spawn_blocking(move || {
        let src = Path::new(&old_path);
        let dst = Path::new(&new_path);
        if !src.exists() {
            return Err("Source file or folder does not exist".into());
        }
        if dst.exists() {
            return Err("A file or folder with that name already exists".into());
        }
        fs::rename(src, dst)
            .map(|_| true)
            .map_err(|e| format!("Could not rename: {}", e))
    })
    .await
    .map_err(|e| format!("Rename task failed: {}", e))?
}

#[tauri::command]
async fn delete_path(path: String) -> Result<bool, String> {
    tauri::async_runtime::spawn_blocking(move || {
        let target = Path::new(&path);
        if !target.exists() {
            return Err("File or folder does not exist".into());
        }
        if target.is_dir() {
            fs::remove_dir_all(target)
                .map(|_| true)
                .map_err(|e| format!("Could not delete folder: {}", e))
        } else {
            fs::remove_file(target)
                .map(|_| true)
                .map_err(|e| format!("Could not delete file: {}", e))
        }
    })
    .await
    .map_err(|e| format!("Delete task failed: {}", e))?
}

#[tauri::command]
async fn read_directory_tree(path: String) -> Result<Vec<FileNode>, String> {
    tauri::async_runtime::spawn_blocking(move || {
        let root_path = Path::new(&path);
        if !root_path.exists() || !root_path.is_dir() {
            return Err("Path does not exist or is not a directory".into());
        }

        fn read_dir_recursive(dir_path: &Path, depth: usize) -> Vec<FileNode> {
            if depth > 6 { return Vec::new(); } // Limit recursion depth
            let mut nodes = Vec::new();
            if let Ok(entries) = fs::read_dir(dir_path) {
                for entry in entries.flatten() {
                    let entry_path = entry.path();
                    let name = entry.file_name().to_string_lossy().to_string();

                    // Skip hidden folders & heavy build artifacts
                    if name.starts_with('.') || name == "node_modules" || name == "target" || name == "dist" || name == "build" {
                        continue;
                    }

                    let is_folder = entry_path.is_dir();
                    let extension = entry_path.extension().map(|e| format!(".{}", e.to_string_lossy()));
                    let children = if is_folder {
                        Some(read_dir_recursive(&entry_path, depth + 1))
                    } else {
                        None
                    };

                    nodes.push(FileNode {
                        id: entry_path.to_string_lossy().to_string(),
                        name,
                        path: entry_path.to_string_lossy().to_string(),
                        is_folder,
                        extension,
                        children,
                    });
                }
            }
            nodes.sort_by(|a, b| b.is_folder.cmp(&a.is_folder).then(a.name.cmp(&b.name)));
            nodes
        }

        Ok(read_dir_recursive(root_path, 0))
    })
    .await
    .map_err(|e| format!("Directory scan task failed: {}", e))?
}

#[tauri::command]
async fn pick_folder() -> Result<Option<String>, String> {
    tauri::async_runtime::spawn_blocking(|| {
        #[cfg(target_os = "windows")]
        {
            use std::os::windows::process::CommandExt;
            const CREATE_NO_WINDOW: u32 = 0x08000000;

            let script = r#"
Add-Type -AssemblyName System.Windows.Forms
[System.Windows.Forms.Application]::EnableVisualStyles()
$owner = New-Object System.Windows.Forms.Form
$owner.TopMost = $true
$owner.ShowInTaskbar = $false
$owner.WindowState = [System.Windows.Forms.FormWindowState]::Minimized
$dialog = New-Object System.Windows.Forms.FolderBrowserDialog
$dialog.Description = 'Select Project Folder for Beyond-1 Workspace'
$dialog.ShowNewFolderButton = $true
$result = $dialog.ShowDialog($owner)
$owner.Dispose()
if ($result -eq [System.Windows.Forms.DialogResult]::OK) {
    [Console]::Write($dialog.SelectedPath)
}
"#;

            let output = Command::new("powershell")
                .creation_flags(CREATE_NO_WINDOW)
                .args(["-NoProfile", "-NonInteractive", "-STA", "-Command", script])
                .output()
                .map_err(|e| format!("Failed to spawn folder picker: {}", e))?;

            let path = String::from_utf8_lossy(&output.stdout).trim().to_string();
            if path.is_empty() {
                Ok(None)
            } else {
                Ok(Some(path))
            }
        }

        #[cfg(target_os = "macos")]
        {
            let output = Command::new("osascript")
                .args(["-e", "POSIX path of (choose folder with prompt \"Select Project Folder for Beyond-1 Workspace\")"])
                .output()
                .map_err(|e| format!("Folder picker failed: {}", e))?;

            let path = String::from_utf8_lossy(&output.stdout).trim().to_string();
            if path.is_empty() {
                Ok(None)
            } else {
                Ok(Some(path))
            }
        }

        #[cfg(all(not(target_os = "windows"), not(target_os = "macos")))]
        {
            let output = Command::new("zenity")
                .args(["--file-selection", "--directory", "--title=Select Project Folder"])
                .output();

            match output {
                Ok(out) => {
                    let path = String::from_utf8_lossy(&out.stdout).trim().to_string();
                    if path.is_empty() { Ok(None) } else { Ok(Some(path)) }
                }
                Err(_) => Ok(None),
            }
        }
    })
    .await
    .map_err(|e| format!("Folder picker task failed: {}", e))?
}

#[tauri::command]
async fn start_php_server(
    state: tauri::State<'_, PhpServerState>,
    doc_root: String,
    port: u16,
    sqlite_path: Option<String>,
) -> Result<String, String> {
    let root = PathBuf::from(doc_root.trim());
    if !root.exists() || !root.is_dir() {
        return Err(format!("Document root does not exist: {}", doc_root));
    }

    // Stop any previous server instance
    if let Ok(mut guard) = state.child.lock() {
        if let Some(mut existing) = guard.take() {
            let _ = existing.kill();
            let _ = existing.wait();
        }
    }

    let php_bin = find_php_binary().ok_or_else(|| {
        "PHP executable (php.exe) was not found in PATH, WinGet, C:\\php, or C:\\xampp\\php.".to_string()
    })?;

    let mut cmd = Command::new(&php_bin);
    #[cfg(target_os = "windows")]
    {
        use std::os::windows::process::CommandExt;
        const CREATE_NO_WINDOW: u32 = 0x08000000;
        cmd.creation_flags(CREATE_NO_WINDOW);
    }

    if let Some(php_dir) = php_bin.parent() {
        let ext_dir = php_dir.join("ext");
        if ext_dir.join("php_pdo_sqlite.dll").exists() {
            cmd.arg("-d").arg(format!("extension_dir={}", ext_dir.to_string_lossy()));
            cmd.arg("-d").arg("extension=pdo_sqlite");
        }
    }

    if let Some(db_path) = sqlite_path {
        let trimmed = db_path.trim().to_string();
        if !trimmed.is_empty() {
            if let Some(parent) = Path::new(&trimmed).parent() {
                if !parent.exists() {
                    let _ = fs::create_dir_all(parent);
                }
            }
            cmd.env("BEYOND_DB_DRIVER", "sqlite");
            cmd.env("BEYOND_SQLITE_PATH", trimmed);
        }
    }

    let addr = format!("127.0.0.1:{}", port);
    cmd.args(["-S", &addr, "-t", &root.to_string_lossy()])
        .stdout(Stdio::null())
        .stderr(Stdio::null());

    let mut child = cmd
        .spawn()
        .map_err(|e| format!("Failed to start PHP server: {}", e))?;

    std::thread::sleep(std::time::Duration::from_millis(250));
    if let Ok(Some(status)) = child.try_wait() {
        return Err(format!(
            "PHP server exited immediately (status {}). Port {} may already be in use.",
            status, port
        ));
    }

    let url = format!("http://{}", addr);
    if let Ok(mut guard) = state.child.lock() {
        *guard = Some(child);
    }
    if let Ok(mut url_guard) = state.url.lock() {
        *url_guard = Some(url.clone());
    }
    Ok(url)
}

#[tauri::command]
async fn stop_php_server(state: tauri::State<'_, PhpServerState>) -> Result<bool, String> {
    if let Ok(mut guard) = state.child.lock() {
        if let Some(mut child) = guard.take() {
            let _ = child.kill();
            let _ = child.wait();
        }
    }
    if let Ok(mut url_guard) = state.url.lock() {
        *url_guard = None;
    }
    Ok(true)
}

#[tauri::command]
async fn get_php_server_status(state: tauri::State<'_, PhpServerState>) -> Result<Option<String>, String> {
    if let Ok(mut guard) = state.child.lock() {
        if let Some(child) = guard.as_mut() {
            match child.try_wait() {
                Ok(None) => {
                    if let Ok(url_guard) = state.url.lock() {
                        return Ok(url_guard.clone());
                    }
                }
                _ => {
                    *guard = None;
                    if let Ok(mut url_guard) = state.url.lock() {
                        *url_guard = None;
                    }
                }
            }
        }
    }
    Ok(None)
}

fn main() {
    tauri::Builder::default()
        .manage(PhpServerState::default())
        .invoke_handler(tauri::generate_handler![
            execute_cmd,
            read_text_file,
            write_text_file,
            create_folder,
            read_file_data_url,
            rename_path,
            delete_path,
            start_browser_proxy,
            open_beyond_webview,
            open_in_browser,
            start_php_server,
            stop_php_server,
            get_php_server_status,
            read_directory_tree,
            pick_folder
        ])
        .run(tauri::generate_context!())
        .expect("error while running tauri application");
}
