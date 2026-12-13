"""Serverless Modal deployment for Llama-Jaguar v0.2 and Beyond-1 Cloud models.

One deploy publishes four web endpoints under the same Modal app:
    jaguar_api          L4         Llama 3.1 8B (+ Jaguar adapter config)
    jaguar_gemma_api    L4         google/gemma-3-12b-it
    jaguar_nemotron_api A100-40GB  nvidia/NVIDIA-Nemotron-3-Nano-30B-A3B-BF16
    jaguar_llama70b_api A100-80GB  meta-llama/Llama-3.3-70B-Instruct

Deploy from this directory without invoking any model:
    python -m modal deploy modal_app.py
"""
from pathlib import Path

import modal

APP_NAME = "llama-jaguar-v0-2"
GPU_TYPE = "L4"
HF_CACHE_DIR = "/root/.cache/huggingface"
RUNTIME_DIR = "/opt/jaguar"

runtime_source = Path(__file__).with_name("app.py")
runtime_cache_source = Path(__file__).with_name("generation_cache.py")

image = (
    modal.Image.from_registry(
        "nvidia/cuda:12.4.1-cudnn-runtime-ubuntu22.04",
        add_python="3.11",
    )
    .apt_install("build-essential")
    .pip_install(
        "fastapi[standard]>=0.115,<1",
        "transformers>=4.43,<5",
        "accelerate>=0.33,<2",
        "bitsandbytes>=0.44,<1",
        "peft>=0.12,<1",
        "torch>=2.4,<3",
        "sentencepiece>=0.2,<1",
    )
    .env(
        image_env := {
            "HF_HOME": HF_CACHE_DIR,
            "HF_HUB_CACHE": f"{HF_CACHE_DIR}/hub",
            "HF_XET_HIGH_PERFORMANCE": "1",
            # The runtime defaults to Llama in app.py, but the deployment may
            # override JAGUAR_MODEL_ID without changing Jaguar's PHP router.
            "JAGUAR_DEVICE_MAP": "auto",
            "JAGUAR_LOAD_IN_4BIT": "1",
            "JAGUAR_MAX_INPUT_TOKENS": "4096",
            # Explain answers should be concise by default. This keeps warm GPU
            # responses responsive; local fast-lane answers do not use the GPU.
            "JAGUAR_MAX_NEW_TOKENS": "192",
        }
    )
    .add_local_file(runtime_source, f"{RUNTIME_DIR}/app.py", copy=True)
    .add_local_file(runtime_cache_source, f"{RUNTIME_DIR}/generation_cache.py", copy=True)
)

app = modal.App(APP_NAME)
model_cache = modal.Volume.from_name("jaguar-hf-cache", create_if_missing=True)


@app.function(
    image=image,
    gpu=GPU_TYPE,
    volumes={HF_CACHE_DIR: model_cache},
    secrets=[
        modal.Secret.from_name("huggingface-secret"),
        modal.Secret.from_name("jaguar-runtime-secret"),
    ],
    min_containers=0,
    max_containers=1,
    # End the paid GPU allocation promptly after a response. The web proxy
    # handles greetings, identity, acknowledgements, and basic arithmetic
    # without calling this function.
    scaledown_window=60,
    timeout=180,
    startup_timeout=900,
)
@modal.concurrent(max_inputs=1)
@modal.asgi_app()
def jaguar_api():
    import sys

    sys.path.insert(0, RUNTIME_DIR)
    from app import app as runtime_app, load_model

    # Load during container startup so the first routed chat request reaches a
    # ready model instead of spending its HTTP timeout downloading weights.
    load_model()
    return runtime_app


# Beyond-1 Cloud models. Each serves the same app.py runtime with a different
# JAGUAR_MODEL_ID and no adapter, sharing the HF cache volume.

# Nemotron-H's remote modeling code hard-requires mamba-ssm (and uses
# causal-conv1d for its fast path). Pin torch/transformers to versions with
# prebuilt CUDA 12 / Python 3.11 wheels so the image never compiles kernels.
nemotron_image = (
    modal.Image.from_registry(
        "nvidia/cuda:12.4.1-cudnn-runtime-ubuntu22.04",
        add_python="3.11",
    )
    .apt_install("build-essential")
    .pip_install(
        "fastapi[standard]>=0.115,<1",
        # 4.54+ made DynamicCache.key_cache read-only; Nemotron-H assigns it.
        "transformers==4.53.3",
        "accelerate>=0.33,<2",
        "bitsandbytes>=0.44,<1",
        "peft>=0.12,<1",
        "torch==2.6.0",
        "sentencepiece>=0.2,<1",
        "einops>=0.8,<1",
        "mamba-ssm @ https://github.com/state-spaces/mamba/releases/download/v2.2.4/"
        "mamba_ssm-2.2.4+cu12torch2.6cxx11abiFALSE-cp311-cp311-linux_x86_64.whl",
        "causal-conv1d @ https://github.com/Dao-AILab/causal-conv1d/releases/download/v1.5.0.post8/"
        "causal_conv1d-1.5.0.post8+cu12torch2.6cxx11abiFALSE-cp311-cp311-linux_x86_64.whl",
    )
    .env(image_env)
    .add_local_file(runtime_source, f"{RUNTIME_DIR}/app.py", copy=True)
    .add_local_file(runtime_cache_source, f"{RUNTIME_DIR}/generation_cache.py", copy=True)
)

# Beyond-1 Workspace calls these endpoints directly from its Tauri webview / Vite dev server.
WORKSPACE_ORIGINS = "tauri://localhost,http://tauri.localhost,https://tauri.localhost,http://localhost:1420"

# Workspace clients call these endpoints directly, so they use their own bearer
# token (jaguar-cloud-secret), not the jaguar-runtime-secret that authorizes the
# PHP-metered jaguar_api and the Draw worker.
CLOUD_SECRETS = [
    modal.Secret.from_name("huggingface-secret"),
    modal.Secret.from_name("jaguar-runtime-secret"),
]


def cloud_model_options(gpu: str, model_env: dict[str, str], function_image: modal.Image = image) -> dict:
    """Return @app.function options for a scale-to-zero Beyond-1 Cloud model."""
    return {
        "image": function_image,
        "gpu": gpu,
        "env": {
            "JAGUAR_ADAPTER_PATH": "",
            "JAGUAR_ALLOWED_ORIGINS": WORKSPACE_ORIGINS,
            "JAGUAR_TORCH_DTYPE": "bfloat16",
            "JAGUAR_MAX_NEW_TOKENS": "512",
            **model_env,
        },
        "volumes": {HF_CACHE_DIR: model_cache},
        "secrets": CLOUD_SECRETS,
        "min_containers": 0,
        "max_containers": 1,
        "scaledown_window": 60,
        "timeout": 180,
        "startup_timeout": 900,
    }


def load_runtime():
    import sys

    sys.path.insert(0, RUNTIME_DIR)
    from app import app as runtime_app, load_model

    load_model()
    return runtime_app


@app.function(
    **cloud_model_options(
        "L4",
        {
            "JAGUAR_MODEL_ID": "google/gemma-3-12b-it",
            "JAGUAR_SYSTEM_PROMPT": (
                "You are Gemma 3 (12B), Google's open-weights model running on Beyond-1 Cloud "
                "(Jaguar Runtime) inside Beyond-1 Workspace by Beyond Imagination Technology (BIT). "
                "Greet naturally when greeted, identify yourself accurately as Gemma 3 12B on "
                "Beyond-1 Cloud when asked, and provide clear, accurate explanations and well-structured code."
            ),
        },
    )
)
@modal.concurrent(max_inputs=1)
# Explicit labels keep URLs under Modal's 63-character hostname limit.
@modal.asgi_app(label="llama-jaguar-v0-2-gemma")
def jaguar_gemma_api():
    return load_runtime()


@app.function(
    **cloud_model_options(
        "A100-40GB",
        {
            "JAGUAR_MODEL_ID": "nvidia/NVIDIA-Nemotron-3-Nano-30B-A3B-BF16",
            # Nemotron-H (hybrid Mamba-Transformer MoE) ships custom modeling code;
            # pin the reviewed Hub revision so remote code cannot change underneath us.
            "JAGUAR_TRUST_REMOTE_CODE": "1",
            "JAGUAR_MODEL_REVISION": "bf77c3174f68ad409e1c2aa60daeb46e32d1c606",
            "JAGUAR_SYSTEM_PROMPT": (
                "You are NVIDIA Nemotron 3 (30B-A3B), running on Beyond-1 Cloud (Jaguar Runtime) "
                "inside Beyond-1 Workspace by Beyond Imagination Technology (BIT). Greet naturally "
                "when greeted, identify yourself accurately as Nemotron 3 30B on Beyond-1 Cloud when asked, "
                "and excel at reasoning, architecture, and clean code."
            ),
        },
        function_image=nemotron_image,
    )
)
@modal.concurrent(max_inputs=1)
@modal.asgi_app(label="llama-jaguar-v0-2-nemotron")
def jaguar_nemotron_api():
    return load_runtime()


@app.function(
    **cloud_model_options(
        "A100-80GB",
        {
            "JAGUAR_MODEL_ID": "meta-llama/Llama-3.3-70B-Instruct",
            # The 70B A100 endpoint is the workspace's deep-review option.
            # Eight thousand input tokens holds a normal source file plus the
            # selected related files without the former 4k truncation.
            "JAGUAR_MAX_INPUT_TOKENS": "8192",
            "JAGUAR_SYSTEM_PROMPT": (
                "You are Meta Llama 3.3 (70B Instruct), the flagship open-weights model running on "
                "Beyond-1 Cloud (Jaguar Runtime) inside Beyond-1 Workspace by Beyond Imagination Technology (BIT). "
                "Greet naturally when greeted, identify yourself accurately as Llama 3.3 70B on "
                "Beyond-1 Cloud when asked, and provide clear, high-precision engineering and coding help."
            ),
        },
    )
)
@modal.concurrent(max_inputs=1)
@modal.asgi_app(label="llama-jaguar-v0-2-llama70b")
def jaguar_llama70b_api():
    return load_runtime()
