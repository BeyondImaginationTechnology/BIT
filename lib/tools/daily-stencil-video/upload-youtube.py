#!/usr/bin/env python3
"""
Upload Celestial Rose Remotion Reel to YouTube
Uses Google OAuth2 Refresh Token or interactive browser authorization.
"""
import os
import sys
import json
import urllib.parse
import urllib.request

VIDEO_PATH = os.path.abspath(os.path.join(os.path.dirname(__file__), "out", "celestial-rose.mp4"))
TITLE = "Celestial Rose — Divine Realism Tattoo Stencil | Beyond Tattoo"
DESCRIPTION = """Celestial Rose — Divine Realism Tattoo Stencil
A celestial rose with ornamental geometry, leaves, stars and transfer-ready linework.

🎨 Collection: Divine Realism
📐 Suggested Placement: Upper arm, thigh or calf
🔗 Download Stencil & Transfer Pack: https://beyondimagination.co.technology/beyond-tattoo/stencils.php

#BeyondTattoo #TattooStencil #DivineRealism #TattooArt #Remotion
"""

def upload_video(video_path: str, title: str, description: str):
    client_id = os.environ.get("YOUTUBE_CLIENT_ID", "").strip()
    client_secret = os.environ.get("YOUTUBE_CLIENT_SECRET", "").strip()
    refresh_token = os.environ.get("YOUTUBE_REFRESH_TOKEN", "").strip()

    if not (client_id and client_secret and refresh_token):
        print("MISSING_CREDENTIALS: YOUTUBE_CLIENT_ID, YOUTUBE_CLIENT_SECRET, or YOUTUBE_REFRESH_TOKEN environment variables not set.")
        print(f"Video file is ready on disk: {video_path}")
        return None

    print(f"Refreshing Google OAuth access token for {client_id[:12]}...")
    token_data = urllib.parse.urlencode({
        "client_id": client_id,
        "client_secret": client_secret,
        "refresh_token": refresh_token,
        "grant_type": "refresh_token",
    }).encode("utf-8")

    token_req = urllib.request.Request(
        "https://oauth2.googleapis.com/token",
        data=token_data,
        headers={"Content-Type": "application/x-www-form-urlencoded"},
    )
    with urllib.request.urlopen(token_req, timeout=30) as resp:
        token_res = json.loads(resp.read().decode("utf-8"))
        access_token = token_res.get("access_token", "")

    if not access_token:
        raise RuntimeError("Failed to obtain YouTube access token.")

    print("Initiating resumable YouTube upload...")
    meta_bytes = json.dumps({
        "snippet": {
            "title": title,
            "description": description,
            "tags": ["tattoo", "stencil", "divine realism", "celestial rose", "remotion"],
            "categoryId": "26", # Howto & Style
        },
        "status": {
            "privacyStatus": "public",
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
            "X-Upload-Content-Length": str(file_size),
            "X-Upload-Content-Type": "video/mp4",
        },
    )

    with urllib.request.urlopen(init_req, timeout=30) as resp:
        upload_uri = resp.headers.get("Location", "")

    if not upload_uri:
        raise RuntimeError("YouTube API did not return upload Location header.")

    print(f"Uploading video bytes ({file_size / (1024 * 1024):.2f} MB)...")
    with open(video_path, "rb") as f:
        video_bytes = f.read()

    put_req = urllib.request.Request(
        upload_uri,
        data=video_bytes,
        method="PUT",
        headers={"Content-Type": "video/mp4"},
    )

    with urllib.request.urlopen(put_req, timeout=300) as resp:
        result = json.loads(resp.read().decode("utf-8"))
        video_id = result.get("id")
        yt_url = f"https://www.youtube.com/watch?v={video_id}"
        print(f"SUCCESS: Uploaded to YouTube -> {yt_url}")
        return yt_url

if __name__ == "__main__":
    upload_video(VIDEO_PATH, TITLE, DESCRIPTION)
