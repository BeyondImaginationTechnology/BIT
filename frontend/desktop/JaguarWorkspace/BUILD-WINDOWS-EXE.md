# Beyond-1 Workspace — Standalone Windows `.exe` App (Powered by Jaguar Runtime Adapter)

**Beyond-1 Workspace** is a native, lightweight Windows desktop IDE built with Tauri 2.0, Rust, React, TypeScript, and Monaco Editor, connected to local and cloud models through the **Jaguar Runtime Adapter**.

## Architecture & Features
- **Beyond-1 Workspace (`.exe`)**: Zero-dependency native Windows IDE shell with Monaco Editor, multi-tab editing, and file explorer filter/search.
- **Jaguar Runtime Adapter**: Model-neutral runtime & LoRA adapter layer supporting Beyond-1 Local GPU (`:8088`), Beyond-1 Cloud Runtime, Ollama, LM Studio, Gemini, OpenRouter, GroqCloud, Mistral, and Nvidia NIM across `Explain`, `Build`, and `Code` modes.
- **One-Click Code & Terminal Actions**: Apply AI code snippets directly into the active editor tab, open snippets as new tabs, or execute shell commands in the integrated `cmd.exe` terminal.
- **Multi-File Context & Persistent Sessions**: Attach multiple workspace files to prompts and switch between saved chat threads.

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
