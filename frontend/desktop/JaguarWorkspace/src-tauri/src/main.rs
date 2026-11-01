// Prevents additional console window on Windows in release
#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use std::fs;
use std::path::Path;
use std::process::Command;
use serde::{Deserialize, Serialize};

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
fn execute_cmd(command: String, cwd: Option<String>) -> Result<String, String> {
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
}

#[tauri::command]
fn read_text_file(path: String) -> Result<String, String> {
    fs::read_to_string(&path).map_err(|e| format!("Could not read file: {}", e))
}

#[tauri::command]
fn write_text_file(path: String, content: String) -> Result<bool, String> {
    if let Some(parent) = Path::new(&path).parent() {
        if !parent.exists() {
            let _ = fs::create_dir_all(parent);
        }
    }
    fs::write(&path, content)
        .map(|_| true)
        .map_err(|e| format!("Could not write file: {}", e))
}

#[tauri::command]
fn read_directory_tree(path: String) -> Result<Vec<FileNode>, String> {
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
}

#[tauri::command]
fn pick_folder() -> Result<Option<String>, String> {
    #[cfg(target_os = "windows")]
    {
        use std::os::windows::process::CommandExt;
        const CREATE_NO_WINDOW: u32 = 0x08000000;

        let script = r#"
Add-Type -AssemblyName System.Windows.Forms
$dialog = New-Object System.Windows.Forms.FolderBrowserDialog
$dialog.Description = 'Select Project Folder for Beyond-1 Workspace'
$dialog.ShowNewFolderButton = $true
$result = $dialog.ShowDialog()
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
}

fn main() {
    tauri::Builder::default()
        .invoke_handler(tauri::generate_handler![
            execute_cmd,
            read_text_file,
            write_text_file,
            read_directory_tree,
            pick_folder
        ])
        .run(tauri::generate_context!())
        .expect("error while running tauri application");
}
