# Jaguar Workspace — Standalone Windows `.exe` App

Jaguar Workspace is a native, lightweight Windows desktop IDE built with Tauri 2.0, Rust, React, TypeScript, and Monaco Editor.

## Features
- **Standalone Windows Executable (`.exe`)**: Zero-dependency native Windows shell.
- **Monaco Code Editor**: Full syntax highlighting, tabs, dirty state, and cursor line/column tracking.
- **Integrated Native Command Shell**: Native Windows `cmd.exe` command execution directly in the terminal panel.
- **Jaguar AI Coding Assistant**: Provider-agnostic AI sidebar supporting Qwen 2.5, Gemma 2, Llama 3.1, DeepSeek Coder, and Phi-3.

## How to Build the Standalone `.exe` Binary

### Prerequisites
1. **Node.js** (v18+)
2. **Rust Toolchain** (Install via [rustup.rs](https://rustup.rs/))
3. **C++ Build Tools** (Visual Studio Build Tools with C++ workload)

### Build Commands
```cmd
cd frontend/desktop/JaguarWorkspace
npm install
npm run tauri build
```

The compiled standalone executable will be located at:
```text
frontend/desktop/JaguarWorkspace/src-tauri/target/release/jaguar-workspace.exe
```
