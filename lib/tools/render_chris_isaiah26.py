import bpy
import os
import shutil
import struct
import math
import subprocess

blend_file = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\DB_Christian_StudyV20_Chris_Speaking_Test.blend"
audio_path = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\audio\voice-tests\chris-isaiah26-andrew.mp3"
frames_dir = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\renders\chris_frames"
output_mp4 = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\chris_isaiah26_studio.mp4"
temp_pcm = r"C:\Users\Greg\Documents\BIT\frontend\web\dailybreath\assets\videos\renders\temp_audio_16k.raw"

os.makedirs(frames_dir, exist_ok=True)
os.makedirs(os.path.dirname(temp_pcm), exist_ok=True)

print("--- CONFIGURING CHRIS SCENE WITH WIDE CAMERA & LIP-SYNC ---")
scene = bpy.context.scene

# 1. Select Wide Camera so the Scripture Board and Chris are BOTH visible
wide_cam = bpy.data.objects.get("Chris_Morning_Wide_Camera")
if wide_cam:
    scene.camera = wide_cam
    print(f"Active camera set to: {wide_cam.name} at {wide_cam.location}")
else:
    print("Warning: Chris_Morning_Wide_Camera not found!")

# 2. Setup VSE & Audio Track
if not scene.sequence_editor:
    scene.sequence_editor_create()

se = scene.sequence_editor
for s in list(se.strips_all):
    se.strips.remove(s)

strip = se.strips.new_sound(name="chris_isaiah26", filepath=audio_path, channel=1, frame_start=1)
total_frames = 185
scene.frame_start = 1
scene.frame_end = total_frames
scene.render.fps = 12
print(f"Sound strip added: {strip.name}, frames: 1 to {scene.frame_end} @ {scene.render.fps} fps")

# 3. Enable Cyclic body gesture loop on Chris_Rig
for action in bpy.data.actions:
    if action.name == "Chris_Seated_Talking_6s":
        action.use_cyclic = True
        print(f"Action '{action.name}' use_cyclic set to True")

# 4. Generate Phonetic Lip-Sync Shape Keys from Audio PCM
print("--- GENERATING LIP-SYNC KEYFRAMES ON CHRIS_RIGGED_BODY ---")
subprocess.run([
    "ffmpeg", "-y", "-i", audio_path,
    "-f", "s16le", "-ac", "1", "-ar", "16000",
    temp_pcm
], check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

with open(temp_pcm, "rb") as f:
    raw_bytes = f.read()

samples = struct.unpack(f"<{len(raw_bytes)//2}h", raw_bytes)
rate = 16000
fps = 12
spf = int(rate / fps) # 1333 samples per frame

energies = []
for i in range(total_frames):
    start = i * spf
    end = min(len(samples), (i + 1) * spf)
    if start >= len(samples):
        energies.append(0.0)
    else:
        chunk = samples[start:end]
        rms = math.sqrt(sum(s * s for s in chunk) / len(chunk))
        energies.append(rms)

max_energy = max(energies) if energies else 1.0
norm_energies = [e / max_energy for e in energies]

# 3-frame moving average for natural speech smoothing
smoothed = []
for i in range(total_frames):
    window = norm_energies[max(0, i-1) : min(total_frames, i+2)]
    smoothed.append(sum(window) / len(window))

body = bpy.data.objects.get("Chris_Rigged_Body")
if not body or not body.data.shape_keys:
    raise RuntimeError("Chris_Rigged_Body or shape_keys not found!")

sk = body.data.shape_keys
if sk.animation_data:
    sk.animation_data_clear()

kb_open = sk.key_blocks.get("Mouth_Open")
kb_aa = sk.key_blocks.get("Mouth_AA")
kb_oh = sk.key_blocks.get("Mouth_OH")
kb_ee = sk.key_blocks.get("Mouth_EE")
kb_mbp = sk.key_blocks.get("Mouth_MBP")
kb_fv = sk.key_blocks.get("Mouth_FV")

silence_thresh = 0.08
viseme_cycle = [
    (kb_open, 0.75, kb_aa, 0.45),
    (kb_open, 0.55, kb_ee, 0.50),
    (kb_open, 0.85, kb_oh, 0.65),
    (kb_open, 0.45, kb_fv, 0.35),
    (kb_open, 0.65, kb_aa, 0.55),
]

syllable_count = 0
was_silent = True

for f in range(1, total_frames + 1):
    val = smoothed[f - 1]
    
    # Zero all shape keys for frame
    for kb in [kb_open, kb_aa, kb_oh, kb_ee, kb_mbp, kb_fv]:
        if kb:
            kb.value = 0.0
            
    if val < silence_thresh:
        was_silent = True
    else:
        if was_silent:
            syllable_count += 1
            was_silent = False
        
        strength = min(1.0, (val - silence_thresh) / (0.55 - silence_thresh))
        pattern_idx = (syllable_count + f // 2) % len(viseme_cycle)
        primary_kb, p_weight, secondary_kb, s_weight = viseme_cycle[pattern_idx]
        
        if primary_kb:
            primary_kb.value = round(strength * p_weight, 3)
        if secondary_kb:
            secondary_kb.value = round(strength * s_weight, 3)
            
    for kb in [kb_open, kb_aa, kb_oh, kb_ee, kb_mbp, kb_fv]:
        if kb:
            kb.keyframe_insert(data_path="value", frame=f)

print(f"Lip-sync keyframes generated across frames 1 to {total_frames}!")

# Clean up temp pcm file
if os.path.exists(temp_pcm):
    os.remove(temp_pcm)

# 5. Render settings
scene.render.resolution_x = 960
scene.render.resolution_y = 540
scene.render.resolution_percentage = 100
scene.render.image_settings.file_format = 'PNG'
scene.render.image_settings.color_mode = 'RGB'
scene.render.filepath = os.path.join(frames_dir, "frame_")

# 6. Save main file with updated camera and lip sync
bpy.ops.wm.save_mainfile()
print("Saved blend file successfully with wide camera and lipsync keyframes!")

# 7. Render animation frames
print("--- STARTING HEADLESS FRAME SEQUENCE RENDER ---")
bpy.ops.render.render(animation=True)
print("--- FRAME RENDER COMPLETE ---")

# 8. Mux with FFmpeg
ffmpeg_cmd = [
    "ffmpeg", "-y",
    "-r", "12",
    "-i", os.path.join(frames_dir, "frame_%04d.png"),
    "-i", audio_path,
    "-c:v", "libx264",
    "-pix_fmt", "yuv420p",
    "-c:a", "aac",
    "-b:a", "192k",
    "-shortest",
    output_mp4
]

print("Muxing video with FFmpeg:", " ".join(ffmpeg_cmd))
res = subprocess.run(ffmpeg_cmd, capture_output=True, text=True)
if res.returncode == 0:
    print(f"Successfully generated: {output_mp4}")
    try:
        shutil.rmtree(frames_dir)
        print("Cleaned up temporary frames directory.")
    except Exception as e:
        print(f"Warning cleaning frames dir: {e}")
else:
    print(f"FFmpeg error: {res.stderr}")
