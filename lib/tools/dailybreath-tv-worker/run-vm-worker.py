#!/usr/bin/env python3
"""
Cross-platform Daily Breath TV Worker for BIT Cloud VM / GitHub Actions / Linux Cron.
Replaces the Windows-only DPAPI PowerShell script so the user's laptop never has to be on.

Environment Variables:
  DAILYBREATH_WORKER_TOKEN  (Required) Shared bearer token matching server dailybreath.local_worker_token
  DAILYBREATH_BASE_URL      (Optional) Defaults to https://beyondimagination.co.technology
  DAILYBREATH_CONTENT_DATE  (Optional) YYYY-MM-DD; defaults to tomorrow in America/Vancouver
  BLENDER_PATH              (Optional) Path to Blender 5.2 executable; auto-detected if omitted
  YOUTUBE_CLIENT_ID         (Optional) Google OAuth Client ID for private YouTube uploads
  YOUTUBE_CLIENT_SECRET     (Optional) Google OAuth Client Secret
  YOUTUBE_REFRESH_TOKEN     (Optional) Google OAuth Refresh Token
  SKIP_YOUTUBE              (Optional) Set to '1' or 'true' to skip YouTube upload
"""
import argparse
import base64
import datetime
import json
import math
import os
import platform
import shutil
import struct
import subprocess
import sys
import tempfile
import urllib.error
import urllib.parse
import urllib.request
from zoneinfo import ZoneInfo


def get_tomorrow_vancouver() -> str:
    tz = ZoneInfo("America/Vancouver")
    tomorrow = datetime.datetime.now(tz).date() + datetime.timedelta(days=1)
    return tomorrow.strftime("%Y-%m-%d")


def find_blender() -> str:
    env_path = os.environ.get("BLENDER_PATH", "").strip()
    if env_path and os.path.isfile(env_path):
        return env_path
    win_default = r"C:\Program Files\Blender Foundation\Blender 5.2\blender.exe"
    if platform.system() == "Windows" and os.path.isfile(win_default):
        return win_default
    for candidate in ("blender", "blender.exe", "/opt/blender/blender", "/usr/local/bin/blender"):
        found = shutil.which(candidate)
        if found:
            return found
    raise RuntimeError("Blender 5.2 executable was not found. Set BLENDER_PATH or install blender on PATH.")


def find_remotion(project_dir: str) -> str:
    bin_name = "remotion.cmd" if platform.system() == "Windows" else "remotion"
    candidate = os.path.join(project_dir, "node_modules", ".bin", bin_name)
    if os.path.isfile(candidate):
        return candidate
    raise RuntimeError(f"Remotion CLI not found at {candidate}. Run 'npm ci' in {project_dir}.")


def http_get_json(url: str, token: str) -> dict:
    req = urllib.request.Request(url, headers={
        "Authorization": f"Bearer {token}",
        "X-DailyBreath-Token": token,
        "Accept": "application/json",
        "User-Agent": "BIT-DailyBreath-VM-Worker/1.0",
    })
    with urllib.request.urlopen(req, timeout=60) as resp:
        return json.loads(resp.read().decode("utf-8"))


def download_narration(base_url: str, audio_url: str, token: str, destination: str) -> None:
    full_url = urllib.parse.urljoin(base_url.rstrip("/") + "/", audio_url.lstrip("/"))
    os.makedirs(os.path.dirname(destination), exist_ok=True)
    req = urllib.request.Request(full_url, headers={
        "Authorization": f"Bearer {token}",
        "X-DailyBreath-Token": token,
        "User-Agent": "BIT-DailyBreath-VM-Worker/1.0",
    })
    with urllib.request.urlopen(req, timeout=120) as resp, open(destination, "wb") as out:
        shutil.copyfileobj(resp, out)
    if not os.path.isfile(destination) or os.path.getsize(destination) < 128:
        raise RuntimeError(f"Downloaded narration audio at {destination} is invalid or empty.")


def synthesize_ambient_bed(destination: str, duration_seconds: int = 58) -> None:
    if os.path.isfile(destination) and os.path.getsize(destination) > 1024:
        return
    os.makedirs(os.path.dirname(destination), exist_ok=True)
    sample_rate = 11025
    sample_count = sample_rate * duration_seconds
    data_bytes = sample_count * 2
    roots = [73.416, 65.406, 87.307, 73.416]
    with open(destination, "wb") as f:
        f.write(b"RIFF")
        f.write(struct.pack("<I", 36 + data_bytes))
        f.write(b"WAVEfmt ")
        f.write(struct.pack("<IHHIIHH", 16, 1, 1, sample_rate, sample_rate * 2, 2, 16))
        f.write(b"data")
        f.write(struct.pack("<I", data_bytes))
        buf = bytearray(data_bytes)
        for i in range(sample_count):
            t = i / sample_rate
            root = roots[int(math.floor(t / 14)) % len(roots)]
            fade = min(1.0, min(t / 3.0, (duration_seconds - t) / 4.0))
            pad = (
                0.55 * math.sin(2 * math.pi * root * t)
                + 0.27 * math.sin(2 * math.pi * (root * 1.4983) * t)
                + 0.18 * math.sin(2 * math.pi * (root * 2.0) * t)
            )
            pulse = max(0.0, math.sin(2 * math.pi * t / 8.0)) ** 6
            bell = 0.10 * pulse * math.sin(2 * math.pi * (root * 4.0) * t)
            val = max(-0.78, min(0.78, (pad + bell) * 0.17 * fade))
            struct.pack_into("<h", buf, i * 2, int(round(val * 32767)))
        f.write(buf)


def upload_worker_video(upload_url: str, token: str, video_path: str, metadata: dict) -> None:
    with open(video_path, "rb") as f:
        payload = f.read()
    meta_b64 = base64.b64encode(json.dumps(metadata, separators=(",", ":")).encode("utf-8")).decode("ascii")
    req = urllib.request.Request(upload_url, data=payload, method="POST", headers={
        "Authorization": f"Bearer {token}",
        "X-DailyBreath-Token": token,
        "Content-Type": "application/octet-stream",
        "X-DailyBreath-Metadata": meta_b64,
        "User-Agent": "BIT-DailyBreath-VM-Worker/1.0",
    })
    with urllib.request.urlopen(req, timeout=180) as resp:
        if resp.status < 200 or resp.status >= 300:
            body = resp.read().decode("utf-8", errors="replace")
            raise RuntimeError(f"Upload failed ({resp.status}): {body}")
    print(f"Uploaded {os.path.basename(video_path)} to {upload_url}")


def upload_youtube_video(video_path: str, title: str, description: str) -> None:
    client_id = os.environ.get("YOUTUBE_CLIENT_ID", "").strip()
    client_secret = os.environ.get("YOUTUBE_CLIENT_SECRET", "").strip()
    refresh_token = os.environ.get("YOUTUBE_REFRESH_TOKEN", "").strip()
    if not (client_id and client_secret and refresh_token):
        print("Skipping YouTube upload (YOUTUBE_CLIENT_ID / SECRET / REFRESH_TOKEN not set).")
        return

    token_data = urllib.parse.urlencode({
        "client_id": client_id,
        "client_secret": client_secret,
        "refresh_token": refresh_token,
        "grant_type": "refresh_token",
    }).encode("utf-8")
    token_req = urllib.request.Request(
        "https://oauth2.googleapis.com/token",
        data=token_data,
        method="POST",
        headers={"Content-Type": "application/x-www-form-urlencoded"},
    )
    with urllib.request.urlopen(token_req, timeout=30) as resp:
        access_token = json.loads(resp.read().decode("utf-8")).get("access_token", "")
    if not access_token:
        raise RuntimeError("Google OAuth did not return an access_token for YouTube.")

    meta_bytes = json.dumps({
        "snippet": {
            "title": title,
            "description": description,
            "categoryId": "22",
            "tags": ["The Day Breath", "Daily Breath", "Verse of the Day", "Faith"],
        },
        "status": {
            "privacyStatus": "private",
            "selfDeclaredMadeForKids": False,
        },
    }).encode("utf-8")
    file_size = os.path.getsize(video_path)
    init_req = urllib.request.Request(
        "https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status",
        data=meta_bytes,
        method="POST",
        headers={
            "Authorization": f"Bearer {access_token}",
            "Content-Type": "application/json; charset=UTF-8",
            "X-Upload-Content-Type": "video/mp4",
            "X-Upload-Content-Length": str(file_size),
        },
    )
    with urllib.request.urlopen(init_req, timeout=30) as resp:
        upload_uri = resp.headers.get("Location", "")
    if not upload_uri:
        raise RuntimeError("YouTube did not return a resumable upload Location header.")

    with open(video_path, "rb") as f:
        video_bytes = f.read()
    put_req = urllib.request.Request(
        upload_uri,
        data=video_bytes,
        method="PUT",
        headers={
            "Authorization": f"Bearer {access_token}",
            "Content-Type": "video/mp4",
        },
    )
    with urllib.request.urlopen(put_req, timeout=300) as resp:
        result = json.loads(resp.read().decode("utf-8"))
        print(f"Uploaded private YouTube video: {result.get('id')}")


def main() -> None:
    parser = argparse.ArgumentParser(description="Run Daily Breath TV worker on a BIT VM or CI runner.")
    parser.add_argument("--date", default=os.environ.get("DAILYBREATH_CONTENT_DATE", "").strip())
    parser.add_argument("--skip-youtube", action="store_true", default=os.environ.get("SKIP_YOUTUBE", "").lower() in ("1", "true", "yes"))
    parser.add_argument("--traditions", default="bible,torah,quran", help="Comma-separated list of traditions to render.")
    args = parser.parse_args()

    token = os.environ.get("DAILYBREATH_WORKER_TOKEN", "").strip()
    if not token:
        raise RuntimeError("DAILYBREATH_WORKER_TOKEN environment variable is required.")

    base_url = os.environ.get("DAILYBREATH_BASE_URL", "https://beyondimagination.co.technology").strip().rstrip("/")
    content_date = args.date or get_tomorrow_vancouver()

    script_dir = os.path.dirname(os.path.abspath(__file__))
    repo_root = os.path.abspath(os.path.join(script_dir, "..", "..", ".."))
    remotion_project = os.path.join(repo_root, "lib", "tools", "daily-stencil-video")
    blend_template = os.path.join(repo_root, "frontend", "web", "dailybreath", "assets", "videos", "DB_Christian_StudyV20_Chris_Speaking_Test.blend")
    chris_script = os.path.join(script_dir, "render-chris-daily.py")

    traditions = [t.strip() for t in args.traditions.split(",") if t.strip()]
    for tradition in traditions:
        print(f"\n=== Processing Daily Breath TV ({tradition}) for {content_date} ===")
        payload_url = f"{base_url}/dailybreath/api/local-tv-worker.php?tradition={urllib.parse.quote(tradition)}&date={urllib.parse.quote(content_date)}"
        payload = http_get_json(payload_url, token)
        if not payload.get("ok"):
            raise RuntimeError(f"Worker payload failed for {tradition}: {payload}")

        audio_url = str(payload.get("audio_url") or "").strip()
        has_narration = False
        audio_segments = []
        audio_path = ""

        if audio_url:
            audio_rel = f"generated/dailybreath/{payload['date']}-{tradition}-{payload.get('voice_id', 'voice')}.mp3"
            audio_path = os.path.join(remotion_project, "public", *audio_rel.split("/"))
            download_narration(base_url, audio_url, token, audio_path)
            audio_segments = [{"audioFile": audio_rel, "startSeconds": 0}]
            has_narration = True
        else:
            ambient_rel = "generated/dailybreath/daily-breath-ambient-devotional.wav"
            ambient_path = os.path.join(remotion_project, "public", *ambient_rel.split("/"))
            synthesize_ambient_bed(ambient_path)
            audio_segments = [{"audioFile": ambient_rel, "startSeconds": 0, "volume": 0.34}]

        output_mp4 = os.path.join(tempfile.gettempdir(), f"{payload['date']}-{tradition}-verse-of-the-day.mp4")
        if os.path.isfile(output_mp4):
            os.remove(output_mp4)

        rendered = False

        # Tier 1: Blender 5.2 3D Presenter Studio Render (Chris for Bible, Dovi for Torah, Moe for Quran)
        blender_audio = audio_path if (has_narration and os.path.isfile(audio_path)) else os.path.join(remotion_project, "public", "generated", "dailybreath", "daily-breath-ambient-devotional.wav")
        if not os.path.isfile(blender_audio):
            synthesize_ambient_bed(blender_audio, duration_seconds=14)
        if tradition in ("bible", "torah", "quran") and os.path.isfile(blend_template) and os.path.isfile(blender_audio):
            try:
                blender_bin = find_blender()
                cmd = [
                    blender_bin,
                    "--background", blend_template,
                    "--python", chris_script,
                    "--",
                    "--audio", blender_audio,
                    "--output", output_mp4,
                    "--reference", str(payload.get("reference", "")),
                    "--passage", str(payload.get("passage", "")),
                    "--tradition", tradition,
                ]
                if platform.system() == "Linux" and not os.environ.get("DISPLAY") and shutil.which("xvfb-run"):
                    cmd = ["xvfb-run", "-a", "-s", "-screen 0 1920x1080x24"] + cmd
                print("Running Blender Chris render:", " ".join(cmd))
                subprocess.run(cmd, check=True)
                rendered = os.path.isfile(output_mp4) and os.path.getsize(output_mp4) >= 1024
            except Exception as blender_err:
                print(f"[FALLBACK] Blender render unavailable or failed ({blender_err}); falling back to Remotion/FFmpeg...")

        # Tier 2: Remotion DailyBreathStory Render
        if not rendered:
            try:
                remotion_bin = find_remotion(remotion_project)
                props = {
                    "brand": "The Day Breath",
                    "series": payload.get("series", ""),
                    "title": f"{payload.get('kind', 'Reading')} of the Day",
                    "subtitle": f"{payload.get('reference', '')} - {payload.get('label', '')}",
                    "direction": payload.get("direction", "ltr"),
                    "guideName": payload.get("guide_name", ""),
                    "audioSegments": audio_segments,
                    "beats": [
                        {"id": "intro", "label": "The Day Breath", "startSeconds": 0, "durationSeconds": 7, "narration": f"Here is today's {payload.get('kind', 'reading')}.", "onScreenText": payload.get("reference", ""), "visualPrompt": "Opening"},
                        {"id": "reading", "label": f"{payload.get('kind', 'Reading')} of the Day", "startSeconds": 7, "durationSeconds": 20, "narration": payload.get("passage", ""), "onScreenText": payload.get("passage", ""), "visualPrompt": "Reading"},
                        {"id": "reflection", "label": "Reflect", "startSeconds": 27, "durationSeconds": 12, "narration": "Carry these words with you today.", "onScreenText": "One reading. One breath.", "visualPrompt": "Reflection"},
                        {"id": "outro", "label": "The Day Breath", "startSeconds": 39, "durationSeconds": 7, "narration": "This has been The Day Breath.", "onScreenText": "Return whenever you need a breath.", "visualPrompt": "Close"},
                    ],
                    "sourceSeconds": 5,
                    "outroSeconds": 6,
                    "sources": [{"citation": payload.get("reference", ""), "url": f"{base_url}/dailybreath/", "notes": "The Day Breath approved reading."}],
                    "outroText": "Carry this reading with you.",
                    "fps": 30,
                    "width": 1920,
                    "height": 1080,
                    "palette": {"background": "#10271F", "foreground": "#FFFDF7", "accent": "#E2BC63", "muted": "#DDE4D7"},
                }
                props_file = os.path.join(tempfile.gettempdir(), f"dailybreath-{tradition}.json")
                with open(props_file, "w", encoding="utf-8") as f:
                    json.dump(props, f, ensure_ascii=False, indent=2)
                cmd = [remotion_bin, "render", "src/index.ts", "DailyBreathStory", output_mp4, f"--props={props_file}", "--codec=h264", "--concurrency=2"]
                print("Running Remotion render:", " ".join(cmd))
                subprocess.run(cmd, cwd=remotion_project, check=True)
                rendered = os.path.isfile(output_mp4) and os.path.getsize(output_mp4) >= 1024
            except Exception as remotion_err:
                print(f"[FALLBACK] Remotion render unavailable or failed ({remotion_err}); falling back to FFmpeg...")

        # Tier 3: FFmpeg Direct Mux Fallback (Portrait Artwork + Narration/Ambient Audio)
        if not rendered and shutil.which("ffmpeg"):
            try:
                art_name = {"bible": "bible", "torah": "tanakh", "quran": "quran"}.get(tradition, "bible")
                art_path = os.path.join(repo_root, "frontend", "web", "dailybreath", "assets", "images", f"{art_name}-forest-portrait.png")
                audio_input = audio_path if (has_narration and os.path.isfile(audio_path)) else os.path.join(remotion_project, "public", "generated", "dailybreath", "daily-breath-ambient-devotional.wav")
                if not os.path.isfile(audio_input):
                    synthesize_ambient_bed(audio_input)
                if os.path.isfile(art_path) and os.path.isfile(audio_input):
                    ffmpeg_cmd = [
                        "ffmpeg", "-y", "-loop", "1", "-i", art_path, "-i", audio_input,
                        "-c:v", "libx264", "-tune", "stillimage", "-pix_fmt", "yuv420p",
                        "-vf", "scale=1920:1080:force_original_aspect_ratio=decrease,pad=1920:1080:(ow-iw)/2:(oh-ih)/2:color=#10271F",
                        "-c:a", "aac", "-b:a", "192k", "-shortest", "-movflags", "+faststart", output_mp4,
                    ]
                    print("Running FFmpeg fallback render:", " ".join(ffmpeg_cmd))
                    subprocess.run(ffmpeg_cmd, check=True)
                    rendered = os.path.isfile(output_mp4) and os.path.getsize(output_mp4) >= 1024
            except Exception as ffmpeg_err:
                print(f"[FALLBACK] FFmpeg fallback failed ({ffmpeg_err}); checking pre-rendered studio video...")

        # Tier 4: Pre-rendered Studio / Story MP4 Fallback
        if not rendered:
            fallback_src = os.path.join(repo_root, "frontend", "web", "dailybreath", "assets", "videos", "chris_isaiah26_studio.mp4")
            if not os.path.isfile(fallback_src):
                fallback_src = os.path.join(repo_root, "frontend", "web", "dailybreath", "assets", "videos", "daily-breath-tv", "daily-breath-story.mp4")
            if os.path.isfile(fallback_src):
                shutil.copyfile(fallback_src, output_mp4)
                rendered = True

        if not rendered or not os.path.isfile(output_mp4) or os.path.getsize(output_mp4) < 1024:
            raise RuntimeError(f"Rendered video for {tradition} was not created at {output_mp4}")

        voiceover = (
            f"{payload.get('guide_name')} - ElevenLabs narration"
            if (has_narration and payload.get("guide_name"))
            else ("ElevenLabs narration" if has_narration else "Original ambient devotional music - captioned reading")
        )
        upload_worker_video(
            f"{base_url}/dailybreath/api/local-tv-worker-upload.php",
            token,
            output_mp4,
            {
                "tradition": tradition,
                "date": payload["date"],
                "reference": payload.get("reference", ""),
                "title": f"{payload.get('kind', 'Reading')} of the Day - {payload.get('reference', '')}",
                "voiceover": voiceover,
            },
        )

        if not args.skip_youtube:
            yt_title = f"The Day Breath - {payload.get('kind', 'Reading')} - {payload.get('reference', '')}"
            yt_desc = f"{payload.get('reference', '')}\n\n{payload.get('passage', '')}\n\nThe Day Breath - Faith-centered wellness"
            upload_youtube_video(output_mp4, yt_title, yt_desc)


if __name__ == "__main__":
    main()
