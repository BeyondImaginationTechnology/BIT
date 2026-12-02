# Beyond-1 Workspace — Standalone Windows `.exe` App (Powered by Jaguar Runtime Adapter)

**Beyond-1 Workspace** is a native, lightweight Windows desktop IDE built with Tauri 2.0, Rust, React, TypeScript, and Monaco Editor, connected to local and cloud models through the **Jaguar Runtime Adapter**.

## Architecture & Features
- **Beyond-1 Workspace (`.exe`)**: Zero-dependency native Windows IDE shell with Monaco Editor, multi-tab editing, and file explorer filter/search.
- **Jaguar Runtime Adapter**: Model-neutral runtime & LoRA adapter layer supporting Beyond-1 Local GPU (`:8088`), Beyond-1 Cloud Runtime, Ollama, LM Studio, Gemini, OpenRouter, GroqCloud, Mistral, and Nvidia NIM across `Explain`, `Build`, and `Code` modes.
- **Beyond-1 Cloud Models (Modal)**: Gemma 3 12B, Nemotron 3 30B, and Llama 3.3 70B (flagship) served from scale-to-zero Modal GPUs through the same Jaguar `/v1/chat` runtime. They use the Beyond-1 Cloud token (`jaguar-cloud-secret`), entered in the same Jaguar token field as the local runtimes; endpoint URLs can be overridden under **⋮ → Beyond-1 Cloud Endpoints...**.
- **Nemotron 3 30B Local (`:8089`)**: Second local Jaguar runtime instance next to the 8B runtime on `:8088` (see `frontend/web/ai/runtime/README.md`).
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
